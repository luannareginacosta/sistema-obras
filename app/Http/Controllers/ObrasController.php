<?php

namespace App\Http\Controllers;

use App\Models\{
    FonteRecurso, Licitacao, Convenio, Obra, Secretaria,
    TipoObra, Endereco, ArquivoProjeto, Concedente, Municipio
};

use Illuminate\Foundation\Auth\Access\AuthorizesRequests; // <--- Importe isso
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Http, Storage};

class ObrasController extends Controller
{
    use AuthorizesRequests;

    /**
     * INDEX - Listagem com Dashboard de Obras
     */
    public function index(Request $request)
    {
        $q                = trim((string)$request->q);
        $situacaoFilter   = $request->situacao;
        $tipoObraFilter   = $request->tipo_obra_id;
        $fonteFilter      = $request->fonte_recurso_id;
        $secretariaFilter = $request->secretaria_id;
        $projetoFilter    = $request->VProjeto;
        $documentoFilter  = $request->filtro_documento;

        // Novo mapeamento baseado na sua lista fixa
        $situacoesMap = [
            'Projeto'               => ['label' => 'Projeto',             'dot' => '#FFC107'],
            'Aguardando Licitação'  => ['label' => 'Aguardando Licitação', 'dot' => '#FF8800'],
            'Projeto Licitação'     => ['label' => 'Projeto Licitação',    'dot' => '#6C757D'],
            'Obra em Execução'      => ['label' => 'Obra em Execução',     'dot' => '#00C57B'],
            'Concluída'             => ['label' => 'Concluída',            'dot' => '#2E6AF7'],
            'Paralisada'            => ['label' => 'Paralisada',           'dot' => '#DC3545'],
        ];

        $obrasQuery = Obra::with(['tipoObra', 'fonteRecurso', 'secretaria', 'enderecoPrincipal', 'contratos'])
            ->withSum('medicoes as valor_executado', 'valor_medicao');

        // Filtros
        if ($q !== '') {
            $obrasQuery->where(function ($query) use ($q) {
                $query->where('objeto', 'like', "%{$q}%")
                    ->orWhereHas('secretaria', fn($qq) => $qq->where('nome', 'like', "%{$q}%"));
            });
        }

        if ($situacaoFilter)   $obrasQuery->where('situacao', $situacaoFilter);
        if ($tipoObraFilter)   $obrasQuery->where('tipo_obra_id', $tipoObraFilter);
        if ($secretariaFilter) $obrasQuery->where('secretaria_id', $secretariaFilter);
        if ($fonteFilter)      $obrasQuery->where('fonte_recurso_id', $fonteFilter);
        if ($projetoFilter)    $obrasQuery->where('VProjeto', $projetoFilter);

        if ($documentoFilter === 'com_convenio') {
            $obrasQuery->whereNotNull('convenio_id');
        } elseif ($documentoFilter === 'com_licitacao') {
            $obrasQuery->whereNotNull('licitacao_id');
        } elseif ($documentoFilter === 'completo') {
            $obrasQuery->whereNotNull('convenio_id')->whereNotNull('licitacao_id');
        }

        $kpiQuery = clone $obrasQuery;

        // Ajuste nos nomes dos KPIs para somar corretamente com as novas situações
        $stats = [
            'total' => [
                'qtd'   => (clone $kpiQuery)->count(),
                'valor' => (float) (clone $kpiQuery)->sum('valor_contrato')
            ],
            'elab' => [
                'qtd'   => (clone $kpiQuery)->whereIn('situacao', ['Projeto', 'Aguardando Licitação', 'Projeto Licitação'])->count(),
                'valor' => (float) (clone $kpiQuery)->whereIn('situacao', ['Projeto', 'Aguardando Licitação', 'Projeto Licitação'])->sum('valor_contrato')
            ],
            'exec' => [
                'qtd'   => (clone $kpiQuery)->where('situacao', 'Obra em Execução')->count(),
                'valor' => (float) (clone $kpiQuery)->where('situacao', 'Obra em Execução')->sum('valor_contrato')
            ],
            'conc' => [
                'qtd'   => (clone $kpiQuery)->where('situacao', 'Concluída')->count(),
                'valor' => (float) (clone $kpiQuery)->where('situacao', 'Concluída')->sum('valor_contrato')
            ],
        ];

        $obras = $obrasQuery->orderByDesc('data_inicio')->paginate(15)->withQueryString();
        return view('obras.index', [
            'obras'         => $obras,
            'stats'         => $stats,
            'situacoesMap'  => $situacoesMap,
            'tipos'         => TipoObra::all(),
            'secretarias'   => Secretaria::all(),
            'q'             => $q
        ]);
    }

    public function create(Request $request)
    {
        $obra = new Obra();
        if ($request->has('duplicate_id')) {
            $original = Obra::with('enderecos')->find($request->duplicate_id);
            if ($original) {
                $obra = $original->replicate();
                $obra->setRelations($original->getRelations());
            }
        }
        return view('obras.create', array_merge($this->dadosForm(), compact('obra')));
    }
    /* ======================================================
           DETALHES DA OBRA (SHOW)
        ====================================================== */
    public function show(Obra $obra)
    {
        $obra->load(['licitacao', 'tipoObra', 'fonteRecurso', 'secretaria', 'enderecos', 'convenio','ordensServico.medicoes'],);

        // --- BUSCA DO CONTRATO VINCULADO ---
        // Buscamos o lance dessa obra que possui um contrato_id
        $lanceVencedor = \App\Models\LanceParticipante::where('obra_id', $obra->id)
            ->whereNotNull('contrato_id')
            ->with(['contrato.empresaParticipante.agente'])
            ->first();

        $contratoObra = $lanceVencedor ? $lanceVencedor->contrato : null;

        // --- CÁLCULOS DE MEDIÇÃO ---
        $medicoes = \App\Models\Medicao::where('obra_id', $obra->id)->get();
        $valorTotalMedido = (float) $medicoes->sum('valor_medicao');

        // Buscamos todos os pagamentos vinculados a essas medições
        $valorTotalPago = (float) \App\Models\MedicaoPagamento::whereIn('medicao_id', $medicoes->pluck('id'))
            ->sum('valor_pago');

        // Valor da Obra neste Contrato (Usamos o valor do lance ou o valor_contrato da obra)
        $valorContratoParaEstaObra = (float) ($lanceVencedor->valor_proposto ?? $obra->valor_contrato ?? 0);

        // Percentual Executado (Baseado no valor que esta obra custa no contrato)
        $percentualExecutado = $valorContratoParaEstaObra > 0
            ? ($valorTotalMedido / $valorContratoParaEstaObra) * 100
            : 0;

        // --- OUTRAS LISTAGENS ---
        $propostasObra = \App\Models\LanceParticipante::where('obra_id', $obra->id)
            ->with(['vinculoParticipante.agente'])
            ->orderBy('valor_proposto', 'asc')
            ->get();

        $arquivosProjetos = \App\Models\ArquivoProjeto::where('vinculo_id', $obra->id)
            ->where('tag', 'Obra')
            ->orderByDesc('id')
            ->get();

        $demandas = \App\Models\Demanda::where('vinculo_id', $obra->id)
            ->where('vinculo_tipo', 'obra')
            ->with('responsavel')
            ->get();

        // --- CÁLCULOS ESPECÍFICOS DE CONVÊNIO ---
        $totalMedidoConvenio = (float) \App\Models\Medicao::where('obra_id', $obra->id)
            ->where('vimpactoconvenio', 'S')
            ->where('status_medicao', 'aprovada')
            ->sum('valor_medicao');

        $valorBaseConvenio = $obra->convenio
            ? (float)($obra->convenio->valor_repasse + $obra->convenio->contrapartida)
            : 0;

        $percentualConvenio = $valorBaseConvenio > 0
            ? ($totalMedidoConvenio / $valorBaseConvenio) * 100
            : 0;

        return view('obras.show', compact(
            'obra', 'contratoObra', 'propostasObra', 'arquivosProjetos',
            'demandas', 'valorTotalMedido', 'valorTotalPago',
            'percentualExecutado', 'totalMedidoConvenio',
            'valorBaseConvenio', 'percentualConvenio'
        ));
    }

    private function validatedFromBlade(Request $request): array
    {
        $data = $request->validate([
            'objeto'           => 'required|string',
            'VProjeto'         => 'nullable|string',
            'secretaria_id'    => 'required',
            'tipo_obra_id'     => 'nullable',
            'fonte_recurso_id' => 'required',
            'convenio_id'      => 'nullable',
            'licitacao_id'     => 'nullable',
            'descricaorecurso' => 'nullable|string',
            'situacao'         => 'required',
            'valor_estimado'   => 'nullable',
            'valor_contrato'   => 'nullable',
            'data_inicio'      => 'nullable|date',
            'data_fim'         => 'nullable|date',
            'observacao'       => 'nullable|string',
            // Validação das OSs
            'ordens_servico'   => 'nullable|array',
            'ordens_servico.*.descricao'      => 'required|string',
            'ordens_servico.*.valor_estimado' => 'required',
        ]);

        $data['valor_estimado'] = $this->parseCurrency($data['valor_estimado']);
        $data['valor_contrato'] = $this->parseCurrency($data['valor_contrato']);

        // Tratamento dos valores dentro de cada OS
        $ordensServico = [];
        if ($request->has('ordens_servico')) {
            foreach ($request->ordens_servico as $os) {
                $ordensServico[] = [
                    'descricao'      => $os['descricao'],
                    'valor_estimado' => $this->parseCurrency($os['valor_estimado']),
                ];
            }
        }

        return [
            'obra'            => $data,
            'enderecos'       => $request->enderecos ?? [],
            'principal_index' => $request->endereco_principal ?? 0,
            'ordens_servico'  => $ordensServico // Novo item no retorno
        ];
    }

    private function syncOrdensServico(Obra $obra, array $ordens)
    {
        // 1. Tenta encontrar o contrato vinculado a esta obra
        $contratoVinculado = \App\Models\LanceParticipante::where('obra_id', $obra->id)
            ->whereNotNull('contrato_id')
            ->with('contrato') // Carrega o relacionamento do contrato para pegar o valor
            ->first();

        // 2. Se houver um contrato, valida a soma dos valores
        if ($contratoVinculado && $contratoVinculado->contrato) {
            $valorMaximoPermitido = $contratoVinculado->contrato->valor_final;

            // Soma o campo 'valor_estimado' de todas as novas OSs enviadas no array
            $somaNovasOrdens = array_sum(array_column($ordens, 'valor_estimado'));

            if (round((float) $somaNovasOrdens * 100) > round((float) $valorMaximoPermitido * 100)) {
                // Lança uma exceção para travar o salvamento e avisar o usuário
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'ordens_servico' => "O valor total das Ordens de Serviço (R$ " . number_format($somaNovasOrdens, 2, ',', '.') .
                    ") excede o valor final do contrato (R$ " . number_format($valorMaximoPermitido, 2, ',', '.') . ").",
                ]);
            }
        }

        // 3. Se passou na validação (ou se não tiver contrato vinculado), segue o fluxo original:

        // Limpa as OSs antigas para evitar duplicidade
        $obra->ordensServico()->delete();

        // Cria as novas
        foreach ($ordens as $os) {
            $obra->ordensServico()->create([
                'descricao'      => $os['descricao'],
                'valor_estimado' => $os['valor_estimado'],
                'contrato_id'    => $contratoVinculado ? $contratoVinculado->contrato_id : null,
            ]);
        }
    }
    /* ======================================================
       UPLOAD AJAX E OUTROS AUXILIARES
    ====================================================== */
    public function uploadAjax(Request $request)
    {
        $request->validate([
            'obra_id' => 'required|exists:obras,id',
            'arquivo' => 'required|file|max:10240',
            'descricao' => 'nullable|string|max:255'
        ]);

        if ($request->hasFile('arquivo')) {
            $file = $request->file('arquivo');
            $caminho = $file->store('projetos', 'public');

            $arquivo = ArquivoProjeto::create([
                'vinculo_id' => $request->obra_id,
                'tag'        => 'Obra',
                'nome'       => $file->getClientOriginalName(),
                'caminho'    => $caminho,
                'descricao'  => $request->descricao,
            ]);

            return response()->json([
                'success' => true,
                'nome'    => $arquivo->nome,
                'url'     => Storage::url($caminho),
                'id'      => $arquivo->id
            ]);
        }
        return response()->json(['success' => false, 'message' => 'Arquivo não enviado.'], 400);
    }

    public function importarPorUrl(Request $request)
    {
        $urlAlvo = $request->input('url');
        if (!$urlAlvo) return response()->json(['success' => false, 'message' => 'URL inválida'], 400);

        $apiKey = 'YCLPY2CSF8CVJLOX43CFQIS8J5T891YDGX30M4D5PJ1TFQCSP3D4QIB7OJXY7T2SXLYCMRPQHVWWWKN6';

        try {
            $response = Http::get("https://app.scrapingbee.com/api/v1", [
                'api_key' => $apiKey,
                'url' => $urlAlvo,
                'render_js' => 'false',
                'extract_rules' => json_encode([
                    'tabelas' => [
                        'selector' => 'table tr',
                        'type' => 'list',
                        'output' => ['c1' => 'td:nth-child(1)', 'c2' => 'td:nth-child(2)', 'c4' => 'td:nth-child(4)']
                    ],
                    'textos' => [
                        'selector' => 'p, span, li, div.detalhe',
                        'type' => 'list',
                        'output' => ['conteudo' => 'text']
                    ]
                ])
            ]);
            return response()->json(['success' => true, 'dados' => $response->json()]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }
    public function edit(Obra $obra)
    {
        $obra->load('enderecos');
        return view('obras.create', array_merge($this->dadosForm(), compact('obra')));
    }

    public function store(Request $request)
    {
        $payload = $this->validatedFromBlade($request);

        DB::transaction(function () use ($payload, $request) {
            $obra = Obra::create($payload['obra']);
            $this->syncEnderecosFromBlade($obra, $payload['enderecos'], $payload['principal_index']);
            $this->syncOrdensServico($obra, $payload['ordens_servico']); // <-- Adicionado
            $this->salvarArquivos($obra, $request);
            // O recálculo de convênio/licitação acontece via Observer/Booted no Model
        });

        return redirect()->route('obras.index')->with('success', 'Obra cadastrada com sucesso!');
    }

    public function update(Request $request, Obra $obra)
    {
        $payload = $this->validatedFromBlade($request);

        DB::transaction(function () use ($payload, $obra, $request) {
            $obra->update($payload['obra']);
            $this->syncEnderecosFromBlade($obra, $payload['enderecos'], $payload['principal_index']);
            $this->syncOrdensServico($obra, $payload['ordens_servico']); // <-- Adicionado
            $this->salvarArquivos($obra, $request);

            // REMOVIDO: A atualização manual que causava a multiplicação.
            // O Model Obra agora cuida disso sozinho no método atualizarVinculosFinanceiros()

        });
        return redirect()->route('obras.index')->with('success', 'Obra atualizada com sucesso!');
    }

    /**
     * TRATAMENTO DE MOEDA - Blindado contra multiplicação indevida
     */
    private function parseCurrency($value)
    {
        if (!$value) return 0.00;
        if (is_numeric($value)) return (float) $value;

        // Remove R$, espaços e pontos de milhar, troca vírgula por ponto
        $clean = str_replace(['R$', ' ', '.'], '', $value);
        $clean = str_replace(',', '.', $clean);

        return (float) $clean;
    }


    // ... (Demais métodos como show, uploadTradicional, importarPorUrl permanecem iguais)

    private function dadosForm()
    {
        return [
            'tipos'        => TipoObra::orderBy('nome')->get(),
            'fontes'       => FonteRecurso::orderBy('descricao')->get(),
            'secretarias'  => Secretaria::orderBy('nome')->get(),
            'convenioFull' => Convenio::orderBy('numero')->get(),

            // Alteração aqui: seleciona o ID e concatena Numero + Objeto
            'licitacoes'   => \App\Models\Licitacao::select(
                'id',
                \Illuminate\Support\Facades\DB::raw("CONCAT(numero_processo, ' - ', objeto) as identificador")
            )
                ->orderBy('numero_processo')
                ->pluck('identificador', 'id'),

            'concedentes'  => Concedente::orderBy('sigla')->get(),
        ];
    }

    private function syncEnderecosFromBlade(Obra $obra, array $enderecos, int $principalIndex)
    {
        $obra->enderecos()->delete();

        foreach ($enderecos as $i => $e) {
            // AJUSTE: Verifica se tem logradouro OU se tem latitude (indicando ponto no mapa)
            $temLogradouro = !empty($e['logradouro']);
            $temCoordenada = !empty($e['latitude']) && !empty($e['longitude']);

            if ($temLogradouro || $temCoordenada) {
                $obra->enderecos()->create([
                    'logradouro' => $e['logradouro'] ?? null,
                    'numero'     => $e['numero'] ?? null,
                    'bairro'     => $e['bairro'] ?? null,
                    'cidade'     => $e['cidade'] ?? null,
                    'uf'         => $e['uf'] ?? null,
                    'cep'        => $e['cep'] ?? null,
                    'latitude'   => $e['latitude'] ?? null,
                    'longitude'  => $e['longitude'] ?? null,
                    'principal'  => ($i == $principalIndex) ? 1 : 0,
                ]);
            }
        }
    }
    private function salvarArquivos($obra, $request)
    {
        if (!$request->has('anexos')) return;

        foreach ($request->anexos as $a) {
            if (!isset($a['arquivo'])) continue;

            $file = $a['arquivo'];
            $nomeOriginal = $file->getClientOriginalName();
            $extensao = strtolower($file->getClientOriginalExtension());
            $mimeOriginal = $file->getMimeType();

            // DICIONÁRIO COMPLETO DE EXTENSÕES VS MIMES
            $mapaMimes = [
                // Engenharia / CAD / BIM
                'dwg'      => 'image/vnd.dwg',
                'dxf'      => 'image/vnd.dxf',
                'dgn'      => 'application/vnd.dgn',
                'ifc'      => 'application/x-ifc',
                'rvt'      => 'application/octet-stream', // Revit não possui mime oficial único
                'skp'      => 'application/vnd.sketchup.skp',
                'pln'      => 'application/octet-stream', // ArchiCAD
                'eap'      => 'application/octet-stream', // Enterprise Architect
                'pvsyst'   => 'application/octet-stream', // PVSyst Project

                // Documentos e Planilhas
                'pdf'      => 'application/pdf',
                'xls'      => 'application/vnd.ms-excel',
                'xlsx'     => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'csv'      => 'text/csv',
                'doc'      => 'application/msword',
                'docx'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'odt'      => 'application/vnd.oasis.opendocument.text',
                'rtf'      => 'application/rtf',
                'xml'      => 'application/xml',

                // Planejamento (Project / Primavera)
                'mpp'      => 'application/vnd.ms-project',
                'xer'      => 'application/octet-stream', // Primavera XER

                // Geoprocessamento (GIS)
                'shp'      => 'application/octet-stream', // Shapefile (precisa dos arquivos irmãos .dbf, .shx)
                'kml'      => 'application/vnd.google-earth.kml+xml',
                'kmz'      => 'application/vnd.google-earth.kmz',
                'geojson'  => 'application/geo+json',
                'tif'      => 'image/tiff',
                'geotiff'  => 'image/tiff',

                // 3D / Prototipagem
                'stl'      => 'application/vnd.ms-pki.stl',
                'obj'      => 'text/plain',
                'fbx'      => 'application/octet-stream',

                // Dados e Backup
                'json'     => 'application/json',
                'sql'      => 'text/x-sql',
                'bak'      => 'application/octet-stream',

                // Compactados
                'zip'      => 'application/zip',
                'rar'      => 'application/x-rar-compressed',
                '7z'       => 'application/x-7z-compressed',
                'iso'      => 'application/x-iso9660-image',

                // Imagens
                'jpg'      => 'image/jpeg',
                'jpeg'     => 'image/jpeg',
                'png'      => 'image/png',
                'gif'      => 'image/gif',
                'bmp'      => 'image/bmp',
                'webp'     => 'image/webp',
                'svg'      => 'image/svg+xml',
            ];

            // CORREÇÃO: Se for binário genérico, força pelo mapa baseado na extensão
            if ($mimeOriginal === 'application/octet-stream' && isset($mapaMimes[$extensao])) {
                $mimeOriginal = $mapaMimes[$extensao];
            }

            $path = $file->store('projetos', 'public');

            \App\Models\ArquivoProjeto::create([
                'vinculo_id' => $obra->id,
                'nome'       => $nomeOriginal,
                'descricao'  => $a['descricao'] ?? null,
                'tag'        => 'Obra',
                'mime'       => $mimeOriginal,
                'caminho'    => $path,
                'tamanho'    => $file->getSize()
            ]);
        }
    }
    /**
     * REMOVE O REGISTRO DE OBRA
     */
    public function destroy(Obra $obra)
    {
        // Verificação de permissão (Mantida conforme seu código)
        if (!auth()->user()->isAdmin()) {
            return redirect()->route('obras.index')
                ->with('error', 'Ação não permitida: Somente administradores podem excluir registros.');
        }

        try {
            DB::transaction(function () use ($obra) {
                // Como configuramos o 'deleting' no Model Obra,
                // ao chamar delete() abaixo, todos os vínculos serão apagados automaticamente.
                $obra->delete();
            });

            return redirect()->route('obras.index')
                ->with('success', 'Obra e todos os seus registros vinculados foram excluídos permanentemente.');

        } catch (\Exception $e) {
            return redirect()->route('obras.index')
                ->with('error', 'Erro ao excluir obra: ' . $e->getMessage());
        }
    }

    /* ======================================================
   UPLOAD TRADICIONAL (VIA FORM POST)
====================================================== */
    /* ======================================================
     UPLOAD TRADICIONAL (SUPORTE A MÚLTIPLOS ARQUIVOS)
  ====================================================== */
    public function uploadTradicional(Request $request)
    {
        $request->validate([
            'obra_id' => 'required|exists:obras,id',
            'arquivos' => 'required|array',
        ]);

        if ($request->hasFile('arquivos')) {
            foreach ($request->file('arquivos') as $file) {
                $path = $file->store('projetos', 'public');

                \App\Models\ArquivoProjeto::create([
                    'vinculo_id' => $request->obra_id,
                    'tag'        => 'Obra', // FORÇANDO A TAG PARA BATER COM O FILTRO DO SHOW
                    'nome'       => $file->getClientOriginalName(),
                    'caminho'    => $path,
                    'mime'       => $file->getMimeType(),
                    'tamanho'    => $file->getSize(),
                    'vcapa'      => $request->vcapa ?? 'N',
                ]);
            }
            return back()->with('success', 'Upload concluído!');
        }
        return back()->with('error', 'Falha no upload.');
    }

    /* ======================================================
       DELETAR ARQUIVO
    ====================================================== */
    public function deleteArquivo($id)
    {
        $arquivo = \App\Models\ArquivoProjeto::findOrFail($id);

        // Remove do disco físico
        if (\Storage::disk('public')->exists($arquivo->caminho)) {
            \Storage::disk('public')->delete($arquivo->caminho);
        }

        $arquivo->delete();

        return back()->with('success', 'Arquivo excluído com sucesso!');
    }
}
