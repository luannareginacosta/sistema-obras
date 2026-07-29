@extends('layouts.template')

@section('content')
@php
    // Coleção base
    $items = method_exists($projetos, 'getCollection') ? $projetos->getCollection() : collect($projetos);

    // Mapa de status
    $statusMap = [
        'rascunho'  => ['label' => 'Rascunho',  'class' => 'text-secondary bg-secondary bg-opacity-10'],
        'ativo'     => ['label' => 'Ativo',     'class' => 'text-warning bg-warning bg-opacity-10'],
        'concluido' => ['label' => 'Concluído', 'class' => 'text-primary bg-primary bg-opacity-10'],
        'cancelado' => ['label' => 'Cancelado', 'class' => 'text-danger bg-danger bg-opacity-10'],
    ];

    // Classe da barra de progresso
    $progressClass = function(int $pct) {
        if ($pct >= 90) return 'bg-primary';
        if ($pct >= 70) return 'bg-success';
        if ($pct >= 30) return 'bg-warning';
        return 'bg-danger';
    };

    // Pessoas (gerente + membros)
    $getPeople = function($p) {
        $resps = collect($p->responsaveis ?? []);
        if ($resps->isEmpty() && isset($p->responsavel)) {
            $resps = collect([$p->responsavel]);
        }
        $manager = optional($resps->first())->nome;
        $members = $resps->values();
        return [$manager, $members];
    };
@endphp

<div class="main-content-container overflow-hidden">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <h3 class="mb-0">Projetos</h3>

        <nav aria-label="breadcrumb">
            <ol class="breadcrumb align-items-center mb-0 lh-1">
                <li class="breadcrumb-item">
                    <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                        <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                        <span class="text-body fs-14 hover">Dashboard</span>
                    </a>
                </li>
                <li class="breadcrumb-item"><span>Project Management</span></li>
                <li class="breadcrumb-item active"><span class="text-secondary">Projects List</span></li>
            </ol>
        </nav>
    </div>

    @if(session('success')) <div class="alert alert-success mb-3">{{ session('success') }}</div> @endif
    @if($errors->any())
        <div class="alert alert-danger mb-3">
            <ul class="mb-0">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <div class="card bg-white rounded-10 border border-white mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
            <a href="{{ route('projetos.create') }}" class="text-primary text-decoration-none fs-16">Novo Projeto</a>
        </div>

     <div class="default-table-area mx-minus-1 table-to-do-list">
  {{-- ====================== DESKTOP / TABLET (>= md) — TABELA ====================== --}}
  <div class="table-responsive d-none d-md-block">
    @php
        \Carbon\Carbon::setLocale('pt_BR');
    @endphp

    <table class="table align-middle w-100">
      <thead>
        <tr>
          <th scope="col" class="fw-medium">Descrição</th>
          <th scope="col" class="fw-medium">Data início</th>
          <th scope="col" class="fw-medium">Data fim</th>
          <th scope="col" class="fw-medium">Valor previsto</th>
          <th scope="col" class="fw-medium">Status</th>
          <th scope="col" class="fw-medium">Ação</th>
        </tr>
      </thead>
      <tbody>
        @forelse($projetos as $p)
          @php
              // ======= Datas =======
              $start = optional($p->data_cadastro)->translatedFormat('d \d\e F \d\e Y') ?: '—';
              $end   = optional($p->data_fim ?? $p->previsao_conclusao)->translatedFormat('d \d\e F \d\e Y') ?: '—';

              // ======= Prazo =======
              $dueAt = $p->data_fim ?? $p->previsao_conclusao ?? $p->data_prevista_conclusao ?? null;
              $daysLeft = $dueAt ? now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($dueAt)->startOfDay(), false) : null;

              if (is_null($daysLeft)) {
                  $prazoLabel = '—';
                  $prazoClass = 'text-body bg-light';
                  $prazoTitle = 'Sem data de vencimento';
              } elseif ($daysLeft > 0) {
                  $prazoLabel = "Faltam {$daysLeft} dia".($daysLeft > 1 ? 's' : '');
                  $prazoClass = $daysLeft <= 3
                      ? 'text-danger bg-danger bg-opacity-10'
                      : ($daysLeft <= 7
                          ? 'text-warning bg-warning bg-opacity-10'
                          : 'text-success bg-success bg-opacity-10');
                  $prazoTitle = 'Vence em '.\Carbon\Carbon::parse($dueAt)->translatedFormat('d \d\e F \d\e Y');
              } elseif ($daysLeft === 0) {
                  $prazoLabel = 'Vence hoje';
                  $prazoClass = 'text-warning bg-warning bg-opacity-10';
                  $prazoTitle = 'Vence hoje';
              } else {
                  $over = abs($daysLeft);
                  $prazoLabel = "Vencido há {$over} dia".($over > 1 ? 's' : '');
                  $prazoClass = 'text-danger bg-danger bg-opacity-10';
                  $prazoTitle = 'Venceu em '.\Carbon\Carbon::parse($dueAt)->translatedFormat('d \d\e F \d\e Y');
              }

              // ======= Status =======
              $key = strtolower($p->status ?? $p->Status ?? 'rascunho');
              $cfg = $statusMap[$key] ?? ['label' => ucfirst($key), 'class' => 'text-body bg-light'];

              // ======= Orçamento =======
              $budget = is_null($p->valor_previsto)
                  ? '—'
                  : 'R$ '.number_format($p->valor_previsto, 2, ',', '.');
          @endphp

          <tr>
            <td class="text-body">
              <div>{{ \Illuminate\Support\Str::limit(strip_tags($p->objeto), 80) }}</div>
              <div class="mt-1 d-flex flex-wrap gap-1">
                @if(!empty($p->fase))
                  <small class="badge bg-light text-secondary">{{ $p->fase }}</small>
                @endif
                @if(!empty($prazoLabel))
                  <small class="badge {{ $prazoClass }}" title="{{ $prazoTitle }}">{{ $prazoLabel }}</small>
                @endif
              </div>
            </td>

            <td class="text-body">{{ $start }}</td>
            <td class="text-body">{{ $end }}</td>
            <td class="text-body">{{ $budget }}</td>

   

            <td>
              <span class="{{ $cfg['class'] }} fs-15 fw-normal d-inline-block default-badge">
                {{ $cfg['label'] }}
              </span>
            </td>

            <td>
              <div class="d-flex justify-content-end align-items-center" style="gap: 12px;">
                {{-- Ver --}}
                <a href="{{ route('projetos.show', $p) }}" class="bg-transparent p-0 border-0" data-bs-toggle="tooltip" data-bs-title="Detalhes">
                  <i class="material-symbols-outlined fs-16 text-primary">visibility</i>
                </a>

                {{-- Editar --}}
                <a href="{{ route('projetos.edit', $p) }}" class="bg-transparent p-0 border-0" data-bs-toggle="tooltip" data-bs-title="Editar">
                  <i class="material-symbols-outlined fs-16 text-body">edit</i>
                </a>

                {{-- Executar (Obra) --}}
                <form action="{{ route('projetos.executar') }}" method="POST" class="d-inline"
                      onsubmit="return confirm('Deseja mudar a fase do projeto para EXECUÇÃO DE OBRA e cadastrar a obra vinculada?');">
                  @csrf
                  <input type="hidden" name="projeto_id" value="{{ $p->id }}">
                  <button type="submit" class="bg-transparent p-0 border-0" data-bs-toggle="tooltip" data-bs-title="Executar / Cadastrar Obra">
                    <i class="material-symbols-outlined fs-18 text-success align-middle">construction</i>
                  </button>
                </form>

                {{-- Excluir --}}
                <form action="{{ route('projetos.destroy', $p) }}" method="POST" class="d-inline"
                      onsubmit="return confirm('Excluir este projeto?');">
                  @csrf @method('DELETE')
                  <button class="bg-transparent p-0 border-0 hover-text-danger" type="submit"
                          data-bs-toggle="tooltip" data-bs-title="Excluir">
                    <i class="material-symbols-outlined fs-16 text-body">delete</i>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="10" class="text-center text-secondary py-4">Nenhum projeto encontrado.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

            </div>

            
{{-- ====================== MOBILE (< md) — CARDS NO ESTILO DOS DETALHES ====================== --}}
<div class="d-md-none">
  <div class="row g-3">
    @forelse($projetos as $p)
      @php
        $start = optional($p->data_cadastro)->format('d/m/Y') ?: '—';
        $end   = optional($p->data_fim ?? $p->previsao_conclusao)->format('d/m/Y') ?: '—';
        $key   = strtolower($p->status ?? $p->Status ?? 'rascunho');
        $cfg   = $statusMap[$key] ?? ['label' => ucfirst($key), 'class' => 'bg-secondary-subtle text-secondary'];
        [$manager, $members] = $getPeople($p);
        $budget = is_null($p->valor_previsto) ? '—' : 'R$ '.number_format($p->valor_previsto, 2, ',', '.');

        if (($p->demandas_count ?? 0) > 0) {
          $pct = (int) floor(($p->demandas_concluidas_count / max(1, $p->demandas_count)) * 100);
        } else {
          $pct = (int)($p->progress_percent ?? $p->progresso ?? $p->progress ?? 0);
        }
        $pct = max(0, min(100, $pct));
        $bar = $progressClass($pct);
      @endphp

      <div class="col-12">
        <div class="card bg-white p-20 rounded-10 border border-white mb-20 h-100">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
              <small class="text-secondary d-block">#{{ $p->id }}</small>
              <h6 class="mb-0">{{ \Illuminate\Support\Str::limit(strip_tags($p->objeto), 120) }}</h6>
            </div>
            <span class="badge {{ $cfg['class'] }}">{{ $cfg['label'] }}</span>
          </div>

          <ul class="p-0 mb-3 list-unstyled last-child-none small">
            <li class="mb-2"><span class="text-secondary">Início:</span> <span class="text-body">{{ $start }}</span></li>
            <li class="mb-2"><span class="text-secondary">Fim:</span> <span class="text-body">{{ $end }}</span></li>
            <li class="mb-2"><span class="text-secondary">Responsável:</span> <span class="text-body">{{ $manager ?? '—' }}</span></li>
            <li class="mb-0"><span class="text-secondary">Valor previsto:</span> <span class="text-body">{{ $budget }}</span></li>
          </ul>

          @if(($members->count() ?? 0) > 0)
            <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
              @php $max = 4; $shown = 0; @endphp
              @foreach($members as $m)
                @break($shown >= $max)
                @php
                  $shown++;
                  $nome = trim($m->nome ?? '');
                  $ini  = collect(explode(' ', $nome))->take(2)->map(fn($p)=>mb_strtoupper(mb_substr($p,0,1)))->implode('');
                @endphp
                <div class="rounded-circle bg-light border d-flex align-items-center justify-content-center"
                     style="width:36px;height:36px;">
                  <span class="fw-semibold text-dark">{{ $ini ?: 'U' }}</span>
                </div>
              @endforeach
              @if(($members->count() ?? 0) > $max)
                <div class="rounded-circle bg-light border d-flex align-items-center justify-content-center"
                     style="width:36px;height:36px;">
                  <span class="fw-semibold text-secondary">+{{ ($members->count() - $max) }}</span>
                </div>
              @endif
            </div>
          @endif

          <div class="mb-3">
            <div class="d-flex justify-content-between small mb-1">
              <span class="text-secondary">Progresso</span>
              <span class="text-body">{{ $pct }}%</span>
            </div>
            <div class="progress">
              <div class="progress-bar {{ $bar }}" style="width: {{ $pct }}%"></div>
            </div>
          </div>

          <div class="d-flex justify-content-end align-items-center gap-2">
            <div class="dropdown">
              <button class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="material-symbols-outlined align-middle">link</span>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow">
                <li>
                  <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('projetos.show', $p) }}">
                    <span class="material-symbols-outlined fs-18">info</span> Detalhes do Projeto
                  </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                  <a class="dropdown-item d-flex align-items-center gap-2"
                     href="{{ route('demandas.index', ['projeto_id' => $p->id, 'view' => 'kanban']) }}">
                    <span class="material-symbols-outlined fs-18">checklist</span> Demandas
                  </a>
                </li>
                <li>
                  <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('projetos.show', $p) }}#tab-arquivos">
                    <span class="material-symbols-outlined fs-18">folder</span> Arquivos
                  </a>
                </li>
                <li>
                  <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('projetos.show', $p) }}#tab-fotos">
                    <span class="material-symbols-outlined fs-18">photo_library</span> Fotos
                  </a>
                </li>
                <li>
                  <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('convenios.index', ['id_projeto' => $p->id]) }}">
                    <span class="material-symbols-outlined fs-18">handshake</span> Convênios
                  </a>
                </li>
                <li>
                  <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('projetos.show', $p) }}#tab-licitacao">
                    <span class="material-symbols-outlined fs-18">gavel</span> Licitações
                  </a>
                </li>
                <li>
                  <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('projetos.show', $p) }}#tab-obras">
                    <span class="material-symbols-outlined fs-18">construction</span> Obras
                  </a>
                </li>
                <li>
                  <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('contratos.index', ['id_projeto' => $p->id]) }}">
                    <span class="material-symbols-outlined fs-18">assignment_turned_in</span> Contrato
                  </a>
                </li>
              </ul>
            </div>

            <a class="btn btn-outline-primary btn-sm" href="{{ route('projetos.show', $p) }}" data-bs-toggle="tooltip" data-bs-title="Detalhes">
              <span class="material-symbols-outlined align-middle">visibility</span>
            </a>

            <a class="btn btn-outline-secondary btn-sm" href="{{ route('projetos.edit', $p) }}" data-bs-toggle="tooltip" data-bs-title="Editar">
              <span class="material-symbols-outlined align-middle">edit</span>
            </a>

            <form action="{{ route('projetos.destroy', $p) }}" method="POST" class="d-inline"
                  onsubmit="return confirm('Excluir este projeto?');">
              @csrf @method('DELETE')
              <button class="btn btn-outline-danger btn-sm" type="submit" data-bs-toggle="tooltip" data-bs-title="Excluir">
                <span class="material-symbols-outlined align-middle">delete</span>
              </button>
            </form>
          </div>

        </div>
      </div>
    @empty
      <div class="col-12">
        <div class="alert alert-info mb-0">Nenhum projeto encontrado.</div>
      </div>
    @endforelse
  </div>
</div>

            {{-- Rodapé / paginação --}}
            <div class="d-flex justify-content-center justify-content-sm-between align-items-center text-center flex-wrap gap-2 showing-wrap pt-15 p-20">
                <span class="fs-15">
                    @if (method_exists($projetos, 'total') && $projetos->total())
                        Showing {{ $projetos->firstItem() }} to {{ $projetos->lastItem() }} of {{ $projetos->total() }} entries
                    @elseif (method_exists($projetos, 'count'))
                        Showing 1 to {{ $projetos->count() }} of {{ $projetos->count() }} entries
                    @else
                        Showing 0 entries
                    @endif
                </span>

                <nav class="custom-pagination" aria-label="Page navigation example">
                    @if(method_exists($projetos, 'links'))
                        {{ $projetos->links() }}
                    @endif
                </nav>
            </div>
        </div>
    </div>
</div>



@endsection
