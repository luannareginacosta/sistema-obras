@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Str;
        use Carbon\Carbon;

        // Funções de formatação padronizadas
        $fmtDate = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';
        $fmtMoney = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');

        // Mapeamento de Status seguindo o padrão de cores das Licitações
        $statusMap = [
            'cadastrado'   => ['label' => 'Cadastrada',    'color' => 'secondary', 'icon' => 'inventory_2'],
            'em_andamento' => ['label' => 'Em andamento',  'color' => 'primary',   'icon' => 'sync'],
            'pausado'      => ['label' => 'Em pausa',      'color' => 'warning',   'icon' => 'pause_circle'],
            'concluido'    => ['label' => 'Concluída',     'color' => 'success',   'icon' => 'task_alt'],
        ];

        $q = request('q');
        $view = request('view', 'list');
    @endphp

    <div class="main-content-container overflow-hidden">
        {{-- HEADER E BREADCRUMB --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0 fw-bold">Gestão de Demandas</h3>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary fs-14">Demandas</span>
                    </li>
                </ol>
            </nav>
        </div>

        {{-- CARDS DE RESUMO (KPIs) - PADRÃO LICITAÇÕES --}}
        <div class="row g-3 mb-4">
            @php
                $cards = [
                    ['label' => 'Total de Demandas', 'valor' => $totalSolic, 'sub' => 'Registros totais', 'bg' => 'primary', 'icon' => 'ri-list-check-2'],
                    ['label' => 'Em Andamento', 'valor' => $totalEmAndamento, 'sub' => 'Atividades ativas', 'bg' => 'warning', 'icon' => 'ri-time-line'],
                    ['label' => 'Concluídas', 'valor' => $totalConcluida, 'sub' => 'Demandas finalizadas', 'bg' => 'success', 'icon' => 'ri-checkbox-circle-line'],
                    ['label' => 'Tempo Médio', 'valor' => number_format($ticketMedioDias, 1) . ' d', 'sub' => 'Média de conclusão', 'bg' => 'info', 'icon' => 'ri-speed-up-line'],
                ];
            @endphp

            @foreach($cards as $card)
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                        <div class="card-body p-20 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-secondary fs-14 fw-medium text-uppercase">{{ $card['label'] }}</div>
                                <h2 class="fs-24 fw-bold my-1 text-dark">{{ $card['valor'] }}</h2>
                                <div class="fs-13 text-muted">{{ $card['sub'] }}</div>
                            </div>
                            <div class="rounded-circle d-flex align-items-center justify-content-center bg-{{ $card['bg'] }} bg-opacity-10" style="width:50px;height:50px;">
                                <i class="{{ $card['icon'] }} fs-24 text-{{ $card['bg'] }}"></i>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- FILTROS AVANÇADOS --}}
        {{-- FILTROS AVANÇADOS --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="p-20">
                <form method="GET" action="{{ route('demandas.index') }}">
                    <input type="hidden" name="view" value="{{ $view }}">
                    {{-- Manter vínculos se existirem --}}
                    <input type="hidden" name="vinculo_tipo" value="{{ $vinculoTipo }}">
                    <input type="hidden" name="vinculo_id" value="{{ $vinculoId }}">

                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Busca Rápida</label>
                            <input type="text" name="q" class="form-control shadow-none" placeholder="Objeto..." value="{{ request('q') }}">
                        </div>

                        <div class="col-md-3">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Responsável</label>
                            <select name="f_responsavel_id" class="form-select shadow-none">
                                <option value="">Todos os Responsáveis</option>
                                @foreach($responsaveis as $resp)
                                    <option value="{{ $resp->id }}" @selected(request('f_responsavel_id') == $resp->id)>
                                        {{ $resp->nome }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Situação</label>
                            <select name="f_status" class="form-select shadow-none">
                                <option value="">Todas</option>
                                @foreach($statusMap as $k => $s)
                                    <option value="{{ $k }}" @selected(request('f_status') == $k)>{{ $s['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="label d-block mb-2" style="visibility: hidden;">Ações</label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary w-100 fw-bold py-2 text-white" style="height: 44px; border-radius: 8px;">
                                    Filtrar
                                </button>
                                <a href="{{ route('demandas.index', ['view' => $view, 'vinculo_tipo' => $vinculoTipo, 'vinculo_id' => $vinculoId]) }}" class="btn btn-light border d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px; border-radius: 8px;" title="Limpar Filtros">
                                    <i class="ri-refresh-line"></i>
                                </a>
                                <a href="{{ request()->fullUrlWithQuery(['view' => $view === 'list' ? 'kanban' : 'list']) }}" class="btn btn-light border d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px; border-radius: 8px;" title="Alternar Visualização">
                                    <i class="ri-{{ $view === 'list' ? 'layout-masonry' : 'list-check' }}-line"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>        @if($view === 'list')
            {{-- LISTAGEM - PADRÃO LICITAÇÕES (TO-DO LIST) --}}
            <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
                    <h4 class="mb-0 fs-18 fw-bold text-dark">Relação de Atividades</h4>
                    <a href="{{ route('demandas.create', ['vinculo_tipo' => $vinculoTipo, 'vinculo_id' => $vinculoId]) }}" class="bg-transparent text-primary fs-16 border-0 p-0 text-decoration-none fw-medium">
                        <span class="material-symbols-outlined position-relative top-5">add</span> Nova Demanda
                    </a>
                </div>

                <div class="default-table-area mx-minus-1 table-to-do-list">
                    <div class="table-responsive">
                        <table class="table align-middle w-100 mb-0">
                            <thead>
                            <tr>
                                <th scope="col" class="fw-medium ps-20 text-secondary fs-12 text-uppercase">Objeto / Atividade</th>
                                <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Responsável</th>
                                <th scope="col" class="fw-medium text-center text-secondary fs-12 text-uppercase">Status</th>
                                <th scope="col" class="fw-medium text-end text-secondary fs-12 text-uppercase">Prazos</th>
                                <th scope="col" class="fw-medium text-end pe-20 text-secondary fs-12 text-uppercase">Ações</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($demandas as $d)
                                @php $st = $statusMap[$d->status] ?? ['label'=>'—','color'=>'secondary']; @endphp
                                <tr>
                                    <td class="ps-20">
                                        <div class="text-primary fw-bold fs-14">{{ Str::limit($d->objeto, 60) }}</div>
                                        <div class="text-secondary fs-11 mt-1">
                                            Vínculo: <span class="fw-bold">{{ ucfirst($d->vinculo_tipo) }} #{{ $d->vinculo_id }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-circle-sm bg-primary bg-opacity-10 text-primary fw-bold d-flex align-items-center justify-content-center rounded-circle me-2" style="width:28px; height:28px; font-size: 10px;">
                                                {{ strtoupper(substr($d->responsavel->nome ?? '?', 0, 2)) }}
                                            </div>
                                            <span class="fw-bold text-dark fs-13">{{ $d->responsavel->nome ?? 'Não atribuído' }}</span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="bg-{{ $st['color'] }} bg-opacity-10 text-{{ $st['color'] }} fs-12 fw-normal d-inline-block default-badge">
                                            {{ $st['label'] }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="fs-13 fw-bold text-dark">{{ $fmtDate($d->data_fim) }}</div>
                                        <div class="fs-11 text-muted">Início: {{ $fmtDate($d->data_inicio) }}</div>
                                    </td>
                                    <td class="pe-20 text-end">
                                        <div class="d-flex justify-content-end" style="gap: 12px;">
                                            <a href="{{ route('demandas.show', $d) }}" title="View"><i class="material-symbols-outlined fs-18 text-primary">visibility</i></a>
                                            <a href="{{ route('demandas.edit', $d) }}" title="Edit"><i class="material-symbols-outlined fs-18 text-body">edit</i></a>
                                            <form action="{{ route('demandas.destroy', $d) }}" method="POST" class="d-inline" onsubmit="return confirm('Excluir?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="bg-transparent border-0 p-0"><i class="material-symbols-outlined fs-18 text-body">delete</i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center py-5 text-muted">Nenhuma demanda encontrada.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- RODAPÉ PADRONIZADO --}}
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-20 border-top bg-light bg-opacity-25">
                        @if(method_exists($demandas, 'total') && $demandas->total() > 0)
                            <span class="fs-14 text-body">
                                Exibindo <b>{{ $demandas->firstItem() }}</b> a <b>{{ $demandas->lastItem() }}</b> de <b>{{ $demandas->total() }}</b> registros
                            </span>
                            <div class="pagination-area">
                                {{ $demandas->appends(request()->query())->links() }}
                            </div>
                        @else
                            <span class="fs-14 text-muted">Nenhum registro para exibir.</span>
                        @endif
                    </div>
                </div>
            </div>
        @else
            {{-- VIEW: KANBAN MODERNIZADO --}}
            <div class="row g-4 mb-4">
                @foreach($statusMap as $key => $cfg)
                    <div class="col-12 col-md-6 col-xl-3">
                        <div class="kanban-column bg-light bg-opacity-50 p-3 rounded-12 border border-white h-100">
                            <div class="d-flex align-items-center justify-content-between mb-3 px-2">
                                <h6 class="fw-bold mb-0 text-dark text-uppercase fs-12 d-flex align-items-center gap-2">
                                    <span class="material-symbols-outlined fs-18 text-{{ $cfg['color'] }}">{{ $cfg['icon'] }}</span>
                                    {{ $cfg['label'] }}
                                </h6>
                                <span class="badge bg-white text-dark shadow-sm border rounded-pill">{{ ($demandasKanban[$key] ?? collect())->count() }}</span>
                            </div>

                            <div class="kanban-tasks" style="max-height: 500px; overflow-y: auto;">
                                @forelse(($demandasKanban[$key] ?? collect()) as $d)
                                    <div class="card bg-white rounded-10 border-0 shadow-sm p-3 mb-3 hover-shadow transition-all"
                                         onclick="window.location='{{ route('demandas.show', $d) }}'" style="cursor: pointer;">
                                        <div class="fw-bold text-dark fs-13 mb-2 lh-sm">{{ Str::limit($d->objeto, 60) }}</div>

                                        <div class="d-flex align-items-center justify-content-between mt-3">
                                            <div class="d-flex align-items-center gap-1">
                                                <div class="avatar-circle-xs bg-{{ $cfg['color'] }} bg-opacity-10 text-{{ $cfg['color'] }} rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width:22px; height:22px; font-size:9px;">
                                                    {{ strtoupper(substr($d->responsavel->nome ?? '?', 0, 1)) }}
                                                </div>
                                                <span class="fs-11 text-muted">{{ Str::limit($d->responsavel->nome ?? 'N/A', 12) }}</span>
                                            </div>
                                            <span class="fs-10 text-muted fw-bold">
                                                <i class="ri-calendar-line"></i> {{ $fmtDate($d->data_fim) }}
                                            </span>
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-center py-4 text-muted fs-11 border border-dashed rounded-10 bg-white bg-opacity-50">Vazio</div>
                                @endforelse
                            </div>
                            <a href="{{ route('demandas.create', ['vinculo_tipo' => $vinculoTipo, 'vinculo_id' => $vinculoId, 'status' => $key]) }}"
                               class="btn btn-white w-100 mt-2 fs-12 fw-bold text-secondary shadow-sm border-0 py-2">
                                + ADICIONAR
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- PAGINAÇÃO COMUM --}}
        @if(method_exists($demandas, 'hasPages') && $demandas->hasPages())
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 showing-wrap pt-15 p-20 bg-white border rounded-10 shadow-sm">
                <span class="fs-14 text-body">Exibindo {{ $demandas->firstItem() }} a {{ $demandas->lastItem() }} de {{ $demandas->total() }} registros</span>
                {{ $demandas->appends(request()->query())->links() }}
            </div>
        @endif
    </div>

    <style>
        .hover-shadow:hover { background-color: #f8fafc !important; transform: translateY(-1px); transition: all 0.2s; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .kanban-tasks::-webkit-scrollbar { width: 4px; }
        .kanban-tasks::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .default-badge { padding: 4px 10px; border-radius: 8px; font-weight: 500; }
    </style>
@endsection
