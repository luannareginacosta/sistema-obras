@extends('layouts.template')

@section('content')
    @php
        $isEdit = isset($user);
        $title  = $isEdit ? 'Editar Usuário' : 'Novo Usuário';
        $action = $isEdit ? route('users.update', $user) : route('users.store');
        $vinculosAtuais = $isEdit ? $user->clientes : collect();
    @endphp

    <div class="main-content-container overflow-hidden">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0 fw-bold">{{ $title }}</h3>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Usuários</a></li>
                    <li class="breadcrumb-item active"><span class="text-secondary">{{ $isEdit ? 'Editar' : 'Criar' }}</span></li>
                </ol>
            </nav>
        </div>

        {{-- Importante: enctype para envio de arquivos --}}
        <form action="{{ $action }}" method="POST" enctype="multipart/form-data" id="userForm">
            @csrf
            @if($isEdit) @method('PUT') @endif

            <div class="row">
                {{-- COLUNA DA ESQUERDA: ACESSO E VÍNCULOS --}}
                <div class="col-lg-6">
                    <div class="card bg-white p-20 rounded-10 border border-white mb-4 shadow-sm h-100">
                        <h3 class="mb-20 fs-18 fw-bold text-primary"><i class="ri-shield-keyhole-line me-2"></i>Configuração de Acesso</h3>

                        <div class="row">
                            {{-- SELEÇÃO DE MUNICÍPIOS (MULTI-TENANT) --}}
                            <div class="col-lg-12 mb-4">
                                <label class="label fs-16 mb-2 text-dark fw-bold">Entidades / Municípios</label>
                                <div class="d-flex align-items-center gap-2 mb-3 p-2 bg-light border rounded-10">
                                    <select id="municipio_selector" class="form-select border-0 bg-transparent shadow-none fs-14">
                                        <option value="">Selecione um município...</option>
                                        @foreach($clientes as $c)
                                            <option value="{{ $c->id }}" data-nome="{{ $c->nome }}">{{ $c->nome }}</option>
                                        @endforeach
                                    </select>
                                    <button type="button" id="btn-add-municipio" class="btn btn-link text-primary p-0 me-2">
                                        <i class="ri-add-circle-fill fs-32"></i>
                                    </button>
                                </div>
                                <div id="municipios-container" class="d-flex flex-wrap align-items-center gap-2 border p-3 rounded-10 min-h-50">
                                    @if($vinculosAtuais->isEmpty())
                                        <span class="text-muted fs-14" id="msg-nenhum">Nenhum município selecionado</span>
                                    @endif
                                    @foreach($vinculosAtuais as $c)
                                        <div class="badge-tag d-flex align-items-center bg-white border border-secondary-subtle rounded-pill px-3 py-1 shadow-sm" data-id="{{ $c->id }}">
                                            <input type="hidden" name="clientes[]" value="{{ $c->id }}">
                                            <span class="fs-14 text-dark me-2">{{ $c->nome }}</span>
                                            <button type="button" class="btn-remove border-0 bg-transparent text-danger p-0">
                                                <i class="ri-close-circle-fill fs-18"></i>
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            {{-- PERMISSÃO --}}
                            <div class="col-lg-12 mb-4">
                                <label class="label fs-16 mb-2 text-dark fw-bold">Nível de Permissão Base *</label>
                                <select name="permissao" id="permissao_select" class="form-select border-secondary-subtle shadow-none" required>
                                    @php $permBase = $isEdit ? ($user->clientes->first()->pivot->permissao ?? 'usuario') : 'usuario'; @endphp
                                    <option value="usuario" @selected(old('permissao', $permBase) == 'usuario')>Usuário Operacional</option>
                                    <option value="admin" @selected(old('permissao', $permBase) == 'admin')>Administrador</option>
                                    <option value="leitor" @selected(old('permissao', $permBase) == 'leitor')>Apenas Leitura</option>
                                </select>
                            </div>

                            {{-- TIPO PERFIL --}}
                            <div class="col-lg-12 mb-0">
                                <label class="label fs-16 mb-2 d-block text-dark fw-bold">Tipo de Perfil (Rótulo na Lista)</label>
                                @php $tipo = old('VTipoUser', $user->VTipoUser ?? 'S'); @endphp
                                <div class="btn-group w-100 shadow-sm" role="group">
                                    <button type="button" class="btn {{ $tipo === 'S' ? 'btn-primary text-white' : 'btn-outline-primary' }}" id="btn-servidor" style="width: 33.3%;">Servidor</button>
                                    <button type="button" class="btn {{ $tipo === 'A' ? 'btn-danger text-white' : 'btn-outline-danger' }}" id="btn-admin" style="width: 33.3%;">Admin</button>
                                    <button type="button" class="btn {{ $tipo === 'E' ? 'btn-success text-white' : 'btn-outline-success' }}" id="btn-empresa" style="width: 33.3%;">Empresa</button>
                                </div>
                                <input type="hidden" name="VTipoUser" id="VTipoUser" value="{{ $tipo }}">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- COLUNA DA DIREITA: IDENTIFICAÇÃO E FOTO --}}
                <div class="col-lg-6">
                    <div class="card bg-white p-20 rounded-10 border border-white mb-4 shadow-sm h-100">
                        <h3 class="mb-20 fs-18 fw-bold text-primary"><i class="ri-user-settings-line me-2"></i>Identificação</h3>
                        <div class="row">
                            <div class="col-lg-12 mb-3">
                                <label class="label fs-16 mb-2">Nome Completo *</label>
                                <input type="text" name="name" class="form-control shadow-none" value="{{ old('name', $user->name ?? '') }}" required>
                            </div>
                            <div class="col-lg-12 mb-3">
                                <label class="label fs-16 mb-2">E-mail de Login *</label>
                                <input type="email" name="email" class="form-control shadow-none" value="{{ old('email', $user->email ?? '') }}" required>
                            </div>
                            <div class="col-lg-6 mb-3">
                                <label class="label fs-16 mb-2">Senha {{ $isEdit ? '(vazio p/ manter)' : '*' }}</label>
                                <input type="password" name="password" class="form-control shadow-none" {{ $isEdit ? '' : 'required' }}>
                            </div>
                            <div class="col-lg-6 mb-3">
                                <label class="label fs-16 mb-2">Confirmar Senha</label>
                                <input type="password" name="password_confirmation" class="form-control shadow-none" {{ $isEdit ? '' : 'required' }}>
                            </div>

                            {{-- PREVIEW DA FOTO --}}
                            <div class="col-lg-12 mt-2">
                                <label class="label fs-16 mb-2">Foto / Avatar</label>
                                <div class="d-flex align-items-center gap-3 p-3 border rounded-10 bg-light bg-opacity-50">
                                    <div class="position-relative">
                                        <img id="preview-foto"
                                             src="{{ ($isEdit && $user->photo) ? Storage::url($user->photo) : asset('assets/images/admin.png') }}"
                                             style="width: 70px; height: 70px; object-fit: cover; border-radius: 50%; border: 2px solid #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                    </div>
                                    <div class="flex-grow-1">
                                        <input type="file" name="photo" id="input-foto" class="form-control form-control-sm shadow-none" accept="image/*">
                                        <small class="text-muted d-block mt-1">Formatos: JPG ou PNG. Máx 2MB.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-12 mt-4 mb-5 text-end">
                    <hr>
                    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary px-4 me-2">Cancelar</a>
                    <button type="submit" class="btn btn-primary px-5 fw-bold text-white">
                        <i class="ri-save-line me-1"></i> {{ $isEdit ? 'Atualizar Usuário' : 'Salvar Usuário' }}
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // ELEMENTOS DO TIPO DE PERFIL
            const btnServ = document.getElementById('btn-servidor');
            const btnAdmin = document.getElementById('btn-admin');
            const btnEmp  = document.getElementById('btn-empresa');
            const inputTipo = document.getElementById('VTipoUser');
            const selectPerm = document.getElementById('permissao_select');

            // FUNÇÃO PARA TROCAR CORES DOS BOTÕES
            function setTipo(v){
                inputTipo.value = v;
                btnServ.className = v === 'S' ? 'btn btn-primary text-white' : 'btn btn-outline-primary';
                btnAdmin.className = v === 'A' ? 'btn btn-danger text-white' : 'btn btn-outline-danger';
                btnEmp.className = v === 'E' ? 'btn btn-success text-white' : 'btn btn-outline-success';
            }

            // SINCRONIZA SELECT -> BOTÕES
            selectPerm.addEventListener('change', function() {
                if(this.value === 'admin') setTipo('A');
                else if(this.value === 'usuario') setTipo('S');
            });

            // SINCRONIZA BOTÕES -> SELECT
            btnServ.onclick = () => { setTipo('S'); selectPerm.value = 'usuario'; };
            btnAdmin.onclick = () => { setTipo('A'); selectPerm.value = 'admin'; };
            btnEmp.onclick = () => setTipo('E');

            // PREVIEW DA FOTO EM TEMPO REAL
            const inputFoto = document.getElementById('input-foto');
            const imgPreview = document.getElementById('preview-foto');
            inputFoto.onchange = evt => {
                const [file] = inputFoto.files;
                if (file) {
                    imgPreview.src = URL.createObjectURL(file);
                }
            }

            // LÓGICA DE MUNICÍPIOS (TAGS)
            const btnAdd = document.getElementById('btn-add-municipio');
            const selector = document.getElementById('municipio_selector');
            const container = document.getElementById('municipios-container');
            const msgNenhum = document.getElementById('msg-nenhum');

            btnAdd.onclick = () => {
                const id = selector.value;
                const nome = selector.options[selector.selectedIndex].getAttribute('data-nome');
                if(!id || container.querySelector(`[data-id="${id}"]`)) return;

                if(msgNenhum) msgNenhum.remove();

                const html = `
                    <div class="badge-tag d-flex align-items-center bg-white border border-secondary-subtle rounded-pill px-3 py-1 shadow-sm" data-id="${id}">
                        <input type="hidden" name="clientes[]" value="${id}">
                        <span class="fs-14 text-dark me-2">${nome}</span>
                        <button type="button" class="btn-remove border-0 bg-transparent text-danger p-0 lh-1">
                            <i class="ri-close-circle-fill fs-18"></i>
                        </button>
                    </div>`;
                container.insertAdjacentHTML('beforeend', html);
                selector.value = "";
            };

            container.addEventListener('click', (e) => {
                if(e.target.closest('.btn-remove')) {
                    e.target.closest('.badge-tag').remove();
                }
            });
        });
    </script>
@endsection
