@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Str;
        use Carbon\Carbon;

        $fmtMoney   = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
        $fmtDate    = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';

        // Mapeamento de Status para as Badges
        $situacoesMap = [
            'em_andamento' => ['label' => 'Em andamento', 'color' => 'warning'],
            'homologada'   => ['label' => 'Homologada',   'color' => 'success'],
            'fracassada'   => ['label' => 'Fracassada',   'color' => 'danger'],
            'deserta'      => ['label' => 'Deserta',      'color' => 'secondary'],
            'revogada'     => ['label' => 'Revogada',     'color' => 'danger'],
            'suspensa'     => ['label' => 'Suspensa',     'color' => 'info'],
        ];

        $q = request('q');
    @endphp

    <div class="main-content-container overflow-hidden">
        {{-- HEADER E BREADCRUMB --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0 fw-bold">Gestão de Licitações</h3>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary fs-14">Licitações</span>
                    </li>
                </ol>
            </nav>
        </div>

        {{-- CARDS DE RESUMO (KPIs) - PADRÃO 3 LINHAS --}}
        <div class="row g-3 mb-4">
            @php
                $cards = [
                    [
                        'label' => 'Total de Processos',
                        'valor' => $stats['total'] ?? 0,
                        'sub'   => 'Licitações cadastradas',
                        'bg'    => 'primary',
                        'icon'  => 'ri-file-list-3-line',
                        'is_qty'=> true
                    ],
                    [
                        'label' => 'Em Andamento',
                        'valor' => $stats['em_andamento'] ?? 0,
                        'sub'   => 'Aguardando conclusão',
                        'bg'    => 'warning',
                        'icon'  => 'ri-time-line',
                        'is_qty'=> true
                    ],
                    [
                        'label' => 'Homologadas',
                        'valor' => $stats['homologadas'] ?? 0,
                        'sub'   => 'Processos finalizados',
                        'bg'    => 'success',
                        'icon'  => 'ri-checkbox-circle-line',
                        'is_qty'=> true
                    ],
                    [
                        'label' => 'Valor Homologado',
                        'valor' => $licitacoes->sum('valor_homologado'),
                        'sub'   => 'Total acumulado',
                        'bg'    => 'info',
                        'icon'  => 'ri-money-dollar-circle-line',
                        'is_qty'=> false
                    ],
                ];
            @endphp

            @foreach($cards as $card)
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                        <div class="card-body p-20 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-secondary fs-14 fw-medium text-uppercase">{{ $card['label'] }}</div>
                                <h2 class="fs-24 fw-bold my-1 text-dark">
                                    {{ $card['is_qty'] ? $card['valor'] : $fmtMoney($card['valor']) }}
                                </h2>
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

        {{-- FILTROS AVANÇADOS - PADRÃO ALINHADO --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="p-20">
                <form method="GET" action="{{ route('licitacoes.index') }}">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Busca Rápida</label>
                            <input type="text" name="q" class="form-control shadow-none" placeholder="Nº Processo ou Objeto..." value="{{ $q }}">
                        </div>

                        <div class="col-md-3">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Modalidade</label>
                            <select name="f_modalidade" class="form-select shadow-none">
                                <option value="">Todas</option>
                                @foreach(['Concorrência','Tomada de Preços','Convite','Pregão','Pregão Eletrônico','Dispensa','Inexigibilidade'] as $m)
                                    <option value="{{ $m }}" @selected(request('f_modalidade')==$m)>{{ $m }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Situação</label>
                            <select name="f_situacao" class="form-select shadow-none">
                                <option value="">Todas</option>
                                @foreach($situacoesMap as $k => $s)
                                    <option value="{{ $k }}" @selected(request('f_situacao') == $k)>{{ $s['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="label d-block mb-2" style="visibility: hidden;">Ações</label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary w-100 fw-bold py-2 text-white" style="height: 44px; border-radius: 8px;">
                                    Filtrar
                                </button>
                                <a href="{{ route('licitacoes.index') }}" class="btn btn-light border d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px; border-radius: 8px;">
                                    <i class="ri-refresh-line"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        {{-- Mensagens de Alerta --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-left: 5px solid #00C57B;">
                <i class="fas fa-check-circle me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-left: 5px solid #DC3545;">
                <i class="fas fa-exclamation-triangle me-2"></i>
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        {{-- LISTAGEM - ESTILO TO-DO LIST --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
                <h4 class="mb-0 fs-18 fw-bold text-dark">Relação de Processos</h4>
                <div class="d-flex align-items-center gap-3">
                    {{-- Botão Gerar Relatório (Novo) --}}
                    <a href="{{ route('licitacoes.relatorio', request()->query()) }}" target="_blank" class="bg-transparent text-secondary fs-16 border-0 p-0 text-decoration-none fw-medium">
                        <span class="material-symbols-outlined position-relative top-5">description</span> Gerar Relatório
                    </a>

                    {{-- Botão Nova Licitação --}}
                    <a href="{{ route('licitacoes.create') }}" class="bg-transparent text-primary fs-16 border-0 p-0 text-decoration-none fw-medium">
                        <span class="material-symbols-outlined position-relative top-5">add</span> Nova Licitação
                    </a>
                </div>
            </div>

            <div class="default-table-area mx-minus-1 table-to-do-list">
                <div class="table-responsive">
                    <table class="table align-middle w-100 mb-0"> {{-- Adicionado mb-0 para não sobrar espaço antes da borda do rodapé --}}
                        <thead>
                        <tr>
                            <th scope="col" class="fw-medium ps-20 text-secondary fs-12 text-uppercase">Processo / Objeto</th>
                            <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Modalidade / Abertura</th>
                            <th scope="col" class="fw-medium text-center text-secondary fs-12 text-uppercase">Situação</th>
                            <th scope="col" class="fw-medium text-end text-secondary fs-12 text-uppercase">Valores (R$)</th>
                            <th scope="col" class="fw-medium text-end pe-20 text-secondary fs-12 text-uppercase">Ações</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($licitacoes as $l)
                            @php $sit = $situacoesMap[$l->situacao] ?? ['label'=>'—','color'=>'secondary']; @endphp
                            <tr>
                                <td class="ps-20">
                                    <div class="text-primary fw-bold fs-14">№ {{ $l->numero_processo }}</div>
                                    <div class="text-secondary fs-12 lh-sm mt-1" style="max-width: 450px;">
                                        {{ Str::limit($l->objeto, 90) }}
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark fs-13">{{ $l->modalidade ?? '—' }}</div>
                                    <div class="text-muted fs-11 mt-1">
                                        <i class="ri-calendar-event-line"></i> {{ $fmtDate($l->data_abertura) }}
                                    </div>
                                </td>
                                <td class="text-center">
                            <span class="bg-{{ $sit['color'] }} bg-opacity-10 text-{{ $sit['color'] }} fs-12 fw-normal d-inline-block default-badge">
                                {{ $sit['label'] }}
                            </span>
                                </td>
                                <td class="text-end">
                                    <div class="fs-14 fw-bold text-dark">{{ $fmtMoney($l->valor_homologado) }}</div>
                                    <div class="fs-11 text-muted">Est: {{ $fmtMoney($l->valor_estimado) }}</div>
                                </td>
                                <td class="pe-20 text-end">
                                    <div class="d-flex justify-content-end" style="gap: 12px;">
                                        <a href="{{ route('licitacoes.show', $l) }}" title="View">
                                            <i class="material-symbols-outlined fs-18 text-primary">visibility</i>
                                        </a>
                                        <a href="{{ route('licitacoes.edit', $l) }}" title="Edit">
                                            <i class="material-symbols-outlined fs-18 text-body">edit</i>
                                        </a>
                                        <form action="{{ route('licitacoes.destroy', $l) }}" method="POST" class="d-inline" onsubmit="return confirm('Excluir esta licitação?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="bg-transparent border-0 p-0">
                                                <i class="material-symbols-outlined fs-18 text-body">delete</i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-5 text-muted">Nenhuma licitação encontrada.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- RODAPÉ COM PAGINAÇÃO --}}
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-20 border-top bg-light bg-opacity-25">
                    @if($licitacoes->total() > 0)
                        <span class="fs-14 text-body">
                    Exibindo <b>{{ $licitacoes->firstItem() }}</b> a <b>{{ $licitacoes->lastItem() }}</b> de <b>{{ $licitacoes->total() }}</b> registros
                </span>
                        <div class="pagination-area">
                            {{ $licitacoes->appends(request()->query())->links() }}
                        </div>
                    @else
                        <span class="fs-14 text-muted">Nenhum registro para exibir.</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
