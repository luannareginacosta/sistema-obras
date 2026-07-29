@extends('layouts.template')

@section('content')
<div class="main-content-container overflow-hidden">
  {{-- Header + breadcrumb --}}
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
    <div>
      <h3 class="mb-0">Cronograma de Desembolso</h3>
      <small class="text-secondary d-block mt-1">
        Convênio: <b>{{ $convenio->numero }}</b>
        @if($convenio->concedenteRotulo)
          · Concedente: <span class="text-body">{{ $convenio->concedenteRotulo }}</span>
        @endif
      </small>
    </div>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb align-items-center mb-0 lh-1">
        <li class="breadcrumb-item">
          <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
            <span class="text-body fs-14 hover">Dashboard</span>
          </a>
        </li>
        <li class="breadcrumb-item">
          <a class="text-decoration-none" href="{{ route('convenios.index') }}">Convênios</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">
          <span class="text-secondary">Cronograma</span>
        </li>
      </ol>
    </nav>
  </div>

  {{-- KPIs --}}
  <div class="row">
    <div class="col-xxl-4 col-md-6">
      <div class="card bg-white p-20 rounded-10 border border-white mb-4">
        <div class="d-flex align-items-center">
          <div class="flex-shrink-0">
            <span class="fs-18 d-block lh-1 mb-2">Previsto</span>
            <h2 class="fs-26 fw-medium mb-0">{{ 'R$ '.number_format($totPrev ?? 0, 2, ',', '.') }}</h2>
          </div>
          <div class="flex-grow-1 ms-3 text-end">
            <i class="material-symbols-outlined fs-26 text-primary">calendar_month</i>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xxl-4 col-md-6">
      <div class="card bg-white p-20 rounded-10 border border-white mb-4">
        <div class="d-flex align-items-center">
          <div class="flex-shrink-0">
            <span class="fs-18 d-block lh-1 mb-2">Executado</span>
            <h2 class="fs-26 fw-medium mb-0">{{ 'R$ '.number_format($totExec ?? 0, 2, ',', '.') }}</h2>
          </div>
          <div class="flex-grow-1 ms-3 text-end">
            <i class="material-symbols-outlined fs-26 text-success">task_alt</i>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xxl-4 col-md-6">
      <div class="card bg-white p-20 rounded-10 border border-white mb-4">
        <div class="d-flex align-items-center">
          <div class="flex-shrink-0">
            <span class="fs-18 d-block lh-1 mb-2">Saldo</span>
            <h2 class="fs-26 fw-medium mb-0">{{ 'R$ '.number_format(($totSaldo ?? 0), 2, ',', '.') }}</h2>
          </div>
          <div class="flex-grow-1 ms-3 text-end">
            <i class="material-symbols-outlined fs-26 text-warning">balance</i>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Filtros + ação --}}
  <div class="card bg-white rounded-10 border border-white mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-20">
      <a href="{{ route('convenios.cronograma.create', $convenio) }}"
         class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 text-white">
        <i class="material-symbols-outlined fs-18 text-white">add</i>
        <span>Nova Parcela</span>
      </a>

      <form class="row g-2 m-0" method="GET" action="{{ route('convenios.cronograma.index', $convenio) }}">
        {{-- Fonte --}}
        <div class="col-auto">
          <select name="fonte" class="form-select" aria-label="Fonte">
            <option value="">Todas as fontes</option>
            <option value="REPASSE" @selected(($fonte ?? '')==='REPASSE')>Repasse</option>
            <option value="CONTRAPARTIDA" @selected(($fonte ?? '')==='CONTRAPARTIDA')>Contrapartida</option>
          </select>
        </div>

        {{-- Status --}}
        <div class="col-auto">
          <select name="status" class="form-select" aria-label="Status">
            <option value="">Todos os status</option>
            @foreach($statusValidos as $s)
              <option value="{{ $s }}" @selected(($status ?? '') === $s)>{{ ucfirst(strtolower($s)) }}</option>
            @endforeach
          </select>
        </div>

        {{-- Competência / Datas / Busca --}}
        <div class="col-auto">
          <input type="month" name="comp" class="form-control" value="{{ $comp ?? '' }}" placeholder="Competência">
        </div>
        <div class="col-auto">
          <input type="date" name="inicio" class="form-control" value="{{ $inicio ?? '' }}" placeholder="Início">
        </div>
        <div class="col-auto">
          <input type="date" name="fim" class="form-control" value="{{ $fim ?? '' }}" placeholder="Fim">
        </div>
        <div class="col-auto">
          <input type="text" name="q" class="form-control" value="{{ $q ?? '' }}" placeholder="Observação">
        </div>

        {{-- Ordenação (opcional) --}}
        <div class="col-auto">
          <select name="sort" class="form-select" aria-label="Ordenação">
            <option value="">Ordenar por</option>
            <option value="data_asc"  @selected(($sort ?? '')==='data_asc')>Data ↑</option>
            <option value="data_desc" @selected(($sort ?? '')==='data_desc')>Data ↓</option>
            <option value="parcela_asc"  @selected(($sort ?? '')==='parcela_asc')>Parcela ↑</option>
            <option value="parcela_desc" @selected(($sort ?? '')==='parcela_desc')>Parcela ↓</option>
          </select>
        </div>

        <div class="col-auto">
          <button class="btn btn-outline-primary">
            <i class="material-symbols-outlined fs-18 align-middle me-1">filter_alt</i> Filtrar
          </button>
        </div>
      </form>
    </div>

    {{-- Tabela --}}
    <div class="default-table-area mx-minus-1">
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>#</th>
              <th>Parcela</th>
              <th>Fonte</th>
              <th>Competência</th>
              <th>Data Prevista</th>
              <th>Status</th>
              <th class="text-end">Previsto</th>
              <th class="text-end">Executado</th>
              <th class="text-end">Ações</th>
            </tr>
          </thead>
          <tbody>
            @forelse($parcelas as $p)
              @php
                $badge = 'bg-secondary';
                if($p->status === 'EXECUTADO')  $badge = 'bg-success bg-opacity-10 text-success';
                elseif($p->status === 'ATRASADO') $badge = 'bg-danger bg-opacity-10 text-danger';
                else $badge = 'bg-warning bg-opacity-10 text-warning';

                $fonteBadge = $p->fonte === 'CONTRAPARTIDA'
                  ? 'badge rounded-pill text-bg-info bg-opacity-10 text-info'
                  : 'badge rounded-pill text-bg-primary bg-opacity-10 text-primary';
              @endphp
              <tr>
                <td class="text-body">#{{ $p->id }}</td>
                <td class="text-body">{{ $p->parcela ?? '—' }}</td>
                <td>
                  <span class="{{ $fonteBadge }}" title="Fonte do recurso">
                    {{ $p->fonte ?? '—' }}
                  </span>
                </td>
                <td class="text-body">
                  {{ $p->competencia ?: '—' }}
                </td>
                <td class="text-body">
                  {{ $p->data_prevista ? \Carbon\Carbon::parse($p->data_prevista)->format('d/m/Y') : '—' }}
                </td>
                <td>
                  <span class="default-badge d-inline-block fs-15 fw-normal {{ $badge }}">
                    {{ ucfirst(strtolower($p->status)) }}
                  </span>
                </td>
                <td class="text-end">{{ 'R$ '.number_format($p->valor_previsto, 2, ',', '.') }}</td>
                <td class="text-end">{{ 'R$ '.number_format($p->valor_executado, 2, ',', '.') }}</td>
        <td class="text-end">
  <div class="d-flex justify-content-end" style="gap: 12px;">
    <a href="{{ route('convenios.cronograma.edit', [$convenio, $p]) }}"
       class="bg-transparent p-0 border-0" data-bs-toggle="tooltip" data-bs-title="Editar">
      <i class="material-symbols-outlined fs-16 text-primary">edit</i>
    </a>

    {{-- Executar: status=EXECUTADO e valor_executado = valor_previsto --}}
    @php
      $podeExecutar = ($p->status !== 'EXECUTADO') && (float)($p->valor_previsto ?? 0) > 0;
    @endphp
    <form method="POST" action="{{ route('convenios.cronograma.executar', [$convenio, $p]) }}"
          onsubmit="return confirm('Confirmar execução desta parcela?')">
      @csrf
      @method('PATCH')
      <button type="submit" class="bg-transparent p-0 border-0"
              data-bs-toggle="tooltip"
              data-bs-title="{{ $podeExecutar ? 'Marcar como executado' : 'Já executado' }}"
              {{ $podeExecutar ? '' : 'disabled' }}>
        <i class="material-symbols-outlined fs-16 {{ $podeExecutar ? 'text-success' : 'text-secondary' }}">task_alt</i>
      </button>
    </form>

    <form method="POST" action="{{ route('convenios.cronograma.destroy', [$convenio, $p]) }}"
          onsubmit="return confirm('Excluir esta parcela?')">
      @csrf @method('DELETE')
      <button type="submit" class="bg-transparent p-0 border-0" data-bs-toggle="tooltip" data-bs-title="Excluir">
        <i class="material-symbols-outlined fs-16 text-body">delete</i>
      </button>
    </form>
  </div>
</td>

              </tr>
            @empty
              <tr>
                <td colspan="9" class="text-center text-secondary py-4">
                  Nenhuma parcela encontrada.
                  @if(request()->query())
                    <div class="mt-2">
                      <a class="btn btn-sm btn-outline-secondary" href="{{ route('convenios.cronograma.index', $convenio) }}">
                        Limpar filtros
                      </a>
                    </div>
                  @endif
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      {{-- paginação --}}
      <div class="d-flex justify-content-center justify-content-sm-between align-items-center text-center flex-wrap gap-2 showing-wrap pt-15 p-20">
        <span class="fs-15">
          @if ($parcelas->total())
            Mostrando {{ $parcelas->firstItem() }} a {{ $parcelas->lastItem() }} de {{ $parcelas->total() }} registros
          @else
            Mostrando 0 registros
          @endif
        </span>
        <nav class="custom-pagination" aria-label="Page navigation">
          {{ $parcelas->appends(request()->query())->links() }}
        </nav>
      </div>
    </div>
  </div>
</div>
@endsection
