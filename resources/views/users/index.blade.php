@extends('layouts.template')

@section('content')
    <div class="main-content-container overflow-hidden">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0">Usuários</h3>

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
                        <span class="text-secondary">Usuários</span>
                    </li>
                </ol>
            </nav>
        </div>

        {{-- ALERTAS --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                <i class="ri-check-line me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        @endif

        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
                <form method="GET" action="{{ route('users.index') }}" class="table-src-form position-relative m-0">
                    <input type="text" class="form-control w-350" name="q" value="{{ request('q') }}" placeholder="Buscar por nome ou e-mail...">
                    <button class="src-btn position-absolute top-50 start-0 translate-middle-y bg-transparent p-0 border-0" type="submit">
                        <span class="material-symbols-outlined">search</span>
                    </button>
                </form>

                <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm text-white px-3">
                    <i class="ri-add-line"></i> Novo Usuário
                </a>
            </div>

            <div class="default-table-area mx-minus-1 table-contact-list">
                <div class="table-responsive">
                    <table class="table align-middle w-100">
                        <thead>
                        <tr>
                            <th scope="col" class="fw-medium">Nome / CPF</th>
                            <th scope="col" class="fw-medium">E-mail</th>
                            <th scope="col" class="fw-medium text-center">Tipo</th>
                            <th scope="col" class="fw-medium">Cadastro</th>
                            <th scope="col" class="fw-medium text-end">Ação</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($users as $u)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="flex-shrink-0">
                                            <img
                                                src="{{ $u->photo ? Storage::url($u->photo) : asset('assets/images/admin.png') }}"
                                                class="rounded-circle"
                                                style="width:40px;height:40px;object-fit:cover; border: 1px solid #eee;"
                                                alt="{{ $u->name }}">
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h4 class="fw-medium fs-15 mb-0">{{ $u->name }}</h4>
                                            <span class="fs-12 text-muted">{{ $u->cpf ?? 'Sem CPF' }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="text-body fs-14">{{ $u->email }}</td>

                                <td class="text-center">
                                    @switch($u->VTipoUser)
                                        @case('A')
                                            <span class="badge bg-danger-subtle text-danger px-3 py-2 rounded-3">Administrador</span>
                                            @break
                                        @case('S')
                                            <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-3">Servidor</span>
                                            @break
                                        @case('E')
                                            <span class="badge bg-success-subtle text-success px-3 py-2 rounded-3">Empresa</span>
                                            @break
                                        @case('C')
                                            <span class="badge bg-info-subtle text-info px-3 py-2 rounded-3">Cidadão</span>
                                            @break
                                        @default
                                            <span class="badge bg-secondary-subtle text-secondary px-3 py-2 rounded-3">—</span>
                                    @endswitch
                                </td>

                                <td class="text-body fs-14">
                                    {{ optional($u->created_at)->format('d/m/Y') }}
                                </td>

                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="{{ route('users.edit', $u) }}" class="btn btn-outline-primary btn-sm border-0" data-bs-toggle="tooltip" title="Editar">
                                            <i class="ri-edit-line fs-18"></i>
                                        </a>
                                        <form action="{{ route('users.destroy', $u) }}" method="POST" class="d-inline" onsubmit="return confirm('Deseja realmente excluir este usuário?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm border-0" data-bs-toggle="tooltip" title="Excluir" type="submit">
                                                <i class="ri-delete-bin-line fs-18"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-secondary py-5">
                                    <i class="ri-user-search-line fs-40 d-block mb-2"></i>
                                    Nenhum usuário encontrado.
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Paginação --}}
                <div class="d-flex justify-content-center justify-content-sm-between align-items-center text-center flex-wrap gap-2 showing-wrap pt-15 p-20 border-top">
                    <span class="fs-14 text-muted">
                        @if ($users->total())
                            Exibindo <strong>{{ $users->firstItem() }}</strong> a <strong>{{ $users->lastItem() }}</strong> de <strong>{{ $users->total() }}</strong> registros
                        @else
                            Nenhum registro encontrado
                        @endif
                    </span>

                    <nav class="custom-pagination">
                        {{ $users->links('pagination::bootstrap-5') }}
                    </nav>
                </div>
            </div>
        </div>
    </div>
@endsection
