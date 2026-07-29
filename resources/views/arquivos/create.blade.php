@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Str;

        $isEdit = isset($arquivo) && $arquivo->exists;

        // Tag atual (Vinda da URL ou do arquivo em edição)
        $tagAtual = old('tag', request('tag') ?? ($arquivo->tag ?? null));

        // Resolve vínculo: aceita vinculo_id vindo de diversas origens de contexto
        $vinculoIdFinal = old('vinculo_id',
            request('vinculo_id') ??
            request('obra_id') ??
            request('convenio_id') ??
            request('licitacao_id') ??
            request('contrato_id') ??
            ($arquivo->vinculo_id ?? null)
        );
    @endphp

    <div class="main-content-container overflow-hidden">
        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0">{{ $isEdit ? 'Editar Arquivo' : 'Novo Arquivo' }}</h3>

            <div class="d-flex gap-2">
                <a href="{{ route('arquivos.index', ['tag' => $tagAtual, 'vinculo_id' => $vinculoIdFinal]) }}"
                   class="btn btn-outline-secondary">
                    <i class="ri-arrow-left-line"></i> Voltar
                </a>
            </div>
        </div>

        {{-- ALERTAS --}}
        @if(session('success')) <div class="alert alert-success shadow-sm">{{ session('success') }}</div> @endif
        @if($errors->any())
            <div class="alert alert-danger shadow-sm">
                <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="card bg-white p-20 rounded-10 border border-white mb-4 shadow-sm">
            <form method="POST"
                  action="{{ $isEdit ? route('arquivos.update', $arquivo) : route('arquivos.store') }}"
                  enctype="multipart/form-data">
                @csrf
                @if($isEdit) @method('PUT') @endif

                {{-- Campos ocultos para manter o vínculo de contexto --}}
                <input type="hidden" name="vinculo_id" value="{{ $vinculoIdFinal }}">

                <div class="row g-3">

                    {{-- SELEÇÃO DE ARQUIVOS (Múltiplo no Create, Único no Edit) --}}
                    <div class="col-md-{{ $isEdit ? '8' : '12' }}">
                        <label class="label fs-16 mb-2 fw-bold">
                            {{ $isEdit ? 'Substituir Arquivo' : 'Selecionar Arquivos' }}
                        </label>
                        <input type="file"
                               name="{{ $isEdit ? 'arquivo' : 'arquivos[]' }}"
                               class="form-control"
                               {{ $isEdit ? '' : 'multiple required' }}
                               accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx,.zip,.rar">
                        <small class="text-secondary d-block mt-1">
                            {{ $isEdit
                                ? 'Deixe em branco para manter o arquivo atual.'
                                : 'Você pode selecionar vários arquivos de uma vez. Formatos: PDF, Imagens, Office, Zip.' }}
                        </small>
                    </div>

                    @if($isEdit)
                        <div class="col-md-4">
                            <label class="label fs-16 mb-2 fw-bold">Arquivo Atual</label>
                            <div class="p-2 border rounded bg-light d-flex align-items-center gap-2">
                                <i class="ri-file-line fs-20 text-primary"></i>
                                <span class="text-truncate fs-13">{{ Str::limit($arquivo->nome, 30) }}</span>
                            </div>
                        </div>
                    @endif

                    {{-- NOME / TÍTULO --}}
                    <div class="col-md-8">
                        <label class="label fs-16 mb-2 fw-bold">Título / Exibição</label>
                        <input type="text" name="nome" class="form-control"
                               value="{{ old('nome', $arquivo->nome ?? '') }}"
                               placeholder="{{ $isEdit ? 'Nome do arquivo...' : 'Título aplicado ao lote (Opcional)' }}">
                        <small class="text-muted">Se vazio, usará o nome original do arquivo.</small>
                    </div>

                    {{-- TAG / CATEGORIA --}}
                    <div class="col-md-4">
                        <label class="label fs-16 mb-2 fw-bold">Categoria (Tag)</label>
                        <select name="tag" class="form-select" required>
                            <option value="">Selecione...</option>
                            @foreach(['Projeto','Obra','Convenio','Licitacao','Contrato','Aditivo','Medicao','Outros'] as $tag)
                                <option value="{{ $tag }}" @selected($tagAtual == $tag)>
                                    {{ $tag }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- DESCRIÇÃO DETALHADA --}}
                    <div class="col-12">
                        <label class="label fs-16 mb-2 fw-bold">Descrição / Observações</label>
                        <textarea name="descricao" class="form-control" rows="3"
                                  placeholder="Detalhes sobre o conteúdo do(s) arquivo(s)...">{{ old('descricao', $arquivo->descricao ?? '') }}</textarea>
                    </div>

                    {{-- INFO DE CONTEXTO (Badge informativo no rodapé do form) --}}
                    @if($vinculoIdFinal || $tagAtual)
                        <div class="col-12">
                            <div class="bg-light p-3 rounded-3 border d-flex align-items-center gap-3">
                                <i class="ri-information-line fs-20 text-info"></i>
                                <div class="fs-13 text-secondary">
                                    Vínculo Automático:
                                    <span class="badge bg-secondary-subtle text-secondary border">Tag: {{ $tagAtual ?? 'N/A' }}</span>
                                    <span class="badge bg-secondary-subtle text-secondary border">ID Vínculo: #{{ $vinculoIdFinal ?? 'N/A' }}</span>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- BOTÃO SUBMIT --}}
                    <div class="col-12 text-end mt-4">
                        <button type="submit" class="btn btn-{{ $isEdit ? 'warning' : 'success' }} px-4 fw-bold">
                            <i class="{{ $isEdit ? 'ri-save-line' : 'ri-upload-cloud-line' }} me-1"></i>
                            {{ $isEdit ? 'Salvar Alterações' : 'Anexar Arquivo(s)' }}
                        </button>
                    </div>

                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function(){
            // Feedback visual simples ao selecionar arquivos
            const fileInput = document.querySelector('input[type="file"]');
            fileInput && fileInput.addEventListener('change', function(){
                if(this.files.length > 1){
                    console.log(this.files.length + ' arquivos selecionados');
                }
            });
        })();
    </script>
@endpush
