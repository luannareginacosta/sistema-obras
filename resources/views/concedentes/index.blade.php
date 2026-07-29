@extends('layouts.template')
@section('content')
<div class="main-content-container overflow-hidden">
    {{-- Header + Breadcrumb --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <h3 class="mb-0">Concedentes</h3>

        <nav aria-label="breadcrumb">
            <ol class="breadcrumb align-items-center mb-0 lh-1">
                <li class="breadcrumb-item">
                    <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                        <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                        <span class="text-body fs-14 hover">Dashboard</span>
                    </a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">
                    <span>Cadastros</span>
                </li>
                <li class="breadcrumb-item active" aria-current="page">
                    <span class="text-secondary">Concedentes</span>
                </li>
            </ol>
        </nav>
    </div>

    {{-- Alerts --}}
    @if(session('success')) <div class="alert alert-success mb-3">{{ session('success') }}</div> @endif
    @if(session('error'))   <div class="alert alert-danger  mb-3">{{ session('error') }}</div>   @endif
    @if($errors->any())
        <div class="alert alert-danger mb-3">
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="card bg-white rounded-10 border border-white mb-4">
        {{-- Top actions: Add + Search --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
            {{-- Botão padrão indo para a tela create (você também pode abrir o modal abaixo) --}}
            <a href="{{ route('concedentes.create') }}"
               class="bg-transparent text-primary fs-16 border-0 p-0 text-decoration-none">
               + Novo Concedente
            </a>

            {{-- Busca --}}
            <form class="table-src-form position-relative m-0" method="GET" action="{{ route('concedentes.index') }}">
                <input type="text" class="form-control" name="q" value="{{ request('q') }}"
                       placeholder="Buscar (descrição, sigla ou esfera)...">
                <button class="src-btn position-absolute top-50 start-0 translate-middle-y bg-transparent p-0 border-0"
                        type="submit" aria-label="Search">
                    <span class="material-symbols-outlined">search</span>
                </button>
            </form>
        </div>

        <div class="default-table-area mx-minus-1 table-to-do-list">
            <div class="table-responsive">
                <table class="table align-middle w-100">
                    <thead>
                        <tr>
                            <th scope="col" class="fw-medium" style="width:62px;">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" disabled>
                                </div>
                            </th>
                            <th scope="col" class="fw-medium">ID</th>
                            <th scope="col" class="fw-medium">Descrição</th>
                            <th scope="col" class="fw-medium">Sigla</th>
                            <th scope="col" class="fw-medium">Esfera</th>
                            <th scope="col" class="fw-medium text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($concedentes as $c)
                            @php $temVinculo = ($c->convenios_count ?? 0) > 0; @endphp
                            <tr>
                                <td class="text-body">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" disabled>
                                    </div>
                                </td>
                                <td class="text-body">#{{ $c->id }}</td>
                                <td class="text-body">
                                    {{ $c->descricao }}
                                    {{-- Badge opcional: número de convênios --}}
                                    <span class="ms-2 badge rounded-pill {{ $temVinculo ? 'bg-primary bg-opacity-10 text-primary' : 'bg-secondary bg-opacity-10 text-secondary' }}"
                                          data-bs-toggle="tooltip"
                                          data-bs-title="{{ $c->convenios_count ?? 0 }} convênio(s) vinculado(s)">
                                        {{ $c->convenios_count ?? 0 }}
                                    </span>
                                </td>
                                <td class="text-body">{{ $c->sigla }}</td>
                                <td class="text-secondary">{{ ucfirst($c->esfera) }}</td>

                                <td>
                                    <div class="d-flex justify-content-end" style="gap: 12px;">
                                        {{-- Ver/Editar (aqui só Editar) --}}
                                        <a href="{{ route('concedentes.edit', $c) }}"
                                           class="bg-transparent p-0 border-0"
                                           data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Editar">
                                            <i class="material-symbols-outlined fs-16 fw-normal text-primary">edit</i>
                                        </a>

                                        {{-- Excluir (desabilita se houver vínculo) --}}
                                        <form action="{{ route('concedentes.destroy', $c) }}" method="POST" class="d-inline"
                                              onsubmit="return {{ $temVinculo ? 'false' : 'confirm(\'Excluir este concedente?\')' }};">
                                            @csrf
                                            @method('DELETE')
                                            <button class="bg-transparent p-0 border-0 {{ $temVinculo ? 'text-secondary' : 'hover-text-danger' }}"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-placement="top"
                                                    data-bs-title="{{ $temVinculo ? 'Não é possível excluir: há convênios vinculados' : 'Excluir' }}"
                                                    type="submit" {{ $temVinculo ? 'disabled' : '' }}>
                                                <i class="material-symbols-outlined fs-16 fw-normal">delete</i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-secondary py-4">
                                    Nenhum concedente encontrado.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

<div class="d-flex justify-content-center justify-content-sm-between align-items-center text-center flex-wrap gap-2 showing-wrap pt-15 p-20">
    {{-- Texto "Mostrando ..." --}}
    <span class="fs-15">
        @if ($concedentes->total())
            Mostrando {{ $concedentes->firstItem() }} a {{ $concedentes->lastItem() }} de {{ $concedentes->total() }} registros
        @else
            Mostrando 0 registros
        @endif
    </span>

    {{-- Paginação custom --}}
    <nav class="custom-pagination" aria-label="Page navigation example">
        <ul class="pagination mb-0 justify-content-center">
            {{-- Botão anterior --}}
            <li class="page-item {{ $concedentes->onFirstPage() ? 'disabled' : '' }}">
                <a class="page-link icon" href="{{ $concedentes->previousPageUrl() ?? '#' }}" aria-label="Previous">
                    <i class="material-symbols-outlined">west</i>
                </a>
            </li>

            {{-- Links das páginas --}}
            @foreach ($concedentes->getUrlRange(1, $concedentes->lastPage()) as $page => $url)
                <li class="page-item {{ $page == $concedentes->currentPage() ? 'active' : '' }}">
                    <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                </li>
            @endforeach

            {{-- Botão próximo --}}
            <li class="page-item {{ !$concedentes->hasMorePages() ? 'disabled' : '' }}">
                <a class="page-link icon" href="{{ $concedentes->nextPageUrl() ?? '#' }}" aria-label="Next">
                    <i class="material-symbols-outlined">east</i>
                </a>
            </li>
        </ul>
    </nav>
</div>

        </div>

        {{-- Modal "Adicionar Concedente" (opcional; se quiser criar sem sair da lista) --}}
        <div class="modal fade" id="modalAddConcedente" tabindex="-1" aria-labelledby="modalAddConcedenteLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered rounded-10" style="max-width: 550px;">
                <form class="modal-content bg-white" method="POST" action="{{ route('concedentes.store') }}">
                    @csrf
                    <div class="modal-header border-border-color-40 p-20">
                        <h1 class="modal-title fs-18 fw-medium mb-0" id="modalAddConcedenteLabel">Adicionar Concedente</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                    </div>
                    <div class="modal-body p-20 pb-0">
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="mb-20">
                                    <label class="label">Descrição</label>
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="mdDescricaoConc" name="descricao" placeholder="Descrição" required>
                                        <label for="mdDescricaoConc">Descrição</label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-5">
                                <div class="mb-20">
                                    <label class="label">Sigla</label>
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="mdSiglaConc" name="sigla" placeholder="Ex.: SEFAZ" maxlength="20">
                                        <label for="mdSiglaConc">Sigla</label>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-7">
                                <div class="mb-20">
                                    <label class="label">Esfera</label>
                                    <div class="form-floating">
                                        <select class="form-select form-control" id="mdEsferaConc" name="esfera" required>
                                            <option value="">Selecione...</option>
                                            <option value="federal">Federal</option>
                                            <option value="estadual">Estadual</option>
                                            <option value="municipal">Municipal</option>
                                            <option value="privado">Privado</option>
                                        </select>
                                        <label for="mdEsferaConc">Esfera</label>
                                    </div>
                                </div>
                            </div>
                        </div> {{-- row --}}
                    </div>
                    <div class="modal-footer border-0 p-20 pt-0">
                        <button type="button" class="btn btn-danger fw-normal text-white" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary fw-normal text-white">Salvar</button>
                    </div>
                </form>
            </div>
        </div>
        {{-- /Modal --}}
    </div>
</div>
@endsection
