@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Str;
        // Filtro simples para ícones de categoria
        $getIcon = fn($cat) => $cat === 'fisica' ? 'ri-user-line' : 'ri-building-line';
    @endphp

    <div class="main-content-container overflow-hidden">
        {{-- HEADER E BREADCRUMB --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0 fw-bold">Gestão de Pessoas e Empresas</h3>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary fs-14">Cadastros</span>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary fs-14">Pessoas</span>
                    </li>
                </ol>
            </nav>
        </div>

        {{-- CARDS DE RESUMO (KPIs) --}}
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                    <div class="card-body p-20 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary fs-14 fw-medium text-uppercase">Total Registros</div>
                            <h2 class="fs-24 fw-bold my-1 text-dark">{{ $agentes->total() }}</h2>
                            <div class="fs-13 text-muted">Base de dados unificada</div>
                        </div>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary bg-opacity-10" style="width:50px;height:50px;">
                            <i class="ri-group-line fs-24 text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Adicione outros KPIs aqui se o seu controller enviar os dados --}}
        </div>

        {{-- FILTROS AVANÇADOS --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="p-20">
                <form method="GET" action="{{ route('agentes.index') }}">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Busca Rápida</label>
                            <input type="text" name="q" class="form-control shadow-none" placeholder="Nome, CPF/CNPJ, E-mail ou Matrícula..." value="{{ $q ?? '' }}">
                        </div>

                        <div class="col-md-3">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Tipo de Perfil</label>
                            <select name="tipo" class="form-select shadow-none">
                                <option value="">Todos</option>
                                <option value="servidor" @selected(request('tipo') == 'servidor')>Servidor</option>
                                <option value="contratado" @selected(request('tipo') == 'contratado')>Contratado</option>
                                <option value="empresa" @selected(request('tipo') == 'empresa')>Empresa</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary w-100 fw-bold py-2 text-white" style="height: 44px; border-radius: 8px;">
                                    <i class="ri-filter-fill me-1"></i> Filtrar
                                </button>
                                <a href="{{ route('agentes.index') }}" class="btn btn-light border d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px; border-radius: 8px;" title="Limpar Filtros">
                                    <i class="ri-refresh-line"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- ALERTAS --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-left: 5px solid #00C57B;">
                <i class="ri-checkbox-circle-line me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        {{-- LISTAGEM --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
                <h4 class="mb-0 fs-18 fw-bold text-dark">Relação de Pessoas e Fornecedores</h4>

                <div class="d-flex align-items-center gap-3">
                    <a href="{{ route('agentes.create') }}" class="bg-transparent text-primary fs-14 border-0 p-0 text-decoration-none fw-medium d-flex align-items-center gap-1">
                        <span class="material-symbols-outlined fs-20">person_add</span> Nova Pessoa
                    </a>
                </div>
            </div>

            <div class="default-table-area mx-minus-1">
                <div class="table-responsive">
                    <table class="table align-middle w-100 mb-0">
                        <thead>
                        <tr>
                            <th scope="col" class="fw-medium ps-20 text-secondary fs-12 text-uppercase">ID</th>
                            <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Nome / Perfil</th>
                            <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Documento / Contato</th>
                            <th scope="col" class="fw-medium text-center text-secondary fs-12 text-uppercase">Status</th>
                            <th scope="col" class="fw-medium text-end pe-20 text-secondary fs-12 text-uppercase">Ações</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($agentes as $a)
                            @php $isAtivo = $a->status === 'ativo'; @endphp
                            <tr>
                                <td class="ps-20 text-body fs-12">#{{ $a->id }}</td>
                                <td>
                                    <div class="text-primary fw-bold fs-14">{{ $a->nome }}</div>
                                    <div class="fs-11 text-muted text-uppercase">
                                        <i class="{{ $getIcon($a->categoria) }} me-1"></i>
                                        {{ $a->tipo }} • {{ $a->categoria }}
                                    </div>
                                </td>
                                <td>
                                    <div class="text-dark fs-12 fw-medium">
                                        <i class="ri-file-list-3-line text-primary me-1"></i>
                                        {{ $a->categoria === 'fisica' ? ($a->cpf ?? '—') : ($a->cnpj ?? '—') }}
                                    </div>
                                    <div class="text-muted fs-11">
                                        <i class="ri-mail-line me-1"></i>{{ $a->email ?? 'Sem e-mail' }}
                                    </div>
                                </td>
                                <td class="text-center">
                                        <span class="fs-11 fw-bold d-inline-block px-3 py-1 border-0 {{ $isAtivo ? 'text-success bg-success bg-opacity-10' : 'text-danger bg-danger bg-opacity-10' }}" style="border-radius: 20px;">
                                            {{ $isAtivo ? 'ATIVO' : 'INATIVO' }}
                                        </span>
                                </td>
                                <td class="pe-20 text-end">
                                    <div class="d-flex justify-content-end" style="gap: 12px;">
                                        <a href="{{ route('relatorios.agente.individual', $a->id) }}" title="Relatório individual">
                                            <i class="material-symbols-outlined fs-18 text-secondary">description</i>
                                        </a>
                                        <a href="{{ route('agentes.edit', $a) }}" title="Editar">
                                            <i class="material-symbols-outlined fs-18 text-primary">edit</i>
                                        </a>

                                        <form action="{{ route('agentes.toggleStatus', $a) }}" method="POST" class="d-inline">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="bg-transparent border-0 p-0" title="Alternar Status">
                                                <i class="material-symbols-outlined fs-18 {{ $isAtivo ? 'text-warning' : 'text-success' }}">
                                                    {{ $isAtivo ? 'toggle_off' : 'toggle_on' }}
                                                </i>
                                            </button>
                                        </form>

                                        <form action="{{ route('agentes.destroy', $a) }}" method="POST" class="d-inline" onsubmit="return confirm('Excluir este registro permanentemente?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="bg-transparent border-0 p-0">
                                                <i class="material-symbols-outlined fs-18 text-body">delete</i>
                                            </button>
                                        </form>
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

            {{-- RODAPÉ DE PAGINAÇÃO --}}
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-20 border-top bg-light bg-opacity-25">
                @if($agentes->total() > 0)
                    <span class="fs-14 text-body">
                        Exibindo <b>{{ $agentes->firstItem() }}</b> a <b>{{ $agentes->lastItem() }}</b> de <b>{{ $agentes->total() }}</b> registros
                    </span>
                    <div class="pagination-area">
                        {{ $agentes->appends(request()->query())->links() }}
                    </div>
                @else
                    <span class="fs-14 text-muted">Nenhum registro para exibir.</span>
                @endif
            </div>
        </div>
    </div>
@endsection
