<?php

namespace App\Http\Controllers;

use App\Models\ArquivoProjeto;
use App\Models\Concedente;
use App\Models\Convenio;
use App\Models\Timeline;
use App\Models\Obra;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ConvenioController extends Controller
{
    /**
     * EXIBIÇÃO DO CONVÊNIO (O que estava faltando)
     */

    public function relatorio(Request $request)
    {
        $query = Convenio::query()->with(['concedente']);

        // Filtros idênticos ao Index
        if ($request->filled('q')) {
            $query->where(function($q) use ($request) {
                $q->where('numero', 'like', "%{$request->q}%")
                    ->orWhere('objeto', 'like', "%{$request->q}%");
            });
        }

        if ($request->filled('f_esfera')) {
            $query->whereHas('concedente', function($q) use ($request) {
                $q->where('esfera', $request->f_esfera);
            });
        }

        if ($request->filled('f_situacao')) {
            $query->where('situacao', $request->f_situacao);
        }

        if ($request->filled('f_vig_fim')) {
            $query->whereDate('vigencia_fim', '<=', $request->f_vig_fim);
        }

        $convenios = $query
            ->orderByDesc('vigencia_inicio')
            ->orderByDesc('id')
            ->get();
        $municipio = \App\Models\Municipio::first();

        // Mapeamento de situações (copie do seu index se houver mais itens)
        $situacoesMap = [
            'elab' => ['label' => 'Em Análise'],
            'exec' => ['label' => 'Em Execução'],
            'conc' => ['label' => 'Concluído'],
        ];

        return view('convenios.relatorio', compact('convenios', 'municipio', 'situacoesMap'));
    }
    public function show(Convenio $convenio)
    {
        // 1. Carregamos o convênio com todos os seus relacionamentos
        // Incluímos 'financeiros.conta' para ver os dados bancários e 'cronogramas' para as parcelas
        $convenio->load([
            'concedente',
            'numeracoes',
            'links',
            'aditivos',
            'financeiros.conta',
            'cronogramas'
        ]);

        // 2. Carregamos as obras vinculadas e preparamos os dados para o Mapa
        // Buscamos apenas arquivos da tag 'Obra' para definir a foto de capa
        $obrasVinculadas = \App\Models\Obra::where('convenio_id', $convenio->id)
            ->with(['enderecos', 'arquivos' => function($q) {
                $q->where('tag', 'Obra');
            }])->get();

        $pontosMapa = $obrasVinculadas->flatMap(function($o) {
            // Lógica de prioridade de foto: vcapa -> primeira foto -> placeholder
            $capa = $o->arquivos->where('vcapa', 'S')->first() ?? $o->arquivos->first();
            $fotoUrl = $capa ? \Storage::url($capa->caminho) : asset('assets/images/placeholder-obra.webp');

            return $o->enderecos->whereNotNull('latitude')->map(fn($e) => [
                'lat'    => (float)$e->latitude,
                'lng'    => (float)$e->longitude,
                'titulo' => $o->objeto,
                'foto'   => $fotoUrl,
                'temFoto'=> (bool)$capa,
                'link'   => route('obras.show', $o->id)
            ]);
        })->values();

        // 3. Carregamos as Demandas (Atividades) vinculadas ao convênio
        $demandas = \App\Models\Demanda::where('vinculo_tipo', 'convenio')
            ->where('vinculo_id', $convenio->id)
            ->with('responsavel')
            ->orderBy('data_inicio', 'desc')
            ->get();

        // 4. Carregamos os Arquivos/Documentos exclusivos do Convênio
        $arquivosConvenio = \App\Models\ArquivoProjeto::where('vinculo_id', $convenio->id)
            ->where('tag', 'Convenio')
            ->orderByDesc('vcapa')
            ->orderByDesc('created_at')
            ->get();

        // 5. Retornamos a view com todas as variáveis necessárias
        return view('convenios.show', compact(
            'convenio',
            'demandas',
            'obrasVinculadas',
            'pontosMapa',
            'arquivosConvenio'
        ));
    }

    /**
     * UPLOAD DE ARQUIVOS (Tradicional com Capa)
     */
    /* ======================================================
       UPLOAD DE ARQUIVOS DO CONVÊNIO
    ====================================================== */
    /**
     * Upload de múltiplos arquivos para Convênios
     */
    public function uploadArquivo(Request $request)
    {
        $request->validate([
            'convenio_id' => 'required|exists:convenios,id',
            'arquivos'    => 'required|array',
            // Aumentado para 50MB para suportar arquivos de projeto (DWG, RVT, etc)
            'arquivos.*'  => 'file|max:51200',
            'tag'         => 'nullable|string'
        ]);

        try {
            if ($request->hasFile('arquivos')) {
                $isCapa = $request->vcapa === 'S';

                // Se o usuário marcou como CAPA, desmarcamos as capas anteriores deste convênio
                if ($isCapa) {
                    \App\Models\ArquivoProjeto::where('vinculo_id', $request->convenio_id)
                        ->where('tag', 'Convenio')
                        ->update(['vcapa' => 'N']);
                }

                foreach ($request->file('arquivos') as $index => $file) {
                    $nomeOriginal = $file->getClientOriginalName();
                    $extensao     = strtolower($file->getClientOriginalExtension());
                    $mimeOriginal = $file->getMimeType();

                    // DICIONÁRIO DE CORREÇÃO (Engenharia, BIM, GIS, Office)
                    $mapaMimes = [
                        // Engenharia / CAD / BIM / 3D
                        'dwg' => 'image/vnd.dwg', 'dxf' => 'image/vnd.dxf', 'dgn' => 'application/vnd.dgn',
                        'ifc' => 'application/x-ifc', 'rvt' => 'application/octet-stream', 'skp' => 'application/vnd.sketchup.skp',
                        'pln' => 'application/octet-stream', 'stl' => 'application/vnd.ms-pki.stl', 'obj' => 'text/plain',

                        // Geoprocessamento (GIS)
                        'shp' => 'application/octet-stream', 'kml' => 'application/vnd.google-earth.kml+xml',
                        'kmz' => 'application/vnd.google-earth.kmz', 'geojson' => 'application/geo+json',

                        // Office / Documentos
                        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'mpp'  => 'application/vnd.ms-project', 'xer' => 'application/octet-stream',

                        // Outros
                        'zip' => 'application/zip', 'rar' => 'application/x-rar-compressed', '7z' => 'application/x-7z-compressed'
                    ];

                    // Se detectado como binário genérico, forçamos o tipo correto pela extensão
                    if ($mimeOriginal === 'application/octet-stream' && isset($mapaMimes[$extensao])) {
                        $mimeOriginal = $mapaMimes[$extensao];
                    }

                    $path = $file->store('convenios/arquivos', 'public');

                    \App\Models\ArquivoProjeto::create([
                        'vinculo_id' => $request->convenio_id,
                        'tag'        => $request->tag ?? 'Convenio',
                        'nome'       => $nomeOriginal,
                        'titulo'     => $nomeOriginal,
                        'descricao'  => $request->descricao ?? 'Upload múltiplo',
                        'caminho'    => $path,
                        'mime'       => $mimeOriginal,
                        'tamanho'    => $file->getSize(),
                        // Apenas o PRIMEIRO arquivo do lote recebe a estrela de capa
                        'vcapa'      => ($isCapa && $index === 0) ? 'S' : 'N',
                    ]);
                }

                return back()->with('success', count($request->file('arquivos')) . ' arquivos enviados com sucesso!');
            }
        } catch (\Exception $e) {
            return back()->with('error', 'Erro no upload: ' . $e->getMessage());
        }

        return back()->with('error', 'Nenhum arquivo detectado.');
    }
    /**
     * Exclusão de arquivo
     */
    public function deleteArquivo($id)
    {
        $arquivo = \App\Models\ArquivoProjeto::findOrFail($id);

        try {
            // Remove o arquivo físico
            if (\Storage::disk('public')->exists($arquivo->caminho)) {
                \Storage::disk('public')->delete($arquivo->caminho);
            }

            $arquivo->delete();

            return back()->with('success', 'Arquivo removido com sucesso.');
        } catch (\Exception $e) {
            return back()->with('error', 'Erro ao excluir: ' . $e->getMessage());
        }
    }
    public function index(Request $request)
    {
        $q             = trim((string)$request->input('q', ''));
        $fSituacao     = $request->input('f_situacao');
        $fConcedenteId = $request->input('f_concedente_id');
        $fVigIni       = $request->input('f_vig_ini');
        $fVigFim       = $request->input('f_vig_fim');
        $fVencidos     = $request->boolean('f_vencidos');
        $fEsfera       = $request->input('f_esfera');
        $obraId        = $request->input('obra_id');

        $situacoesMap = [
            'proposta'          => ['label' => 'Proposta'],
            'em_analise'        => ['label' => 'Em Análise'],
            'aprovado_analise'  => ['label' => 'Aprovado'],
            'assinado'          => ['label' => 'Assinado'],
            'empenhado'         => ['label' => 'Empenhado'],
            'em_execucao'       => ['label' => 'Em Execução'],
            'em_acompanhamento' => ['label' => 'Em Acompanhamento'],
            'com_pendencias'    => ['label' => 'Com Pendências'],
            'pcp'               => ['label' => 'PCP (Contas Parcial)'],
            'pcf'               => ['label' => 'PCF (Contas Final)'],
            'aprovado_final'    => ['label' => 'Aprovado Final'],
            'paralisado'        => ['label' => 'Paralisado'],
            'cancelado'         => ['label' => 'Cancelado'],
        ];

        $baseQuery = Convenio::query()
            ->with(['concedente:id,descricao,sigla,esfera', 'links'])
            ->select('*')
            ->selectRaw('DATEDIFF(vigencia_fim, CURDATE()) AS dias_para_fim')
            ->when($q, function ($qq) use ($q) {
                $like = "%{$q}%";
                $qq->where(function ($w) use ($like) {
                    $w->where('numero', 'like', $like)
                        ->orWhere('objeto_resumido', 'like', $like)
                        ->orWhereHas('concedente', function ($c) use ($like) {
                            $c->where('descricao', 'like', $like)->orWhere('sigla', 'like', $like);
                        });
                });
            })
            ->when($fSituacao, fn($qq, $sit) => $qq->where('situacao', $sit))
            ->when($fConcedenteId, fn($qq, $id) => $qq->where('concedente_id', $id))
            ->when($fEsfera, fn($qq, $esfera) => $qq->whereHas('concedente', fn($c) => $c->where('esfera', $esfera)))
            ->when($obraId, fn($qq, $id) => $qq->where('obra_id', $id))
            ->when($fVigIni, fn($qq, $d) => $qq->whereDate('vigencia_inicio', '>=', $d))
            ->when($fVigFim, fn($qq, $d) => $qq->whereDate('vigencia_fim', '<=', $d))
            ->when($fVencidos, fn($qq) => $qq->whereDate('vigencia_fim', '<', now()->toDateString()));

        $convenios = (clone $baseQuery)
            ->orderBy('vigencia_inicio', 'desc') // Use 'asc' para mais antigos primeiro ou 'desc' para mais recentes
            ->paginate(9)
            ->withQueryString();
        $statsQuery = (clone $baseQuery);
        $stats = [
            'total_qtd'   => (clone $statsQuery)->count(),
            'total_valor' => (clone $statsQuery)->sum('valor_global'),
            'elab_qtd'    => (clone $statsQuery)->where('situacao', 'proposta')->count(),
            'elab_valor'  => (clone $statsQuery)->where('situacao', 'proposta')->sum('valor_global'),
            'exec_qtd'    => (clone $statsQuery)->whereIn('situacao', ['assinado', 'em_execucao'])->count(),
            'exec_valor'  => (clone $statsQuery)->whereIn('situacao', ['assinado', 'em_execucao'])->sum('valor_global'),
            'conc_qtd'    => (clone $statsQuery)->whereIn('situacao', ['aprovado_final', 'concluido'])->count(),
            'conc_valor'  => (clone $statsQuery)->whereIn('situacao', ['aprovado_final', 'concluido'])->sum('valor_global'),
        ];

        $concedentes = Concedente::orderBy('descricao')->get(['id', 'descricao', 'sigla', 'esfera']);

        return view('convenios.index', compact('convenios', 'stats', 'concedentes', 'obraId', 'q', 'situacoesMap'));
    }

    public function create(Request $request)
    {
        $convenio    = new Convenio();
        $concedentes = Concedente::orderBy('descricao')->get(['id', 'descricao', 'sigla', 'esfera']);
        $obraId      = $request->integer('obra_id');
        $obraContexto = $obraId ? Obra::select('id', 'objeto')->find($obraId) : null;

        return view('convenios.create', compact('convenio', 'concedentes', 'obraId', 'obraContexto'));
    }

    public function edit(Request $request, Convenio $convenio)
    {
        $convenio->load(['concedente', 'numeracoes', 'links']);
        $concedentes = Concedente::orderBy('descricao')->get(['id', 'descricao', 'sigla', 'esfera']);
        $obraId      = $request->integer('obra_id') ?: (int)$convenio->obra_id;
        $obraContexto = $obraId ? Obra::select('id', 'objeto')->find($obraId) : null;

        return view('convenios.create', compact('convenio', 'concedentes', 'obraId', 'obraContexto'));
    }

    public function store(Request $request)
    {
        return $this->saveProcess($request);
    }

    public function update(Request $request, Convenio $convenio)
    {
        return $this->saveProcess($request, $convenio);
    }

    private function saveProcess(Request $request, Convenio $convenio = null)
    {
        $isEdit = (bool)$convenio;
        $data = $request->all();

        $repasse = $this->parseCurrency($request->valor_repasse);
        $contra  = $this->parseCurrency($request->contrapartida);

        DB::transaction(function () use ($request, &$convenio, $data, $isEdit, $repasse, $contra) {
            if (!$isEdit) {
                $convenio = Convenio::where('numero', $request->numero)->first();
            }

            if ($convenio) {
                $convenio->fill($data);
                $convenio->valor_repasse = $isEdit ? $repasse : ($convenio->valor_repasse + $repasse);
                $convenio->contrapartida = $isEdit ? $contra : ($convenio->contrapartida + $contra);
                $convenio->valor_global  = $convenio->valor_repasse + $convenio->contrapartida;
                $convenio->save();
            } else {
                $data['valor_repasse'] = $repasse;
                $data['contrapartida'] = $contra;
                $data['valor_global']  = $repasse + $contra;
                $convenio = Convenio::create($data);
            }

            if ($request->hasFile('documento_pdf')) {
                if ($convenio->documento_pdf) Storage::disk('public')->delete($convenio->documento_pdf);
                $convenio->update(['documento_pdf' => $request->file('documento_pdf')->store('convenios', 'public')]);
            }

            $convenio->numeracoes()->delete();
            foreach ($request->input('numeracoes', []) as $n) {
                if (!empty($n['numero'])) $convenio->numeracoes()->create($n);
            }
// No ConvenioController.php dentro do saveProcess
            $convenio->links()->delete();
            foreach ($request->input('links', []) as $l) {
                if (!empty($l['url'])) {
                    // Garantimos que o link aponte para o convenio
                    $l['convenio_id'] = $convenio->id;

                    // Se este link NÃO é de uma licitação, o licitacao_id deve ser null
                    // IMPORTANTE: Verifique se sua migration permite null em licitacao_id
                    $l['licitacao_id'] = null;

                    $convenio->links()->create($l);
                }
            }

            Timeline::create([
                'vinculo_tipo' => Convenio::class,
                'vinculo_id'   => $convenio->id,
                'usuario_id'   => auth()->id(),
                'acao'         => $isEdit ? 'atualizado' : 'criado',
                'descricao'    => $isEdit ? "Convênio atualizado." : "Convênio processado.",
            ]);
        });

        return back()->with('success', 'Convênio salvo com sucesso!');    }

    public function destroy(Convenio $convenio)
    {
        if ($convenio->documento_pdf) Storage::disk('public')->delete($convenio->documento_pdf);
        $convenio->delete();
        return redirect()->route('convenios.index')->with('success', 'Convênio excluído.');
    }

    private function parseCurrency($value)
    {
        if (!$value) return 0;
        if (is_numeric($value)) return (float) $value;
        $value = str_replace(['R$', ' ', '.'], '', $value);
        return (float) str_replace(',', '.', $value);
    }
}
