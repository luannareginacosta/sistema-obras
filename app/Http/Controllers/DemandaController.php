<?php

namespace App\Http\Controllers;

use App\Models\Agente;
use App\Models\Demanda;
use App\Models\Municipio;
use App\Models\Secretaria;
use App\Models\ArquivoProjeto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DemandaController extends Controller
{
    public function index(Request $request)
    {
        $view          = $request->get('view', 'kanban');
        $q             = trim((string) $request->get('q', ''));
        $status        = $request->get('f_status', $request->get('status'));
        $vinculoTipo   = $request->get('vinculo_tipo');
        $vinculoId     = $request->get('vinculo_id');
        $responsavelId = $request->get('f_responsavel_id', $request->get('responsavel_id'));
        $secretariaId  = $request->get('f_secretaria_id');

        // 1. Construção da Query Base
        $query = Demanda::query()
            ->with(['responsavel:id,nome'])
            ->withCount([
                'itens as itens_total_count',
                'itens as itens_feitos_count' => fn ($q) => $q->where('feito', true),
            ]);

        // Filtros
        if ($vinculoTipo)   $query->where('vinculo_tipo', $vinculoTipo);
        if ($vinculoId)     $query->where('vinculo_id', $vinculoId);
        if ($status)        $query->where('status', $status);
        if ($responsavelId) $query->where('id_responsavel', $responsavelId);

        if ($secretariaId) {
            $query->whereHas('responsavel', function($q) use ($secretariaId) {
                $q->where('secretaria_id', $secretariaId);
            });
        }

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('objeto', 'like', "%{$q}%")
                    ->orWhereHas('responsavel', fn ($r) => $r->where('nome', 'like', "%{$q}%"));
            });
        }

        // 2. Coleta de Dados para Estatísticas (clone para não afetar a paginação)
        $statsData = (clone $query)->get();

        // Cálculo do Ticket Médio de Dias (Início até Conclusão)
        $concluidasComDatas = $statsData->where('status', 'concluido')
            ->whereNotNull('data_inicio')
            ->whereNotNull('data_conclusao');

        $ticketMedioDias = 0;
        if ($concluidasComDatas->count() > 0) {
            $somaDias = $concluidasComDatas->sum(function($d) {
                // Usa Carbon para calcular a diferença de dias
                return \Carbon\Carbon::parse($d->data_inicio)->diffInDays(\Carbon\Carbon::parse($d->data_conclusao));
            });
            $ticketMedioDias = round($somaDias / $concluidasComDatas->count(), 1);
        }

        // Porcentagem de Eficiência
        $totalSolic = $statsData->count();
        $totalConcluida = $statsData->where('status', 'concluido')->count();
        $porcentagemConcluida = $totalSolic > 0 ? round(($totalConcluida / $totalSolic) * 100, 1) : 0;

        // 3. Lógica de Visualização (Kanban vs Lista)
        $statusKeys = ['cadastrado', 'em_andamento', 'pausado', 'concluido'];

        if ($view === 'kanban') {
            $collection = (clone $query)->latest('id')->get();
            $demandasKanban = [];
            foreach ($statusKeys as $key) {
                $demandasKanban[$key] = $collection->where('status', $key);
            }
            $demandas = $collection;
        } else {
            $demandas = $query->latest('id')->paginate(20)->withQueryString();
            $demandasKanban = array_fill_keys($statusKeys, collect());
        }

        // 4. Retorno para a View com todas as variáveis necessárias
        return view('demandas.index', compact(
            'view', 'demandas', 'demandasKanban',
            'vinculoTipo', 'vinculoId'
        ))->with([
            'responsaveis'         => Agente::orderBy('nome')->get(['id', 'nome']),
            'secretarias'          => Secretaria::orderBy('nome')->get(['id', 'nome', 'sigla']),
            'totalSolic'           => $totalSolic,
            'totalCadastrada'      => $statsData->where('status', 'cadastrado')->count(),
            'totalEmAndamento'     => $statsData->where('status', 'em_andamento')->count(),
            'totalPausada'         => $statsData->where('status', 'pausado')->count(),
            'totalConcluida'       => $totalConcluida,
            'ticketMedioDias'      => $ticketMedioDias,
            'porcentagemConcluida' => $porcentagemConcluida,
        ]);
    }
    public function create(Request $request)
    {
        return view('demandas.create', [
            'demanda'      => new Demanda(),
            'responsaveis' => Agente::orderBy('nome')->get(['id', 'nome']),
            'vinculoTipo'  => $request->get('vinculo_tipo'),
            'vinculoId'    => $request->get('vinculo_id'),
            'statusMap'    => ['cadastrado' => 'Cadastrado', 'em_andamento' => 'Em andamento', 'pausado' => 'Pausado', 'concluido' => 'Concluído']
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'vinculo_tipo'      => 'required|string',
            'vinculo_id'        => 'required|integer',
            'objeto'            => 'required|string|max:255',
            'id_responsavel'    => 'nullable|exists:agentes,id',
            'status'            => 'required|in:cadastrado,em_andamento,pausado,concluido',
            'data_cadastro'     => 'required|date',
            'data_inicio'       => 'nullable|date',
            'data_fim'          => 'nullable|date',
            'data_conclusao'    => 'nullable|date',
            'sistematico'       => 'nullable|integer',
            'comentario'        => 'nullable|string',
            'checklist_payload' => 'nullable|string',
        ]);

        $data['cliente_id'] = session('cliente_id');

        // Automação de datas no Store
        if ($data['status'] === 'em_andamento' && empty($data['data_inicio'])) {
            $data['data_inicio'] = now();
        }

// REGRA: Se preencheu data de conclusão, força o status concluído
        if (!empty($data['data_conclusao'])) {
            $data['status'] = 'concluido';
        }
// REGRA INVERSA: Se marcou concluído mas não deu data, coloca agora
        elseif ($data['status'] === 'concluido') {
            $data['data_conclusao'] = now();
        }
        DB::transaction(function () use ($data, $request) {
            $demanda = Demanda::create($data);

            // Salva Checklist se houver payload
            if ($request->filled('checklist_payload')) {
                $this->syncChecklist($demanda, $request->checklist_payload);
            }
        });

        return redirect()->route('demandas.index', [
            'vinculo_tipo' => $data['vinculo_tipo'],
            'vinculo_id'   => $data['vinculo_id']
        ])->with('success', 'Demanda criada com sucesso!');
    }

    public function edit(Demanda $demanda)
    {
        return view('demandas.create', [
            'demanda'      => $demanda,
            'responsaveis' => Agente::orderBy('nome')->get(['id', 'nome']),
            'vinculoTipo'  => $demanda->vinculo_tipo,
            'vinculoId'    => $demanda->vinculo_id,
            'statusMap'    => ['cadastrado' => 'Cadastrado', 'em_andamento' => 'Em andamento', 'pausado' => 'Pausado', 'concluido' => 'Concluído']
        ]);
    }

    public function update(Request $request, Demanda $demanda)
    {
        $data = $request->validate([
            'objeto'            => 'required|string|max:255',
            'id_responsavel'    => 'nullable|exists:agentes,id',
            'status'            => 'required',
            'data_cadastro'     => 'required|date',
            'data_inicio'       => 'nullable|date',
            'data_fim'          => 'nullable|date',
            'data_conclusao'    => 'nullable|date',
            'sistematico'       => 'nullable|integer',
            'comentario'        => 'nullable|string',
            'vaceite'           => 'nullable|string',
            'checklist_payload' => 'nullable|string',
        ]);

        // Automação de datas no Update
        if ($request->status === 'em_andamento' && !$demanda->data_inicio) {
            $data['data_inicio'] = now();
        }

// REGRA: Se veio data de conclusão no request, garante status concluído
        if ($request->filled('data_conclusao')) {
            $data['status'] = 'concluido';
        }
// REGRA INVERSA: Se mudou status para concluído mas deixou data vazia
        elseif ($request->status === 'concluido' && !$demanda->data_conclusao) {
            $data['data_conclusao'] = now();
        }
        DB::transaction(function () use ($demanda, $data, $request) {
            $demanda->update($data);

            if ($request->has('checklist_payload')) {
                $this->syncChecklist($demanda, $request->checklist_payload);
            }
        });

        return redirect()->route('demandas.show', $demanda)->with('success', 'Demanda atualizada!');
    }

    /**
     * Sincroniza os itens do checklist (Privado para evitar repetição de código)
     */
    private function syncChecklist($demanda, $payload)
    {
        $itens = json_decode($payload, true);
        if (is_array($itens)) {
            // 1. Primeiro, pegamos ou criamos um Checklist pai para esta demanda
            // Se sua demanda só tem um checklist, usamos o firstOrCreate
            $checklist = $demanda->checklists()->firstOrCreate([
                'titulo' => 'Checklist da Demanda' // ou outro nome que preferir
            ]);

            // 2. Removemos os itens antigos DESTE checklist específico
            $checklist->itens()->delete();

            foreach ($itens as $index => $item) {
                if (!empty($item['titulo'])) {
                    // 3. Criamos o item vinculado ao Checklist (que agora tem um ID válido)
                    $checklist->itens()->create([
                        'titulo' => $item['titulo'],
                        'feito'  => filter_var($item['feito'], FILTER_VALIDATE_BOOLEAN),
                        'ordem'  => $index + 1
                    ]);
                }
            }
        }
    }
    public function show(Demanda $demanda)
    {
        $demanda->load(['responsavel', 'itens']);
        $arquivos = ArquivoProjeto::where('vinculo_id', $demanda->id)->where('tag', 'Demanda')->latest()->get();

        $total = $demanda->itens->count();
        $done  = $demanda->itens->where('feito', true)->count();
        $pct   = $total > 0 ? (int) floor(($done / $total) * 100) : 0;

        return view('demandas.show', compact('demanda', 'arquivos', 'total', 'done', 'pct'));
    }

    public function duplicar(Request $request, Demanda $demanda)
    {
        $qtd = min((int) $request->get('qtd', 1), 50);

        for ($i = 0; $i < $qtd; $i++) {
            $nova = $demanda->replicate();
            $nova->status = 'cadastrado';
            $nova->data_cadastro = now();
            $nova->data_inicio = null;
            $nova->data_conclusao = null;
            $nova->save();

            foreach ($demanda->itens as $item) {
                $nova->itens()->create([
                    'titulo' => $item->titulo,
                    'feito'  => false,
                    'ordem'  => $item->ordem
                ]);
            }
        }

        return back()->with('success', "{$qtd} cópias criadas com sucesso!");
    }

    public function uploadArquivo(Request $request)
    {
        $request->validate(['vinculo_id' => 'required|exists:demandas,id', 'arquivo' => 'required|file|max:10240']);
        if ($request->hasFile('arquivo')) {
            $path = $request->file('arquivo')->store('arquivos/demandas', 'public');
            ArquivoProjeto::create([
                'vinculo_id' => $request->vinculo_id,
                'tag'        => 'Demanda',
                'nome'       => $request->file('arquivo')->getClientOriginalName(),
                'caminho'    => $path,
                'titulo'     => $request->titulo ?? $request->file('arquivo')->getClientOriginalName(),
            ]);
            return back()->with('success', 'Documento anexado.');
        }
        return back()->with('error', 'Erro no arquivo.');
    }

    public function destroy(Demanda $demanda)
    {
        $demanda->delete();
        return back()->with('success', 'Demanda excluída!');
    }
}
