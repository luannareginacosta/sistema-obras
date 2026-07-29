<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Medicao;
use App\Models\Obra;
use App\Models\OrdemServico;
use App\Models\LanceParticipante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MedicaoController extends Controller
{
    /**
     * Listagem de Medições com KPIs
     */
    /**
     * Listagem de Medições com KPIs (Contrato + Aditivos)
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->q);

        // 1. Query base de medições
        $query = Medicao::query()
            ->with(['contrato.empresaParticipante.agente', 'obra', 'pagamentos'])
            ->withSum('pagamentos as total_pago', 'valor_pago');

        $contratoId = $request->get('contrato_id');
        if ($contratoId) $query->where('contrato_id', $contratoId);

        $obraId = $request->get('f_obra_id');
        if ($obraId) $query->where('obra_id', $obraId);

        if ($request->filled('f_status')) {
            $query->where('status_medicao', $request->f_status);
        }

        if ($q !== '') {
            $query->where(function ($qq) use ($q) {
                $qq->where('numero', 'like', "%{$q}%")
                    ->orWhere('competencia', 'like', "%{$q}%")
                    ->orWhereHas('obra', fn($wo) => $wo->where('objeto', 'like', "%{$q}%"));
            });
        }

        // 2. Cálculo do Total Medido (Soma simples das medições filtradas)
        $valorMedicoes = (float) (clone $query)->sum('valor_medicao');

        // 3. Cálculo do Valor Contratado considerando ADITIVOS
        if ($obraId) {
            // Busca contrato vinculado à obra e soma aditivos
            $lance = LanceParticipante::where('obra_id', $obraId)
                ->whereNotNull('contrato_id')
                ->with(['contrato.aditivos'])
                ->first();

            if ($lance && $lance->contrato) {
                $vInicial = (float) $lance->valor_proposto;
                // Soma os aditivos de acréscimo
                $vAditivos = (float) $lance->contrato->aditivos->sum('acrescimo_global');
                $valorContratado = $vInicial + $vAditivos;
            } else {
                // Fallback se não houver contrato
                $valorContratado = (float) Obra::whereKey($obraId)->value('valor_contrato');
            }

        } elseif ($contratoId) {
            // Busca o contrato e soma aditivos
            $contrato = Contrato::with('aditivos')->findOrFail($contratoId);
            $vInicial = (float) ($contrato->valor_total ?? $contrato->valor_inicial);
            $vAditivos = (float) $contrato->aditivos->sum('acrescimo_global');
            $valorContratado = $vInicial + $vAditivos;

        } else {
            // Cenário Geral: Pega todos os contratos que aparecem na lista filtrada
            $idsContratos = (clone $query)->pluck('contrato_id')->unique();

            $valorContratado = (float) Contrato::whereIn('id', $idsContratos)
                ->withSum('aditivos as total_aditivos', 'acrescimo_global')
                ->get()
                ->sum(function($c) {
                    $base = (float) ($c->valor_total ?? $c->valor_inicial);
                    return $base + (float) $c->total_aditivos;
                });
        }

        // 4. Ordenação e Paginação
        $medicoes = $query->orderByRaw('CAST(numero AS UNSIGNED) DESC, id DESC')
            ->paginate(15)->withQueryString();

        return view('medicoes.index', [
            'medicoes'   => $medicoes,
            'obras'      => Obra::select('id', 'objeto')->orderBy('objeto')->get(),
            'contratoId' => $contratoId,
            'obraId'     => $obraId,
            'q'          => $q,
            'stats'      => [
                'total_medido'   => $valorMedicoes,
                'total_contrato' => $valorContratado,
                'saldo_restante' => $valorContratado - $valorMedicoes,
                'percent_geral'  => $valorContratado > 0 ? ($valorMedicoes / $valorContratado) * 100 : 0
            ]
        ]);
    }
    /**
     * Tela de Criação - PREPARAÇÃO DOS DADOS PARA O JS
     */
    public function create(Request $request)
    {
        $contratoId = $request->get('contrato_id');
        $obraIdPre  = $request->get('f_obra_id');

        if (!$contratoId && $obraIdPre) {
            $lance = LanceParticipante::where('obra_id', $obraIdPre)->whereNotNull('contrato_id')->first();
            if ($lance) $contratoId = $lance->contrato_id;
        }

        if (!$contratoId) {
            return redirect()->route('contratos.index')->with('warning', 'Selecione um contrato.');
        }

        $contrato = Contrato::findOrFail($contratoId);

        // BUSCA AS OBRAS E JÁ TRAZ AS ORDENS DE SERVIÇO DE CADA UMA
        $lances = LanceParticipante::where('contrato_id', $contrato->id)
            ->with(['obra.ordensServico']) // Certifique-se que a relação no Model Obra chama 'ordensServico'
            ->get();

        $obrasDados = $lances->map(function ($lance) {
            return [
                'id' => $lance->obra_id,
                'objeto' => $lance->obra->objeto ?? 'Obra',
                // Aqui pegamos as OSs direto da relação da Obra
                'ordens_servico' => $lance->obra->ordensServico->map(function($os) {
                    return [
                        'id' => $os->id,
                        'descricao' => $os->descricao,
                        'saldo' => (float) $os->saldo_disponivel,
                        'valor_teto' => (float) ($os->valor_contratado > 0 ? $os->valor_contratado : $os->valor_estimado),
                        'medido' => (float) $os->medicoes()->sum('valor_medicao')
                    ];
                })
            ];
        });

        $ultimoNumero = Medicao::where('contrato_id', $contratoId)->max(DB::raw('CAST(numero AS UNSIGNED)'));

        return view('medicoes.create', [
            'medicao' => null,
            'contrato' => $contrato,
            'obrasDados' => $obrasDados,
            'proximoNumero' => $ultimoNumero ? $ultimoNumero + 1 : 1,
            'obraIdPre' => $obraIdPre
        ]);
    }
    /**
     * Salvar Medição
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'contrato_id'       => 'required|exists:contratos,id',
            'obra_id'           => 'required|exists:obras,id',
            'ordem_servico_id'  => 'required|exists:ordens_servico,id',
            'numero'            => 'required|string|max:50',
            'competencia'       => 'required|string|max:7',
            'data_inicio'       => 'required|date',
            'data_fim'          => 'required|date|after_or_equal:data_inicio',
            'valor_medicao'     => 'required|numeric|min:0.01',
            'status_medicao'    => 'required',
            'observacao'        => 'nullable|string',
            'vimpactoconvenio'  => 'required|in:S,N', // Mude para required e valide os valores
        ]);

        // Pega o valor exato que veio do Select (S ou N)
        $data['vimpactoconvenio'] = $request->input('vimpactoconvenio', 'S');

        $medicao = Medicao::create($data);

        return redirect()->route('medicoes.show', $medicao->id)->with('success', 'Medição salva.');
    }
    /**
     * Detalhes da Medição
     */
    public function show($id)
    {
        $medicao = Medicao::with(['obra', 'contrato.empresaParticipante.agente', 'pagamentos', 'arquivos'])->findOrFail($id);
        $totalPagoNestaMedicao = $medicao->pagamentos->sum('valor_pago');
        $arquivosMedicao = $medicao->arquivos;

        $demandas = \App\Models\Demanda::where('vinculo_tipo', 'medicao')
            ->where('vinculo_id', $medicao->id)
            ->with('responsavel')
            ->orderByDesc('created_at')
            ->get();

        return view('medicoes.show', compact('medicao', 'totalPagoNestaMedicao', 'demandas', 'arquivosMedicao'));
    }

    /**
     * Editar Medição
     */
    /**
     * Editar Medição - Carregamento dinâmico similar ao Create
     */
    public function edit(Medicao $medicao)
    {
        // Carrega as relações necessárias
        $medicao->load(['contrato', 'obra']);
        $contrato = $medicao->contrato;

        // BUSCA AS OBRAS VINCULADAS AO CONTRATO (Mesma lógica do Create)
        $lances = LanceParticipante::where('contrato_id', $contrato->id)
            ->with(['obra.ordensServico'])
            ->get();

        $obrasDados = $lances->map(function ($lance) {
            return [
                'id' => $lance->obra_id,
                'objeto' => $lance->obra->objeto ?? 'Obra',
                'ordens_servico' => $lance->obra->ordensServico->map(function($os) {
                    return [
                        'id' => $os->id,
                        'descricao' => $os->descricao,
                        'saldo' => (float) $os->saldo_disponivel,
                        // Teto: Prioriza valor contratado, senão usa o estimado
                        'valor_teto' => (float) ($os->valor_contratado > 0 ? $os->valor_contratado : $os->valor_estimado),
                        'medido' => (float) $os->medicoes()->sum('valor_medicao')
                    ];
                })
            ];
        });

        return view('medicoes.create', [
            'medicao'       => $medicao,
            'contrato'      => $contrato,
            'obrasDados'    => $obrasDados,
            'proximoNumero' => $medicao->numero, // Na edição, mantemos o número atual
            'obraIdPre'     => $medicao->obra_id // Passa o ID da obra atual para pré-selecionar no JS
        ]);
    }
    /**
     * Atualizar
     */
    public function update(Request $request, Medicao $medicao)
    {
        $data = $request->validate([
            'obra_id'           => 'required|exists:obras,id',
            'ordem_servico_id'  => 'required|exists:ordens_servico,id',
            'numero'            => 'required|string|max:50',
            'competencia'       => 'required',
            'data_inicio'       => 'required|date',
            'data_fim'          => 'required|date',
            'valor_medicao'     => 'required|numeric',
            'status_medicao'    => 'required',
            'observacao'        => 'nullable',
            'vimpactoconvenio'  => 'required|in:S,N', // Validação rigorosa
        ]);

        // Usa input() em vez de has() para pegar o valor selecionado
        $data['vimpactoconvenio'] = $request->input('vimpactoconvenio');

        $medicao->update($data);

        return redirect()->route('medicoes.show', $medicao->id)->with('success', 'Medição atualizada.');
    }
    /**
     * Upload de anexos
     */
    public function upload(Request $request, $id)
    {
        $request->validate(['arquivos.*' => 'required|file|max:20480']);
        $medicao = Medicao::findOrFail($id);

        if ($request->hasFile('arquivos')) {
            foreach ($request->file('arquivos') as $index => $file) {
                $path = $file->store('medicoes/arquivos', 'public');
                \App\Models\ArquivoProjeto::create([
                    'vinculo_id' => $medicao->id,
                    'tag'        => 'Medicao',
                    'nome'       => $file->getClientOriginalName(),
                    'titulo'     => ($index === 0 && $request->descricao) ? $request->descricao : $file->getClientOriginalName(),
                    'descricao'  => $request->descricao,
                    'caminho'    => $path,
                    'mime'       => $file->getMimeType(),
                    'tamanho'    => $file->getSize(),
                    'vcapa'      => ($request->vcapa === 'S' && $index === 0) ? 'S' : 'N',
                ]);
            }
            return back()->with('success', 'Arquivos anexados.');
        }
        return back()->with('error', 'Erro no upload.');
    }

    /**
     * Remover anexo
     */
    public function removerArquivo($id)
    {
        $arquivo = \App\Models\ArquivoProjeto::findOrFail($id);
        $arquivo->delete();
        return back()->with('success', 'Arquivo removido.');
    }

    /**
     * Deletar Medição
     */
    public function destroy(Medicao $medicao)
    {
        $contratoId = $medicao->contrato_id;
        $medicao->delete();
        return redirect()->route('contratos.show', $contratoId)->with('success', 'Medição excluída.');
    }
}
