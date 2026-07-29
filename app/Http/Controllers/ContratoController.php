<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\Licitacao;
use App\Models\Obra;
use App\Models\Timeline;
use App\Models\LicitaParticipante;
use App\Models\LanceParticipante;
use App\Models\ArquivoProjeto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ContratoController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $status = $request->get('f_status');
        $licitacaoId = $request->get('f_licitacao');

        $base = Contrato::with(['licitacao', 'empresaParticipante.agente'])
            ->when($q, function ($qq) use ($q) {
                $qq->where(function ($w) use ($q) {
                    $w->where('numero', 'like', "%{$q}%")
                        ->orWhereHas('licitacao', fn($wl) => $wl->where('numero_processo', 'like', "%{$q}%"))
                        ->orWhereHas('empresaParticipante.agente', function($wa) use ($q){
                            // Removido 'razao_social' que estava causando o erro 1054
                            // Ajuste para 'razao' ou apenas 'nome' conforme seu banco
                            $wa->where('nome', 'like', "%{$q}%");
                        });
                });
            })
            ->when($status, fn($qq) => $qq->where('status', $status))
            ->when($licitacaoId, fn($qq) => $qq->where('licitacao_id', $licitacaoId));

        $today = now()->toDateString();

        // IMPORTANTE: Usamos valor_final que é o Valor Vigente atualizado
        $colunaValor = 'valor_final';

        $stats = [
            'total' => [
                'qtd'   => (clone $base)->count(),
                'valor' => (clone $base)->sum($colunaValor),
            ],
            'vigentes' => [
                'qtd' => (clone $base)->where('status', 'ativo')
                    ->where(function ($w) use ($today) {
                        $w->whereNull('data_fim')->orWhereDate('data_fim', '>=', $today);
                    })->count(),
                'valor' => (clone $base)->where('status', 'ativo')
                    ->where(function ($w) use ($today) {
                        $w->whereNull('data_fim')->orWhereDate('data_fim', '>=', $today);
                    })->sum($colunaValor),
            ],
            'vencidos' => [
                'qtd' => (clone $base)->where('status', 'ativo')
                    ->whereNotNull('data_fim')
                    ->whereDate('data_fim', '<', $today)
                    ->count(),
                'valor' => (clone $base)->where('status', 'ativo')
                    ->whereNotNull('data_fim')
                    ->whereDate('data_fim', '<', $today)
                    ->sum($colunaValor),
            ],
        ];

        $contratos = $base->orderByDesc('data_inicio')->paginate(15)->appends($request->query());
        return view('contratos.index', compact('contratos', 'stats'));
    }
    public function create(Request $request)
    {
        $contrato = new Contrato();
        $contrato->vcontinuado = 0;
        $licitacaoLocked = null;
        $lancesVencedores = collect();

        if ($request->filled('licitacao_id')) {
            $licitacaoLocked = Licitacao::findOrFail($request->licitacao_id);

            // Carregamos participantes E agentes para o select no Blade
            $lancesVencedores = LanceParticipante::where('licitacao_id', $licitacaoLocked->id)
                ->where('classificacao', 1)
                ->where('habilitada', 1)
                ->with(['vinculoParticipante.agente', 'obra'])
                ->get()
                ->filter(fn($l) => $l->vinculoParticipante && $l->vinculoParticipante->agente);

            if ($lancesVencedores->isEmpty()) {
                return redirect()->route('licitacoes.lances', $licitacaoLocked->id)
                    ->with('error', 'Sem vencedores habilitados para esta licitação.');
            }
        }

        return view('contratos.create', compact('contrato', 'licitacaoLocked', 'lancesVencedores'));
    }

    public function edit(Contrato $contrato)
    {
        $licitacaoLocked = Licitacao::find($contrato->licitacao_id);
        $lancesVencedores = collect();

        if ($licitacaoLocked) {
            $lancesVencedores = LanceParticipante::where('licitacao_id', $licitacaoLocked->id)
                ->where('classificacao', 1)
                ->where('habilitada', 1)
                ->with(['vinculoParticipante.agente', 'obra'])
                ->get()
                ->filter(fn($l) => $l->vinculoParticipante && $l->vinculoParticipante->agente);
        }

        return view('contratos.create', compact('contrato', 'licitacaoLocked', 'lancesVencedores'));
    }

    public function show(Contrato $contrato)
    {
        $contrato->load(['licitacao', 'empresaParticipante.agente']);

        // Buscamos apenas as obras que foram VINCULADAS a este contrato específico via contrato_id
        $obrasContempladas = LanceParticipante::where('contrato_id', $contrato->id)
            ->with('obra')
            ->get();

        $aditivos = \App\Models\ContratoAditivo::where('contrato_id', $contrato->id)->orderByDesc('data_assinatura')->get();
        $aditivosTotal = (float) $aditivos->sum('acrescimo_global');

        $medicoesQuery = \App\Models\Medicao::where('contrato_id', $contrato->id);
        $ultimasMedicoes = (clone $medicoesQuery)->orderByDesc('numero')->limit(5)->get();
        $medicoesCount = (clone $medicoesQuery)->count();
        $medicoesTotal = (float) (clone $medicoesQuery)->sum('valor_medicao');

        $arquivosContrato = ArquivoProjeto::where('tag', 'contrato')->where('vinculo_id', $contrato->id)->orderByDesc('id')->get();
        $timeline = Timeline::with('usuario')->where('vinculo_tipo', Contrato::class)->where('vinculo_id', $contrato->id)->orderByDesc('created_at')->get();
        $demandas = \App\Models\Demanda::where('vinculo_tipo', 'contrato')->where('vinculo_id', $contrato->id)->with('responsavel')->orderByDesc('created_at')->get();

        return view('contratos.show', compact('contrato', 'obrasContempladas', 'aditivos', 'aditivosTotal', 'medicoesCount', 'medicoesTotal', 'ultimasMedicoes', 'arquivosContrato', 'timeline', 'demandas'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'licitacao_id'  => 'required|exists:licitacoes,id',
            'empresa_id'    => 'required',
            'numero'        => 'required|string|max:100',
            'tipo_info'     => 'required|string',
            'tipo_execucao' => 'required|string',
            'valor_inicial' => 'required|numeric',
            'valor_total'   => 'required|numeric',
            'data_inicio'   => 'nullable|date',
            'data_fim'      => 'nullable|date|after_or_equal:data_inicio',
            'prazo_dias'    => 'nullable|integer',
            'status'        => 'required|in:ativo,suspenso,encerrado,distratado',
            'vcontinuado'   => 'nullable|boolean',
            'lances_ids'    => 'required|array|min:1',
        ]);

        $data['vcontinuado'] = $request->boolean('vcontinuado');

        try {
            $contrato = DB::transaction(function () use ($data, $request) {
                $primeiroLance = LanceParticipante::findOrFail($request->lances_ids[0]);
                $data['obra_id'] = $primeiroLance->obra_id;

                $contrato = Contrato::create($data);

                // Vincula os lances selecionados ao novo contrato
                LanceParticipante::whereIn('id', $request->lances_ids)->update(['contrato_id' => $contrato->id]);

                $this->sincronizarValoresContrato($contrato);

                return $contrato;
            });

            return redirect()->route('contratos.show', $contrato->id)->with('success', 'Contrato gerado!');
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['erro' => 'Erro: ' . $e->getMessage()]);
        }
    }

    public function update(Request $request, Contrato $contrato)
    {
        $data = $request->validate([
            'numero'        => 'required|string',
            'status'        => 'required',
            'tipo_info'     => 'required|string',
            'tipo_execucao' => 'required|string',
            'data_inicio'   => 'nullable|date',
            'data_fim'      => 'nullable|date',
            'vcontinuado'   => 'nullable|boolean',
            'valor_total'   => 'required|numeric',
            'lances_ids'    => 'required|array|min:1',
        ]);

        $data['vcontinuado'] = $request->boolean('vcontinuado');

        try {
            DB::transaction(function () use ($contrato, $data, $request) {
                // Remove vínculos antigos e aplica os novos
                LanceParticipante::where('contrato_id', $contrato->id)->update(['contrato_id' => null]);
                $contrato->update($data);
                LanceParticipante::whereIn('id', $request->lances_ids)->update(['contrato_id' => $contrato->id]);

                $this->sincronizarValoresContrato($contrato->fresh());
            });
            return redirect()->route('contratos.show', $contrato->id)->with('success', 'Contrato atualizado!');
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['erro' => 'Erro: ' . $e->getMessage()]);
        }
    }

    private function sincronizarValoresContrato(Contrato $contrato)
    {
        // 1. Atualiza valor final do contrato (Base + Aditivos)
        $somaAditivos = (float) \App\Models\ContratoAditivo::where('contrato_id', $contrato->id)
            ->where('status', 'VIGENTE')
            ->sum('acrescimo_global');

        $novoValorFinal = (float)$contrato->valor_total + $somaAditivos;
        $contrato->update(['valor_final' => $novoValorFinal]);

        // 2. Sincroniza Licitação (Valores e Situação)
        if ($contrato->licitacao_id) {
            $totalHomologado = Contrato::where('licitacao_id', $contrato->licitacao_id)
                ->sum(DB::raw('COALESCE(valor_final, valor_total)'));

            Licitacao::where('id', $contrato->licitacao_id)->update([
                'valor_homologado' => $totalHomologado,
                'situacao'         => 'homologada'
            ]);
        }

        // 3. ATUALIZAÇÃO DAS OBRAS (Lógica para atender múltiplas obras)
        // Buscamos todos os lances que foram vinculados a este contrato
        $lancesContrato = LanceParticipante::where('contrato_id', $contrato->id)->get();

        foreach ($lancesContrato as $lance) {
            if ($lance->obra_id) {
                // Atualizamos a obra específica com o valor do lance dela
                Obra::where('id', $lance->obra_id)->update([
                    'situacao' => 'Obra em Execução', // Nome conforme sua nova lista fixa
                    'valor_contrato' => $lance->valor_proposto, // Atribui o valor do lance vencedor à obra
                ]);
            }
        }
    }
    public function uploadArquivo(Request $request)
    {
        // 1. Validação para múltiplos arquivos
        $request->validate([
            'contrato_id' => 'required|exists:contratos,id',
            'arquivos'    => 'required|array',
            // Aumentado para 50MB (51200) para suportar Projetos Executivos e BIM vinculados ao contrato
            'arquivos.*'  => 'file|max:51200',
            'descricao'   => 'nullable|string|max:255'
        ]);

        try {
            if ($request->hasFile('arquivos')) {
                foreach ($request->file('arquivos') as $file) {

                    $nomeOriginal = $file->getClientOriginalName();
                    $extensao     = strtolower($file->getClientOriginalExtension());
                    $mimeOriginal = $file->getMimeType();

                    // DICIONÁRIO DE CORREÇÃO (Engenharia, BIM, GIS, Office, Cronogramas)
                    $mapaMimes = [
                        // Engenharia / CAD / BIM / 3D
                        'dwg' => 'image/vnd.dwg', 'dxf' => 'image/vnd.dxf', 'dgn' => 'application/vnd.dgn',
                        'ifc' => 'application/x-ifc', 'rvt' => 'application/octet-stream', 'skp' => 'application/vnd.sketchup.skp',
                        'pln' => 'application/octet-stream', 'stl' => 'application/vnd.ms-pki.stl',

                        // Planejamento e Cronogramas (Comum em Contratos)
                        'mpp' => 'application/vnd.ms-project', 'xer' => 'application/octet-stream',
                        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'xls' => 'application/vnd.ms-excel', 'csv' => 'text/csv',

                        // Documentos e Jurídico
                        'pdf' => 'application/pdf', 'doc' => 'application/msword',
                        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'odt' => 'application/vnd.oasis.opendocument.text', 'rtf' => 'application/rtf',

                        // Compactados
                        'zip' => 'application/zip', 'rar' => 'application/x-rar-compressed', '7z' => 'application/x-7z-compressed'
                    ];

                    // Se o servidor identificar como binário (Bin), forçamos o tipo correto pela extensão
                    if ($mimeOriginal === 'application/octet-stream' && isset($mapaMimes[$extensao])) {
                        $mimeOriginal = $mapaMimes[$extensao];
                    }

                    $caminho = $file->store('contratos', 'public');

                    \App\Models\ArquivoProjeto::create([
                        'vinculo_id' => $request->contrato_id,
                        'tag'        => 'Contrato',
                        'nome'       => $nomeOriginal,
                        'caminho'    => $caminho,
                        'descricao'  => $request->descricao,
                        'mime'       => $mimeOriginal,
                        'tamanho'    => $file->getSize(),
                        'vcapa'      => $request->vcapa ?? 'N'
                    ]);
                }

                return back()->with('success', 'Documentos do contrato enviados com sucesso!');
            }
        } catch (\Exception $e) {
            return back()->with('error', 'Erro ao salvar arquivos: ' . $e->getMessage());
        }

        return back()->with('error', 'Nenhum arquivo selecionado.');
    }
    public function deleteArquivo($id)
    {
        // Busca manual para garantir que o MultiTenant não bloqueie a exclusão se necessário
        $arquivo = \App\Models\ArquivoProjeto::findOrFail($id);

        if (!auth()->user()->isAdmin()) {
            return back()->with('error', 'Não autorizado.');
        }

        if (\Storage::disk('public')->exists($arquivo->caminho)) {
            \Storage::disk('public')->delete($arquivo->caminho);
        }

        $arquivo->delete();

        return back()->with('success', 'Arquivo removido com sucesso!');
    }
    public function destroy(Contrato $contrato)
    {
        if (!auth()->user()->isAdmin()) {
            return redirect()->route('contratos.index')
                ->with('error', 'Ação não permitida: Somente administradores podem excluir registros.');
        }

        try {
            DB::transaction(function () use ($contrato) {
                // 1. Limpa os arquivos vinculados
                $arquivos = ArquivoProjeto::where('vinculo_id', $contrato->id)
                    ->where('tag', 'Contrato') // Verifique se a tag é 'Contrato' ou 'contrato'
                    ->get();

                foreach ($arquivos as $arq) {
                    if ($arq->caminho && Storage::disk('public')->exists($arq->caminho)) {
                        Storage::disk('public')->delete($arq->caminho);
                    }
                    $arq->delete();
                }

                // 2. Busca as obras vinculadas a este contrato através dos lances
                $lances = LanceParticipante::where('contrato_id', $contrato->id)->get();

                foreach ($lances as $lance) {
                    if ($lance->obra_id) {
                        // Zera o valor do contrato na obra e volta a situação para 'Licitada' ou 'Aberta'
                        \App\Models\Obra::where('id', $lance->obra_id)->update([
                            'valor_contrato' => 0,
                            'situacao'       => 'Licitada' // Opcional: define um status apropriado para obra sem contrato
                        ]);
                    }
                }

                // 3. Desvincula os lances para que as obras fiquem "livres" novamente
                LanceParticipante::where('contrato_id', $contrato->id)
                    ->update(['contrato_id' => null]);

                // 4. Deleta o contrato
                $contrato->delete();
            });

            return redirect()->route('contratos.index')
                ->with('success', 'Contrato removido, lances desvinculados e valores das obras zerados.');

        } catch (\Exception $e) {
            return redirect()->route('contratos.index')
                ->with('error', 'Erro ao excluir: Verifique se existem medições ou pagamentos vinculados.');
        }
    }

}
