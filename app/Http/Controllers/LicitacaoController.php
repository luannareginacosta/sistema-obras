<?php

namespace App\Http\Controllers;

use App\Models\ArquivoProjeto;
use App\Models\Licitacao;
use App\Models\Agente;
use App\Models\Secretaria;
use App\Models\LicitaParticipante; // Certifique-se que o nome do Model está correto (LicitaParticipante)
use App\Models\LanceParticipante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class LicitacaoController extends Controller
{
    /* ======================= LANCES ======================= */

    public function lances(Request $request, Licitacao $licitacao)
    {
        $q = trim((string) $request->get('q', ''));

        $lances = LanceParticipante::where('licitacao_id', $licitacao->id)
            // Opcional: Descomente a linha abaixo para esconder lances sem participante no banco
            // ->has('vinculoParticipante')
            ->with(['vinculoParticipante.agente', 'obra'])
            ->when($q, function ($query) use ($q) {
                $query->whereHas('vinculoParticipante.agente', function($wa) use ($q){
                    $wa->where('nome', 'like', "%{$q}%")
                        ->orWhere('razao_social', 'like', "%{$q}%")
                        ->orWhere('cnpj', 'like', "%{$q}%");
                });
            })
            ->orderBy('obra_id')
            ->orderByRaw('classificacao IS NULL, classificacao ASC')
            ->get();

        return view('licitacoes.lances.index', compact('licitacao', 'lances', 'q'));
    }

    public function createLance(Licitacao $licitacao)
    {
        $participantes = LicitaParticipante::where('licitacao_id', $licitacao->id)
            ->with('agente')
            ->get();

        return view('licitacoes.lances.create', compact('licitacao', 'participantes'));
    }

    public function storeLance(Request $request, Licitacao $licitacao)
    {
        $valorRaw = str_replace(['R$', ' ', '.'], '', $request->valor_proposto);
        $valorConvertido = (float) str_replace(',', '.', $valorRaw);

        // Converte 'S' para 1 e qualquer outra coisa para 0
        $habilitada = ($request->habilitada === 'S' || $request->habilitada == '1') ? 1 : 0;

        try {
            DB::transaction(function () use ($request, $licitacao, $valorConvertido, $habilitada) {
                // 1. Cria o lance do participante
                LanceParticipante::create([
                    'licitacao_id'    => $licitacao->id,
                    'participante_id' => $request->participante_id,
                    'obra_id'         => $request->obra_id,
                    'valor_proposto'  => $valorConvertido,
                    'habilitada'      => $habilitada,
                ]);

                // 2. Reclassifica o ranking (define quem é o 1º lugar)
                $this->reclassificarLances($request->obra_id);

                // 3. ATUALIZAÇÃO DA OBRA: Busca o novo vencedor (Classificação 1 e Habilitado)
                $vencedor = LanceParticipante::where('obra_id', $request->obra_id)
                    ->where('classificacao', 1)
                    ->where('habilitada', 1)
                    ->first();

                if ($vencedor) {
                    \App\Models\Obra::where('id', $request->obra_id)->update([
                        'valor_contrato' => $vencedor->valor_proposto,
                        'situacao'       => 'Licitando' // Opcional: garante que o status reflita a fase atual
                    ]);
                }
            });

            return redirect()->route('licitacoes.lances', $licitacao->id)
                ->with('success', 'Lance registrado e valor da obra atualizado!');
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['erro' => $e->getMessage()]);
        }
    }

    public function editLance(Licitacao $licitacao, LanceParticipante $lance)
    {
        $participantes = LicitaParticipante::where('licitacao_id', $licitacao->id)->with('agente')->get();
        return view('licitacoes.lances.create', compact('licitacao', 'participantes', 'lance'));
    }

    public function updateLance(Request $request, Licitacao $licitacao, LanceParticipante $lance)
    {
        $valorRaw = str_replace(['R$', ' ', '.'], '', $request->valor_proposto);
        $valorConvertido = (float) str_replace(',', '.', $valorRaw);

        // Converte o valor do formulário para o padrão do banco (0 ou 1)
        $habilitada = ($request->habilitada === 'S' || $request->habilitada == '1') ? 1 : 0;

        try {
            DB::transaction(function () use ($request, $lance, $valorConvertido, $habilitada) {
                // 1. Atualiza os dados do lance
                $lance->update([
                    'participante_id' => $request->participante_id,
                    'obra_id'         => $request->obra_id,
                    'valor_proposto'  => $valorConvertido,
                    'habilitada'      => $habilitada,
                ]);

                // 2. Reclassifica o ranking da obra (importante se o valor ou habilitação mudou)
                $this->reclassificarLances($request->obra_id);

                // 3. ATUALIZAÇÃO DA OBRA: Busca o novo vencedor após a reclassificação
                $vencedor = LanceParticipante::where('obra_id', $request->obra_id)
                    ->where('classificacao', 1)
                    ->where('habilitada', 1)
                    ->first();

                if ($vencedor) {
                    \App\Models\Obra::where('id', $request->obra_id)->update([
                        'valor_contrato' => $vencedor->valor_proposto,
                        'situacao'       => 'Licitando'
                    ]);
                }
            });

            return redirect()->route('licitacoes.lances', $licitacao->id)
                ->with('success', 'Lance atualizado e valor da obra sincronizado!');

        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['erro' => $e->getMessage()]);
        }
    }
    /**
     * Remove um lance específico de um participante em uma obra
     */
    public function destroyLance($id)
    {
        try {
            // Busca o lance pelo ID
            $lance = \App\Models\LanceParticipante::findOrFail($id);
            $licitacaoId = $lance->licitacao_id;

            DB::transaction(function () use ($lance) {
                // Se você tiver uma lógica de auditoria/timeline, adicione aqui
                \App\Models\Timeline::create([
                    'vinculo_tipo' => \App\Models\Licitacao::class,
                    'vinculo_id'   => $lance->licitacao_id,
                    'usuario_id'   => auth()->id(),
                    'acao'         => 'excluido',
                    'descricao'    => "Lance removido da obra ID {$lance->obra_id} para o participante ID {$lance->participante_id}",
                ]);

                $lance->delete();
            });

            return redirect()
                ->route('licitacoes.lances', $licitacaoId)
                ->with('success', 'Lance removido com sucesso!');

        } catch (\Exception $e) {
            return back()->with('error', 'Erro ao remover o lance: ' . $e->getMessage());
        }
    }

    private function reclassificarLances($obraId)
    {
        // 1. Reclassifica apenas os habilitados (valor 1)
        $lances = LanceParticipante::where('obra_id', $obraId)
            ->where('habilitada', 1) // Alterado de 'S' para 1
            ->orderBy('valor_proposto', 'asc')
            ->get();

        foreach ($lances as $index => $l) {
            $l->update(['classificacao' => $index + 1]);
        }

        // 2. Remove classificação de quem está inabilitado (valor 0)
        LanceParticipante::where('obra_id', $obraId)
            ->where('habilitada', 0) // Alterado de 'N' para 0
            ->update(['classificacao' => null]);
    }
    /* ======================= INDEX ======================= */
    public function index(Request $req)
    {
        $q            = trim((string) $req->get('q'));
        $modalidade   = $req->get('f_modalidade');
        $situacao     = $req->get('f_situacao');
        $aberturaIni  = $req->get('f_abertura_ini');
        $aberturaFim  = $req->get('f_abertura_fim');
        $homologFim   = $req->get('f_homolog_fim');

        // 1. Montamos a query base com todos os filtros
        $baseQuery = Licitacao::query()
            ->when($modalidade, fn($qq, $m) => $qq->where('modalidade', $m))
            ->when($situacao, fn($qq, $s) => $qq->where('situacao', $s))
            ->when($aberturaIni, fn($qq, $d) => $qq->whereDate('data_abertura', '>=', $d))
            ->when($aberturaFim, fn($qq, $d) => $qq->whereDate('data_abertura', '<=', $d))
            ->when($homologFim, fn($qq, $d) => $qq->whereDate('data_homologacao', '<=', $d))
            ->when($q, function ($qq) use ($q) {
                $like = "%{$q}%";
                $qq->where(function ($w) use ($like) {
                    $w->where('numero_processo', 'like', $like)
                        ->orWhere('objeto', 'like', $like)
                        ->orWhere('modalidade', 'like', $like);
                });
            });

        // === AQUI ESTÁ A MUDANÇA ===
        // Ordenando pelas licitações com data de abertura mais recentes primeiro
        $licitacoes = (clone $baseQuery)
            ->latest('data_abertura')
            ->paginate(20)
            ->withQueryString();

        // 3. Geramos as estatísticas baseadas nos mesmos filtros aplicados acima
        $statsQuery = (clone $baseQuery);

        $stats = [
            'total'            => (clone $statsQuery)->count(),
            'em_andamento'     => (clone $statsQuery)->where('situacao', 'em_andamento')->count(),
            'homologadas'      => (clone $statsQuery)->where('situacao', 'homologada')->count(),
            'valor_estimado'   => (clone $statsQuery)->sum('valor_estimado'),
            'valor_homologado' => (clone $statsQuery)->sum('valor_homologado'),
        ];

        return view('licitacoes.index', compact('licitacoes', 'stats'));
    }    /* ======================= CREATE ======================= */
    public function create()
    {
        return view('licitacoes.create', [
            'licitacao'   => new Licitacao(),
            'empresas'    => Agente::empresas()->orderBy('nome')->get(),
            'secretarias' => Secretaria::orderBy('nome')->get(),
            'modalidades' => ['Concorrência','Tomada de Preços','Convite','Pregão','Pregão Eletrônico','Dispensa','Inexigibilidade','RDC','Chamada Pública']
        ]);
    }

    public function store(Request $request)
    {
        $this->normalizeMoneyFields($request);
        $validated = $request->validate($this->rules());

        try {
            DB::transaction(function () use ($validated, $request) {
                $licitacao = Licitacao::create($validated);

                // Sincroniza Links (NOVO)
                if ($request->has('links')) {
                    $this->syncLinks($licitacao, $request->links);
                }

                // Participantes (Existente)
                if ($request->has('participantes_ids')) {
                    foreach ($request->participantes_ids as $agenteId) {
                        LicitaParticipante::create([
                            'licitacao_id' => $licitacao->id,
                            'agente_id'    => $agenteId,
                            'created_at'   => now()
                        ]);
                    }
                }
            });

            return redirect()->route('licitacoes.index')->with('success', 'Licitação cadastrada com sucesso!');
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['erro' => 'Erro ao salvar: ' . $e->getMessage()]);
        }
    }

    /* ======================= EDIT ======================= */
    public function edit(Licitacao $licitacao)
    {
        $licitacao->load('participantes.agente');

        return view('licitacoes.create', [
            'licitacao'   => $licitacao,
            'empresas'    => Agente::empresas()->orderBy('nome')->get(),
            'secretarias' => Secretaria::orderBy('nome')->get(),
            'modalidades' => ['Concorrência','Tomada de Preços','Convite','Pregão','Pregão Eletrônico','Dispensa','Inexigibilidade','RDC','Chamada Pública']
        ]);
    }

    public function update(Request $request, Licitacao $licitacao)
    {
        $this->normalizeMoneyFields($request);

        // Valida os dados (certifique-se que 'situacao' está nas rules como string)
        $validated = $request->validate($this->rules(true, $licitacao->id));

        try {
            DB::transaction(function () use ($licitacao, $validated, $request) {

                // SEGURANÇA: Se a licitação já está homologada no banco e o formulário
                // tentou enviar "em_andamento", nós verificamos se foi erro de preenchimento.
                if ($licitacao->situacao === 'homologada' && $validated['situacao'] === 'em_andamento') {
                    // Se houver valor homologado, mantemos o status 'homologada'
                    if ($licitacao->valor_homologado > 0 || (float)$request->valor_homologado > 0) {
                        $validated['situacao'] = 'homologada';
                    }
                }

                $licitacao->update($validated);

                $this->syncLinks($licitacao, $request->input('links', []));

                $agentesIds = $request->input('participantes_ids', []);
                LicitaParticipante::where('licitacao_id', $licitacao->id)->delete();
                foreach ($agentesIds as $id) {
                    LicitaParticipante::create([
                        'licitacao_id' => $licitacao->id,
                        'agente_id'    => $id,
                        'created_at'   => now()
                    ]);
                }
            });

            // No Sucesso: Retorna para a página de onde ele veio (preservando filtros)
            return redirect()->to(url()->previous())->with('success', 'Licitação atualizada com sucesso!');

        } catch (\Exception $e) {
            // No Erro: Retorna para o formulário com os dados preenchidos e a mensagem
            return back()->withInput()->withErrors(['erro' => 'Erro ao atualizar: ' . $e->getMessage()]);
        }
    }
    public function uploadLicitacao(Request $request)
    {
        $request->validate([
            'vinculo_id' => 'required|exists:licitacoes,id',
            'arquivos'   => 'required|array',
            'arquivos.*' => 'file|max:51200', // Aumentado para 50MB (arquivos BIM/CAD costumam ser grandes)
        ]);

        if ($request->hasFile('arquivos')) {
            foreach ($request->file('arquivos') as $file) {

                $nomeOriginal = $file->getClientOriginalName();
                $extensao     = strtolower($file->getClientOriginalExtension());
                $mimeOriginal = $file->getMimeType();

                // DICIONÁRIO COMPLETO PARA CORREÇÃO DE MIME TYPES (Engenharia, BIM, GIS, Office)
                $mapaMimes = [
                    // Engenharia / CAD / BIM
                    'dwg' => 'image/vnd.dwg', 'dxf' => 'image/vnd.dxf', 'dgn' => 'application/vnd.dgn',
                    'ifc' => 'application/x-ifc', 'rvt' => 'application/octet-stream', 'skp' => 'application/vnd.sketchup.skp',
                    'pln' => 'application/octet-stream', 'eap' => 'application/octet-stream', 'pvsyst' => 'application/octet-stream',

                    // Documentos e Planilhas
                    'pdf' => 'application/pdf', 'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'csv' => 'text/csv', 'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'odt' => 'application/vnd.oasis.opendocument.text', 'rtf' => 'application/rtf', 'xml' => 'application/xml',

                    // Planejamento e Geoprocessamento
                    'mpp' => 'application/vnd.ms-project', 'xer' => 'application/octet-stream',
                    'shp' => 'application/octet-stream', 'kml' => 'application/vnd.google-earth.kml+xml', 'kmz' => 'application/vnd.google-earth.kmz',
                    'geojson' => 'application/geo+json', 'tif' => 'image/tiff', 'geotiff' => 'image/tiff',

                    // Compactados e Imagens
                    'zip' => 'application/zip', 'rar' => 'application/x-rar-compressed', '7z' => 'application/x-7z-compressed',
                    'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'svg' => 'image/svg+xml',
                ];

                // Se o PHP detectar como binário genérico, forçamos o tipo correto baseado na extensão
                if ($mimeOriginal === 'application/octet-stream' && isset($mapaMimes[$extensao])) {
                    $mimeOriginal = $mapaMimes[$extensao];
                }

                $path = $file->store('licitacoes/arquivos', 'public');

                \App\Models\ArquivoProjeto::create([
                    'vinculo_id' => $request->vinculo_id,
                    'tag'        => 'Licitacao',
                    'nome'       => $nomeOriginal, // Mantém a extensão no nome para o download funcionar
                    'caminho'    => $path,
                    'mime'       => $mimeOriginal,
                    'tamanho'    => $file->getSize(),
                    'vcapa'      => $request->vcapa ?? 'N',
                ]);
            }

            return back()->with('success', 'Arquivos da licitação anexados com sucesso!');
        }

        return back()->with('error', 'Nenhum arquivo detectado.');
    }
    /* ======================= SHOW ======================= */
    public function show(Licitacao $licitacao)
    {
        // 1. Carregamento Eager Loading para evitar o erro de N+1 e propriedades nulas
        $licitacao->load([
            'obras.arquivos',
            'participantes.agente',
            'contratos',
            'arquivos',
            'links', // <--- ADICIONE ESTA LINHA SE NÃO ESTIVER LÁ
            'lances.vinculoParticipante.agente' // Carregamos toda a árvore de relação do lance
        ]);

        // 2. Construção do Ranking de Participantes
        $ranking = \App\Models\LanceParticipante::where('licitacao_id', $licitacao->id)
            ->with('vinculoParticipante.agente')
            ->get()
            ->groupBy('participante_id')
            ->map(function ($lances) {
                $primeiroLance = $lances->first();

                // PROTEÇÃO: Verifica se o vínculo e o agente existem antes de acessar
                $vinculo = $primeiroLance->vinculoParticipante;
                if (!$vinculo || !$vinculo->agente) {
                    return null;
                }

                $agente = $vinculo->agente;

                return (object) [
                    'nome'          => $agente->nome ?? $agente->razao_social,
                    'sigla'         => strtoupper(substr($agente->nome ?? $agente->razao_social, 0, 2)),
                    'cnpj'          => $agente->cnpj,
                    'total_proposta'=> $lances->sum('valor_proposto'),
                    'vencedora'     => $lances->where('classificacao', 1)->where('habilitada', 1)->count() > 0,
                    // Garantimos que a classificação seja numérica, ignorando nulos (inabilitados)
                    'classificacao' => (int) ($lances->whereNotNull('classificacao')->min('classificacao') ?? 999),
                    'qtd_obras'     => $lances->where('classificacao', 1)->count(),
                ];
            })
            ->filter() // Filtra apenas onde o vínculo de agente existe (elimina os nulos)
            ->sortBy('classificacao') // Garante o 1º lugar no topo
            ->values()
            ->take(5);

        // 3. Estatísticas rápidas da Licitação
        $stats = [
            'valor_homologado' => $licitacao->valor_homologado ?? 0,
        ];

        // 4. Demandas vinculadas a este processo
        $demandas = \App\Models\Demanda::where('vinculo_tipo', 'licitacao')
            ->where('vinculo_id', $licitacao->id)
            ->with('responsavel')
            ->orderBy('data_inicio', 'desc')
            ->get();

        return view('licitacoes.show', compact('licitacao', 'stats', 'ranking', 'demandas'));
    }
    private function normalizeMoneyFields(Request $request): void
    {
        foreach (['valor_estimado', 'valor_homologado'] as $campo) {
            $val = $request->input($campo);

            if ($request->filled($campo)) {
                // Se já for numérico (float/int), apenas garante que seja float
                if (is_numeric($val)) {
                    $request->merge([$campo => (float) $val]);
                    continue;
                }

                // Remove símbolos de moeda e espaços
                $val = str_replace(['R$', ' '], '', $val);

                // Verifica se o formato é brasileiro (com vírgula para decimal)
                if (str_contains($val, ',')) {
                    $val = str_replace('.', '', $val); // Remove ponto de milhar
                    $val = str_replace(',', '.', $val); // Converte vírgula decimal em ponto
                }

                $request->merge([$campo => (float) $val]);
            } else {
                // Se o campo estiver vazio no formulário, não mergeamos null
                // para evitar que sobrescreva valores existentes por erro de envio do front
                $request->request->remove($campo);
            }
        }
    }

    private function rules($isUpdate = false, $id = null): array
    {
        return [
            'numero_processo'  => 'required|string|max:50',
            'modalidade'       => 'required|string',
            'tipo_licitacao'   => 'required|string',
            'forma_execucao'   => 'required|string',
            'objeto'           => 'required|string|max:1000',
            'data_abertura'    => 'nullable|date',
            'data_homologacao' => 'nullable|date',
            'valor_estimado'   => 'nullable|numeric',
            'valor_homologado' => 'nullable|numeric',
            'status'           => 'required|in:aberta,fechada',
            'situacao'         => 'required|string',
            'observacao'       => 'nullable|string',
            'secretaria_id'    => 'nullable|exists:secretarias,id',
            'participantes_ids'   => 'nullable|array',
            'participantes_ids.*' => 'exists:agentes,id',
            'links'            => 'nullable|array',
            'links.*.descricao'=> 'nullable|string|max:255',
            'links.*.url'      => 'nullable|url',
            'links.*.ordem'    => 'nullable|integer',
        ];
    }
    private function syncLinks($licitacao, $linksData)
    {
        // Remove os links antigos para evitar duplicidade ou lixo
        $licitacao->links()->delete();

        foreach ($linksData as $l) {
            if (!empty($l['url'])) {
                $licitacao->links()->create([
                    'descricao'    => $l['descricao'] ?? null,
                    'url'          => $l['url'],
                    'ordem'        => $l['ordem'] ?? 1,
                    'convenio_id'  => null, // Garante que este link pertence apenas à licitação
                ]);
            }
        }
    }
    public function destroy(Licitacao $licitacao)
    {
        // Verifica se o usuário logado tem nível de administrador no cliente ativo
        if (!auth()->user()->isAdmin()) {
            return back()->with('error', 'Ação não permitida: Somente administradores podem excluir Licitações.');
        }

        try {
            DB::transaction(function () use ($licitacao) {
                // Se houver arquivos vinculados à licitação, é bom limpar também
                // \App\Models\ArquivoProjeto::where('vinculo_id', $licitacao->id)->where('tag', 'Licitacao')->delete();

                $licitacao->delete();
            });

            return back()->with('success', 'Licitação excluída com sucesso.');

        } catch (\Exception $e) {
            return back()->with('error', 'Erro ao excluir licitação: Verifique se existem contratos vinculados.');
        }
    }

    public function relatorio(Request $request)
    {
        $query = Licitacao::query();

        // Aplicar os mesmos filtros do Index
        if ($request->filled('q')) {
            $query->where(function($q) use ($request) {
                $q->where('numero_processo', 'like', "%{$request->q}%")
                    ->orWhere('objeto', 'like', "%{$request->query('q')}%");
            });
        }

        if ($request->filled('f_modalidade')) {
            $query->where('modalidade', $request->f_modalidade);
        }

        if ($request->filled('f_situacao')) {
            $query->where('situacao', $request->f_situacao);
        }

        $licitacoes = $query->orderBy('data_abertura', 'desc')->get();

        // Dados da prefeitura para o cabeçalho
        $municipio = \App\Models\Municipio::first();

        // Mapeamento idêntico ao da View para manter consistência
        $situacoesMap = [
            'em_andamento' => ['label' => 'Em andamento', 'color' => 'warning'],
            'homologada'   => ['label' => 'Homologada',   'color' => 'success'],
            'fracassada'   => ['label' => 'Fracassada',   'color' => 'danger'],
            'deserta'      => ['label' => 'Deserta',      'color' => 'secondary'],
            'revogada'     => ['label' => 'Revogada',     'color' => 'danger'],
            'suspensa'     => ['label' => 'Suspensa',     'color' => 'info'],
        ];

        return view('licitacoes.relatorio', compact('licitacoes', 'municipio', 'situacoesMap'));
    }
}
