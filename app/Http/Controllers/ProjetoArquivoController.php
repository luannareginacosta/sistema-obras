<?php

namespace App\Http\Controllers;

use App\Models\ArquivoProjeto;
use App\Models\Municipio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class ProjetoArquivoController extends Controller
{
    public function index(Request $request)
    {
        $query = ArquivoProjeto::with(['obra', 'convenio', 'licitacao', 'medicao.obra', 'contrato.obra', 'contrato.licitacao'])->latest();

        // 1. FILTROS DIRETOS DE VÍNCULO (Vindo de outras telas)
        if ($request->has('vinculo_id')) {
            $query->where('vinculo_id', $request->vinculo_id);
        }

        // Se vier uma tag única pela URL (string) ou várias pelo form (array)
        if ($request->tag && !is_array($request->tag)) {
            $query->where('tag', $request->tag);
        } elseif ($request->tags && is_array($request->tags)) {
            $query->whereIn('tag', $request->tags);
        }

        // 2. FILTROS COMPLEMENTARES
        if ($request->ext) {
            $query->where('caminho', 'like', "%.{$request->ext}");
        }

        // 3. BUSCA POR MÚLTIPLOS OBJETOS (MANTIDA)
        $objetosSelecionados = $request->q;
        if ($objetosSelecionados && is_array($objetosSelecionados)) {
            $query->where(function ($qq) use ($objetosSelecionados) {
                foreach ($objetosSelecionados as $obj) {
                    $qq->orWhereHas('obra', fn($o) => $o->where('objeto', $obj))
                        ->orWhereHas('licitacao', fn($l) => $l->where('objeto', $obj))
                        ->orWhereHas('convenio', fn($c) => $c->where('objeto_resumido', $obj))
                        ->orWhere('nome', 'like', "%{$obj}%");
                }
            });
        }

        // Carregamento da lista para o Select (MANTIDO)
        $listaObjetos = ArquivoProjeto::query()
            ->select('tag', 'vinculo_id')
            ->distinct()
            ->get()
            ->map(function ($arq) {
                $nome = match ($arq->tag) {
                    'Obra', 'Projeto' => $arq->obra?->objeto,
                    'Convenio' => $arq->convenio?->objeto_resumido,
                    'Licitacao' => $arq->licitacao?->objeto,
                    'Medicao' => $arq->medicao?->obra?->objeto,
                    'Contrato' => $arq->contrato?->obra?->objeto ?? $arq->contrato?->licitacao?->objeto ?? $arq->contrato?->numero,
                    default => null
                };
                return $nome ? ['tag' => $arq->tag, 'nome' => $nome] : null;
            })->filter()->unique('nome')->values();

        // Stats (Clone da query com os filtros aplicados)
        $stats = [
            'pdf' => (clone $query)->where('mime', 'like', '%pdf%')->count(),
            'img' => (clone $query)->where('mime', 'like', 'image/%')->count(),
            'outros' => (clone $query)->where(function ($qq) {
                $qq->where('mime', 'not like', 'image/%')->where('mime', 'not like', '%pdf%');
            })->count(),
        ];

        $arquivos = $query->paginate(15)->appends($request->query());

        return view('arquivos.index', compact('arquivos', 'stats', 'listaObjetos'));
    }

    /**
     * Download em massa (ZIP)
     */

    public function buscarObjetos(Request $request)
    {
        $term = $request->searchTerm;
        $tags = $request->tags; // Recebe o array de categorias (ex: ['Licitacao', 'Convenio'])

        if (empty($tags)) {
            return response()->json([['id' => '', 'text' => 'Selecione uma categoria primeiro']]);
        }

        $query = ArquivoProjeto::query()
            ->with(['obra', 'licitacao', 'convenio', 'contrato.obra', 'contrato.licitacao'])
            ->whereIn('tag', $tags);

        if (!empty($term)) {
            $query->where(function ($q) use ($term) {
                $q->where('nome', 'like', "%{$term}%")
                    ->orWhereHas('obra', fn($o) => $o->where('objeto', 'like', "%{$term}%"))
                    ->orWhereHas('licitacao', fn($l) => $l->where('objeto', 'like', "%{$term}%"))
                    ->orWhereHas('convenio', fn($c) => $c->where('objeto_resumido', 'like', "%{$term}%"));
            });
        }

        return $query->get()->map(function ($arq) {
            // Lógica de exibição amigável baseada na Tag
            $descricao = match ($arq->tag) {
                'Obra', 'Projeto' => optional($arq->obra)->objeto,
                'Convenio' => optional($arq->convenio)->objeto_resumido,
                'Licitacao' => optional($arq->licitacao)->objeto,
                'Contrato' => optional($arq->contrato?->obra)->objeto ?? optional($arq->contrato?->licitacao)->objeto,
                default => $arq->nome
            };

            return [
                'id' => $descricao, // O que será filtrado no index
                'text' => "[{$arq->tag}] " . Str::limit($descricao, 90)
            ];
        })->unique('text')->values(); // unique para não repetir o mesmo objeto várias vezes
    }

    public function downloadMassa(Request $request)
    {
        $ids = $request->input('ids');

        if (!$ids || !is_array($ids)) {
            return back()->with('error', 'Selecione ao menos um arquivo.');
        }

        $arquivos = ArquivoProjeto::whereIn('id', $ids)->get();
        $zip = new ZipArchive;
        $zipName = 'arquivos_exportados_' . now()->format('YmdHis') . '.zip';
        $tempPath = storage_path('app/public/' . $zipName);

        if ($zip->open($tempPath, ZipArchive::CREATE) === TRUE) {
            foreach ($arquivos as $arq) {
                if (Storage::disk('public')->exists($arq->caminho)) {
                    $fullPath = Storage::disk('public')->path($arq->caminho);
                    $zip->addFile($fullPath, $arq->nome);
                }
            }
            $zip->close();
            return response()->download($tempPath)->deleteFileAfterSend(true);
        }

        return back()->with('error', 'Não foi possível gerar o arquivo ZIP.');
    }

    // ... (Mantendo métodos create, store, edit, update, destroy conforme sua lógica)

    public function store(Request $request)
    {
        $request->validate([
            'arquivo' => 'required|file|mimes:xlsx,xls,csv,pdf,jpg,png|max:20480',
        ]);

        if ($request->hasFile('arquivo')) {
            $file = $request->file('arquivo');

            // 1. Pega o nome original para salvar no campo 'nome'
            $nomeOriginal = $file->getClientOriginalName();

            // 2. Salva o arquivo no disco (o Laravel gera um hash por segurança)
            $caminho = $file->store('arquivos_projeto', 'public');

            ArquivoProjeto::create([
                'vinculo_id' => $request->vinculo_id,
                'tag'        => $request->tag,
                'nome'       => $nomeOriginal, // Garante que o nome tenha .xlsx
                'caminho'    => $caminho,
                'mime'       => $file->getMimeType(), // Salva application/vnd.openxmlformats-officedocument.spreadsheetml.sheet
                'tamanho'    => $file->getSize(),
            ]);

            return back()->with('success', 'Arquivo enviado!');
        }
    }
    public function relatorio(Request $request)
    {
        // 1. Captura os filtros para usar na query e passar para a view
        $tag = $request->get('tag');
        $vinculo_id = $request->get('vinculo_id');
        $q = $request->get('q');

        $query = ArquivoProjeto::query()->orderBy('created_at', 'asc');

        // 2. Aplica os mesmos filtros da listagem
        if ($tag) {
            $query->where('tag', $tag);
        }
        if ($vinculo_id) {
            $query->where('vinculo_id', $vinculo_id);
        }
        if ($q) {
            $query->where('nome', 'like', "%{$q}%");
        }

        $arquivos = $query->get();
        $municipio = Municipio::first(); // Para o brasão/cabeçalho

        // 3. Passa a variável $tag (mesmo que seja null) para a view não quebrar
        return view('arquivos.relatorio', compact('arquivos', 'tag', 'municipio', 'vinculo_id'));
    }

    // Método para mostrar o formulário de edição
    public function edit($id)
    {
        $arquivo = ArquivoProjeto::findOrFail($id);

        // Se você tiver listas para preencher selects no formulário de edição:
        // $obras = Obra::all();

        return view('arquivos.create', compact('arquivo'));
    }
    /**
     * Remove o arquivo do banco de dados e do disco.
     */
    public function destroy($id)
    {
        // 1. Localiza o registro ou retorna 404 se não existir
        $arquivo = ArquivoProjeto::findOrFail($id);

        try {
            // 2. Tenta remover o arquivo físico do Storage
            // Certifique-se de que o caminho salvo no banco condiz com o disco 'public'
            if ($arquivo->caminho && \Storage::disk('public')->exists($arquivo->caminho)) {
                \Storage::disk('public')->delete($arquivo->caminho);
            }

            // 3. Deleta o registro do banco de dados
            $arquivo->delete();

            return back()->with('success', 'Arquivo excluído com sucesso!');

        } catch (\Exception $e) {
            // Caso ocorra algum erro (permissão de pasta, etc)
            return back()->with('error', 'Erro ao excluir o arquivo: ' . $e->getMessage());
        }
    }


// Método para salvar as alterações
    public function update(Request $request, $id)
    {
        $arquivo = ArquivoProjeto::findOrFail($id);

        $request->validate([
            'nome' => 'required|string|max:255',
            // adicione suas outras validações
        ]);

        $arquivo->update($request->all());

        return redirect()->route('arquivos.index')->with('success', 'Arquivo atualizado com sucesso!');


    }

}
