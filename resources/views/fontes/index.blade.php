@extends('layouts.template')
@section('content')
<div class="main-content-container overflow-hidden">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <h3 class="mb-0">Fontes de Recurso</h3>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb align-items-center mb-0 lh-1">
                <li class="breadcrumb-item">
                    <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                        <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                        <span class="text-body fs-14 hover">Dashboard</span>
                    </a>
                </li>
                <li class="breadcrumb-item active"><span>Cadastros</span></li>
                <li class="breadcrumb-item active"><span class="text-secondary">Fontes de Recurso</span></li>
            </ol>
        </nav>
    </div>

    @if(session('success'))
        <div class="alert alert-success mb-3">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger mb-3">
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="card bg-white rounded-10 border border-white mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
            <a href="{{ route('fontes.create') }}" 
               class="bg-transparent text-primary fs-16 border-0 p-0 text-decoration-none">
                + Nova Fonte de Recurso
            </a>

            <form class="table-src-form position-relative m-0" method="GET" action="{{ route('fontes.index') }}">
                <input type="text" class="form-control" name="q" value="{{ $q ?? '' }}"
                       placeholder="Buscar por código ou descrição...">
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
                            <th style="width:62px;"></th>
                            <th>ID</th>
                            <th>Código</th>
                            <th>Descrição</th>
                            <th>Tipo</th>
                            <th>Status</th>
                            <th class="text-end">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($fontes as $f)
                            <tr>
                                <td></td>
                                <td class="text-body">#{{ $f->id }}</td>
                                <td class="text-body">{{ $f->codigo }}</td>
                                <td class="text-body">{{ $f->descricao }}</td>
                                <td class="text-secondary">{{ ucfirst($f->tipo) }}</td>
                                <td>
                                    @php $isAtivo = $f->status === 'ativo'; @endphp
                                    <span class="fs-15 fw-normal d-inline-block default-badge 
                                        {{ $isAtivo ? 'text-success bg-success bg-opacity-10' : 'text-danger bg-danger bg-opacity-10' }}">
                                        {{ $isAtivo ? 'ATIVO' : 'INATIVO' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end" style="gap: 12px;">
                                        <a href="{{ route('fontes.edit', $f) }}" 
                                           class="bg-transparent p-0 border-0" 
                                           data-bs-toggle="tooltip" data-bs-title="Editar">
                                            <i class="material-symbols-outlined fs-16 fw-normal text-primary">edit</i>
                                        </a>
                                        <form action="{{ route('fontes.destroy', $f) }}" method="POST" class="d-inline" onsubmit="return confirm('Excluir esta fonte de recurso?')">
                                            @csrf @method('DELETE')
                                            <button class="bg-transparent p-0 border-0 hover-text-danger" data-bs-toggle="tooltip" data-bs-title="Excluir" type="submit">
                                                <i class="material-symbols-outlined fs-16 fw-normal text-body">delete</i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-secondary py-4">Nenhuma fonte encontrada.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

  <div class="d-flex justify-content-center justify-content-sm-between align-items-center text-center flex-wrap gap-2 showing-wrap pt-15 p-20">
    <span class="fs-15">
        @if ($fontes->total())
            Mostrando {{ $fontes->firstItem() }} a {{ $fontes->lastItem() }} de {{ $fontes->total() }} registros
        @else
            Mostrando 0 registros
        @endif
    </span>

    <nav class="custom-pagination" aria-label="Page navigation example">
        <ul class="pagination mb-0 justify-content-center">
            {{-- Botão anterior --}}
            <li class="page-item {{ $fontes->onFirstPage() ? 'disabled' : '' }}">
                <a class="page-link icon" href="{{ $fontes->previousPageUrl() ?? '#' }}" aria-label="Previous">
                    <i class="material-symbols-outlined">west</i>
                </a>
            </li>

            {{-- Links das páginas --}}
            @foreach ($fontes->getUrlRange(1, $fontes->lastPage()) as $page => $url)
                <li class="page-item {{ $page == $fontes->currentPage() ? 'active' : '' }}">
                    <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                </li>
            @endforeach

            {{-- Botão próximo --}}
            <li class="page-item {{ !$fontes->hasMorePages() ? 'disabled' : '' }}">
                <a class="page-link icon" href="{{ $fontes->nextPageUrl() ?? '#' }}" aria-label="Next">
                    <i class="material-symbols-outlined">east</i>
                </a>
            </li>
        </ul>
    </nav>
</div>

        </div>
    </div>
</div>
@endsection
