@extends('layouts.template')

@section('content')
@php
  // Pré-cargas
  $cronEnabled = old('cronograma_enabled', 1);
  $cronQtd     = old('cronograma_qtd', 4);

  // Bases
  $baseRepasse = (float) old('valor_repasse', $convenio->valor_repasse ?? 0);
  $baseContra  = (float) old('contrapartida',  $convenio->contrapartida ?? 0);

  // Se houver cronograma existente e quiser pré-carregar:
  $preRepasse = old('parcelas_repasse', $convenio->cronogramas()->where('fonte','REPASSE')->orderBy('parcela')->get()->map(fn($r)=>[
      'percent'=>null,
      'valor'=>(float)$r->valor_previsto,
      'competencia'=>$r->competencia,
      'data_prevista'=>optional($r->data_prevista)->format('Y-m-d'),
      'observacao'=>$r->observacao,
  ])->toArray());

  $preContra = old('parcelas_contra', $convenio->cronogramas()->where('fonte','CONTRAPARTIDA')->orderBy('parcela')->get()->map(fn($r)=>[
      'percent'=>null,
      'valor'=>(float)$r->valor_previsto,
      'competencia'=>$r->competencia,
      'data_prevista'=>optional($r->data_prevista)->format('Y-m-d'),
      'observacao'=>$r->observacao,
  ])->toArray());
@endphp

<div class="main-content-container overflow-hidden">
  {{-- Header + Breadcrumb --}}
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
    <div>
      <h3 class="mb-0">Cronograma Financeiro</h3>
      <small class="text-secondary d-block mt-1">
        Convênio: <b>{{ $convenio->numero }}</b>
        @if($convenio->concedente) — {{ $convenio->concedente->sigla ? $convenio->concedente->sigla.' – ' : '' }}{{ $convenio->concedente->descricao }} @endif
      </small>
    </div>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb align-items-center mb-0 lh-1">
        <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none d-flex align-items-center"><i class="ri-home-8-line fs-15 text-primary me-1"></i> Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('convenios.index') }}" class="text-decoration-none">Convênios</a></li>
        <li class="breadcrumb-item active" aria-current="page"><span class="text-secondary">Cronograma</span></li>
      </ol>
    </nav>
  </div>

  {{-- Alerts --}}
  @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
  @if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
  @endif

  <div class="card bg-white border rounded-10">
    <form class="p-20" method="POST" action="{{ route('convenios.cronograma.store', $convenio) }}">
      @csrf

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
        <div class="d-flex align-items-center gap-3">
          <h6 class="mb-0">Cronograma Financeiro</h6>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="cronograma_enabled"
                   name="cronograma_enabled" value="1" {{ $cronEnabled ? 'checked' : '' }}>
            <label class="form-check-label" for="cronograma_enabled">Ativar</label>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2">
          <div class="input-group input-group-sm" style="width: 220px;">
            <span class="input-group-text">Qtd. parcelas</span>
            <input type="number" min="1" max="60" class="form-control" id="cronograma_qtd"
                   name="cronograma_qtd" value="{{ $cronQtd }}" {{ $cronEnabled ? '' : 'disabled' }}>
          </div>
          <button type="button" id="btn-gerar-parcelas" class="btn btn-outline-primary btn-sm" {{ $cronEnabled ? '' : 'disabled' }}>
            Gerar linhas
          </button>
        </div>
      </div>

      <div id="cronTabsWrap" style="{{ $cronEnabled ? '' : 'display:none' }}">
        <ul class="nav nav-tabs mb-3" id="cronTabs">
          <li class="nav-item">
            <button type="button" class="nav-link active" data-target="#tab-repasse">
              Repasse (base: R$ <span id="base-repasse">{{ number_format($baseRepasse,2,',','.') }}</span>)
            </button>
          </li>
          <li class="nav-item">
            <button type="button" class="nav-link" data-target="#tab-contra">
              Contrapartida (base: R$ <span id="base-contra">{{ number_format($baseContra,2,',','.') }}</span>)
            </button>
          </li>
        </ul>

        <div class="d-flex flex-wrap gap-2 mb-2">
          <button type="button" id="btn-preset-20402020" class="btn btn-outline-secondary btn-sm">Aplicar 20 / 40 / 20 / 20</button>
          <button type="button" id="btn-rateio-igual" class="btn btn-outline-secondary btn-sm">Ratear 100% igualmente</button>
        </div>

        {{-- TAB REPASSE --}}
        <div id="tab-repasse">
          <div class="table-responsive">
            <table class="table align-middle mb-2" id="tbl-repasse">
              <thead class="table-light">
                <tr>
                  <th style="width:60px">#</th>
                  <th style="width:130px">% (opcional)</th>
                  <th style="width:160px">Valor (opcional)</th>
                  <th style="width:150px">Competência</th>
                  <th style="width:150px">Data Prevista</th>
                  <th>Observação</th>
                  <th class="text-end" style="width:160px">Previsto (R$)</th>
                  <th style="width:60px"></th>
                </tr>
              </thead>
              <tbody id="body-repasse"></tbody>
              <tfoot>
                <tr>
                  <th class="text-end">Totais</th>
                  <th id="total-pct-repasse">0%</th>
                  <th id="total-val-explicito-repasse">0,00</th>
                  <th colspan="2"></th>
                  <th></th>
                  <th class="text-end" id="total-previsto-repasse">0,00</th>
                  <th></th>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>

        {{-- TAB CONTRAPARTIDA --}}
        <div id="tab-contra" style="display:none;">
          <div class="table-responsive">
            <table class="table align-middle mb-2" id="tbl-contra">
              <thead class="table-light">
                <tr>
                  <th style="width:60px">#</th>
                  <th style="width:130px">% (opcional)</th>
                  <th style="width:160px">Valor (opcional)</th>
                  <th style="width:150px">Competência</th>
                  <th style="width:150px">Data Prevista</th>
                  <th>Observação</th>
                  <th class="text-end" style="width:160px">Previsto (R$)</th>
                  <th style="width:60px"></th>
                </tr>
              </thead>
              <tbody id="body-contra"></tbody>
              <tfoot>
                <tr>
                  <th class="text-end">Totais</th>
                  <th id="total-pct-contra">0%</th>
                  <th id="total-val-explicito-contra">0,00</th>
                  <th colspan="2"></th>
                  <th></th>
                  <th class="text-end" id="total-previsto-contra">0,00</th>
                  <th></th>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>

        <small class="text-secondary d-block">
          * Se preencher <strong>valor</strong>, ele prevalece sobre <strong>%</strong>. Caso contrário, o previsto é calculado por % sobre a <strong>base</strong> da fonte.
        </small>
      </div>

      <div class="d-flex justify-content-between mt-4">
        <a href="{{ route('convenios.show', $convenio) }}" class="btn btn-light">Voltar</a>
        <button type="submit" class="btn btn-primary text-white">Salvar Cronograma</button>
      </div>

      {{-- Templates --}}
      <template id="tpl-row-repasse">
        <tr class="cron-row">
          <td class="col-parcela"></td>
          <td>
            <div class="input-group input-group-sm">
              <input type="number" min="0" step="0.01" class="form-control inp-percent" placeholder="%">
              <span class="input-group-text">%</span>
            </div>
          </td>
          <td>
            <div class="input-group input-group-sm">
              <span class="input-group-text">R$</span>
              <input type="number" min="0" step="0.01" class="form-control inp-valor" placeholder="0,00">
            </div>
          </td>
          <td><input type="text"  class="form-control form-control-sm inp-competencia" placeholder="AAAA-MM" pattern="\d{4}-\d{2}"></td>
          <td><input type="date"  class="form-control form-control-sm inp-data"></td>
          <td><input type="text"  class="form-control form-control-sm inp-obs"  placeholder="Observação (opcional)"></td>
          <td class="text-end"><span class="badge bg-light text-dark preview-valor">0,00</span></td>
          <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm btn-del">—</button></td>
        </tr>
      </template>

      <template id="tpl-row-contra">
        <tr class="cron-row">
          <td class="col-parcela"></td>
          <td>
            <div class="input-group input-group-sm">
              <input type="number" min="0" step="0.01" class="form-control inp-percent" placeholder="%">
              <span class="input-group-text">%</span>
            </div>
          </td>
          <td>
            <div class="input-group input-group-sm">
              <span class="input-group-text">R$</span>
              <input type="number" min="0" step="0.01" class="form-control inp-valor" placeholder="0,00">
            </div>
          </td>
          <td><input type="text"  class="form-control form-control-sm inp-competencia" placeholder="AAAA-MM" pattern="\d{4}-\d{2}"></td>
          <td><input type="date"  class="form-control form-control-sm inp-data"></td>
          <td><input type="text"  class="form-control form-control-sm inp-obs"  placeholder="Observação (opcional)"></td>
          <td class="text-end"><span class="badge bg-light text-dark preview-valor">0,00</span></td>
          <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm btn-del">—</button></td>
        </tr>
      </template>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
(function(){
  // Helpers
  function $id(id){ return document.getElementById(id); }
  function on(el, ev, fn){ if(el) el.addEventListener(ev, fn, false); }
  function n(x){ var v=parseFloat(x); return isNaN(v)?0:v; }
  function moneyBR(x){ try{return (x||0).toLocaleString('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:2});}catch(e){return (x||0).toFixed(2);} }
  function toCompetencia(dateStr){ if(!dateStr) return ''; var p=dateStr.split('-'); if(p.length<2) return ''; var y=p[0],m=p[1]; if(!/^\d{4}$/.test(y)||!/^\d{2}$/.test(m)) return ''; return y+'-'+m; }

  // Controles
  var swCron   = $id('cronograma_enabled');
  var cronWrap = $id('cronTabsWrap');
  var qtdInp   = $id('cronograma_qtd');
  var btnGerar = $id('btn-gerar-parcelas');
  var btnPreset= $id('btn-preset-20402020');
  var btnIgual = $id('btn-rateio-igual');

  var tabs      = document.querySelectorAll('#cronTabs .nav-link');
  var tabRepDiv = $id('tab-repasse');
  var tabConDiv = $id('tab-contra');

  var repasseBase = {{ number_format($baseRepasse,2,'.','') }};
  var contraBase  = {{ number_format($baseContra,2,'.','') }};
  var baseRepSpan = $id('base-repasse');
  var baseConSpan = $id('base-contra');

  var bodyRep = $id('body-repasse');
  var bodyCon = $id('body-contra');
  var tplRep  = $id('tpl-row-repasse');
  var tplCon  = $id('tpl-row-contra');

  var totalPctRep   = $id('total-pct-repasse');
  var totalValExplR = $id('total-val-explicito-repasse');
  var totalPrevRep  = $id('total-previsto-repasse');

  var totalPctCon   = $id('total-pct-contra');
  var totalValExplC = $id('total-val-explicito-contra');
  var totalPrevCon  = $id('total-previsto-contra');

  function activeTab(){
    var btn = document.querySelector('#cronTabs .nav-link.active');
    return btn && btn.getAttribute('data-target') === '#tab-contra' ? 'contra' : 'repasse';
  }

  function toggleCron(onFlag){
    qtdInp.disabled  = !onFlag;
    btnGerar.disabled= !onFlag;
    btnPreset.disabled = !onFlag;
    btnIgual.disabled  = !onFlag;
    cronWrap.style.display = onFlag ? '' : 'none';
    if(!onFlag){ bodyRep.innerHTML=''; bodyCon.innerHTML=''; updateTotals('repasse'); updateTotals('contra'); }
  }
  on(swCron,'change', ()=>toggleCron(swCron.checked));
  toggleCron(!!swCron.checked);

  tabs.forEach(function(btn){
    on(btn,'click', function(){
      tabs.forEach(b=>b.classList.remove('active'));
      btn.classList.add('active');
      var tgt=btn.getAttribute('data-target');
      tabRepDiv.style.display = (tgt==='#tab-repasse')?'':'none';
      tabConDiv.style.display = (tgt==='#tab-contra') ?'':'none';
    });
  });

  function renumber(which){
    var body=(which==='contra')?bodyCon:bodyRep;
    body.querySelectorAll('.cron-row').forEach(function(tr,i){
      var prefix=(which==='contra')?'parcelas_contra':'parcelas_repasse';
      tr.querySelector('.col-parcela').textContent=i+1;
      tr.querySelector('.inp-percent').name     = prefix+'['+i+'][percent]';
      tr.querySelector('.inp-valor').name       = prefix+'['+i+'][valor]';
      tr.querySelector('.inp-competencia').name = prefix+'['+i+'][competencia]';
      tr.querySelector('.inp-data').name        = prefix+'['+i+'][data_prevista]';
      tr.querySelector('.inp-obs').name         = prefix+'['+i+'][observacao]';
    });
  }

  function base(which){ return which==='contra' ? contraBase : repasseBase; }

  function updateTotals(which){
    var body=(which==='contra')?bodyCon:bodyRep;
    var totalPctEl=(which==='contra')?totalPctCon:totalPctRep;
    var totalExplEl=(which==='contra')?totalValExplC:totalValExplR;
    var totalPrevEl=(which==='contra')?totalPrevCon:totalPrevRep;

    var b=base(which), tp=0, tvExp=0, tvPrev=0;
    body.querySelectorAll('.cron-row').forEach(function(tr){
      var pct=n(tr.querySelector('.inp-percent').value);
      var val=n(tr.querySelector('.inp-valor').value);
      tp+=pct;
      if(val>0) tvExp+=val;
      tvPrev += (val>0 ? val : (b*(pct/100)));
    });
    totalPctEl.textContent = tp.toFixed(2)+'%';
    totalExplEl.textContent= moneyBR(tvExp);
    totalPrevEl.textContent= moneyBR(tvPrev);
  }

  function bindRow(tr, which){
    var inpPercent=tr.querySelector('.inp-percent');
    var inpValor  =tr.querySelector('.inp-valor');
    var inpData   =tr.querySelector('.inp-data');
    var inpComp   =tr.querySelector('.inp-competencia');
    var btnDel    =tr.querySelector('.btn-del');

    function refresh(){
      var val=n(inpValor.value), pct=n(inpPercent.value), b=base(which);
      var previsto=(val>0)?val:(b*(pct/100));
      tr.querySelector('.preview-valor').textContent = moneyBR(previsto);
      updateTotals(which);
    }
    on(inpPercent,'input',refresh);
    on(inpValor,'input',refresh);

    function syncCompetencia(){
      var comp = toCompetencia(inpData.value);
      if(comp) inpComp.value = comp;
    }
    on(inpData,'change',syncCompetencia);
    on(inpData,'input',syncCompetencia);

    on(btnDel,'click', function(){ tr.remove(); renumber(which); updateTotals(which); });
  }

  function addRow(which, values){
    var tpl=(which==='contra')?tplCon:tplRep;
    var body=(which==='contra')?bodyCon:bodyRep;
    body.appendChild(tpl.content.cloneNode(true));
    var tr=body.lastElementChild;

    if(values){
      if(values.percent!=null) tr.querySelector('.inp-percent').value=values.percent;
      if(values.valor!=null)   tr.querySelector('.inp-valor').value=values.valor;
      if(values.competencia)   tr.querySelector('.inp-competencia').value=values.competencia;
      if(values.data_prevista) tr.querySelector('.inp-data').value=values.data_prevista;
      if(values.observacao)    tr.querySelector('.inp-obs').value=values.observacao;
      if(values.data_prevista && !values.competencia){
        var comp=toCompetencia(values.data_prevista); if(comp) tr.querySelector('.inp-competencia').value=comp;
      }
    }

    bindRow(tr, which);
    renumber(which);
    // preview inicial
    var val=n(tr.querySelector('.inp-valor').value);
    var pct=n(tr.querySelector('.inp-percent').value);
    var previsto=(val>0)?val:(base(which)*(pct/100));
    tr.querySelector('.preview-valor').textContent = moneyBR(previsto);
    updateTotals(which);
  }

  function generateRows(which, q){
    var body=(which==='contra')?bodyCon:bodyRep;
    body.innerHTML='';
    var qty=Math.max(1, Math.min(60, parseInt(q||1,10)));
    for(var i=0;i<qty;i++) addRow(which);
  }

  function updateBases(){
    baseRepSpan.textContent = moneyBR(repasseBase);
    baseConSpan.textContent = moneyBR(contraBase);
    // atualizar previews existentes
    ['repasse','contra'].forEach(function(w){
      var body=(w==='contra')?bodyCon:bodyRep;
      var b=base(w);
      body.querySelectorAll('.cron-row').forEach(function(tr){
        var val=n(tr.querySelector('.inp-valor').value);
        var pct=n(tr.querySelector('.inp-percent').value);
        tr.querySelector('.preview-valor').textContent = moneyBR(val>0?val:(b*(pct/100)));
      });
      updateTotals(w);
    });
  }

  // Ações
  on(btnGerar,'click', function(){
    if(!swCron.checked) return;
    var which=activeTab();
    var q=parseInt(qtdInp.value||4,10);
    generateRows(which, q);
  });

  on(btnPreset,'click', function(){
    if(!swCron.checked) return;
    var which=activeTab();
    generateRows(which, 4);
    var body=(which==='contra')?bodyCon:bodyRep;
    var pcts=[20,40,20,20];
    body.querySelectorAll('.cron-row').forEach(function(tr,i){
      tr.querySelector('.inp-percent').value=pcts[i]||0;
      tr.querySelector('.inp-valor').value='';
    });
    updateBases();
  });

  on(btnIgual,'click', function(){
    if(!swCron.checked) return;
    var which=activeTab();
    var body=(which==='contra')?bodyCon:bodyRep;
    var q=body.querySelectorAll('.cron-row').length || parseInt(qtdInp.value||1,10);
    generateRows(which, q);
    var basePct=Math.floor((10000/q))/100, soma=0;
    body.querySelectorAll('.cron-row').forEach(function(tr,i){
      var pct=(i===q-1)?(100-soma):basePct;
      tr.querySelector('.inp-percent').value=pct.toFixed(2);
      tr.querySelector('.inp-valor').value='';
      soma+=pct;
    });
    updateBases();
  });

  // Pré-carrega dados existentes (se houver)
  (function preload(){
    // repasse
    if(@json($preRepasse).length){
      generateRows('repasse', @json($preRepasse).length);
      @json($preRepasse).forEach(function(p){ addRow('repasse', p); });
    }else{
      generateRows('repasse', {{ (int)$cronQtd }});
    }
    // contra
    if(@json($preContra).length){
      generateRows('contra', @json($preContra).length);
      @json($preContra).forEach(function(p){ addRow('contra', p); });
    }
    updateBases();
  })();
})();
</script>
@endpush
