@extends('layouts.template')

@section('content')
    @php
        $isEdit = $cliente->exists;
        $title  = $isEdit ? 'Gerenciar Base' : 'Nova Base e Usuário Mestre';
        $action = $isEdit ? route('clientes.update', $cliente) : route('clientes.store');
        $method = $isEdit ? 'PUT' : 'POST';
    @endphp

    <div class="main-content-container overflow-hidden">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0 fw-bold">{{ $title }}</h3>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none"><i class="ri-home-8-line fs-15 text-primary me-1"></i>Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('clientes.index') }}" class="text-decoration-none">Bases</a></li>
                    <li class="breadcrumb-item active"><span>{{ $isEdit ? 'Gerenciar' : 'Criar' }}</span></li>
                </ol>
            </nav>
        </div>

        <div class="row">
            {{-- FORMULÁRIO PRINCIPAL --}}
            <div class="col-lg-8">
                <div class="card bg-white p-20 rounded-10 border border-white mb-4 shadow-sm">
                    <h3 class="mb-20">Dados do Município & Identidade</h3>

                    <form action="{{ $action }}" method="POST" enctype="multipart/form-data" novalidate>
                        @csrf
                        @if($isEdit) @method('PUT') @endif

                        <div class="row">
                            <div class="col-lg-12 mb-20">
                                <label class="label fs-16 mb-2">Nome da Prefeitura / Base *</label>
                                <div class="form-floating">
                                    <input type="text" name="nome" class="form-control" value="{{ old('nome', $cliente->nome) }}" placeholder="Ex: Prefeitura de Pacatuba" required>
                                    <label>Digite o nome da prefeitura *</label>
                                </div>
                            </div>

                            <div class="col-lg-6 mb-20">
                                <label class="label fs-16 mb-2">Identificador (Rota) *</label>
                                <input type="text" name="rota" class="form-control" value="{{ old('rota', $cliente->rota) }}" required>
                            </div>

                            <div class="col-lg-6 mb-20">
                                <label class="label fs-16 mb-2 text-primary">Cor Principal</label>
                                <input type="color" name="cor_principal" class="form-control form-control-color w-100 shadow-none" value="{{ old('cor_principal', $cliente->cor_principal ?? '#2E6AF7') }}">
                            </div>

                            <div class="col-lg-6 mb-20">
                                <label class="label fs-16 mb-2">Logo</label>
                                <input type="file" name="logo" class="form-control">
                            </div>

                            <div class="col-lg-6 mb-20">
                                <label class="label fs-16 mb-2">Status</label>
                                <select name="status" class="form-select">
                                    <option value="ativo" @selected($cliente->status == 'ativo')>Ativo</option>
                                    <option value="bloqueado" @selected($cliente->status == 'bloqueado')>Bloqueado</option>
                                </select>
                            </div>

                            {{-- SEÇÃO ADMIN MESTRE (APENAS NO NOVO) --}}
                            @if(!$isEdit)
                                <div class="col-12 mt-3"><h3 class="mb-20 text-primary border-top pt-4">Criar Usuário Master</h3></div>
                                <div class="col-lg-12 mb-20">
                                    <label class="label fs-16 mb-2">Nome do Administrador</label>
                                    <input type="text" name="name_admin" class="form-control" placeholder="Nome Completo">
                                </div>
                                <div class="col-lg-6 mb-20">
                                    <label class="label fs-16 mb-2">E-mail</label>
                                    <input type="email" name="email_admin" class="form-control" placeholder="admin@municipio.com">
                                </div>
                                <div class="col-lg-6 mb-20">
                                    <label class="label fs-16 mb-2">Senha Inicial</label>
                                    <input type="password" name="password_admin" class="form-control" placeholder="Mínimo 6 dígitos">
                                </div>
                            @endif

                            <div class="col-lg-12 mt-4">
                                <button type="submit" class="btn btn-primary fw-normal text-white px-4">Salvar Configurações</button>
                                <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary px-4">Voltar</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- COLUNA LATERAL: VÍNCULO DE USUÁRIOS --}}
            <div class="col-lg-4">
                @if($isEdit)
                    {{-- CARD PARA VINCULAR NOVO --}}
                    <div class="card bg-white p-20 rounded-10 border border-white mb-4 shadow-sm">
                        <h3 class="mb-20 text-primary fs-18">Vincular Usuário Existente</h3>
                        <form action="{{ route('clientes.vincular', $cliente) }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label class="label fs-14 mb-2">Selecionar Usuário</label>
                                <select name="user_id" class="form-select select2">
                                    <option value="">Escolha um usuário...</option>
                                    @foreach($usuariosDisponiveis as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="label fs-14 mb-2">Permissão nesta Base</label>
                                <select name="permissao" class="form-select">
                                    <option value="usuario">Usuário Comum</option>
                                    <option value="admin">Administrador</option>
                                    <option value="leitor">Apenas Leitura</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-success w-100 text-white fw-bold">VINCULAR AGORA</button>
                        </form>
                    </div>

                    {{-- LISTA DE JÁ VINCULADOS --}}
                    <div class="card bg-white p-20 rounded-10 border border-white shadow-sm">
                        <h3 class="mb-20 fs-18">Usuários com Acesso</h3>
                        <div class="list-group list-group-flush">
                            @foreach($cliente->usuarios as $user)
                                <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-bold fs-14">{{ $user->name }}</div>
                                        <div class="text-muted fs-12 text-uppercase">{{ $user->pivot->permissao }}</div>
                                    </div>
                                    <i class="ri-checkbox-circle-fill text-success"></i>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="card bg-light p-20 rounded-10 border border-white text-center">
                        <i class="ri-information-line fs-40 text-muted"></i>
                        <p class="mt-3 fs-14">Salve a base primeiro para poder vincular outros usuários existentes.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
