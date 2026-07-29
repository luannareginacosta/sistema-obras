@extends('layouts.template')
@section('content')
    <div class="main-content-container overflow-hidden">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0">Usuários Online</h3>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item active"><span>Usuários</span></li>
                    <li class="breadcrumb-item active"><span class="text-secondary">Monitoramento Online</span></li>
                </ol>
            </nav>
        </div>

        <div class="card bg-white rounded-10 border border-white mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
                {{-- Formulário de Busca --}}
                <form method="GET" action="{{ route('users.logados') }}" class="table-src-form position-relative m-0">
                    <input type="text"
                           class="form-control w-350 ps-5"
                           name="q"
                           value="{{ request('q') }}"
                           placeholder="Buscar por nome ou e-mail...">
                    <i class="ri-search-line position-absolute top-50 start-0 translate-middle-y ms-3 fs-18 text-muted"></i>
                </form>

                <div class="fs-15 text-secondary">
                    Atividade nos últimos 10 min: <strong class="text-dark">{{ $users->total() }}</strong>
                </div>
            </div>

            <div class="default-table-area mx-minus-1">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                        <tr class="text-muted">
                            <th class="fw-medium ps-20">Usuário</th>
                            <th class="fw-medium">Perfil</th>
                            <th class="fw-medium">E-mail</th>
                            <th class="fw-medium">Login em</th>
                            <th class="fw-medium">Última Atividade</th>
                            <th class="fw-medium text-end pe-20">Ações</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($users as $u)
                            <tr>
                                <td class="ps-20">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-shrink-0">
                                            <img
                                                src="{{ $u->photo ? Storage::url($u->photo) : asset('assets/images/admin.png') }}"
                                                class="rounded-circle border"
                                                style="width:40px;height:40px;object-fit:cover;"
                                                alt="{{ $u->name }}">
                                        </div>
                                        <div class="flex-grow-1 ms-3">
                                            <h4 class="fw-semibold fs-15 mb-0 text-dark">{{ $u->name }}</h4>
                                            <small class="text-muted">ID: #{{ $u->id }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if($u->VTipoUser === 'S')
                                        <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-medium">
                                            <i class="ri-shield-user-line me-1"></i> Servidor
                                        </span>
                                    @elseif($u->VTipoUser === 'E')
                                        <span class="badge bg-info bg-opacity-10 text-info px-3 py-2 rounded-pill fw-medium">
                                            <i class="ri-community-line me-1"></i> Empresa
                                        </span>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary px-3 py-2 rounded-pill fw-medium">
                                            Outro
                                        </span>
                                    @endif
                                </td>
                                <td class="text-body fs-14">{{ $u->email }}</td>
                                <td class="text-body fs-14">
                                    <span class="text-dark fw-medium">
                                        {{ $u->login_at ? $u->login_at->format('d/m H:i') : '—' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="dot bg-success me-2 animate-pulse"></span>
                                        <span class="text-success fw-medium fs-14">
                                            {{ $u->last_activity ? $u->last_activity->diffForHumans() : 'Agora' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="text-end pe-20">
                                    <div class="dropdown">
                                        <button class="btn btn-light btn-sm dropdown-toggle border-0" type="button" data-bs-toggle="dropdown">
                                            Opções
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                            <li><a class="dropdown-item py-2" href="{{ route('users.edit', $u->id) }}"><i class="ri-edit-line me-2"></i> Editar Perfil</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form action="{{ route('users.destroy', $u->id) }}" method="POST" onsubmit="return confirm('Deseja realmente remover este usuário?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="dropdown-item py-2 text-danger"><i class="ri-delete-bin-line me-2"></i> Encerrar Acesso</button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <div class="mb-3">
                                        <i class="ri-user-unfollow-line fs-45 text-muted opacity-50"></i>
                                    </div>
                                    <h5 class="text-secondary fw-normal">Nenhum usuário online no momento.</h5>
                                    <p class="text-muted small">A lista é atualizada automaticamente com base na atividade recente.</p>
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Paginação --}}
                @if (method_exists($users, 'links'))
                    <div class="d-flex justify-content-between align-items-center p-20 border-top">
                    <span class="fs-14 text-muted">
                        Exibindo {{ $users->firstItem() }} de {{ $users->total() }} registros
                    </span>
                        <div class="custom-pagination">
                            {{ $users->withQueryString()->links() }}
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <style>
        /* Efeito de pulsação para o indicador online */
        .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
        }
        .animate-pulse {
            box-shadow: 0 0 0 rgba(40, 167, 69, 0.4);
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(40, 167, 69, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(40, 167, 69, 0); }
        }
        .default-table-area .table thead tr th {
            background-color: #f8f9fa;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 0.5px;
            padding-top: 15px;
            padding-bottom: 15px;
        }
    </style>
@endsection
