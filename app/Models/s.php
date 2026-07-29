{{-- resources/views/contratos/aditivos/create-edit.blade.php --}}
@extends('layouts.template')

@section('content')
@php
use Illuminate\Support\Carbon;
Carbon::setLocale('pt_BR');

// Definições de Rota e Método
$isEdit = isset($aditivo) && $aditivo?->id;
$action = $isEdit ? route('contratos.aditivos.update', $aditivo) : route('contratos.aditivos.store', $contrato);
$method = $isEdit ? 'PUT' : 'POST';

// Tipo selecionado (padrão VALOR)
$tp = old('tipo', $aditivo->tipo ?? 'VALOR');

// Valores Financeiros Base
$valorBase      = (float) ($contrato->valor_inicial ?? $contrato->valor_total ?? 0);
$jaAcrescido    = (float) ($jaAcrescido ?? 0);
$jaSuprimido    = (float) ($jaSuprimido ?? 0);
$valorExecutado = (float) ($valorExecutado ?? 0);

// Função auxiliar para formatar Real (R$)
$fmtMoney = function($v) {
return 'R$ ' . number_format((float)$v, 2, ',', '.');
};

// Organização de Subtipos para os Selects
$subtiposByTipo  = collect($aditivoSubtipos ?? [])->groupBy('tipo');
$subtipoSelected = old('subtipos_id', $aditivo->subtipos_id ?? null);

// Cálculos de Limites Legais (25% Geral / 50% Reforma)
$lim25Val = $valorBase * 0.25;
$lim50Val = $valorBase * 0.50;

// Cálculo de Saldos Disponíveis (Para exibição nos Cards Cinzas)
$saldo25  = max(0, $lim25Val - $jaAcrescido);
$saldo50  = max(0, $lim50Val - $jaAcrescido);

// Limite de Supressão (Geralmente 25% fixo por lei)
$limSupVal = $valorBase * 0.25;
$saldoSup  = max(0, $limSupVal - $jaSuprimido);

// Sugestões de datas baseadas no contrato original
$contratoInicioSug = !empty($contrato->data_inicio) ? Carbon::parse($contrato->data_inicio)->format('Y-m-d') : null;
$contratoFimSug    = !empty($contrato->data_fim)    ? Carbon::parse($contrato->data_fim)->format('Y-m-d') : null;
@endphp

<div class="main-content-container overflow-hidden">

    @push('styles')
    <style>
        .kpi-card{ border:1px solid rgba(0,0,0,.06); border-radius:14px; padding:14px 16px; background:#fff; box-shadow: 0 6px 18px rgba(0,0,0,.04); }
        .kpi-title{font-size:12px;color:#6c757d;margin-bottom:6px;display:flex;gap:6px;align-items:center;}
        .kpi-value{font-size:18px;font-weight:800;line-height:1;}
        .kpi-sub{font-size:12px;color:#6c757d;margin-top:6px;}
        .soft-blue{background:rgba(13,110,253,.06);}
        .soft-green{background:rgba(25,135,84,.06);}
        .soft-orange{background:rgba(255,193,7,.10);}
        .rule-box{ border:1px dashed rgba(0,0,0,.12); border-radius:14px; padding:12px 14px; background:rgba(13,110,253,.04); }
        .rule-row{display:flex;flex-wrap:wrap;gap:10px;}
        .rule-chip{ display:inline-flex;align-items:center;gap:8px; padding:8px 10px;border-radius:999px; border:1px solid rgba(0,0,0,.08); background:#fff; font-size:12px;font-weight:600; color:#2b2f33; white-space:nowrap; }
        .rule-chip i.material-symbols-outlined{font-size:18px;line-height:1;color:#0d6efd;}
        .hint-muted{font-size:12px;color:#6c757d;}
        .invalid-hint{font-size:12px;color:#dc3545;display:none;}
        .is-invalid + .invalid-hint{display:block;}
        .list-group-item:hover { background-color: rgba(0,0,0,0.01); }
        input::-webkit-outer-spin-button, input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        .border-danger { border-color: #dc3545 !important; }
    </style>
    @endpush

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <div>
            <h3 class="mb-0">{{ $isEdit ? 'Editar Aditivo' : 'Novo Aditivo' }}</h3>
            <div class="text-muted small">{{ $contrato->numero ?? ('Contrato #'.$contrato->id) }}</div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('contratos.aditivos.index', $contrato) }}" class="btn btn-outline-secondary btn-sm">
                <i class="material-symbols-outlined align-middle me-1">arrow_back</i> Voltar
            </a>
        </div>
    </div>
    @push('styles')
    <style>
        /* Estilo para os Cards conforme a Foto */
        .kpi-card-grey{ border:0; border-radius:18px; padding:20px; background-color:#F0F2F5; height:100%; box-shadow: none; }
        .kpi-icon-grey{ color: #6C757D; font-size:20px; margin-right:8px; vertical-align:middle; }
        .kpi-icon-green{ color: #198754; font-size:20px; margin-right:8px; vertical-align:middle; }
        .kpi-icon-orange{ color: #FFC107; font-size:20px; margin-right:8px; vertical-align:middle; }

        .kpi-title-grey{ font-size:13px; color:#5A6269; margin-bottom:8px; }
        .kpi-value-grey{ font-size:24px; font-weight:900; color:#1A1D20; line-height:1; }

        .kpi-text-hint{ font-size:12px; color:#6C757D; margin-top:8px; margin-bottom: 2px; line-height: 1.3; }
        .kpi-text-info{ font-size:12px; font-weight:600; color:#212529; line-height: 1.3; }
        .kpi-text-info span{ color:#6C757D; }

        .fw-black { font-weight: 800; }
        input::-webkit-outer-spin-button, input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    </style>
    @endpush

    {{-- Cards de Limites (Cópia Exata da Foto) --}}
    <div class="row g-3 mb-4">
        {{-- Card 1: Contrato Original --}}
        <div class="col-12 col-md-4">
            <div class="kpi-card-grey">
                <div class="kpi-title-grey"><i class="material-symbols-outlined kpi-icon-grey">receipt_long</i> Contrato original (referência)</div>
                <div class="kpi-value-grey">{{ $fmtMoney($valorBase) }}</div>
                <div class="kpi-text-hint">Base para cálculo dos limites percentuais.</div>
                <div class="kpi-text-info">Executado: <span>R$ {{ number_format($valorExecutado, 2, ',', '.') }}</span></div>
            </div>
        </div>

        {{-- Card 2: Limite Geral (25%) --}}
        <div class="col-12 col-md-4">
            <div class="kpi-card-grey">
                <div class="kpi-title-grey"><i class="material-symbols-outlined kpi-icon-green">percent</i> % Limite geral (25%)</div>
                <div class="kpi-value-grey">{{ $fmtMoney($lim25Val) }}</div>
                <div class="kpi-text-hint">Regra geral (quantitativo / qualitativo com impacto).</div>
                <div class="kpi-text-info">Já acrescido: <span>R$ {{ number_format($jaAcrescido, 2, ',', '.') }}</span> · Saldo: <span id="valSaldo25">R$ {{ number_format($saldo25, 2, ',', '.') }}</span></div>
            </div>
        </div>

        {{-- Card 3: Limite Reforma (50%) --}}
        <div class="col-12 col-md-4">
            <div class="kpi-card-grey">
                <div class="kpi-title-grey"><i class="material-symbols-outlined kpi-icon-orange">percent</i> % Limite reforma (50%)</div>
                <div class="kpi-value-grey">{{ $fmtMoney($lim50Val) }}</div>
                <div class="kpi-text-hint">Aplicável nos subtipos "reforma".</div>
                <div class="kpi-text-info">Já acrescido: <span>R$ {{ number_format($jaAcrescido, 2, ',', '.') }}</span> · Saldo: <span id="valSaldo50">R$ {{ number_format($saldo50, 2, ',', '.') }}</span></div>
            </div>
        </div>
    </div>
    <div class="card bg-white border-0 rounded-3">
        <div class="card-body p-4">

            @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
            @endif

            <div id="alertRegra" class="alert alert-warning d-none"></div>

            <form action="{{ $action }}" method="POST" enctype="multipart/form-data" id="formAditivo">
                @csrf
                @method($method)

                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label">Número (opcional)</label>
                        <input type="text" name="numero" class="form-control" value="{{ old('numero', $aditivo->numero ?? '') }}">
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label">Data de assinatura *</label>
                        <input type="date" name="data_assinatura" class="form-control" required value="{{ old('data_assinatura', !empty($aditivo?->data_assinatura) ? Carbon::parse($aditivo->data_assinatura)->format('Y-m-d') : '') }}">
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

                    <div class="col-12">
                        <label class="form-label">Tipo de aditivo *</label>
                        <select name="tipo" class="form-select" id="tipoAditivo" required>
                            <option value="VALOR" @selected($tp==='VALOR')>VALOR (Alteração financeira)</option>
                            <option value="PRORROGACAO" @selected($tp==='PRORROGACAO')>PRAZO (Execução / Vigência)</option>
                            @if(($contrato->vcontinuado ?? false))
                            <option value="PRORROG_VIG_ATUALIZA_VALOR" @selected($tp==='PRORROG_VIG_ATUALIZA_VALOR')>TERMO ADITIVO DE PRORROGAÇÃO DE VIGÊNCIA COM ATUALIZAÇÃO DO VALOR GLOBAL</option>
                            @endif
                            <option value="REMANEJAMENTO" @selected($tp==='REMANEJAMENTO')>TÉCNICO</option>
                            <option value="OUTRO" @selected($tp==='OUTRO')>ADMINISTRATIVO / FORMAL</option>
                        </select>
                    </div>

                    {{-- BLOCO VALOR --}}
                    <div class="col-12" data-bloco="VALOR">
                        <div class="border rounded-3 p-3 mt-3">
                            <div class="fw-semibold mb-3 d-flex align-items-center gap-2 text-success">
                                <i class="material-symbols-outlined">payments</i> Aditivo de Valor
                            </div>
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label class="form-label">Subtipo (tabela) *</label>
                                    <select name="subtipos_id" id="subtipoValor" class="form-select">
                                        <option value="">Selecione…</option>
                                        @foreach(($subtiposByTipo['VALOR'] ?? collect()) as $s)
                                        <option value="{{ $s->id }}" @selected((int)$subtipoSelected === (int)$s->id)
                                            data-label="{{ $s->label }}" data-lim-a="{{ $s->lim_a }}"
                                            data-lim-s="{{ $s->lim_s }}" data-codigo="{{ $s->codigo }}">
                                            {{ $s->label }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="kpi-card py-2 px-3 soft-blue border-0 shadow-none">
                                        <div class="kpi-title mb-1">Impacto Final (Net)</div>
                                        <div class="kpi-value" id="previewImpacto">R$ 0,00</div>
                                        <div class="kpi-sub" id="previewPct">—</div>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label text-success fw-bold">Acréscimo (+)</label>
                                    <input type="number" step="0.01" name="acrescimo_repasse" id="acrescimo_repasse" class="form-control fw-bold bg-light" readonly>
                                    <div class="hint-muted mt-1" id="hintAcrescimo">—</div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label text-danger fw-bold">Supressão (-)</label>
                                    <input type="number" step="0.01" name="acrescimo_contrapartida" id="acrescimo_contrapartida" class="form-control fw-bold bg-light" readonly>
                                    <div class="hint-muted mt-1" id="hintSupressao">—</div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label">Total Net</label>
                                    <input type="number" step="0.01" name="acrescimo_global" id="acrescimo_global" class="form-control fw-bold bg-light" readonly>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Composição por Obra --}}
                    <div class="col-12 mt-4" id="containerObras">
                        <div class="border rounded-4 overflow-hidden border">
                            <div class="bg-light p-3 border-bottom d-flex align-items-center justify-content-between">
                                <h6 class="mb-0 fw-bold text-secondary d-flex align-items-center gap-2">
                                    <i class="material-symbols-outlined fs-5">account_tree</i> Distribuição por Obra
                                </h6>
                            </div>
                            {{-- resources/views/contratos/aditivos/create-edit.blade.php --}}

                            <div class="col-12 mt-4" id="containerObras">
                                <div class="card border-0 shadow-sm rounded-4">
                                    <div class="card-header bg-white py-3 border-bottom-0">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <h6 class="mb-0 fw-bold text-dark d-flex align-items-center gap-2">
                                                <i class="material-symbols-outlined text-primary">layers</i>
                                                Distribuição por Obra
                                            </h6>
                                            <span class="badge rounded-pill bg-primary-soft text-primary px-3">
                    {{ $obrasDaLicitacao->count() }} Obras
                </span>
                                        </div>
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
                                                        Vigente: R$ {{ number_format($obra->valor_contrato, 2, ',', '.') }}
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="input-group input-group-sm justify-content-end">
                                                        <span class="input-group-text bg-green-soft border-0 text-success"><i class="material-symbols-outlined fs-6">add</i></span>
                                                        <input type="number" step="0.01" name="composicao_acrescimo[{{ $obra->id }}]"
                                                               class="form-control border-0 bg-light fw-bold text-end input-obra-pos"
                                                               style="max-width: 130px; border-radius: 0 8px 8px 0;"
                                                               placeholder="0,00" value="{{ old('composicao_acrescimo.'.$obra->id) }}">
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="input-group input-group-sm justify-content-end">
                                                        <span class="input-group-text bg-red-soft border-0 text-danger"><i class="material-symbols-outlined fs-6">remove</i></span>
                                                        <input type="number" step="0.01" name="composicao_supressao[{{ $obra->id }}]"
                                                               class="form-control border-0 bg-light fw-bold text-end input-obra-neg"
                                                               style="max-width: 130px; border-radius: 0 8px 8px 0;"
                                                               placeholder="0,00" value="{{ old('composicao_supressao.'.$obra->id) }}">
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
                                                <small class="text-muted" id="totalCheckHint">Soma líquida distribuída</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <style>
                                /* Cores Suaves para Inputs Modernos */
                                .bg-green-soft { background-color: #e8f5e9 !important; }
                                .bg-red-soft { background-color: #ffebee !important; }
                                .bg-primary-soft { background-color: #e3f2fd !important; }
                                .form-control:focus { box-shadow: none !important; background-color: #eee !important; }
                                .fw-black { font-weight: 900; }
                                .table > :not(caption) > * > * { border-bottom-width: 0; }
                            </style>
                        </div>
                    </div>
                    {{-- Insira este bloco logo após o fechamento do div do containerObras --}}
                    <div class="row g-3 mt-2">
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold">Tem impacto no convênio? *</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="material-symbols-outlined fs-5">handshake</i></span>
                                <select name="vconvenio" class="form-select" required>
                                    @php $vc = old('vconvenio', $aditivo->vconvenio ?? 'N'); @endphp
                                    <option value="S" @selected($vc==='S')>Sim, altera repasse/contrapartida</option>
                                    <option value="N" @selected($vc==='N')>Não, alteração apenas municipal</option>
                                </select>
                            </div>
                            <div class="form-text">Informe se este aditivo precisa ser reportado ao órgão concedente.</div>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button class="btn btn-primary px-5" type="submit">Salvar Aditivo</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const VALOR_BASE = Number(@json($valorBase));
        const JA_ACRESCIDO = Number(@json($jaAcrescido));
        const JA_SUPRIMIDO = Number(@json($jaSuprimido));
        const TIPO_PRORROG_ATUALIZA = 'PRORROG_VIG_ATUALIZA_VALOR';
        const NAO_CONTA_LIMITE = new Set(['REAJUSTE','REPACTUACAO','REEQUILIBRIO','ATRASO_PAGAMENTO']);

        const form = document.getElementById('formAditivo');
        const tipo = document.getElementById('tipoAditivo');
        const alertRegra = document.getElementById('alertRegra');

        const rep = document.getElementById('acrescimo_repasse');
        const sup = document.getElementById('acrescimo_contrapartida');
        const glob = document.getElementById('acrescimo_global');
        const subtipoValor = document.getElementById('subtipoValor');
        const previewImpacto = document.getElementById('previewImpacto');

        function showAlert(msg, type='warning'){
            alertRegra.className = `alert alert-${type}`;
            alertRegra.textContent = msg;
            alertRegra.classList.remove('d-none');
        }

        function hideAlert(){ alertRegra.classList.add('d-none'); }

        function syncValores() {
            let somaPos = 0;
            let somaNeg = 0;

            document.querySelectorAll('.input-obra-pos').forEach(i => {
                somaPos += parseFloat(i.value || 0);
            });

            document.querySelectorAll('.input-obra-neg').forEach(i => {
                somaNeg += parseFloat(i.value || 0);
            });

            if(rep) rep.value = somaPos.toFixed(2);
            if(sup) sup.value = somaNeg.toFixed(2);

            const net = somaPos - somaNeg;
            if(glob) glob.value = net.toFixed(2);

            if(previewImpacto) {
                previewImpacto.textContent = 'R$ ' + net.toLocaleString('pt-BR', {minimumFractionDigits:2});
                previewImpacto.className = net >= 0 ? 'kpi-value text-success' : 'kpi-value text-danger';
            }

            const distDisplay = document.getElementById('totalDistribuido');
            if(distDisplay) {
                distDisplay.textContent = 'R$ ' + net.toLocaleString('pt-BR', {minimumFractionDigits:2});
                distDisplay.className = net >= 0 ? 'h4 mb-0 fw-black text-success' : 'h4 mb-0 fw-black text-danger';
            }

            validateValorLimits();
        }

        function validateValorLimits() {
            if (tipo.value !== 'VALOR') return true;
            const opt = subtipoValor.options[subtipoValor.selectedIndex];
            if (!opt || !opt.value) return true;
            if (NAO_CONTA_LIMITE.has(opt.dataset.codigo)) return true;

            const vA = parseFloat(rep.value || 0);
            const vS = parseFloat(sup.value || 0);
            const limA = opt.dataset.limA === '' ? null : Number(opt.dataset.limA);
            const limS = opt.dataset.limS === '' ? null : Number(opt.dataset.limS);

            let erro = false;
            let msg = "";

            if (limA !== null) {
                const maxA = Math.max(0, (VALOR_BASE * limA) - JA_ACRESCIDO);
                if (vA > (maxA + 0.01)) {
                    rep.classList.add('border-danger', 'text-danger');
                    erro = true;
                    msg = `Acréscimo excede o saldo de R$ ${maxA.toLocaleString('pt-BR')}.`;
                } else { rep.classList.remove('border-danger', 'text-danger'); }
            }

            if (limS !== null) {
                const maxS = Math.max(0, (VALOR_BASE * limS) - JA_SUPRIMIDO);
                if (vS > (maxS + 0.01)) {
                    sup.classList.add('border-danger', 'text-danger');
                    erro = true;
                    msg = msg || `Supressão excede o saldo de R$ ${maxS.toLocaleString('pt-BR')}.`;
                } else { sup.classList.remove('border-danger', 'text-danger'); }
            }

            if (erro) { showAlert(msg, 'danger'); return false; }
            hideAlert();
            return true;
        }

        function toggleBlocos() {
            const tipo = tipoSelect.value;
            const containerObras = document.getElementById('containerObras');

            // Mapeamento de quem aparece em cada tipo
            document.querySelectorAll('[data-bloco]').forEach(bloco => {
                const blocoTipo = bloco.dataset.bloco;

                // Regra:
                // Se for VALOR -> mostra bloco VALOR
                // Se for PRORROGACAO -> mostra bloco PRORROGACAO
                // Se for ESPECIAL -> mostra AMBOS
                const deveExibir = (tipo === blocoTipo) ||
                    (tipo === 'PRORROG_VIG_ATUALIZA_VALOR' && (blocoTipo === 'VALOR' || blocoTipo === 'PRORROGACAO'));

                bloco.style.display = deveExibir ? '' : 'none';

                // Habilita/Desabilita os inputs para não dar erro de 'required' no Laravel
                bloco.querySelectorAll('input, select').forEach(el => {
                    el.disabled = !deveExibir;
                });
            });

            // Tabela de Obras só aparece se houver VALOR envolvido
            const obrasVisible = (tipo === 'VALOR' || tipo === 'PRORROG_VIG_ATUALIZA_VALOR');
            if (containerObras) {
                containerObras.style.display = obrasVisible ? '' : 'none';
                containerObras.querySelectorAll('input').forEach(el => {
                    el.disabled = !obrasVisible;
                });
            }
        }

        form.addEventListener('submit', (e) => {
            if (!validateValorLimits()) {
                e.preventDefault();
                window.scrollTo(0, 0);
            }
        });

        document.querySelectorAll('.input-obra-pos, .input-obra-neg').forEach(i => i.addEventListener('input', syncValores));
        tipo.addEventListener('change', toggleBlocos);
        subtipoValor.addEventListener('change', syncValores);

        toggleBlocos();
        syncValores();
    });
</script>
@endsection

