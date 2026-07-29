@extends('layouts.template')

@section('content')
<div class="main-content-container overflow-hidden">

  {{-- Header --}}
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
    <h3 class="mb-0">Consulta de Convênio (Ceará Transparente)</h3>
  </div>

  {{-- Formulário --}}
  <div class="card mb-4">
    <div class="card-body">
      <form method="GET" action="{{ route('convenios.consulta') }}" class="row g-3">
        <div class="col-sm-4 col-md-3">
          <label class="form-label">isn_sic *</label>
          <input type="text"
                 name="isn_sic"
                 class="form-control"
                 value="{{ old('isn_sic', $isn_sic) }}"
                 placeholder="ex.: 1298554"
                 inputmode="numeric" pattern="\d*">
        </div>
        <div class="col-sm-8 col-md-6 align-self-end">
          <button class="btn btn-primary">Consultar</button>
          @if($endpoint)
            <a href="{{ $endpoint }}" target="_blank" class="btn btn-outline-secondary ms-2">Abrir API</a>
          @endif
        </div>
      </form>
    </div>
  </div>

  {{-- Mensagens de erro --}}
  @if($error)
    <div class="alert alert-danger">{{ $error }}</div>
  @endif

  {{-- Resultado --}}
  @if($hasData && $json)
    @php
      // helpers simples
      $g = function($arr, $key, $default='—'){
          return is_array($arr) && array_key_exists($key, $arr) && $arr[$key] !== null && $arr[$key] !== '' ? $arr[$key] : $default;
      };
      $money = function($v){ return is_numeric($v) ? 'R$ ' . number_format($v, 2, ',', '.') : ($v ?? '—'); };
      $datebr = function($v){
          if(!$v) return '—';
          try { $d = new \DateTime($v); return $d->format('d/m/Y'); } catch(\Throwable $e){ return $v; }
      };
    @endphp

    {{-- Resumo (se os campos existirem no retorno) --}}
    <div class="card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Resumo do Convênio</span>
        <small class="text-muted">Fonte: API dados abertos</small>
      </div>
      <div class="card-body">
        <div class="row gy-2">
          <div class="col-md-6">
            <div><strong>SPU / Processo:</strong> {{ $g($json,'num_spu') }}</div>
            <div><strong>Modalidade:</strong> {{ $g($json,'descricao_modalidade') }}</div>
            <div><strong>Tipo:</strong> {{ $g($json,'descricao_tipo') }}</div>
            <div><strong>Objeto:</strong> {{ $g($json,'descricao_objeto') }}</div>
          </div>
          <div class="col-md-6">
            <div><strong>Valor do Contrato:</strong> {{ $money($g($json,'valor_contrato', null)) }}</div>
            <div><strong>Assinatura:</strong> {{ $datebr($g($json,'data_assinatura', null)) }}</div>
            <div><strong>Término:</strong> {{ $datebr($g($json,'data_termino', null)) }}</div>
            <div><strong>Concedente:</strong> {{ $g($json,'cod_concedente') }} &middot; <strong>Gestora:</strong> {{ $g($json,'cod_gestora') }}</div>
          </div>
        </div>
      </div>
    </div>

    {{-- JSON completo (copiável) --}}
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Dados completos (JSON)</span>
        <button class="btn btn-sm btn-outline-secondary" id="btnCopy">Copiar JSON</button>
      </div>
      <div class="card-body">
        <pre id="jsonBox" class="mb-0" style="white-space: pre-wrap;">{{ json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
      </div>
    </div>
  @elseif(!$error && $isn_sic !== null && $isn_sic !== '')
    <div class="alert alert-warning">Nenhum dado encontrado para o isn_sic informado.</div>
  @endif

</div>
@endsection

@push('scripts')
<script>
  (function(){
    const btn = document.getElementById('btnCopy');
    if(!btn) return;
    btn.addEventListener('click', () => {
      const el = document.getElementById('jsonBox');
      if(!el) return;
      const text = el.innerText;
      navigator.clipboard.writeText(text).then(()=>{
        btn.innerText = 'Copiado!';
        setTimeout(()=>btn.innerText='Copiar JSON', 1200);
      });
    });
  })();
</script>
@endpush
