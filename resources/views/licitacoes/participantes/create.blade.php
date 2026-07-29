@extends('layouts.template')

@section('content')
    @php
        use App\Models\LicitacaoParticipante;

        $isEdit = isset($participante) && $participante instanceof LicitacaoParticipante && $participante->exists;

        $action = $isEdit
            ? route('licitacoes.participantes.update', [$licitacao, $participante])
            : route('licitacoes.participantes.store',  $licitacao);

        $oldOr = function($key, $default=null) use ($participante) {
            return old($key, $participante->{$key} ?? $default);
        };
    @endphp

    <div class="main-content-container overflow-hidden">

        {{-- Header + Breadcrumb --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0">{{ $isEdit ? "Editar Participante #{$participante->id}" : 'Novo Participante' }}</h3>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('licitacoes.index') }}" class="text-decoration-none">Licitações</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('licitacoes.participantes.index', $licitacao) }}" class="text-decoration-none">
                            Participantes
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary">{{ $isEdit ? 'Editar' : 'Novo' }}</span>
                    </li>
                </ol>
            </nav>
        </div>

        {{-- Alerts --}}
        @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
        @if(session('ok'))      <div class="alert alert-success">{{ session('ok') }}</div> @endif
        @if(session('error'))   <div class="alert alert-danger">{{ session('error') }}</div> @endif

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $e) <li>{{ $e }}</li> @endforeach
                </ul>
            </div>
        @endif

        <div class="card bg-white rounded-10 border border-white mb-4 p-20">
            <form action="{{ $action }}" method="POST">
                @csrf
                @if($isEdit) @method('PUT') @endif

                <div class="row">

                    {{-- Empresa (Agente) --}}
                    <div class="col-md-12">
                        <div class="mb-20">
                            <label class="label fs-16 mb-2">Empresa (Agente) *</label>

                            <div class="form-floating">
                                <select id="agente_id"
                                        name="agente_id"
                                        class="form-select @error('agente_id') is-invalid @enderror"
                                        required>
                                    <option value="">Selecione...</option>

                                    @foreach(($empresas ?? collect()) as $e)
                                        <option value="{{ $e->id }}"
                                            @selected(old('agente_id', $participante->agente_id ?? '') == $e->id)>
                                            {{ $e->nome ?? $e->razao_social ?? ('#'.$e->id) }}
                                        </option>
                                    @endforeach
                                </select>
                                <label>Empresa</label>
                            </div>

                            @error('agente_id') <small class="text-danger">{{ $message }}</small> @enderror

                            {{-- Botão "Cadastrar nova empresa" (padrão) --}}
                            <div class="mt-2">
                                <button type="button" class="btn btn-outline-primary fw-normal"
                                        data-bs-toggle="modal" data-bs-target="#modalNovaEmpresa">
                                    <i class="material-symbols-outlined align-text-bottom me-1">add_business</i>
                                    Cadastrar nova empresa
                                </button>
                                <small class="text-secondary d-block mt-1">
                                    Se a empresa não estiver na lista, cadastre aqui e ela aparecerá automaticamente.
                                </small>
                            </div>
                        </div>
                    </div>

                    {{-- Valor da Proposta --}}
                    <div class="col-md-4">
                        <div class="mb-20">
                            <label class="label fs-16 mb-2">Valor da Proposta (R$)</label>
                            <div class="form-floating">
                                <input type="number" step="0.01" min="0"
                                       id="valor_proposta"
                                       name="valor_proposta"
                                       class="form-control @error('valor_proposta') is-invalid @enderror"
                                       placeholder="0,00"
                                       value="{{ $oldOr('valor_proposta') }}">
                                <label>Valor da proposta</label>
                            </div>
                            @error('valor_proposta') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>
                    </div>

                    {{-- Classificação --}}
                    <div class="col-md-4">
                        <div class="mb-20">
                            <label class="label fs-16 mb-2">Classificação</label>
                            <div class="form-floating">
                                <input type="number" min="1"
                                       id="classificacao"
                                       name="classificacao"
                                       class="form-control @error('classificacao') is-invalid @enderror"
                                       placeholder="1, 2, 3..."
                                       value="{{ $oldOr('classificacao') }}">
                                <label>Classificação</label>
                            </div>
                            @error('classificacao') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>
                    </div>

                    {{-- Habilitada --}}
                    <div class="col-md-4">
                        <div class="mb-20">
                            <label class="label fs-16 mb-2">Habilitada</label>

                            <div class="form-floating">
                                <select name="habilitada" class="form-select">
                                    <option value="0" @selected(old('habilitada', (int)($participante->habilitada ?? 0)) == 0)>Não</option>
                                    <option value="1" @selected(old('habilitada', (int)($participante->habilitada ?? 0)) == 1)>Sim</option>
                                </select>
                                <label>Habilitada?</label>
                            </div>
                        </div>
                    </div>

                    {{-- Observação --}}
                    <div class="col-md-12">
                        <div class="mb-20">
                            <label class="label fs-16 mb-2">Observações</label>
                            <div class="form-floating">
                            <textarea name="observacao"
                                      class="form-control @error('observacao') is-invalid @enderror"
                                      placeholder="Observações"
                                      style="height:120px">{{ $oldOr('observacao') }}</textarea>
                                <label>Observações</label>
                            </div>
                            @error('observacao') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>
                    </div>

                </div>

                {{-- Botões (padrão contrato) --}}
                <div class="d-flex gap-2">
                    <a href="{{ route('licitacoes.participantes.index', $licitacao) }}"
                       class="btn btn-danger fw-normal text-white">
                        Cancelar
                    </a>

                    <button type="submit" class="btn btn-primary fw-normal text-white">
                        {{ $isEdit ? 'Salvar Alterações' : 'Salvar' }}
                    </button>
                </div>
            </form>
        </div>

    </div>

    {{-- =========================
        MODAL NOVA EMPRESA
    ========================== --}}
    <div class="modal fade" id="modalNovaEmpresa" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" style="border-radius:16px;">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0">Cadastrar nova empresa</h5>
                        <div class="small text-muted">Cadastro rápido para adicionar ao participante.</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <div class="modal-body">
                    <div id="empresaAlert" class="alert alert-danger mb-3" style="display:none;"></div>

                    <form id="formNovaEmpresa">
                        @csrf
                        <input type="hidden" name="tipo" value="empresa">

                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Nome / Razão Social *</label>
                                <input type="text" name="nome" class="form-control" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">CNPJ</label>
                                <input type="text" name="cnpj" class="form-control">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Telefone</label>
                                <input type="text" name="telefone" class="form-control">
                            </div>

                            <div class="col-md-8">
                                <label class="form-label fw-semibold">E-mail</label>
                                <input type="email" name="email" class="form-control">
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">Endereço</label>
                                <input type="text" name="endereco" class="form-control">
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">Observações</label>
                                <textarea name="obs" class="form-control" rows="3"></textarea>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="modal-footer d-flex justify-content-between flex-wrap gap-2">
                    <button class="btn btn-outline-secondary fw-normal" data-bs-dismiss="modal">Cancelar</button>

                    <button type="button" id="btnSalvarEmpresa" class="btn btn-primary fw-normal text-white">
                        <i class="material-symbols-outlined align-text-bottom me-1">save</i>
                        Salvar empresa
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function(){
            const modalEl   = document.getElementById('modalNovaEmpresa');
            const form      = document.getElementById('formNovaEmpresa');
            const btnSalvar = document.getElementById('btnSalvarEmpresa');
            const alertBox  = document.getElementById('empresaAlert');
            const select    = document.getElementById('agente_id');

            if (!modalEl || !form || !btnSalvar || !select) return;

            const urlStore = @json(route('agentes.store.ajax'));

            function showAlert(html){
                alertBox.innerHTML = html;
                alertBox.style.display = 'block';
            }
            function hideAlert(){
                alertBox.innerHTML = '';
                alertBox.style.display = 'none';
            }

            btnSalvar.addEventListener('click', async () => {
                hideAlert();
                btnSalvar.disabled = true;

                try{
                    const fd = new FormData(form);

                    const res = await fetch(urlStore, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: fd
                    });

                    const data = await res.json();

                    if(!res.ok){
                        if(data?.errors){
                            const msgs = Object.values(data.errors).flat().map(m => `<div>• ${m}</div>`).join('');
                            showAlert(msgs);
                        }else{
                            showAlert(data?.message ?? 'Erro ao salvar empresa.');
                        }
                        return;
                    }

                    // {id, nome}
                    const id   = data.id;
                    const nome = data.nome ?? ('#'+id);

                    // adiciona no select e seleciona
                    const opt = document.createElement('option');
                    opt.value = id;
                    opt.textContent = nome;
                    opt.selected = true;
                    select.appendChild(opt);
                    select.value = String(id);

                    bootstrap.Modal.getInstance(modalEl).hide();
                    form.reset();
                    hideAlert();
                }catch(e){
                    showAlert('Erro ao salvar empresa. Verifique a rota/controller.');
                }finally{
                    btnSalvar.disabled = false;
                }
            });

            modalEl.addEventListener('hidden.bs.modal', () => {
                hideAlert();
                form.reset();
                btnSalvar.disabled = false;
            });
        })();
    </script>
@endpush
