{{-- resources/views/contratos/aditivos/create-edit.blade.php --}}
@extends('layouts.template')

@section('content')

    @php
        use Illuminate\Support\Carbon;
        Carbon::setLocale('pt_BR');

        $isEdit = isset($aditivo) && $aditivo?->id;

        $action = $isEdit
            ? route('contratos.aditivos.update', $aditivo)
            : route('contratos.aditivos.store', $contrato);

        $method = $isEdit ? 'PUT' : 'POST';

        $tp = old('tipo', $aditivo->tipo ?? 'VALOR');

        // ✅ Base (contrato original) para limites percentuais
        $valorBase = (float) ($contrato->valor_inicial ?? $contrato->valor_total ?? 0);

        // ✅ já usados (controller manda)
        $jaAcrescido    = (float) ($jaAcrescido ?? 0);
        $jaSuprimido    = (float) ($jaSuprimido ?? 0);
        $valorExecutado = (float) ($valorExecutado ?? 0);

        $fmtMoney = function($v){
            return 'R$ '.number_format((float)$v, 2, ',', '.');
        };

        // ✅ Subtipos vindo do banco
        $subtiposByTipo = collect($aditivoSubtipos ?? [])->groupBy('tipo');

        // ✅ agora é FK
        $subtipoSelected = old('subtipos_id', $aditivo->subtipos_id ?? null);

        // cards
        $lim25 = $valorBase * 0.25;
        $lim50 = $valorBase * 0.50;

        $saldo25A = max(0, $lim25 - $jaAcrescido);
        $saldo50A = max(0, $lim50 - $jaAcrescido);

        // ✅ Supressão (25%)
        $limSup   = $valorBase * 0.25;
        $saldoSup = max(0, $limSup - $jaSuprimido);

        // ✅ Sugestões do contrato
        $contratoInicioSug = !empty($contrato->data_inicio) ? Carbon::parse($contrato->data_inicio)->format('Y-m-d') : null;
        $contratoFimSug    = !empty($contrato->data_fim)    ? Carbon::parse($contrato->data_fim)->format('Y-m-d') : null;

        $contratoValorSug  = (float) ($contrato->valor_total ?? $contrato->valor_inicial ?? 0);
    @endphp

    <div class="main-content-container overflow-hidden">

        @push('styles')
            <style>
                .kpi-card{
                    border:1px solid rgba(0,0,0,.06);
                    border-radius:14px;
                    padding:14px 16px;
                    background:#fff;
                    box-shadow: 0 6px 18px rgba(0,0,0,.04);
                }
                .kpi-title{font-size:12px;color:#6c757d;margin-bottom:6px;display:flex;gap:6px;align-items:center;}
                .kpi-value{font-size:18px;font-weight:800;line-height:1;}
                .kpi-sub{font-size:12px;color:#6c757d;margin-top:6px;}
                .soft-blue{background:rgba(13,110,253,.06);}
                .soft-green{background:rgba(25,135,84,.06);}
                .soft-orange{background:rgba(255,193,7,.10);}
                .rule-box{
                    border:1px dashed rgba(0,0,0,.12);
                    border-radius:14px;
                    padding:12px 14px;
                    background:rgba(13,110,253,.04);
                }
                .rule-row{display:flex;flex-wrap:wrap;gap:10px;}
                .rule-chip{
                    display:inline-flex;align-items:center;gap:8px;
                    padding:8px 10px;border-radius:999px;
                    border:1px solid rgba(0,0,0,.08);
                    background:#fff;
                    font-size:12px;font-weight:600;
                    color:#2b2f33;
                    white-space:nowrap;
                }
                .rule-chip i.material-symbols-outlined{font-size:18px;line-height:1;color:#0d6efd;}
                .hint-muted{font-size:12px;color:#6c757d;}
                .invalid-hint{font-size:12px;color:#dc3545;display:none;}
                .is-invalid + .invalid-hint{display:block;}
                .bg-green-soft { background-color: #e8f5e9 !important; }
                .bg-red-soft { background-color: #ffebee !important; }
                .bg-primary-soft { background-color: #e3f2fd !important; }
                .form-control:focus { box-shadow: none !important; background-color: #eee !important; }
                .fw-black { font-weight: 900; }
                .table > :not(caption) > * > * { border-bottom-width: 0; }
            </style>
        @endpush

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <div>
                <h3 class="mb-0">{{ $isEdit ? 'Editar Aditivo' : 'Novo Aditivo' }}</h3>
                <div class="text-muted small">
                    {{ $contrato->numero ?? ('Contrato #'.$contrato->id) }}
                </div>
            </div>

            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('contratos.aditivos.index', $contrato) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="material-symbols-outlined align-middle me-1">arrow_back</i> Voltar
                </a>
            </div>
        </div>


        {{-- ✅ Cards (Limite geral / Limite reforma / Supressão) --}}
        <div class="row g-3 mb-3">
            <div class="col-12 col-md-4">
                <div class="kpi-card soft-green">
                    <div class="kpi-title">
                        <i class="material-symbols-outlined" style="font-size:18px;color:#198754;">percent</i>
                        Limite geral (25%)
                    </div>
                    <div class="kpi-value">{{ $fmtMoney($lim25) }}</div>
                    <div class="kpi-sub">
                        Regra geral.
                        <div class="mt-1">
                            <strong>Saldo:</strong> {{ $fmtMoney($saldo25A) }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="kpi-card soft-orange">
                    <div class="kpi-title">
                        <i class="material-symbols-outlined" style="font-size:18px;color:#b58100;">percent</i>
                        Limite reforma (50%)
                    </div>
                    <div class="kpi-value">{{ $fmtMoney($lim50) }}</div>
                    <div class="kpi-sub">
                        Aplicável em “reforma”.
                        <div class="mt-1">
                            <strong>Saldo:</strong> {{ $fmtMoney($saldo50A) }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="kpi-card" style="background:rgba(220,53,69,.08);">
                    <div class="kpi-title">
                        <i class="material-symbols-outlined" style="font-size:18px;color:#dc3545;">remove_circle</i>
                        Supressão (25%)
                    </div>
                    <div class="kpi-value">{{ $fmtMoney($limSup) }}</div>
                    <div class="kpi-sub">
                        Regra de supressão.
                        <div class="mt-1">
                            <strong>Saldo:</strong> {{ $fmtMoney($saldoSup) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card bg-white border-0 rounded-3">
            <div class="card-body p-4">

                @if($errors->any())
                    <div class="alert alert-danger">
                        <div class="fw-semibold mb-1">Verifique os campos:</div>
                        <ul class="mb-0">
                            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                <div id="alertRegra" class="alert alert-warning d-none"></div>

                <form action="{{ $action }}" method="POST" enctype="multipart/form-data" id="formAditivo">
                    @csrf
                    @method($method)

                    <div class="row g-3">

                        <div class="col-12 col-md-4">
                            <label class="form-label">Número (opcional)</label>
                            <input type="text" name="numero" class="form-control"
                                   value="{{ old('numero', $aditivo->numero ?? '') }}">
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label">Data de assinatura *</label>
                            <input type="date" name="data_assinatura" class="form-control" required
                                   value="{{ old('data_assinatura', !empty($aditivo?->data_assinatura) ? Carbon::parse($aditivo->data_assinatura)->format('Y-m-d') : '') }}">
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label">Status *</label>
                            <select name="status" id="statusSelect" class="form-select" required>
                                @php $st = old('status', $aditivo->status ?? 'VIGENTE'); @endphp
                                <option value="EM_ANDAMENTO" @selected($st==='EM_ANDAMENTO')>Em andamento</option>
                                <option value="AUTORIZADO"   @selected($st==='AUTORIZADO')>Autorizado</option>
                                <option value="VIGENTE"      @selected($st==='VIGENTE')>Vigente</option>
                                <option value="ENCERRADO"    @selected($st==='ENCERRADO')>Encerrado</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label">Tipo de aditivo *</label>
                            <select name="tipo" class="form-select" id="tipoAditivo" required>
                                <option value="VALOR"         @selected($tp==='VALOR')>VALOR (Alteração financeira)</option>
                                <option value="PRORROGACAO"   @selected($tp==='PRORROGACAO')>PRAZO (Execução / Vigência)</option>

                                @if(($contrato->vcontinuado ?? false))
                                    <option value="PRORROG_VIG_ATUALIZA_VALOR"
                                        @selected($tp==='PRORROG_VIG_ATUALIZA_VALOR')>
                                        TERMO ADITIVO DE PRORROGAÇÃO DE VIGÊNCIA COM ATUALIZAÇÃO DO VALOR GLOBAL
                                    </option>
                                @endif

                                <option value="REMANEJAMENTO" @selected($tp==='REMANEJAMENTO')>TÉCNICO</option>
                                <option value="OUTRO"         @selected($tp==='OUTRO')>ADMINISTRATIVO / FORMAL</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label">Tem impacto no convênio?</label>
                            <select name="vconvenio" class="form-select" id="vconvenio" required>
                                @php $vc = old('vconvenio', $aditivo->vconvenio ?? 'N'); @endphp
                                <option value="S" @selected($vc==='S')>Sim</option>
                                <option value="N" @selected($vc==='N')>Não</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Justificativa (opcional)</label>
                            <textarea name="justificativa" rows="3" class="form-control">{{ old('justificativa', $aditivo->justificativa ?? '') }}</textarea>
                        </div>

                        {{-- Composição por Obra --}}
                        <div class="col-12 mt-4" id="containerObras">
                            <div class="card border-0 shadow-sm rounded-4">
                                <div class="card-header bg-white py-3 border-bottom-0">
                                    <h6 class="mb-0 fw-bold text-dark d-flex align-items-center gap-2">
                                        <i class="material-symbols-outlined text-primary">layers</i>
                                        Distribuição por Obra
                                    </h6>
                                </div>

                                <div class="table-responsive px-3 pb-3">
                                    <table class="table table-borderless align-middle mb-0">
                                        <thead class="text-muted small text-uppercase">
                                        <tr>
                                            <th style="width: 50%">Objeto da Obra</th>
                                            <th class="text-end">Acréscimo (+)</th>
                                            <th class="text-end">Supressão (-)</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach($obrasDaLicitacao as $obra)
                                            <tr class="border-bottom" style="border-color: #f8f9fa !important;">
                                                <td class="py-3">
                                                    <div class="fw-semibold text-dark mb-0 lh-sm">{{ $obra->objeto }}</div>
                                                    <div class="text-muted" style="font-size: 0.75rem;">
                                                        Vigente: {{ $fmtMoney($obra->valor_contrato) }}
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="input-group input-group-sm justify-content-end">
                                                        <span class="input-group-text bg-green-soft border-0 text-success"><i class="material-symbols-outlined fs-6">add</i></span>
                                                        <input type="number" step="0.01" name="composicao_acrescimo[{{ $obra->id }}]"
                                                               class="form-control border-0 bg-light fw-bold text-end input-obra-pos"
                                                               value="{{ old('composicao_acrescimo.'.$obra->id, $aditivo->composicao_acrescimo[$obra->id] ?? '') }}">
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="input-group input-group-sm justify-content-end">
                                                        <span class="input-group-text bg-red-soft border-0 text-danger"><i class="material-symbols-outlined fs-6">remove</i></span>
                                                        <input type="number" step="0.01" name="composicao_supressao[{{ $obra->id }}]"
                                                               class="form-control border-0 bg-light fw-bold text-end input-obra-neg"
                                                               value="{{ old('composicao_supressao.'.$obra->id, $aditivo->composicao_supressao[$obra->id] ?? '') }}">
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <div class="card-footer bg-light border-0 rounded-bottom-4 py-3">
                                    <div class="d-flex justify-content-between align-items-center px-2">
                                        <span class="text-muted small fw-bold">BALANÇO DAS OBRAS</span>
                                        <div class="text-end">
                                            <div id="totalDistribuido" class="h4 mb-0 fw-black text-primary">R$ 0,00</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- ✅ BLOCO VALOR --}}
                        <div class="col-12" data-bloco="VALOR">
                            <div class="border rounded-3 p-3">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label">Subtipo (tabela) *</label>
                                        <select name="subtipos_id" id="subtipoValor" class="form-select">
                                            <option value="">Selecione…</option>
                                            @foreach(($subtiposByTipo['VALOR'] ?? collect()) as $s)
                                                <option value="{{ $s->id }}" @selected((int)$subtipoSelected === (int)$s->id)
                                                data-codigo="{{ $s->codigo }}" data-lim-a="{{ $s->lim_a }}">
                                                    {{ $s->label ?? $s->nome }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="kpi-card bg-light">
                                            <div class="kpi-title">Impacto (net)</div>
                                            <div class="kpi-value" id="previewImpacto">{{ $fmtMoney(old('acrescimo_global', $aditivo->acrescimo_global ?? 0)) }}</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row g-3 mt-1">
                                    <div class="col-12 col-md-4">
                                        <label class="form-label">Acréscimo</label>
                                        <input type="number" step="0.01" name="acrescimo_repasse" id="acrescimo_repasse" class="form-control"
                                               value="{{ old('acrescimo_repasse', $aditivo->acrescimo_repasse ?? '') }}">
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label">Supressão</label>
                                        <input type="number" step="0.01" name="acrescimo_contrapartida" id="acrescimo_contrapartida" class="form-control"
                                               value="{{ old('acrescimo_contrapartida', $aditivo->acrescimo_contrapartida ?? '') }}">
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label">Total aditivado</label>
                                        <input type="number" step="0.01" name="acrescimo_global" id="acrescimo_global" class="form-control" readonly
                                               value="{{ old('acrescimo_global', $aditivo->acrescimo_global ?? '') }}">
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- ✅ BLOCO PRAZO --}}
                        <div class="col-12" data-bloco="PRORROGACAO">
                            <div class="border rounded-3 p-3">
                                <div class="row g-3">
                                    <div class="col-12 col-md-4">
                                        <label class="form-label">Subtipo (tabela) *</label>
                                        <select name="subtipos_id" id="subtipoPrazo" class="form-select">
                                            <option value="">Selecione…</option>
                                            @foreach(($subtiposByTipo['PRORROGACAO'] ?? collect()) as $s)
                                                <option value="{{ $s->id }}" @selected((int)$subtipoSelected === (int)$s->id)>
                                                    {{ $s->label ?? $s->nome }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="col-12 col-md-4">
                                        <label class="form-label">Novo início</label>
                                        <input type="date" name="novo_vigencia_inicio" id="novo_vigencia_inicio" class="form-control"
                                               value="{{ old('novo_vigencia_inicio', !empty($aditivo?->novo_vigencia_inicio) ? Carbon::parse($aditivo->novo_vigencia_inicio)->format('Y-m-d') : '') }}">
                                    </div>

                                    <div class="col-12 col-md-4">
                                        <label class="form-label">Novo fim</label>
                                        <input type="date" name="novo_vigencia_fim" id="novo_vigencia_fim" class="form-control"
                                               value="{{ old('novo_vigencia_fim', !empty($aditivo?->novo_vigencia_fim) ? Carbon::parse($aditivo->novo_vigencia_fim)->format('Y-m-d') : '') }}">
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button class="btn btn-primary text-white" type="submit">
                            <i class="material-symbols-outlined align-middle me-1">save</i>
                            {{ $isEdit ? 'Salvar alterações' : 'Salvar' }}
                        </button>
                        <a href="{{ route('contratos.aditivos.index', $contrato) }}" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const VALOR_BASE = Number(@json($valorBase));
            const JA_ACRESCIDO = Number(@json($jaAcrescido));
            const TIPO_PRORROG_ATUALIZA = 'PRORROG_VIG_ATUALIZA_VALOR';

            const form = document.getElementById('formAditivo');
            const tipoSelect = document.getElementById('tipoAditivo');
            const subtipoValor = document.getElementById('subtipoValor');
            const rep = document.getElementById('acrescimo_repasse');
            const sup = document.getElementById('acrescimo_contrapartida');
            const glob = document.getElementById('acrescimo_global');

            function syncValores() {
                let somaPos = 0, somaNeg = 0;
                document.querySelectorAll('.input-obra-pos').forEach(i => somaPos += parseFloat(i.value || 0));
                document.querySelectorAll('.input-obra-neg').forEach(i => somaNeg += parseFloat(i.value || 0));

                if(rep) rep.value = somaPos.toFixed(2);
                if(sup) sup.value = somaNeg.toFixed(2);
                const net = somaPos - somaNeg;
                if(glob) glob.value = net.toFixed(2);

                const distDisplay = document.getElementById('totalDistribuido');
                if(distDisplay) distDisplay.textContent = 'R$ ' + net.toLocaleString('pt-BR', {minimumFractionDigits:2});
            }

            function toggleBlocos() {
                const v = tipoSelect.value;
                document.querySelectorAll('[data-bloco]').forEach(bloco => {
                    const alvo = bloco.dataset.bloco;
                    const show = (v === alvo) || (v === TIPO_PRORROG_ATUALIZA && (alvo === 'VALOR' || alvo === 'PRORROGACAO'));
                    bloco.style.display = show ? '' : 'none';
                    bloco.querySelectorAll('input, select').forEach(el => {
                        if(!['numero', 'data_assinatura', 'status', 'tipo', 'vconvenio'].includes(el.name)) el.disabled = !show;
                    });
                });
                const containerObras = document.getElementById('containerObras');
                if (containerObras) containerObras.style.display = (v === 'VALOR' || v === TIPO_PRORROG_ATUALIZA) ? '' : 'none';
            }

            document.querySelectorAll('.input-obra-pos, .input-obra-neg').forEach(i => i.addEventListener('input', syncValores));
            tipoSelect.addEventListener('change', toggleBlocos);
            toggleBlocos();
            syncValores();
        });
    </script>
@endsection
