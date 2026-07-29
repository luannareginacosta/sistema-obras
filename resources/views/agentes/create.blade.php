@extends('layouts.template')
@section('content')
    @php
        $isEdit = isset($agente);
        $title  = $isEdit ? 'Editar Agente' : 'Novo Agente';
        $action = $isEdit ? route('agentes.update', $agente) : route('agentes.store');
        $method = $isEdit ? 'PUT' : 'POST';
    @endphp

    <div class="main-content-container overflow-hidden">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0">{{ $title }}</h3>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item"><a href="{{ route('agentes.index') }}" class="text-decoration-none">Agentes</a></li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary">{{ $isEdit ? 'Editar' : 'Criar' }}</span>
                    </li>
                </ol>
            </nav>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <div class="card bg-white p-20 rounded-10 border border-white mb-4 shadow-sm">
                    <h3 class="mb-20">Dados do Agente</h3>

                    @if ($errors->any())
                        <div class="alert alert-danger mb-3">
                            <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <form action="{{ $action }}" method="POST" id="formAgente" novalidate>
                        @csrf
                        @if($method !== 'POST') @method($method) @endif

                        <div class="row">
                            {{-- Seleção de Categoria - O Gatilho --}}
                            <div class="col-lg-6">
                                <div class="mb-20">
                                    <label class="label fs-16 mb-2 fw-bold">Categoria *</label>
                                    <select name="categoria" id="categoriaSelector" class="form-select @error('categoria') is-invalid @enderror" required>
                                        @php
                                            /**
                                             * Ordem de prioridade:
                                             * 1. old('categoria') -> Caso o formulário volte com erro de validação
                                             * 2. $agente->categoria -> Caso seja uma edição de agente existente
                                             * 3. $categoriaDefault -> Caso seja um novo cadastro vindo do menu (PF ou PJ)
                                             * 4. 'fisica' -> O padrão absoluto se nada acima existir
                                             */
                                            $catAtiva = old('categoria', $agente->categoria ?? $categoriaDefault ?? 'fisica');
                                        @endphp

                                        <option value="fisica"   {{ $catAtiva == 'fisica' ? 'selected' : '' }}>Pessoa Física</option>
                                        <option value="juridica" {{ $catAtiva == 'juridica' ? 'selected' : '' }}>Pessoa Jurídica (Empresa)</option>
                                    </select>
                                    @error('categoria') <small class="text-danger">{{ $message }}</small> @enderror
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="mb-20">
                                    <label class="label fs-16 mb-2 fw-bold">Tipo</label>
                                    <select name="tipo" class="form-select @error('tipo') is-invalid @enderror" required>
                                        @php $tipo = old('tipo', $agente->tipo ?? 'servidor'); @endphp
                                        <option value="servidor"   {{ $tipo=='servidor'?'selected':'' }}>Servidor</option>
                                        <option value="contratado" {{ $tipo=='contratado'?'selected':'' }}>Contratado</option>
                                        <option value="empresa"    {{ $tipo=='empresa'?'selected':'' }}>Empresa</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-lg-12">
                                <div class="mb-20">
                                    <label class="label fs-16 mb-2 fw-bold" id="labelNome">Nome Completo *</label>
                                    <input type="text" name="nome" class="form-control @error('nome') is-invalid @enderror"
                                           value="{{ old('nome', $agente->nome ?? '') }}" placeholder="Digite o nome..." required>
                                </div>
                            </div>

                            {{-- Campos exclusivos de Pessoa Física --}}
                            <div class="col-lg-6 group-fisica">
                                <div class="mb-20">
                                    <label class="label fs-16 mb-2 fw-bold">CPF</label>
                                    <input type="text" name="cpf" class="form-control" value="{{ old('cpf', $agente->cpf ?? '') }}" placeholder="000.000.000-00">
                                </div>
                            </div>

                            <div class="col-lg-6 group-fisica">
                                <div class="mb-20">
                                    <label class="label fs-16 mb-2 fw-bold">Ocupação</label>
                                    <select name="id_ocupacao" class="form-select">
                                        <option value="">— Selecione —</option>
                                        @foreach($ocupacoes as $o)
                                            <option value="{{ $o->id }}" {{ old('id_ocupacao', $agente->id_ocupacao ?? '') == $o->id ? 'selected' : '' }}>
                                                {{ $o->nome }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-lg-6 group-fisica">
                                <div class="mb-20">
                                    <label class="label fs-16 mb-2 fw-bold">Matrícula</label>
                                    <input type="text" name="matricula" class="form-control" value="{{ old('matricula', $agente->matricula ?? '') }}">
                                </div>
                            </div>

                            {{-- Campos exclusivos de Pessoa Jurídica --}}
                            <div class="col-lg-12 group-juridica d-none">
                                <div class="mb-20">
                                    <label class="label fs-16 mb-2 fw-bold">CNPJ</label>
                                    <input type="text" name="cnpj" class="form-control" value="{{ old('cnpj', $agente->cnpj ?? '') }}" placeholder="00.000.000/0000-00">
                                </div>
                            </div>

                            <hr class="my-3">

                            {{-- Contato e Outros (Comum a ambos) --}}
                            <div class="col-lg-6">
                                <div class="mb-20">
                                    <label class="label fs-16 mb-2">E-mail</label>
                                    <input type="email" name="email" class="form-control" value="{{ old('email', $agente->email ?? '') }}">
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="mb-20">
                                    <label class="label fs-16 mb-2">Telefone</label>
                                    <input type="text" name="telefone" class="form-control" value="{{ old('telefone', $agente->telefone ?? '') }}">
                                </div>
                            </div>

                            <div class="col-lg-12">
                                <div class="mb-20">
                                    <label class="label fs-16 mb-2">Endereço</label>
                                    <textarea name="endereco" class="form-control" rows="2">{{ old('endereco', $agente->endereco ?? '') }}</textarea>
                                </div>
                            </div>

                            <div class="col-lg-4">
                                <div class="mb-20">
                                    <label class="label fs-16 mb-2">Data Início</label>
                                    <input type="date" name="data_inicio" class="form-control" value="{{ old('data_inicio', $agente->data_inicio ?? '') }}">
                                </div>
                            </div>

                            <div class="col-lg-4">
                                <div class="mb-20">
                                    <label class="label fs-16 mb-2">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="ativo" {{ (old('status', $agente->status ?? '') == 'ativo') ? 'selected' : '' }}>Ativo</option>
                                        <option value="inativo" {{ (old('status', $agente->status ?? '') == 'inativo') ? 'selected' : '' }}>Inativo</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-lg-12 mt-3">
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary text-white px-4">
                                        <i class="ri-save-line"></i> {{ $isEdit ? 'Atualizar Agente' : 'Salvar Agente' }}
                                    </button>
                                    <a href="{{ route('agentes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card bg-light p-20 rounded-10 border-0">
                    <h3 class="fs-18 mb-20">Informação</h3>
                    <p class="fs-14 lh-1-6">
                        A alteração da <strong>Categoria</strong> ajusta automaticamente os campos necessários para o cadastro.
                    </p>
                    <ul class="fs-14 ps-3">
                        <li><b>Física:</b> Exige CPF e permite vínculo com Ocupação.</li>
                        <li><b>Jurídica:</b> Focada em empresas (Razão Social e CNPJ).</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    {{-- SCRIPT PARA ALTERNAR CAMPOS --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const selector = document.getElementById('categoriaSelector');
            const groupFisica = document.querySelectorAll('.group-fisica');
            const groupJuridica = document.querySelectorAll('.group-juridica');
            const labelNome = document.getElementById('labelNome');

            function toggleFields() {
                if (selector.value === 'fisica') {
                    groupFisica.forEach(el => el.classList.remove('d-none'));
                    groupJuridica.forEach(el => el.classList.add('d-none'));
                    labelNome.innerText = 'Nome Completo *';
                } else {
                    groupFisica.forEach(el => el.classList.add('d-none'));
                    groupJuridica.forEach(el => el.classList.remove('d-none'));
                    labelNome.innerText = 'Razão Social *';
                }
            }

            selector.addEventListener('change', toggleFields);
            toggleFields(); // Executa ao carregar (importante para Edição)
        });
    </script>

@endsection
