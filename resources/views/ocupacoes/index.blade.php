@extends('layouts.template')
@section('content')
<div class="main-content-container overflow-hidden">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <h3 class="mb-0">Ocupações</h3>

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
                    <span class="text-secondary">Ocupações</span>
                </li>
            </ol>
        </nav>
    </div>

    @if(session('success'))
        <div class="alert alert-success mb-3">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger mb-3">
            <ul class="mb-0">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card bg-white rounded-10 border border-white mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
<a href="{{ route('ocupacao.create') }}"
   class="bg-transparent text-primary fs-16 border-0 p-0 text-decoration-none">
   + Nova Ocupação
</a>
            <form class="table-src-form position-relative m-0" method="GET" action="{{ route('ocupacao.index') }}">
                <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Buscar ocupação...">
                <button class="src-btn position-absolute top-50 start-0 translate-middle-y bg-transparent p-0 border-0" type="submit" aria-label="Search">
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
                            <th scope="col" class="fw-medium">Nome</th>
                            <th scope="col" class="fw-medium">Descrição</th>
                            <th scope="col" class="fw-medium">Status</th>
                            <th scope="col" class="fw-medium text-end">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ocupacoes as $o)
                            <tr>
                                <td class="text-body">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" disabled>
                                    </div>
                                </td>
                                <td class="text-body">#{{ $o->id }}</td>
                                <td class="text-body">{{ $o->nome }}</td>
                                <td class="text-secondary">{{ $o->descricao }}</td>
                                <td>
                                    @php $isAtivo = $o->status === 'ativo'; @endphp
                                    <span class="fs-15 fw-normal d-inline-block default-badge
                                        {{ $isAtivo ? 'text-success bg-success bg-opacity-10' : 'text-danger bg-danger bg-opacity-10' }}">
                                        {{ $isAtivo ? 'ATIVO' : 'INATIVO' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-end" style="gap: 12px;">
                                        <a href="{{ route('ocupacao.edit', $o) }}" class="bg-transparent p-0 border-0" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Editar">
                                            <i class="material-symbols-outlined fs-16 fw-normal text-primary">edit</i>
                                        </a>

                                        <form action="{{ route('ocupacao.toggleStatus', $o) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button class="bg-transparent p-0 border-0" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Alternar status" type="submit">
                                                <i class="material-symbols-outlined fs-16 fw-normal {{ $isAtivo ? 'text-warning' : 'text-success' }}">
                                                    {{ $isAtivo ? 'toggle_off' : 'toggle_on' }}
                                                </i>
                                            </button>
                                        </form>

                                        <form action="{{ route('ocupacao.destroy', $o) }}" method="POST" class="d-inline" onsubmit="return confirm('Excluir esta ocupação?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="bg-transparent p-0 border-0 hover-text-danger" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Excluir" type="submit">
                                                <i class="material-symbols-outlined fs-16 fw-normal text-body">delete</i>
                                            </button>
                                        </form>
                                    </div>
                                </td> 
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-secondary py-4">
                                    Nenhuma ocupação encontrada.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-center justify-content-sm-between align-items-center text-center flex-wrap gap-2 showing-wrap pt-15 p-20">
                <span class="fs-15">
                    @if ($ocupacoes->total())
                        Mostrando {{ $ocupacoes->firstItem() }} a {{ $ocupacoes->lastItem() }} de {{ $ocupacoes->total() }} registros
                    @else
                        Mostrando 0 registros
                    @endif
                </span>

            <nav class="custom-pagination" aria-label="Page navigation example">
    <ul class="pagination mb-0 justify-content-center">
        {{-- Botão anterior --}}
        <li class="page-item {{ $ocupacoes->onFirstPage() ? 'disabled' : '' }}">
            <a class="page-link icon" href="{{ $ocupacoes->previousPageUrl() ?? '#' }}" aria-label="Previous">
                <i class="material-symbols-outlined">west</i>
            </a>
        </li>

        {{-- Links das páginas --}}
        @foreach ($ocupacoes->getUrlRange(1, $ocupacoes->lastPage()) as $page => $url)
            <li class="page-item {{ $page == $ocupacoes->currentPage() ? 'active' : '' }}">
                <a class="page-link" href="{{ $url }}">{{ $page }}</a>
            </li>
        @endforeach

        {{-- Botão próximo --}}
        <li class="page-item {{ !$ocupacoes->hasMorePages() ? 'disabled' : '' }}">
            <a class="page-link icon" href="{{ $ocupacoes->nextPageUrl() ?? '#' }}" aria-label="Next">
                <i class="material-symbols-outlined">east</i>
            </a>
        </li>
    </ul>
</nav>

            </div>
        </div>

        {{-- Modal opcional de cadastro rápido (mantive só o shell, sem ação) --}}
        <div class="modal fade" id="modalCriarOcupacao" tabindex="-1" aria-labelledby="modalCriarOcupacaoLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered rounded-10" style="max-width: 550px;">
                <form class="modal-content bg-white" method="POST" action="{{ route('ocupacao.store') }}">
                    @csrf
                    <div class="modal-header border-border-color-40 p-20">
                        <h1 class="modal-title fs-18 fw-medium mb-0" id="modalCriarOcupacaoLabel">Nova Ocupação</h1>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                    </div>
                    <div class="modal-body p-20 pb-0">
                        <div class="mb-20">
                            <label class="label">Nome</label>
                            <div class="form-floating">
                                <input type="text" class="form-control" id="nomeOcup" name="nome" placeholder="Nome da ocupação" required>
                                <label for="nomeOcup">Nome da ocupação</label>
                            </div>
                        </div>
                        <div class="mb-20">
                            <label class="label">Descrição</label>
                            <textarea class="form-control" name="descricao" rows="3" placeholder="Descrição (opcional)"></textarea>
                        </div>
                        <div class="mb-20">
                            <label class="label">Status</label>
                            <select class="form-select" name="status">
                                <option value="ativo" selected>Ativo</option>
                                <option value="inativo">Inativo</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-20 pt-0">
                        <button type="button" class="btn btn-danger fw-normal text-white" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary fw-normal text-white">Salvar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
