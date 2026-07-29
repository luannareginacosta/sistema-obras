@extends('layouts.template')

@section('content')
    @php
        use App\Models\Contrato;
        use App\Models\LanceParticipante;

        $isEdit = isset($contrato) && $contrato instanceof Contrato && $contrato->exists;
        $action = $isEdit ? route('contratos.update', $contrato) : route('contratos.store');

        $lancesVencedores = $lancesVencedores ?? collect();
        $licId = $licitacaoLocked->id ?? ($contrato->licitacao_id ?? null);
        $selectedEmpresa = old('empresa_id', $contrato->empresa_id);

        // LÓGICA DE VÍNCULO: No edit, marca apenas o que já pertence a este contrato
        $lancesJaVinculados = [];
        if($isEdit) {
            $lancesJaVinculados = LanceParticipante::where('contrato_id', $contrato->id)
                ->pluck('id')
                ->toArray();
        }
        $lancesSelecionados = old('lances_ids', $lancesJaVinculados);
    @endphp

    <div class="main-content-container p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0">{{ $isEdit ? 'Editar Contrato' : 'Novo Contrato' }}</h3>
            <a href="{{ route('contratos.index') }}" class="btn btn-light border small fw-bold text-uppercase">
                <i class="ti ti-arrow-left me-1"></i> Voltar
            </a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="card bg-white p-4 rounded-12 border-0 shadow-sm">
            <form action="{{ $action }}" method="POST" id="form-contrato">
                @csrf
                @if($isEdit) @method('PUT') @endif

                <input type="hidden" name="licitacao_id" value="{{ $licId }}">

                <div class="row g-4">
                    {{-- 1. SELEÇÃO DA EMPRESA --}}
                    <div class="col-lg-7">
                        <label class="form-label fw-bold small text-uppercase">Empresa Vencedora *</label>
                        <select id="empresa_id" name="empresa_id" class="form-select form-select-lg shadow-sm" required {{ $isEdit ? 'disabled' : '' }}>
                            <option value="">Selecione a empresa...</option>
                            @foreach($lancesVencedores->unique('participante_id') as $lance)
                                @php
                                    $agente = $lance->vinculoParticipante->agente ?? null;
                                    $nomeExibicao = $agente ? ($agente->razao_social ?? $agente->nome) : 'Empresa não encontrada';
                                @endphp
                                <option value="{{ $lance->participante_id }}" @selected((string)$selectedEmpresa === (string)$lance->participante_id)>
                                    {{ $nomeExibicao }}
                                </option>
                            @endforeach
                        </select>
                        @if($isEdit) <input type="hidden" name="empresa_id" value="{{ $selectedEmpresa }}"> @endif
                    </div>

                    <div class="col-lg-3">
                        <label class="form-label fw-bold small text-uppercase">Tipo de Execução *</label>
                        <select name="tipo_execucao" class="form-select form-select-lg shadow-sm" required>
                            <option value="simplificada" @selected(old('tipo_execucao', $contrato->tipo_execucao) == 'simplificada')>Simplificada</option>
                            <option value="completa" @selected(old('tipo_execucao', $contrato->tipo_execucao) == 'completa')>Completa</option>
                        </select>
                    </div>

                    <div class="col-lg-2 d-flex align-items-end pb-1">
                        <div class="form-check form-switch border p-3 rounded-10 w-100 ps-5 bg-light shadow-xs">
                            <input class="form-check-input" type="checkbox" id="vcontinuado" name="vcontinuado" value="1" @checked(old('vcontinuado', $contrato->vcontinuado))>
                            <label class="form-check-label fw-bold small text-primary" for="vcontinuado">CONTINUADO</label>
                        </div>
                    </div>

                    {{-- 2. SELEÇÃO DE OBRAS --}}
                    <div id="wrapper_obras_multi" class="col-12 d-none">
                        <div class="p-4 border rounded-12" style="background-color: #f8f9fa;">
                            <label class="form-label fw-bold small text-uppercase mb-3 text-secondary">Obras Contempladas</label>
                            <div class="row g-3">
                                @foreach($lancesVencedores as $lance)
                                    <div class="col-md-6 lance-item d-none" data-participante="{{ $lance->participante_id }}">
                                        <div class="card h-100 border shadow-none hover-shadow transition-all">
                                            <div class="card-body p-3">
                                                <div class="form-check">
                                                    <input class="form-check-input check-obra" type="checkbox" name="lances_ids[]" value="{{ $lance->id }}" data-valor="{{ $lance->valor_proposto }}" id="lance_{{ $lance->id }}" @checked(in_array($lance->id, $lancesSelecionados))>
                                                    <label class="form-check-label ms-2 cursor-pointer w-100" for="lance_{{ $lance->id }}">
                                                        <span class="d-block fw-bold text-dark fs-14">{{ $lance->obra->objeto ?? 'Obra' }}</span>
                                                        <span class="badge bg-primary bg-opacity-10 text-primary mt-1">R$ {{ number_format($lance->valor_proposto, 2, ',', '.') }}</span>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- 3. DADOS DO CONTRATO --}}
                    <div class="col-lg-4">
                        <label class="form-label fw-bold small text-uppercase">Nº do Contrato</label>
                        <input type="text" name="numero" class="form-control form-control-lg" value="{{ old('numero', $contrato->numero) }}" required>
                    </div>

                    <div class="col-lg-4">
                        <label class="form-label fw-bold small text-uppercase">Tipo de Objeto</label>
                        <select name="tipo_info" class="form-select form-select-lg">
                            @foreach(['obra','reforma','construcao','manutencao'] as $op)
                                <option value="{{ $op }}" @selected(old('tipo_info', $contrato->tipo_info) == $op)>{{ ucfirst($op) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-4">
                        <label class="form-label fw-bold small text-uppercase">Status</label>
                        <select name="status" class="form-select form-select-lg">
                            <option value="ativo" @selected(old('status', $contrato->status) == 'ativo')>Ativo</option>
                            <option value="encerrado" @selected(old('status', $contrato->status) == 'encerrado')>Encerrado</option>
                        </select>
                    </div>

                    <div class="col-lg-6">
                        <label class="form-label fw-bold small text-uppercase">Valor Inicial (Soma Obras)</label>
                        <input type="number" step="0.01" name="valor_inicial" id="valor_inicial" class="form-control form-control-lg bg-light fw-bold" value="{{ old('valor_inicial', $contrato->valor_inicial) }}" readonly>
                    </div>

                    <div class="col-lg-6">
                        <label class="form-label fw-bold small text-uppercase text-primary">Valor Vigente (Total)</label>
                        <input type="number" step="0.01" name="valor_total" id="valor_total" class="form-control form-control-lg border-primary fw-bold" value="{{ old('valor_total', $contrato->valor_total) }}">
                    </div>

                    <div class="col-lg-4">
                        <label class="form-label fw-bold small text-uppercase">Data Início</label>
                        <input type="date" name="data_inicio" id="data_inicio" class="form-control form-control-lg" value="{{ old('data_inicio', $contrato->data_inicio ? $contrato->data_inicio->format('Y-m-d') : '') }}">
                    </div>

                    <div class="col-lg-4">
                        <label class="form-label fw-bold small text-uppercase">Prazo (Dias)</label>
                        <input type="number" name="prazo_dias" id="prazo_dias" class="form-control form-control-lg" value="{{ old('prazo_dias', $contrato->prazo_dias) }}">
                    </div>

                    <div class="col-lg-4">
                        <label class="form-label fw-bold small text-uppercase">Data Fim</label>
                        <input type="date" name="data_fim" id="data_fim" class="form-control form-control-lg" value="{{ old('data_fim', $contrato->data_fim ? $contrato->data_fim->format('Y-m-d') : '') }}">
                    </div>

                    <div class="col-12 mt-5 text-center">
                        <button type="submit" class="btn btn-primary btn-lg px-5 text-white fw-bold shadow">
                            <i class="ti ti-device-floppy me-1"></i> SALVAR CONTRATO
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const selEmpresa = document.getElementById('empresa_id');
            const wrapMulti   = document.getElementById('wrapper_obras_multi');
            const lanceItems  = document.querySelectorAll('.lance-item');
            const checkObras  = document.querySelectorAll('.check-obra');

            const inpInicial = document.getElementById('valor_inicial');
            const inpTotal   = document.getElementById('valor_total');

            const inpInicio = document.getElementById('data_inicio');
            const inpFim    = document.getElementById('data_fim');
            const inpPrazo  = document.getElementById('prazo_dias');

            // 1. Valores originais vindos do PHP (Banco de Dados)
            let valorTotalOriginal = parseFloat("{{ $contrato->valor_total ?? 0 }}") || 0;
            let valorObrasOriginal = parseFloat("{{ $contrato->valor_inicial ?? 0 }}") || 0;

            // Calculamos a "gordura" (aditivos/excedentes) que já existia
            let excedenteAditivo = valorTotalOriginal - valorObrasOriginal;
            if (excedenteAditivo < 0) excedenteAditivo = 0;

            // VARIÁVEL DE TRAVA: Impede o JS de mexer no Valor Vigente no primeiro load
            let interacaoUsuario = false;

            function recalcularSoma() {
                let somaObrasAtual = 0;

                checkObras.forEach(check => {
                    const item = check.closest('.lance-item');
                    if (check.checked && !item.classList.contains('d-none')) {
                        somaObrasAtual += parseFloat(check.getAttribute('data-valor')) || 0;
                    }
                });

                // Atualiza o Valor Inicial (sempre reflete a soma real das obras)
                if (inpInicial) {
                    inpInicial.value = somaObrasAtual.toFixed(2);
                }

                // Lógica para o Valor Vigente (Total)
                if (inpTotal) {
                    // SÓ atualiza se o usuário mexeu em algo OU se for um novo contrato (sem valor no banco)
                    if (interacaoUsuario || valorTotalOriginal <= 0) {
                        let novoValorVigente = somaObrasAtual + excedenteAditivo;
                        inpTotal.value = novoValorVigente.toFixed(2);
                    }
                }
            }

            function filtrarObras() {
                const pId = selEmpresa.value;
                if (pId) {
                    wrapMulti.classList.remove('d-none');
                    lanceItems.forEach(item => {
                        if (item.getAttribute('data-participante') === pId) {
                            item.classList.remove('d-none');
                        } else {
                            item.classList.add('d-none');
                        }
                    });
                }
            }

            // Eventos: Ao mudar a empresa ou clicar em obras, liberamos a trava
            selEmpresa.addEventListener('change', () => {
                interacaoUsuario = true;
                excedenteAditivo = 0; // Se mudar a empresa, o aditivo anterior não faz mais sentido
                filtrarObras();
                recalcularSoma();
            });

            checkObras.forEach(check => {
                check.addEventListener('change', () => {
                    interacaoUsuario = true; // Liberamos o cálculo automático
                    recalcularSoma();
                });
            });

            // Datas e Prazos
            if (inpPrazo) {
                inpPrazo.addEventListener('input', () => {
                    if (inpInicio.value && inpPrazo.value) {
                        let d = new Date(inpInicio.value + 'T00:00:00');
                        d.setDate(d.getDate() + parseInt(inpPrazo.value));
                        inpFim.value = d.toISOString().split('T')[0];
                    }
                });
            }

            // Execução inicial silenciosa
            if (selEmpresa.value) {
                filtrarObras();
                recalcularSoma();
                // Após o load inicial, deixamos a trava como false para preservar o valor do Blade
                interacaoUsuario = false;
            }
        });
    </script>
@endpush
