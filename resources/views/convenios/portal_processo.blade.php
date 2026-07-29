@extends('layouts.template')

@section('content')
<style>
  /* ====== ESTILO ====== */
  .page-title{display:flex;align-items:center;gap:.6rem}
  .page-title .material-symbols-outlined{font-size:28px}
  .toolbar{position:sticky;top:0;z-index:10;background:#fff;border-radius:12px;border:1px solid #e8e8e8}
  .toolbar .form-control,.toolbar .btn{height:44px}
  .table thead th{background:#0d3b66;color:#fff;border-color:#0d3b66}
  .table tbody td{vertical-align:middle}
  .badge-soft{background:#eef3ff;color:#1f4ed8;border:1px solid #dfe8ff}
  .badge-status{font-weight:600;border-radius:20px;padding:.3rem .6rem}
  .badge-normal{background:#eefbf4;color:#1a7f37;border:1px solid #d6f5e3}
  .badge-alerta{background:#fff7e6;color:#8a5a00;border:1px solid #ffe8b3}
  .badge-critico{background:#ffeceb;color:#9a1f1f;border:1px solid #ffd1cf}
  .card-soft{background:#f8fafc;border:1px solid #eef2f7;border-radius:12px}
  .muted{color:#6b7280}
  .text-mono{font-family:ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace}
  .row-gap{row-gap:1rem}
  .skeleton{animation:pulse 1.1s infinite ease-in-out;background:linear-gradient(90deg,#f3f4f6 25%,#edeff3 37%,#f3f4f6 63%);background-size:400% 100%}
  @keyframes pulse{0%{background-position:100% 0}100%{background-position:0 0}}
</style>

<div class="main-content-container">

  <div class="page-title mb-3">
    <span class="material-symbols-outlined">contract</span>
    <h3 class="mb-0">Consulta Pública — Convênios por Nº do Processo/Original</h3>
  </div>

  {{-- Toolbar / Filtros --}}
  <div class="toolbar p-3 mb-3">
    <div class="row g-2 align-items-end">
      <div class="col-lg-4">
        <label class="form-label mb-1">Número do Processo Ou N. Original</label>
        <input id="f_num" class="form-control text-mono" placeholder="">
      </div>
      <div class="col-auto">
        <button id="btnBuscar" class="btn btn-primary   text-white px-4">
          <span class="material-symbols-outlined align-middle text-white me-1">search</span>Buscar
        </button>
      </div>
      <div class="col-auto">
        <button id="btnLimpar" class="btn btn-outline-secondary">
          <span class="material-symbols-outlined align-middle me-1">backspace</span>Limpar
        </button>
      </div>
      <div class="col d-none d-lg-block text-end">
        <span class="muted small">Fonte: Portal da Transparência (dados públicos, sem anexos por API)</span>
      </div>
    </div>
  </div>

  {{-- Grid --}}
  <div class="table-responsive shadow-sm rounded">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th style="width:15%">Nº Convênio</th>
          <th style="width:16%">Nº Processo</th>
          <th>Objeto</th>
          <th style="width:12%">Situação</th>
          <th style="width:16%">Vigência</th>
          <th style="width:14%">Valores</th>
          <th style="width:13%" class="text-end">Ações</th>
        </tr>
      </thead>
      <tbody id="grid">
        <tr>
          <td colspan="7" class="text-center py-4 muted">
            Informe o Nº do Processo e clique <b>Buscar</b>.
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  {{-- Pager --}}
  <div class="d-flex justify-content-end align-items-center gap-2 mt-3">
    <button id="p_prev" class="btn btn-outline-secondary btn-sm">
      &laquo; Anterior
    </button>
    <button id="p_next" class="btn btn-outline-secondary btn-sm">
      Próxima &raquo;
    </button>
    <div class="small muted">Página <span id="p_atual">1</span></div>
  </div>
</div>
@endsection

@push('scripts')
@php $FETCH_URL = route('convenios.portal.processo.fetch'); @endphp
<script>const FETCH_URL = "{{ $FETCH_URL }}";</script>

@verbatim
<script>
(function(){
  const grid   = document.getElementById('grid');
  const fNum   = document.getElementById('f_num');
  const pPrev  = document.getElementById('p_prev');
  const pNext  = document.getElementById('p_next');
  const pAtual = document.getElementById('p_atual');
  const btnBuscar = document.getElementById('btnBuscar');
  const btnLimpar = document.getElementById('btnLimpar');

  let pagina = 1;

  // ==== helpers ====
  const money  = v => (v==null ? '—' : new Intl.NumberFormat('pt-BR',{style:'currency',currency:'BRL'}).format(v));
  const dateBR = v => { if(!v) return '—'; const d = new Date(v); return isNaN(d) ? v : d.toLocaleDateString('pt-BR'); };
  const rowInfo = (m,err=false)=>'<tr><td colspan="7" class="text-center '+(err?'text-danger':'muted')+' py-4">'+m+'</td></tr>';
  function g(o, path, fallback='—'){ try{ return path.split('.').reduce((acc,k)=>acc?.[k], o) ?? fallback; }catch(e){ return fallback; } }

  // status -> badge
  function statusBadge(s){
    const v = (s||'').toUpperCase();
    let cls = 'badge-status badge-soft';
    if (['NORMAL','EM EXECUÇÃO','EM EXECUCAO'].includes(v)) cls = 'badge-status badge-normal';
    else if (['EM ANÁLISE','EM ANALISE','PENDENTE'].includes(v)) cls = 'badge-status badge-alerta';
    else if (['CANCELADO','INADIMPLENTE','IRREGULAR'].includes(v)) cls = 'badge-status badge-critico';
    return '<span class="'+cls+'">'+(s||'—')+'</span>';
  }

  // Links oficiais (consulta pública / portal / gov.br)
  function transferegovLinks(numeroConvenio){
    if(!numeroConvenio) return { consulta:null, portal:null, institucional:null };
    return {
      consulta: 'https://transferegov.com.br/siconv/principal/MostraPrincipalConsultarConvenio.do',
      portal: 'https://portal.transferegov.sistema.gov.br/',
      institucional: 'https://www.gov.br/transferegov/pt-br/sistemas/acesso-livre'
    };
  }

  // Bloco “dados tratados”
  function renderDetalhesTratados(x){
    const nConv   = g(x,'dimConvenio.numero');
    const nProc   = g(x,'numeroProcesso');
    const objeto  = g(x,'dimConvenio.objeto');
    const situ    = g(x,'situacao');

    const vigIni  = g(x,'dataInicioVigencia', null);
    const vigFim1 = g(x,'dataFinalVigencia', null);
    const vigFim2 = g(x,'dataFimVigencia', null);
    const vigFim  = vigFim1 || vigFim2;

    const orgaoSigla = g(x,'orgao.sigla');
    const orgaoNome  = g(x,'orgao.nome');
    const ugNome     = g(x,'unidadeGestora.nome');

    const convNome   = g(x,'convenente.nome');
    const convCNPJ   = g(x,'convenente.cnpjFormatado');
    const munNome    = g(x,'municipioConvenente.nomeIBGE');
    const ufSigla    = g(x,'municipioConvenente.uf.nome');
    const ufExtenso  = g(x,'municipioConvenente.uf.sigla');

    const funcao     = g(x,'subfuncao.funcao.descricaoFuncao');
    const subfuncao  = g(x,'subfuncao.descricaoSubfuncap');

    const vGlobal    = money(g(x,'valor'));
    const vRep       = money(g(x,'valorRepasse'));
    const vCont      = money(g(x,'valorContrapartida'));
    const vLib       = money(g(x,'valorLiberado'));
    const vLibUlt    = money(g(x,'valorDaUltimaLiberacao'));

    const dRef       = dateBR(g(x,'dataReferencia', null));
    const dPub       = dateBR(g(x,'dataPublicacao', null));
    const dLibUlt    = dateBR(g(x,'dataUltimaLiberacao', null));
    const dConc      = dateBR(g(x,'dataConclusao', null));

    const links = transferegovLinks(nConv);

const botoes =
  '<div class="mt-3 d-flex gap-2 flex-wrap">'+
    '<button type="button" class="btn btn-sm btn-outline-secondary" data-copy="'+(nProc||'')+'">Copiar nº do processo</button>'+
    (links.consulta
      ? '<a class="btn btn-sm btn-primary" target="_blank" rel="noopener" href="'+links.consulta+'" title="Abra a consulta e cole o nº do processo: '+(nProc||'')+'">Arquivos (Consulta Pública)</a>'
      : ''
    )+
  '</div>';


    return ''+
      '<div class="row row-gap mb-3">'+
        '<div class="col-lg-3">'+
          '<div class="card-soft p-3 h-100">'+
            '<div class="fw-semibold">Nº Convênio</div>'+
            '<div class="text-mono">'+ (nConv||'—') +'</div>'+
            '<div class="fw-semibold mt-2">Nº Processo</div>'+
            '<div class="text-mono">'+ (nProc||'—') +'</div>'+
            botoes+
          '</div>'+
        '</div>'+
        '<div class="col-lg-5">'+
          '<div class="card-soft p-3 h-100">'+
            '<div class="fw-semibold">Objeto</div>'+
            '<div class="text-break">'+ (objeto||'—') +'</div>'+
          '</div>'+
        '</div>'+
        '<div class="col-lg-4">'+
          '<div class="card-soft p-3 h-100">'+
            '<div class="fw-semibold">Vigência</div>'+
            '<div>'+ dateBR(vigIni) +' — '+ dateBR(vigFim) +'</div>'+
            '<div class="fw-semibold mt-2">Função/Subfunção</div>'+
            '<div>'+ (funcao||'—') +' / '+ (subfuncao||'—') +'</div>'+
          '</div>'+
        '</div>'+
      '</div>'+

      '<div class="row row-gap mb-3">'+
        '<div class="col-lg-6">'+
          '<div class="card-soft p-3 h-100">'+
            '<div class="fw-semibold">Convenente</div>'+
            '<div>'+ (convNome||'—') +' — '+ (convCNPJ||'—') +'</div>'+
            '<div class="muted">'+ (munNome||'—') +' / '+ (ufSigla||ufExtenso||'—') +'</div>'+
          '</div>'+
        '</div>'+
        '<div class="col-lg-6">'+
          '<div class="card-soft p-3 h-100">'+
            '<div class="fw-semibold">Órgão / UG</div>'+
            '<div>'+ (orgaoSigla||'—') +' — '+ (orgaoNome||'—') +'</div>'+
            '<div class="muted">'+ (ugNome||'—') +'</div>'+
          '</div>'+
        '</div>'+
      '</div>'+

      '<div class="row row-gap mb-3">'+
        '<div class="col-lg-6">'+
          '<div class="card-soft p-3 h-100">'+
            '<div class="fw-semibold">Valores</div>'+
            '<div>Global: <b>'+ vGlobal +'</b></div>'+
            '<div>Repasse: '+ vRep +'</div>'+
            '<div>Contrapartida: '+ vCont +'</div>'+
            '<div>Liberado: '+ vLib +'</div>'+
            '<div>Última liberação: '+ vLibUlt +'</div>'+
          '</div>'+
        '</div>'+
        '<div class="col-lg-6">'+
          '<div class="card-soft p-3 h-100">'+
            '<div class="fw-semibold mb-1">Situação do Convênio</div>'+
            statusBadge(situ)+
            '<ul class="mb-0 small mt-2">'+
              '<li><b>Referência:</b> '+ dRef +'</li>'+
              '<li><b>Publicação:</b> '+ dPub +'</li>'+
              '<li><b>Última liberação:</b> '+ dLibUlt +'</li>'+
              '<li><b>Conclusão:</b> '+ dConc +'</li>'+
            '</ul>'+
          '</div>'+
        '</div>'+
      '</div>';
  }

  // skeleton loader
  function showSkeleton(rows=3){
    const cell = '<td class="skeleton" style="height:14px;border-radius:6px"></td>';
    grid.innerHTML = Array.from({length:rows}).map(()=>(
      '<tr>'+cell.repeat(7)+'</tr>'
    )).join('');
  }

  // ==== loader principal ====
  async function load(){
const numero = (fNum.value || '').trim(); // mantém exatamente como digitado
    if(!numero){ grid.innerHTML = rowInfo('Informe o Nº do Processo.', true); return; }

    showSkeleton(4);

    const qs = new URLSearchParams({ numeroProcesso: numero, pagina });
    const r = await fetch(FETCH_URL + '?' + qs.toString());
    let data; try { data = await r.json(); } catch(e){ data = null; }

    if(!r.ok || !data){
      grid.innerHTML = rowInfo((data && data.error) ? data.error : 'Falha na consulta.', true);
      return;
    }

    pAtual.textContent = pagina;

    const itens = data.itens || [];
    if(!itens.length){ grid.innerHTML = rowInfo('Nenhum convênio encontrado para esse processo.'); return; }

    grid.innerHTML = itens.map((x,idx)=>{
      const nConv   = g(x,'dimConvenio.numero');
      const nProc   = g(x,'numeroProcesso');
      const objeto  = g(x,'dimConvenio.objeto');
      const situ    = g(x,'situacao');

      const vigIni  = g(x,'dataInicioVigencia', null);
      const vigFim1 = g(x,'dataFinalVigencia', null);
      const vigFim2 = g(x,'dataFimVigencia', null);
      const vig     = dateBR(vigIni) + ' — ' + dateBR(vigFim1 || vigFim2);

      const vGlobal = money(g(x,'valor'));
      const vRep    = money(g(x,'valorRepasse'));
      const vCont   = money(g(x,'valorContrapartida'));

      const jsonId  = 'json_'+idx;
      const pretty  = JSON.stringify(x, null, 2).replace(/</g,'&lt;').replace(/>/g,'&gt;');

      return ''+
        '<tr>'+
          '<td><span class="text-mono">'+ (nConv||'—') +'</span></td>'+
          '<td class="text-mono">'+ (nProc||'—') +'</td>'+
          '<td class="text-break">'+ (objeto||'—') +'</td>'+
          '<td>'+ statusBadge(situ) +'</td>'+
          '<td>'+ vig +'</td>'+
          '<td>'+
            '<div>Global: '+ vGlobal +'</div>'+
            '<div><span class="muted">Repasse:</span> '+ vRep +'</div>'+
            '<div><span class="muted">Contrapartida:</span> '+ vCont +'</div>'+
          '</td>'+
          '<td class="text-end">'+
            '<button type="button" class="btn btn-sm btn-outline-secondary" data-toggle="'+jsonId+'">'+
              '<span class="material-symbols-outlined align-middle me-1">unfold_more</span> Detalhes'+
            '</button>'+
          '</td>'+
        '</tr>'+
        '<tr class="d-none" id="'+jsonId+'">'+
          '<td colspan="7">'+
            renderDetalhesTratados(x)+
            '<details class="mt-2">'+
              '<summary>Ver JSON bruto</summary>'+
              '<pre style="white-space:pre-wrap" class="mb-0"><code>'+ pretty +'</code></pre>'+
            '</details>'+
          '</td>'+
        '</tr>';
    }).join('');
  }

  // ==== listeners ====
  grid.addEventListener('click', e=>{
    const btn = e.target.closest('button[data-toggle]');
    if(!btn) return;
    const id = btn.getAttribute('data-toggle');
    const row = document.getElementById(id);
    if(row){ row.classList.toggle('d-none'); }
  });

  grid.addEventListener('click', async (e)=>{
    const btnCopy = e.target.closest('button[data-copy]');
    if(!btnCopy) return;
    const val = btnCopy.getAttribute('data-copy') || '';
    try{
      await navigator.clipboard.writeText(val);
      btnCopy.textContent = 'Copiado!';
      setTimeout(()=> btnCopy.textContent = 'Copiar nº do convênio', 1500);
    }catch(_){
      const ta = document.createElement('textarea');
      ta.value = val; document.body.appendChild(ta);
      ta.select(); document.execCommand('copy'); document.body.removeChild(ta);
      btnCopy.textContent = 'Copiado!';
      setTimeout(()=> btnCopy.textContent = 'Copiar nº do convênio', 1500);
    }
  });

  btnBuscar.addEventListener('click', ()=>{ pagina=1; load(); });
  btnLimpar.addEventListener('click', ()=>{ fNum.value=''; grid.innerHTML = rowInfo('Informe o Nº do Processo e clique <b>Buscar</b>.'); });
  pPrev.addEventListener('click', ()=>{ if(pagina>1){ pagina--; load(); }});
  pNext.addEventListener('click', ()=>{ pagina++; load(); });
})();
</script>
@endverbatim
@endpush
