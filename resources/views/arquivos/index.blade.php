@extends('layouts.template')

@section('content')
    @php
        $tagsSelecionadas = request('tags') ?? [];
        $objetosSelecionados = is_array(request('q')) ? request('q') : (request('q') ? [request('q')] : []);
        $extAtual = request('ext');
    @endphp

    <style>
        .file-preview-wrapper {
            width: 48px; height: 48px; display: flex; align-items: center; justify-content: center;
            border-radius: 8px; overflow: hidden; background-color: #f8f9fa; border: 1px solid #e9ecef;
        }
        .file-preview-wrapper img { width: 100%; height: 100%; object-fit: cover; }
        .file-preview-wrapper i { font-size: 24px; }
    </style>

    <div class="main-content-container overflow-hidden">
        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0 fw-bold">Repositório de Arquivos</h3>
            <div class="d-flex gap-2">
                <button type="button" onclick="confirmarDownload()" class="btn btn-outline-success btn-sm fw-bold px-3">
                    <i class="ri-download-cloud-2-line me-1"></i> BAIXAR SELECIONADOS
                </button>
                <a href="{{ route('arquivos.relatorio', request()->all()) }}" target="_blank" class="btn btn-outline-info btn-sm fw-bold px-3">
                    <i class="ri-printer-line me-1"></i> RELATÓRIO
                </a>
            </div>
        </div>

        {{-- KPIs --}}
        <div class="row g-3 mb-4">
            @foreach([
                ['label'=>'Total Arquivos', 'val'=> $arquivos->total(), 'bg'=>'primary', 'icon'=>'ri-folders-line'],
                ['label'=>'PDFs',           'val'=> $stats['pdf'],     'bg'=>'danger',  'icon'=>'ri-file-pdf-line'],
                ['label'=>'Imagens',        'val'=> $stats['img'],     'bg'=>'info',    'icon'=>'ri-image-line'],
                ['label'=>'Outros',         'val'=> $stats['outros'],  'bg'=>'success', 'icon'=>'ri-file-zip-line'],
            ] as $card)
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                        <div class="card-body p-20 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-secondary fs-13 fw-bold text-uppercase">{{ $card['label'] }}</div>
                                <h2 class="fs-24 fw-bold my-1 text-dark">{{ $card['val'] }}</h2>
                            </div>
                            <div class="rounded-circle d-flex align-items-center justify-content-center bg-{{ $card['bg'] }} bg-opacity-10" style="width:50px;height:50px;">
                                <i class="{{ $card['icon'] }} fs-24 text-{{ $card['bg'] }}"></i>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- FILTROS --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="p-20">
                <form method="GET" action="{{ route('arquivos.index') }}" id="filterForm">
                    <div class="row g-3">
                        <div class="col-12 mb-1">
                            <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase">Filtrar Categorias</label>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach(['Projeto','Obra','Convenio','Licitacao','Contrato','Medicao'] as $t)
                                    <input type="checkbox" name="tags[]" value="{{ $t }}" class="btn-check filter-tag" id="tag_{{ $t }}" @checked(in_array($t, $tagsSelecionadas))>
                                    <label class="btn btn-outline-primary rounded-pill px-3 fs-12 fw-bold" for="tag_{{ $t }}">{{ strtoupper($t) }}</label>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-md-7">
                            <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase">Objeto / Descrição</label>
                            <select name="q[]" id="selectObjeto" class="form-select select2 shadow-none" multiple data-placeholder="Selecione os objetos...">
                                @foreach($listaObjetos as $obj)
                                    <option value="{{ $obj['nome'] }}" data-tag="{{ $obj['tag'] }}" @selected(in_array($obj['nome'], $objetosSelecionados))>
                                        [{{ strtoupper($obj['tag']) }}] {{ \Illuminate\Support\Str::limit($obj['nome'], 85) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase">Extensão</label>
                            <select name="ext" class="form-select shadow-none">
                                <option value="">Todas</option>
                                <option value="pdf" @selected($extAtual == 'pdf')>PDF</option>
                                <option value="jpg" @selected($extAtual == 'jpg')>Imagens</option>
                                <option value="xlsx" @selected($extAtual == 'xlsx')>Excel</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end gap-2">
                            <button type="submit" class="btn btn-primary w-100 fw-bold py-2 text-white"><i class="ri-filter-3-line me-1"></i> FILTRAR</button>
                            <a href="{{ route('arquivos.index') }}" class="btn btn-light border px-3 d-flex align-items-center"><i class="ri-refresh-line"></i></a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- TABELA --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="p-20 border-bottom d-flex justify-content-between align-items-center">
                <h4 class="mb-0 fs-18 fw-bold">Listagem de Documentos</h4>
                <a href="{{ route('arquivos.create') }}" class="text-primary fw-bold text-decoration-none fs-14">
                    <span class="material-symbols-outlined position-relative top-5">add</span> NOVO ARQUIVO
                </a>
            </div>

            {{-- FORMULÁRIO DE DOWNLOAD EM MASSA --}}
            <form id="formMassa" action="{{ route('arquivos.downloadMassa') }}" method="POST">
                @csrf
                <div class="default-table-area mx-minus-1 table-to-do-list">
                    <div class="table-responsive">
                        <table class="table align-middle w-100">
                            <thead>
                            <tr>
                                <th scope="col" class="ps-20" style="width: 50px;"><input type="checkbox" id="checkAll" class="form-check-input"></th>
                                <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Arquivo</th>
                                <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Descrição</th>
                                <th scope="col" class="fw-medium text-center text-secondary fs-12 text-uppercase">Extensão</th>
                                <th scope="col" class="fw-medium text-end pe-20 text-secondary fs-12 text-uppercase">Ações</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($arquivos as $arq)
                                @php
                                    $ext = strtolower(pathinfo($arq->caminho, PATHINFO_EXTENSION));
                                    $objetoReal = match($arq->tag) {
                                        'Obra', 'Projeto' => $arq->obra?->objeto ?? 'Obra não localizada',
                                        'Convenio'        => $arq->convenio?->objeto_resumido ?? 'Convênio não localizado',
                                        'Licitacao'       => $arq->licitacao?->objeto ?? 'Licitação não localizada',
                                        'Medicao'         => $arq->medicao?->obra?->objeto ?? 'Obra da Medição',
                                        'Contrato'        => ($arq->contrato?->obra?->objeto) ?? ($arq->contrato?->licitacao?->objeto) ?? ($arq->contrato?->numero) ?? 'Contrato sem vínculo',
                                        default           => 'Vínculo ID: #' . ($arq->vinculo_id ?? '0')
                                    };
                                    $badgeColor = match($arq->tag) {
                                        'Obra', 'Projeto' => 'primary', 'Contrato' => 'purple', 'Convenio' => 'success', 'Licitacao' => 'warning', 'Medicao' => 'info', default => 'secondary'
                                    };
                                    $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                                @endphp
                                <tr>
                                    <td class="ps-20"><input type="checkbox" name="ids[]" value="{{ $arq->id }}" class="form-check-input checkItem"></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="file-preview-wrapper me-3">
                                                @if($isImage) <img src="{{ asset('storage/'.$arq->caminho) }}" alt="Preview">
                                                @elseif($ext === 'pdf') <i class="ri-file-pdf-fill text-danger"></i>
                                                @elseif(in_array($ext, ['xlsx','xls'])) <i class="ri-file-excel-2-fill text-success"></i>
                                                @else <i class="ri-file-text-line text-muted"></i> @endif
                                            </div>
                                            <div>
                                                <a href="{{ asset('storage/'.$arq->caminho) }}" target="_blank" class="text-primary fw-bold fs-14 text-decoration-none d-block">{{ \Illuminate\Support\Str::limit($arq->nome, 45) }}</a>
                                                <div class="text-muted fs-11">{{ $arq->created_at->format('d/m/Y') }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $badgeColor }} bg-opacity-10 text-{{ $badgeColor }} fs-10 fw-bold text-uppercase mb-1 px-2 py-1">{{ $arq->tag }}</span>
                                        <div class="text-dark fw-medium fs-12 lh-sm">{{ \Illuminate\Support\Str::limit($objetoReal, 110) }}</div>
                                    </td>
                                    <td class="text-center"><span class="badge bg-light text-secondary border fw-bold fs-11 px-3 py-1 text-uppercase">{{ $ext }}</span></td>
                                    <td class="pe-20 text-end">
                                        <div class="d-flex justify-content-end gap-2">
                                            <a href="{{ asset('storage/'.$arq->caminho) }}" download title="Baixar"><i class="material-symbols-outlined fs-20 text-success">download</i></a>
                                            <a href="{{ route('arquivos.edit', $arq->id) }}" title="Editar"><i class="material-symbols-outlined fs-20 text-body">edit</i></a>

                                            {{-- BOTÃO DE EXCLUIR USANDO EVENTO ONCLICK PARA SUBMETER FORM EXTERNO --}}
                                            <button type="button" class="bg-transparent border-0 p-0" onclick="deletarArquivo({{ $arq->id }})">
                                                <i class="material-symbols-outlined fs-20 text-body">delete</i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center py-5 text-muted">Nenhum registro encontrado.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </form>

            @if(method_exists($arquivos, 'links'))
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 showing-wrap pt-15 p-20 border-top">
                    <span class="fs-14 text-body">Exibindo {{ $arquivos->firstItem() }} a {{ $arquivos->lastItem() }} de {{ $arquivos->total() }} registros</span>
                    <div class="pagination-area">{!! $arquivos->links('pagination::bootstrap-5') !!}</div>
                </div>
            @endif
        </div>
    </div>

    {{-- FORMULÁRIO OCULTO PARA EXCLUSÃO (FORA DO FORM DE DOWNLOAD) --}}
    <form id="formDelete" action="" method="POST" style="display: none;">
        @csrf
        @method('DELETE')
    </form>

    <script>
        $(document).ready(function() {
            $('.select2').select2({ width: '100%', allowClear: true });
            $('#checkAll').on('change', function() { $('.checkItem').prop('checked', $(this).prop('checked')); });
        });

        function confirmarDownload() {
            if ($('.checkItem:checked').length === 0) { alert('Selecione ao menos um arquivo.'); return; }
            $('#formMassa').submit();
        }

        function deletarArquivo(id) {
            if (confirm('Deseja realmente excluir este arquivo?')) {
                const form = document.getElementById('formDelete');
                // Define dinamicamente a rota correta com o ID
                form.action = `/arquivos/${id}`;
                form.submit();
            }
        }
    </script>
@endsection
