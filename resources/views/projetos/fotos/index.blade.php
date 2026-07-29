{{-- resources/views/projetos/fotos/index.blade.php --}}
@extends('layouts.template')

@section('content')
<div class="main-content-container overflow-hidden">

  {{-- Header --}}
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0">Fotos do Projeto — {{ $projeto->objeto }}</h3>

    <div class="d-flex gap-2">
      <a href="{{ route('projetos.show', $projeto->id) }}" class="btn btn-outline-secondary">Voltar</a>

      <a href="{{ route('projetos.fotos.create', $projeto->id) }}" class="btn btn-primary text-white">
        + Nova Foto
      </a>

      {{-- Botão que SUBMETE o form de relatório --}}
      <button type="submit" class="btn btn-outline-primary" form="formRelatorio">
        Gerar Relatório
      </button>
    </div>
  </div>

  {{-- Form exclusivo do RELATÓRIO (GET). Não inclui a galeria para evitar forms aninhados --}}
  <form id="formRelatorio" action="{{ route('projetos.fotos.relatorio', $projeto->id) }}" method="GET"></form>

  {{-- Mensagens --}}
  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0">
        @foreach($errors->all() as $e)
          <li>{{ $e }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  {{-- Card de Filtros --}}
  @php
    $tags = \App\Models\FotoProjeto::doProjeto($projeto->id)
              ->whereNotNull('tag')->select('tag')->distinct()->orderBy('tag')->pluck('tag');
  @endphp
  <div class="card bg-white p-20 rounded-10 border border-white mb-3">
    <form method="GET" action="{{ route('projetos.fotos.index', $projeto->id) }}" class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label mb-1">Buscar</label>
        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Legenda ou tag…">
      </div>
      <div class="col-md-3">
        <label class="form-label mb-1">Tag</label>
        <select name="tag" class="form-select">
          <option value="">— Todas —</option>
          @foreach($tags as $tag)
            <option value="{{ $tag }}" {{ request('tag')===$tag ? 'selected' : '' }}>
              {{ ucfirst($tag) }}
            </option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-outline-secondary w-100">Filtrar</button>
      </div>
      @if(request('tag') || request('q'))
        <div class="col-md-3">
          <a href="{{ route('projetos.fotos.index', $projeto->id) }}" class="btn btn-link">Limpar filtros</a>
        </div>
      @endif
    </form>
  </div>

  {{-- Selecionar todos / contador --}}
  @if($projeto->fotos->count())
    <div class="d-flex align-items-center gap-3 mb-2">
      <label class="form-check m-0 d-inline-flex align-items-center gap-2">
        <input class="form-check-input" type="checkbox" id="checkAll">
        <span>Selecionar todos</span>
      </label>
      <span class="text-secondary small" id="selCount">0 selecionadas</span>
    </div>
  @endif

  {{-- Galeria (sem <form> ao redor para não aninhar com o de exclusão) --}}
  @if($projeto->fotos->count())
    <div class="row g-3" id="gridFotos">
      @foreach($projeto->fotos as $foto)
        @php
          $url = $foto->url;
          $caption = $foto->legenda ?? 'Sem legenda';
        @endphp

        <div class="col-6 col-sm-4 col-md-3 col-lg-2">
          <div class="mini-file tile">

            <div class="tile-top d-flex justify-content-between">
              {{-- Checkbox associado ao form de relatório via atributo form --}}
              <input type="checkbox"
                     class="form-check-input foto-check"
                     name="ids[]"
                     value="{{ $foto->id }}"
                     form="formRelatorio">
            </div>

            <a href="{{ $url }}" target="_blank" class="thumb-compact d-block" title="{{ $caption }}">
              <img src="{{ $url }}" alt="{{ $caption }}" loading="lazy">
            </a>

            <div class="mini-caption" title="{{ $caption }}">{{ $caption }}</div>
            @if($foto->tag)
              <div class="chip">{{ $foto->tag }}</div>
            @endif

            <div class="mini-actions">
              <a href="{{ $url }}" target="_blank" class="btn btn-xs btn-outline-primary">Abrir</a>
              <a href="{{ $url }}" download class="btn btn-xs btn-outline-primary">Baixar</a>
              <a href="{{ route('projetos.fotos.edit', [$projeto->id, $foto->id]) }}"
                 class="btn btn-xs btn-outline-primary">Editar</a>

              {{-- Exclusão individual (form separado, sem aninhar com o formRelatorio) --}}
              <form action="{{ route('projetos.fotos.destroy', [$projeto->id, $foto->id]) }}"
                    method="POST" onsubmit="return confirm('Excluir esta foto?')" class="d-inline">
                @csrf @method('DELETE')
                <button class="btn btn-xs btn-outline-danger">Excluir</button>
              </form>
            </div>

          </div>
        </div>
      @endforeach
    </div>



  @else
    <div class="alert alert-info">Nenhuma foto encontrada.</div>
  @endif

</div>
@endsection

@push('styles')
<style>
  .mini-file.tile{background:#fff;border:1px solid #eee;border-radius:10px;padding:10px;text-align:center;display:flex;flex-direction:column;gap:8px}
  .thumb-compact{width:110px;height:110px;margin:0 auto;border-radius:10px;overflow:hidden;background:#f7f7f7}
  .thumb-compact img{width:100%;height:100%;object-fit:cover}
  .mini-caption{font-size:.85rem;color:#6b7280;line-height:1.15rem;min-height:2.3rem}
  .chip{display:inline-block;padding:.15rem .5rem;border:1px solid #d1d5db;border-radius:999px;font-size:.70rem;color:#374151;background:#f9fafb}
  .btn.btn-xs{padding:.15rem .35rem;font-size:.75rem;line-height:1}
  .mini-actions{display:flex;justify-content:center;gap:6px;flex-wrap:wrap}
  .p-20{padding:20px}
</style>
@endpush

@push('scripts')
<script>
  // Selecionar todos + contador
  const checks   = Array.from(document.querySelectorAll('.foto-check'));
  const checkAll = document.getElementById('checkAll');
  const selCount = document.getElementById('selCount');

  function updateCount(){
    const n = checks.filter(c => c.checked).length;
    if (selCount) selCount.textContent = n + ' selecionadas';
    if (checkAll) {
      checkAll.indeterminate = (n > 0 && n < checks.length);
      checkAll.checked = (n === checks.length && checks.length > 0);
    }
  }
  checkAll?.addEventListener('change', e => { checks.forEach(c => c.checked = e.target.checked); updateCount(); });
  checks.forEach(c => c.addEventListener('change', updateCount));
  updateCount();

  // Fallback robusto: antes de enviar, mantém só os ids marcados como inputs do formRelatorio
  const formRel = document.getElementById('formRelatorio');
  formRel?.addEventListener('submit', function (e) {
    // Remove qualquer hidden "ids[]" anterior
    [...formRel.querySelectorAll('input[name="ids[]"][type="hidden"]')].forEach(el => el.remove());

    // Adiciona apenas os ids das selecionadas
    const selecionadas = checks.filter(c => c.checked).map(c => c.value);
    selecionadas.forEach(id => {
      const input = document.createElement('input');
      input.type = 'hidden';
      input.name = 'ids[]';
      input.value = id;
      formRel.appendChild(input);
    });
    // Se nenhuma marcada, envia sem ids[] -> controller usa TODAS
  });
</script>

@endpush
