@extends('layouts.template')

@section('content')
@php
  // ========= Helpers =========
  $fmtMoney = fn($v,$d=2) => isset($v) ? 'R$ '.number_format((float)$v, $d, ',', '.') : '—';
  $fmtDate  = fn($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '—';

  $badge = function($txt,$type){
      $map=[ 'aberta'=>'text-success bg-success bg-opacity-10 border border-success',
             'fechada'=>'text-secondary bg-secondary bg-opacity-10 border border-secondary',
             'em_andamento'=>'text-warning bg-warning bg-opacity-10 border border-warning',
             'homologada'=>'text-primary bg-primary bg-opacity-10 border border-primary',
             'fracassada'=>'text-danger bg-danger bg-opacity-10 border border-danger',
             'deserta'=>'text-body bg-light border',
             'revogada'=>'text-danger bg-danger bg-opacity-10 border border-danger',
             'cancelada'=>'text-danger bg-danger bg-opacity-10 border border-danger',
             'suspensa'=>'text-secondary bg-secondary bg-opacity-10 border border-secondary',
             'default'=>'text-body bg-light border' ];
      $cls=$map[strtolower((string)$type)]??$map['default'];
      return '<span class="'.$cls.' px-2 py-1 rounded-1 d-inline-block">'.e($txt ?: '—').'</span>';
  };

  // ========= Dados base =========
  $tituloProjeto = $projeto->objeto ?? 'Projeto';
  $statusProjeto = $projeto->status ?? $projeto->Status ?? '—';
  $faseProjeto   = $projeto->fase ?? '—';
@endphp

{{-- ======== Estilinhos rápidos (opcional) ======== --}}
<style>
  .kpi-card .icon-wrap{width:70px;height:70px}
  .kpi-card h2{letter-spacing:.2px}
  .table thead th{white-space:nowrap}
  .text-mono{font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace}
  .nav-tabs .nav-link{display:flex;align-items:center;gap:.5rem}
  .nav-tabs .badge{margin-left:.25rem}
</style>

<div class="main-content-container overflow-hidden">

  {{-- HEADER --}}
  <div class="card bg-white p-20 rounded-10 border border-white mb-20">
    <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap:12px;">
      <div>
        <h3 class="mb-1">{{ $tituloProjeto }}</h3>
        <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
          <span class="text-primary bg-primary bg-opacity-10 border border-primary px-2 py-1 rounded-1"
                aria-label="Status do projeto">
            {{ $statusProjeto }}
          </span>
          <span class="text-info bg-info bg-opacity-10 border border-info px-2 py-1 rounded-1"
                aria-label="Fase do projeto">
            Fase: {{ $faseProjeto }}
          </span>
        </div>
      </div>

      <a href="{{ route('projetos.relatorio', $projeto) }}" class="btn btn-outline-primary">
        <i class="ri-article-line me-1"></i> Relatório Geral
      </a>
    </div>
  </div>

  {{-- KPIs --}}
  <div class="row">
    <div class="col-xxl-3 col-md-6 col-xxxl-6">
      <div class="card kpi-card bg-white p-20 rounded-10 border border-white mb-4">
        <div class="d-flex">
          <div class="flex-grow-1">
            <h3 class="mb-10">Valor Previsto</h3>
            <h2 class="fs-26 fw-medium mb-0 lh-1">{{ $fmtMoney($projeto->valor_previsto ?? null) }}</h2>
          </div>
          <div class="flex-shrink-0 ms-3">
            <div class="icon-wrap bg-primary text-white rounded-circle d-flex align-items-center justify-content-center">
              <i class="material-symbols-outlined" style="font-size:34px;line-height:1;">savings</i>
            </div>
          </div>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-3">
          <p class="mb-0 fs-14">Atualizado no cadastro</p>
          <span class="d-flex align-content-center gap-1 bg-success bg-opacity-10 border border-success px-1">
            <i class="material-symbols-outlined fs-14 text-success">trending_up</i>
            <span class="lh-1 fs-14 text-success">—</span>
          </span>
        </div>
      </div>
    </div>

    <div class="col-xxl-3 col-md-6 col-xxxl-6">
      <div class="card kpi-card bg-white p-20 rounded-10 border border-white mb-4">
        <div class="d-flex">
          <div class="flex-grow-1">
            <h3 class="mb-10">Cadastro</h3>
            <h2 class="fs-26 fw-medium mb-0 lh-1">{{ $fmtDate($projeto->data_cadastro ?? null) }}</h2>
          </div>
          <div class="flex-shrink-0 ms-3">
            <div class="icon-wrap bg-info text-white rounded-circle d-flex align-items-center justify-content-center">
              <i class="material-symbols-outlined" style="font-size:34px;line-height:1;">calendar_month</i>
            </div>
          </div>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-3">
          <p class="mb-0 fs-14">Esta semana</p>
          <span class="d-flex align-content-center gap-1 bg-success bg-opacity-10 border border-success px-1">
            <i class="material-symbols-outlined fs-14 text-success">trending_up</i>
            <span class="lh-1 fs-14 text-success">—</span>
          </span>
        </div>
      </div>
    </div>

    <div class="col-xxl-3 col-md-6 col-xxxl-6">
      <div class="card kpi-card bg-white p-20 rounded-10 border border-white mb-4">
        <div class="d-flex">
          <div class="flex-grow-1">
            <h3 class="mb-10">Previsão Conclusão</h3>
            <h2 class="fs-26 fw-medium mb-0 lh-1">{{ $fmtDate($projeto->previsao_conclusao ?? null) }}</h2>
          </div>
          <div class="flex-shrink-0 ms-3">
            <div class="icon-wrap bg-warning text-white rounded-circle d-flex align-items-center justify-content-center">
              <i class="material-symbols-outlined" style="font-size:34px;line-height:1;">event_upcoming</i>
            </div>
          </div>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-3">
          <p class="mb-0 fs-14">Última semana</p>
          <span class="d-flex align-content-center gap-1 bg-danger bg-opacity-10 border border-danger px-1">
            <i class="material-symbols-outlined fs-14 text-danger">trending_down</i>
            <span class="lh-1 fs-14 text-danger">—</span>
          </span>
        </div>
      </div>
    </div>

    <div class="col-xxl-3 col-md-6 col-xxxl-6">
      <div class="card kpi-card bg-white p-20 rounded-10 border border-white mb-4">
        <div class="d-flex">
          <div class="flex-grow-1">
            <h3 class="mb-10">Término</h3>
            <h2 class="fs-26 fw-medium mb-0 lh-1">{{ $fmtDate($projeto->data_fim ?? null) }}</h2>
          </div>
          <div class="flex-shrink-0 ms-3">
            <div class="icon-wrap bg-success text-white rounded-circle d-flex align-items-center justify-content-center">
              <i class="material-symbols-outlined" style="font-size:34px;line-height:1;">flag</i>
            </div>
          </div>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-3">
          <p class="mb-0 fs-14">Crescimento semanal</p>
          <span class="d-flex align-content-center gap-1 bg-success bg-opacity-10 border border-success px-1">
            <i class="material-symbols-outlined fs-14 text-success">trending_up</i>
            <span class="lh-1 fs-14 text-success">—</span>
          </span>
        </div>
      </div>
    </div>
  </div>

  {{-- ABAS --}}
  <div class="card bg-white p-20 rounded-10 border border-white mb-20">
    <ul class="nav nav-tabs mb-3" role="tablist">
      <li class="nav-item" role="presentation">
        <button class="nav-link active" id="tab-dados" data-bs-toggle="tab" data-bs-target="#pane-dados" type="button" role="tab" aria-controls="pane-dados" aria-selected="true">
          <span class="material-symbols-outlined me-1">article</span> Dados do Projeto
        </button>
      </li>

      <li class="nav-item" role="presentation">
        <button class="nav-link" id="tab-atividades" data-bs-toggle="tab" data-bs-target="#pane-atividades" type="button" role="tab" aria-controls="pane-atividades" aria-selected="false">
          <span class="material-symbols-outlined me-1">checklist</span>
          Demandas
          <span class="badge bg-secondary-subtle text-secondary border">{{ $qDemTotal ?? 0 }}</span>
        </button>
      </li>

      <li class="nav-item" role="presentation">
        <button class="nav-link" id="tab-convenios" data-bs-toggle="tab" data-bs-target="#pane-convenios" type="button" role="tab" aria-controls="pane-convenios" aria-selected="false">
          <span class="material-symbols-outlined me-1">handshake</span>
          Convênios
          <span class="badge bg-secondary-subtle text-secondary border">{{ $counts['convenios'] ?? 0 }}</span>
        </button>
      </li>

      <li class="nav-item" role="presentation">
        <button class="nav-link" id="tab-licitacoes" data-bs-toggle="tab" data-bs-target="#pane-licitacoes" type="button" role="tab" aria-controls="pane-licitacoes" aria-selected="false">
          <span class="material-symbols-outlined me-1">gavel</span>
          Licitações
          <span class="badge bg-secondary-subtle text-secondary border">{{ $counts['licitacoes'] ?? 0 }}</span>
        </button>
      </li>
    </ul>

    <div class="tab-content">
      {{-- DADOS --}}
      <div class="tab-pane fade show active" id="pane-dados" role="tabpanel" aria-labelledby="tab-dados">
        <div class="default-table-area mx-minus-1">
          <div class="table-responsive">
            <table class="table align-middle w-100">
              <thead>
                <tr><th>Campo</th><th>Valor</th></tr>
              </thead>
              <tbody>
                <tr><td>Objeto</td><td>{{ $projeto->objeto ?? '—' }}</td></tr>
                <tr><td>Status</td><td>{{ $statusProjeto }}</td></tr>
                <tr><td>Fase</td><td>{{ $faseProjeto }}</td></tr>
                <tr><td>Data de cadastro</td><td>{{ $fmtDate($projeto->data_cadastro ?? null) }}</td></tr>
                <tr><td>Previsão de conclusão</td><td>{{ $fmtDate($projeto->previsao_conclusao ?? null) }}</td></tr>
                <tr><td>Término</td><td>{{ $fmtDate($projeto->data_fim ?? null) }}</td></tr>
                <tr>
                  <td>Fonte de recurso</td>
                  <td>{{ optional($projeto->fonteRecurso)->descricao
                        ?? (optional($projeto->fonteRecurso)->codigo ? 'Código: '.optional($projeto->fonteRecurso)->codigo : '—') }}</td>
                </tr>
                <tr><td>Valor previsto</td><td>{{ $fmtMoney($projeto->valor_previsto ?? null) }}</td></tr>
                <tr><td>Valor (contratação)</td><td>{{ $fmtMoney($projeto->VContratacao ?? null) }}</td></tr>
                <tr><td>Valor (transparência)</td><td>{{ $fmtMoney($projeto->VTransparencia ?? null) }}</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      {{-- LICITAÇÕES --}}
      <div class="tab-pane fade" id="pane-licitacoes" role="tabpanel" aria-labelledby="tab-licitacoes">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
          <a href="{{ route('licitacoes.create', ['projeto_id' => $projeto->id]) }}" class="bg-transparent text-primary fs-16 border-0 p-0 text-decoration-none">
            + Nova Licitação
          </a>
          <form class="table-src-form position-relative m-0" method="GET" action="#pane-licitacoes">
            <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Buscar nº processo, modalidade, objeto…" aria-label="Buscar licitações">
            <button class="src-btn position-absolute top-50 start-0 translate-middle-y bg-transparent p-0 border-0" type="submit" aria-label="Buscar">
              <span class="material-symbols-outlined">search</span>
            </button>
          </form>
        </div>

        <div class="default-table-area mx-minus-1">
          <div class="table-responsive">
            <table class="table align-middle w-100">
              <thead>
                <tr>
                  <th>Nº Processo</th>
                  <th>Modalidade</th>
                  <th>Datas</th>
                  <th class="text-end">Valores</th>
                  <th>Status / Situação</th>
                  <th>Participantes</th>
                  <th class="text-end">Ações</th>
                </tr>
              </thead>
              <tbody>
              @forelse($licitacoesProjeto as $l)
                @php
                  $dAbert = $fmtDate($l->data_abertura ?? null);
                  $dHomol = $fmtDate($l->data_homologacao ?? null);
                  $st = strtolower((string)($l->status ?? ''));
                  $si = strtolower((string)($l->situacao ?? ''));
                @endphp
                <tr>
                  <td class="text-mono">{{ $l->numero_processo ?? '—' }}</td>
                  <td>{{ $l->modalidade ?? '—' }}</td>
                  <td>
                    <div>Abert.: <strong>{{ $dAbert }}</strong></div>
                    <div>Homol.: <strong>{{ $dHomol }}</strong></div>
                  </td>
                  <td class="text-end">
                    <div>Estimado: {{ $fmtMoney($l->valor_estimado) }}</div>
                    <div><strong>{{ $fmtMoney($l->valor_homologado) }}</strong></div>
                  </td>
                  <td>
                    {!! $badge(ucfirst($st ?: '—'), $st ?: 'default') !!}
                    <span class="ms-2">{!! $badge(ucfirst(str_replace('_',' ',$si ?: '—')), $si ?: 'default') !!}</span>
                  </td>
                  <td>
                    <span class="badge bg-secondary-subtle text-secondary border">
                      {{ $l->participantes_count ?? 0 }} {{ \Illuminate\Support\Str::of('participante')->plural($l->participantes_count ?? 0) }}
                    </span>
                    @if($l->empresaVencedora)
                      <div class="small mt-1">Vencedora: <strong>{{ $l->empresaVencedora->nome }}</strong></div>
                    @endif
                  </td>
                  <td class="text-end">
                    <div class="d-flex justify-content-end align-items-center" style="gap: 10px;">
                      <a href="{{ route('licitacoes.participantes.index', $l) }}" class="btn btn-sm btn-outline-success" title="Participantes">
                        <i class="ri-group-line"></i>
                      </a>
                      <a href="{{ route('licitacoes.edit', $l) }}" class="btn btn-sm btn-outline-primary" title="Editar">
                        <i class="ri-edit-line"></i>
                      </a>
                      <form action="{{ route('licitacoes.destroy', $l) }}" method="POST" onsubmit="return confirm('Excluir licitação?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" type="submit" title="Excluir">
                          <i class="ri-delete-bin-6-line"></i>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="text-center text-secondary py-4">Nenhuma licitação para este projeto.</td></tr>
              @endforelse
              </tbody>
            </table>
          </div>

          <div class="d-flex justify-content-center justify-content-sm-between align-items-center text-center flex-wrap gap-2 showing-wrap pt-15 p-20">
            <span class="fs-15">
              @if($licitacoesProjeto->total())
                Mostrando {{ $licitacoesProjeto->firstItem() }} a {{ $licitacoesProjeto->lastItem() }} de {{ $licitacoesProjeto->total() }} registros
              @else
                Mostrando 0 registros
              @endif
            </span>
            <nav class="custom-pagination" aria-label="Paginação de licitações">
              {{ $licitacoesProjeto->appends(['q'=>request('q')])->links() }}
            </nav>
          </div>
        </div>
      </div>

      {{-- CONVÊNIOS --}}
      <div class="tab-pane fade" id="pane-convenios" role="tabpanel" aria-labelledby="tab-convenios">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
          <a href="{{ route('convenios.create', ['projeto_id' => $projeto->id]) }}" class="btn btn-outline-primary">+ Novo Convênio</a>
          <form class="table-src-form position-relative m-0" method="GET" action="#pane-convenios">
            <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Buscar nº, objeto, concedente…" aria-label="Buscar convênios">
            <button class="src-btn position-absolute top-50 start-0 translate-middle-y bg-transparent p-0 border-0" type="submit" aria-label="Buscar">
              <span class="material-symbols-outlined">search</span>
            </button>
          </form>
        </div>

        <div class="default-table-area mx-minus-1">
          <div class="table-responsive">
            <table class="table align-middle w-100">
              <thead>
                <tr>
                  <th># / Nº</th>
                  <th>Situação</th>
                  <th>Concedente</th>
                  <th>Vigência</th>
                  <th class="text-end">Valores</th>
                  <th class="text-end">Ações</th>
                </tr>
              </thead>
              <tbody>
                @php
                  $isPaginated = method_exists($conveniosProjeto,'total');
                  $items = $isPaginated ? $conveniosProjeto : $conveniosProjeto;
                @endphp
                @forelse($items as $c)
                  @php
                    $conc  = $c->concedente ?? null;
                    $concTxt = trim(($conc?->sigla ? ($conc->sigla.' – ') : '').($conc?->descricao ?? '—'));
                    $vig = $fmtDate($c->vigencia_inicio ?? null) . ' → ' . $fmtDate($c->vigencia_fim ?? null);
                    $sit = match($c->situacao){ 'assinado'=>'Assinado','em_formalizacao'=>'Em formalização', default=>'—' };
                  @endphp
                  <tr>
                    <td>#{{ $c->id }} — {{ $c->numero ?? 's/ nº' }}</td>
                    <td><span class="badge bg-primary bg-opacity-10 text-primary border border-primary">{{ $sit }}</span></td>
                    <td>{{ $concTxt }}</td>
                    <td>{{ $vig }}</td>
                    <td class="text-end">
                      <div>Repasse: {{ $fmtMoney($c->valor_repasse ?? 0) }}</div>
                      <div>Contrapartida: {{ $fmtMoney($c->contrapartida ?? 0) }}</div>
                      <div><strong>Global: {{ $fmtMoney($c->valor_global ?? 0) }}</strong></div>
                    </td>
                    <td class="text-end">
                      <div class="d-flex justify-content-end align-items-center" style="gap: 10px;">
                        <a href="{{ route('convenios.edit', $c) }}" class="btn btn-sm btn-outline-primary" title="Editar">
                          <i class="ri-edit-line"></i>
                        </a>
                        <form action="{{ route('convenios.destroy', $c) }}" method="POST" onsubmit="return confirm('Excluir convênio?')">
                          @csrf @method('DELETE')
                          <button class="btn btn-sm btn-outline-danger" type="submit" title="Excluir">
                            <i class="ri-delete-bin-6-line"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="6" class="text-center text-secondary py-4">Nenhum convênio vinculado a este projeto.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>

          @if($isPaginated)
            <div class="d-flex justify-content-center justify-content-sm-between align-items-center text-center flex-wrap gap-2 showing-wrap pt-15 p-20">
              <span class="fs-15">
                @if ($conveniosProjeto->total())
                  Mostrando {{ $conveniosProjeto->firstItem() }} a {{ $conveniosProjeto->lastItem() }} de {{ $conveniosProjeto->total() }} registros
                @else
                  Mostrando 0 registros
                @endif
              </span>
              <nav class="custom-pagination" aria-label="Paginação de convênios">
                {{ $conveniosProjeto->appends(['id_projeto' => $projeto->id, 'q' => request('q')])->links() }}
              </nav>
            </div>
          @endif
        </div>
      </div>

      {{-- DEMANDAS --}}
      <div class="tab-pane fade" id="pane-atividades" role="tabpanel" aria-labelledby="tab-atividades">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
          <a href="{{ route('demandas.create', ['projeto_id' => $projeto->id]) }}" class="btn btn-outline-primary">+ Nova Demanda</a>
          <form class="table-src-form position-relative m-0" method="GET" action="#pane-atividades">
            <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Buscar título, descrição…" aria-label="Buscar demandas">
            <button class="src-btn position-absolute top-50 start-0 translate-middle-y bg-transparent p-0 border-0" type="submit" aria-label="Buscar">
              <span class="material-symbols-outlined">search</span>
            </button>
          </form>
        </div>

        <div class="default-table-area mx-minus-1">
          <div class="table-responsive">
            <table class="table align-middle w-100">
              <thead>
                <tr>
                  <th>Título</th>
                  <th>Status</th>
                  <th>Responsável</th>
                  <th class="text-end">Criação</th>
                  <th class="text-end">Atualização</th>
                  <th class="text-end">Ações</th>
                </tr>
              </thead>
              <tbody>
                @forelse($demandasProjeto as $d)
                  @php
                    $st = strtolower((string)($d->status ?? ''));
                    $label = ucfirst(str_replace('_',' ',$st ?: '—'));
                  @endphp
                  <tr>
                    <td>{{ $d->titulo ?? '—' }}</td>
                    <td>{!! $badge($label, $st ?: 'default') !!}</td>
                    <td>{{ optional($d->responsavel)->nome ?? '—' }}</td>
                    <td class="text-end">{{ $fmtDate($d->created_at ?? null) }}</td>
                    <td class="text-end">{{ $fmtDate($d->updated_at ?? null) }}</td>
                    <td class="text-end">
                      <div class="d-flex justify-content-end align-items-center" style="gap: 10px;">
                        @if(Route::has('demandas.show'))
                          <a href="{{ route('demandas.show', $d) }}" class="btn btn-sm btn-outline-secondary" title="Detalhes">
                            <i class="ri-eye-line"></i>
                          </a>
                        @endif
                        <a href="{{ route('demandas.edit', $d) }}" class="btn btn-sm btn-outline-primary" title="Editar">
                          <i class="ri-edit-line"></i>
                        </a>
                        <form action="{{ route('demandas.destroy', $d) }}" method="POST" onsubmit="return confirm('Excluir demanda?')">
                          @csrf @method('DELETE')
                          <button class="btn btn-sm btn-outline-danger" type="submit" title="Excluir">
                            <i class="ri-delete-bin-6-line"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="6" class="text-center text-secondary py-4">Nenhuma demanda para este projeto.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <div class="d-flex justify-content-center justify-content-sm-between align-items-center text-center flex-wrap gap-2 showing-wrap pt-15 p-20">
            <span class="fs-15">
              @if($demandasProjeto->total())
                Mostrando {{ $demandasProjeto->firstItem() }} a {{ $demandasProjeto->lastItem() }} de {{ $demandasProjeto->total() }} registros
              @else
                Mostrando 0 registros
              @endif
            </span>
            <nav class="custom-pagination" aria-label="Paginação de demandas">
              {{ $demandasProjeto->appends(['q'=>request('q')])->links() }}
            </nav>
          </div>
        </div>
      </div>

    </div>
  </div>

  {{-- Mapa opcional: coloque <div class="address-card">...</div> na DOM para ativar --}}
  <div id="map" class="w-100 rounded-3 border" style="height: 360px; display:none;"></div>
</div>
@endsection

@push('scripts')
<script>
  // ===== Ícone SVG p/ mapa =====
  const CONE_SVG = encodeURIComponent(`
    <svg width="48" height="48" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
      <path d="M23 6h2l10 30H13L23 6z" fill="%23FF7A00"/>
      <rect x="16" y="22" width="16" height="3" fill="%23FFFFFF" opacity="0.9"/>
      <rect x="18" y="16" width="12" height="3" fill="%23FFFFFF" opacity="0.9"/>
      <rect x="10" y="36" width="28" height="6" rx="2" fill="%23D35400"/>
      <ellipse cx="24" cy="43" rx="14" ry="2.2" fill="%23000000" opacity="0.08"/>
    </svg>`);

  function coneIcon(size = 36) {
    const s = Math.round(size);
    return {
      url: "data:image/svg+xml;charset=UTF-8," + CONE_SVG,
      scaledSize: new google.maps.Size(s, s),
      anchor: new google.maps.Point(Math.round(s/2), s - 4)
    };
  }

  function readAddressesFromDOM() {
    const cards = document.querySelectorAll('.address-card');
    return Array.from(cards).map((card) => {
      const label = (card.querySelector('.js-address-label')?.innerText || 'Endereço').trim();
      const full  = ((card.querySelector('.js-address-text')?.innerText || '').replace(/\s+/g, ' ').trim()) + ', Brasil';
      return { label, full };
    });
  }

  let map, geocoder, bounds, markers = [];
  function initMap() {
    const ADDRESSES = readAddressesFromDOM();
    if (!ADDRESSES.length) return; // não renderiza se não houver endereços
    document.getElementById('map').style.display = 'block';

    geocoder = new google.maps.Geocoder();
    bounds   = new google.maps.LatLngBounds();
    map = new google.maps.Map(document.getElementById('map'), {
      zoom: 12, center: { lat: -15.793889, lng: -47.882778 }, mapTypeControl: false, streetViewControl: true
    });

    ADDRESSES.forEach((item, idx) => {
      geocoder.geocode({ address: item.full }, (results, status) => {
        if (status === 'OK' && results[0]) {
          const loc = results[0].geometry.location;
          const marker = new google.maps.Marker({ map, position: loc, title: item.label, icon: coneIcon(36) });
          const info = new google.maps.InfoWindow({ content: `<strong>${item.label}</strong><br>${item.full}` });
          marker.addListener('click', () => { info.open(map, marker); map.panTo(marker.getPosition()); });
          markers[idx] = { marker, location: loc }; bounds.extend(loc); map.fitBounds(bounds);
        }
      });
    });
  }

  window.focusMarker = function(idx){
    const entry = markers[idx]; if (!entry) return;
    markers.forEach(m => m?.marker.setIcon(coneIcon(36)));
    entry.marker.setIcon(coneIcon(44)); map.panTo(entry.location); map.setZoom(18);
  };

  document.addEventListener('DOMContentLoaded', function () {
    [...document.querySelectorAll('[data-bs-toggle="tooltip"]')]
      .forEach(el => new bootstrap.Tooltip(el));
  });
</script>

{{-- Google Maps (use a chave do .env/services) --}}
@if(config('services.google.maps_key'))
  <script async defer src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps_key') }}&callback=initMap"></script>
@endif
@endpush
