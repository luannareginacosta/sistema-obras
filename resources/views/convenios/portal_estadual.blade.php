@extends('layouts.template')

@section('content')
<div class="container py-3">
  <h4 class="mb-3">Debug Estadual — retorno bruto da API</h4>

  <div class="row g-2 align-items-end mb-3">
    <div class="col-md-4">
      <label class="form-label">isn_sic</label>
      <input id="f_isn" class="form-control text-mono" placeholder="ex.: 1298554">
    </div>
    <div class="col-md-3">
      <label class="form-label">Endpoint</label>
      <select id="f_endpoint" class="form-select">
        <option value="contratos" selected>contratos/contratos/{isn_sic}</option>
        <option value="convenios">contratos/convenios/{isn_sic}</option>
      </select>
    </div>
    <div class="col-auto">
      <button id="btnBuscar" class="btn btn-primary">Buscar</button>
    </div>
  </div>

  <pre id="out" class="p-3 bg-light border rounded" style="white-space:pre-wrap; min-height: 240px;">aguardando…</pre>
</div>
@endsection

@push('scripts')
@php $FETCH_URL = route('convenios.portal.estadual.fetch'); @endphp
<script>
(() => {
  const out = document.getElementById('out');
  const fIsn = document.getElementById('f_isn');
  const fEndpoint = document.getElementById('f_endpoint');
  const btn = document.getElementById('btnBuscar');

  let ctrl = null;

  function print(obj){
    out.textContent = typeof obj === 'string'
      ? obj
      : JSON.stringify(obj, null, 2);
  }

  async function load(){
    const isn = (fIsn.value || '').trim();
    const endpoint = fEndpoint.value;
    if(!isn){ print('Informe o isn_sic.'); return; }

    if (ctrl) ctrl.abort();
    ctrl = new AbortController();

    btn.disabled = true;
    print('Carregando…');

    const qs = new URLSearchParams({ isn_sic: isn, endpoint });
    try{
      const r = await fetch("{{ $FETCH_URL }}?" + qs.toString(), {
        headers: { 'Accept': 'application/json' },
        signal: ctrl.signal
      });
      const data = await r.json().catch(() => null);
      if (!data) { print('Resposta inválida.'); return; }
      print(data);
    } catch (e){
      print('Falha: ' + (e?.message || e));
    } finally {
      btn.disabled = false;
    }
  }

  btn.addEventListener('click', load);
  fIsn.addEventListener('keydown', e => { if(e.key === 'Enter'){ e.preventDefault(); load(); }});
})();
</script>
@endpush
