@extends('layouts.template')

@section('content')
<style>
  .t-head{background:#103a5c;color:#fff}
  .t-head th{font-weight:700}
</style>

<div class="main-content-container">
  <h3 class="mb-3">Consultar Convênios (Portal da Transparência)</h3>

  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
      <div class="row g-3">
        <div class="col-lg-3">
          <label class="form-label">CNPJ</label>
          <input id="f_cnpj" class="form-control" placeholder="ex.: 07.812.241/0001-84" value="07.812.241/0001-84">
        </div>
        <div class="col-lg-3">
          <label class="form-label">Papel</label>
          <select id="f_papel" class="form-select">
            <option value="convenente">Convenente (quem recebe)</option>
            <option value="concedente">Concedente (quem repassa)</option>
          </select>
        </div>
        <div class="col-lg-2">
          <label class="form-label">Data início</label>
          <input id="f_ini" type="date" class="form-control">
        </div>
        <div class="col-lg-2">
          <label class="form-label">Data fim</label>
          <input id="f_fim" type="date" class="form-control">
        </div>
        <div class="col-lg-2 d-flex align-items-end">
          <button id="btnBuscar" class="btn btn-primary w-100">Buscar</button>
        </div>
      </div>
    </div>
  </div>

  <div class="table-responsive shadow-sm">
    <table class="table mb-0">
      <thead class="t-head">
        <tr>
          <th style="width:16%">Número</th>
          <th>Objeto</th>
          <th style="width:12%">Situação</th>
          <th style="width:12%">Vigência</th>
          <th style="width:14%">Valores</th>
          <th style="width:14%" class="text-end">Ações</th>
        </tr>
      </thead>
      <tbody id="grid">
        <tr><td colspan="6" class="text-center text-secondary py-4">Informe os filtros e clique <b>Buscar</b>.</td></tr>
      </tbody>
    </table>
  </div>

  <div class="d-flex justify-content-end gap-2 mt-3">
    <button id="p_prev" class="btn btn-outline-secondary btn-sm">&laquo; Anterior</button>
    <button id="p_next" class="btn btn-outline-secondary btn-sm">Próxima &raquo;</button>
    <div class="small text-secondary">Página <span id="p_atual">1</span></div>
  </div>
</div>
@endsection

@push('scripts')
<script>
(function(){
  const grid = document.getElementById('grid');
  const fCnpj = document.getElementById('f_cnpj');
  const fPapel= document.getElementById('f_papel');
  const fIni  = document.getElementById('f_ini');
  const fFim  = document.getElementById('f_fim');
  const btnBuscar = document.getElementById('btnBuscar');
  const pPrev = document.getElementById('p_prev');
  const pNext = document.getElementById('p_next');
  const pAtual= document.getElementById('p_atual');

  let pagina = 1;

  function rowInfo(msg, danger=false){
    return `<tr><td colspan="6" class="text-center ${danger?'text-danger':'text-secondary'} py-4">${msg}</td></tr>`;
  }
  const fmtMoney = v => (v==null ? '—' : new Intl.NumberFormat('pt-BR',{style:'currency',currency:'BRL'}).format(v));
  const fmtDate = v => {
    if (!v) return '—';
    const d = new Date(v);
    return isNaN(d) ? v : d.toLocaleDateString();
  };

  async function load(){
    const cnpj = fCnpj.value.trim().replace(/\D+/g,'');
    if(!cnpj){ grid.innerHTML = rowInfo('Informe um CNPJ válido.', true); return; }

    const qs = new URLSearchParams({
      cnpj, papel: fPapel.value, pagina
    });
    if (fIni.value) qs.set('dataInicio', fIni.value.split('-').reverse().join('/'));
    if (fFim.value) qs.set('dataFim', fFim.value.split('-').reverse().join('/'));

    grid.innerHTML = rowInfo('Carregando…');

    const r = await fetch(`{{ route('convenios.portal.fetch') }}?${qs.toString()}`);
    const data = await r.json();

    if(!r.ok){
      grid.innerHTML = rowInfo((data && data.error) ? data.error : 'Falha na consulta.', true);
      return;
    }

    pAtual.textContent = pagina;

    const itens = data.itens || [];
    if(!itens.length){
      grid.innerHTML = rowInfo('Nenhum convênio encontrado para os filtros.');
      return;
    }

    grid.innerHTML = itens.map(x=>{
      const vig = `${fmtDate(x.dataInicioVigencia)} — ${fmtDate(x.dataFimVigencia)}`;
      const valores = `
        <div>Global: ${fmtMoney(x.valorGlobal)}</div>
        <div>Repasse: ${fmtMoney(x.valorRepasse)}</div>
        <div>Contrapartida: ${fmtMoney(x.valorContrapartida)}</div>
      `;
      const link = x.link_publico ? `<a class="btn btn-sm btn-outline-secondary me-1" href="${x.link_publico}" target="_blank" rel="noopener">Ver no Transferegov</a>` : '';

      return `<tr>
        <td><strong>${x.numero ?? '—'}</strong></td>
        <td class="text-break">${x.objeto ?? '—'}</td>
        <td>${x.situacao ?? '—'}</td>
        <td>${vig}</td>
        <td>${valores}</td>
        <td class="text-end">
          ${link}
          <button class="btn btn-sm btn-primary" data-import='${JSON.stringify(x).replaceAll("'", "&apos;")}'>Importar</button>
        </td>
      </tr>`;
    }).join('');
  }

  // Buscar
  btnBuscar.addEventListener('click', ()=>{ pagina = 1; load(); });
  pPrev.addEventListener('click', ()=>{ if(pagina>1){ pagina--; load(); }});
  pNext.addEventListener('click', ()=>{ pagina++; load(); });

  // Importar (POST)
  grid.addEventListener('click', async (e)=>{
    const btn = e.target.closest('button[data-import]');
    if(!btn) return;
    const row = JSON.parse(btn.getAttribute('data-import').replaceAll("&apos;","'"));

    const payload = {
      numero: row.numero || '',
      objeto: row.objeto || '',
      valorRepasse: row.valorRepasse ?? 0,
      valorContrapartida: row.valorContrapartida ?? 0,
      dataInicioVigencia: row.dataInicioVigencia || '',
      dataFimVigencia: row.dataFimVigencia || '',
      situacao: row.situacao || '',
      // se quiser vincular direto a um projeto/concedente, adicione campos aqui
      // concedente_id: 1,
      // projeto_id: 123,
    };

    const r = await fetch(`{{ route('convenios.portal.import') }}`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': '{{ csrf_token() }}',
      },
      body: JSON.stringify(payload),
    });
    const data = await r.json();
    if(!r.ok){
      alert(data?.error || 'Falha ao importar.');
      return;
    }
    alert('Convênio importado! Número: ' + (data.convenio?.numero ?? ''));
  });

})();
</script>
@endpush
