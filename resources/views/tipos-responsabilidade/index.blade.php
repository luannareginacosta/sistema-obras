@extends('layouts.template')

@section('content')
<div class="main-content-container overflow-hidden">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
    <h3 class="mb-0">Tipos de Responsabilidade</h3>

    <nav aria-label="breadcrumb">
      <ol class="breadcrumb align-items-center mb-0 lh-1">
        <li class="breadcrumb-item">
          <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
            <span class="text-body fs-14 hover">Dashboard</span>
          </a>
        </li>
        <li class="breadcrumb-item"><span>Obras</span></li>
        <li class="breadcrumb-item active" aria-current="page">
          <span class="text-secondary">Tipos de Responsabilidade</span>
        </li>
      </ol>
    </nav>
  </div>

  @if(session('ok')) <div class="alert alert-success">{{ session('ok') }}</div> @endif
  @if($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
  @endif

  <div class="card bg-white rounded-10 border border-white mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
      <a class="bg-transparent text-primary fs-16 border-0 p-0 text-decoration-none"
         href="{{ route('tipos-responsabilidade.create') }}">
        + Novo Tipo
      </a>

      <form class="table-src-form position-relative m-0" method="GET" action="{{ route('tipos-responsabilidade.index') }}">
        <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Pesquisar descrição...">
        <button class="src-btn position-absolute top-50 start-0 translate-middle-y bg-transparent p-0 border-0" type="submit">
          <span class="material-symbols-outlined">search</span>
        </button>
      </form>
    </div>

    <div class="default-table-area mx-minus-1">
      <div class="table-responsive">
        <table class="table align-middle w-100">
          <thead>
            <tr>
              <th scope="col" class="fw-medium">#</th>
              <th scope="col" class="fw-medium">Descrição</th>
              <th scope="col" class="fw-medium">Status</th>
              <th scope="col" class="fw-medium">Ação</th>
            </tr>
          </thead>
          <tbody>
            @forelse($tipos as $t)
              <tr>
                <td class="text-body">#{{ $t->id }}</td>
                <td class="text-body">{{ $t->descricao }}</td>
                <td>
                  <span class="{{ $t->ativo ? 'text-success bg-success' : 'text-secondary bg-secondary' }} bg-opacity-10 fs-15 fw-normal d-inline-block default-badge">
                    {{ $t->ativo ? 'Ativo' : 'Inativo' }}
                  </span>
                </td>
                <td>
                  <div class="d-flex justify-content-end" style="gap: 12px;">
                    <a class="bg-transparent p-0 border-0 hover-text-success" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Editar"
                       href="{{ route('tipos-responsabilidade.edit', $t) }}">
                      <i class="material-symbols-outlined fs-16 fw-normal text-body">edit</i>
                    </a>

                    <form method="POST" action="{{ route('tipos-responsabilidade.destroy', $t) }}"
                          onsubmit="return confirm('Excluir este tipo?');" class="d-inline">
                      @csrf @method('DELETE')
                      <button class="bg-transparent p-0 border-0 hover-text-danger" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Excluir">
                        <i class="material-symbols-outlined fs-16 fw-normal text-body">delete</i>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="4" class="text-center text-secondary py-4">Nenhum tipo encontrado.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

<div class="d-flex justify-content-center justify-content-sm-between align-items-center text-center flex-wrap gap-2 showing-wrap pt-15 p-20">
    @if(method_exists($tipos, 'total'))
        <span class="fs-15">
            Mostrando {{ $tipos->firstItem() ?? 0 }} a {{ $tipos->lastItem() ?? $tipos->count() }}
            de {{ $tipos->total() }} registros
        </span>

        <nav class="custom-pagination" aria-label="Page navigation example">
            <ul class="pagination mb-0 justify-content-center">
                {{-- Botão anterior --}}
                <li class="page-item {{ $tipos->onFirstPage() ? 'disabled' : '' }}">
                    <a class="page-link icon" href="{{ $tipos->appends(['q'=>request('q')])->previousPageUrl() ?? '#' }}" aria-label="Previous">
                        <i class="material-symbols-outlined">west</i>
                    </a>
                </li>

                {{-- Links das páginas --}}
                @foreach ($tipos->getUrlRange(1, $tipos->lastPage()) as $page => $url)
                    <li class="page-item {{ $page == $tipos->currentPage() ? 'active' : '' }}">
                        <a class="page-link" href="{{ $url }}&q={{ request('q') }}">{{ $page }}</a>
                    </li>
                @endforeach

                {{-- Botão próximo --}}
                <li class="page-item {{ !$tipos->hasMorePages() ? 'disabled' : '' }}">
                    <a class="page-link icon" href="{{ $tipos->appends(['q'=>request('q')])->nextPageUrl() ?? '#' }}" aria-label="Next">
                        <i class="material-symbols-outlined">east</i>
                    </a>
                </li>
            </ul>
        </nav>
    @else
        <span class="fs-15">Total: {{ $tipos->count() }}</span>
    @endif
</div>

    </div>
  </div>
</div>
@endsection
