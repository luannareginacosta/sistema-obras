@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Str;
        use Carbon\Carbon;

        $fmtMoney   = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
        $fmtDate    = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';

        $licitacaoIdContexto = request('f_licitacao') ?? request('f_licitacao_id');
        $q = request('q');
    @endphp

    <div class="main-content-container overflow-hidden">
        {{-- HEADER E BREADCRUMB --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0 fw-bold">Gestão de Contratos</h3>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary fs-14 text-uppercase fw-bold">Contratos</span>
                    </li>
                </ol>
            </nav>
        </div>

        {{-- CARDS DE RESUMO (KPIs) - IGUAL AO MODELO DE OBRAS --}}
        <div class="row g-3 mb-4">
            @php
                $cards = [
                    ['label'=>'Total Contratos', 'key'=>'total',    'bg'=>'primary', 'icon'=>'ri-folders-line'],
                    ['label'=>'Contratos Ativos', 'key'=>'vigentes', 'bg'=>'success', 'icon'=>'ri-shield-check-line'],
                    ['label'=>'Contratos Vencidos','key'=>'vencidos', 'bg'=>'warning', 'icon'=>'ri-alarm-warning-line'],
                    ['label'=>'Total Geral',      'key'=>'total',    'bg'=>'info',    'icon'=>'ri-checkbox-circle-line'],
                ];
            @endphp
            @foreach($cards as $card)
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                        <div class="card-body p-20 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-secondary fs-14 fw-medium text-uppercase">{{ $card['label'] }}</div>
                                <h2 class="fs-24 fw-bold my-1 text-dark">{{ $stats[$card['key']]['qtd'] ?? 0 }}</h2>
                                <div class="fs-13 text-muted">{{ $fmtMoney($stats[$card['key']]['valor'] ?? 0) }}</div>
                            </div>
                            <div class="rounded-circle d-flex align-items-center justify-content-center bg-{{ $card['bg'] }} bg-opacity-10" style="width:50px;height:50px;">
                                <i class="{{ $card['icon'] }} fs-24 text-{{ $card['bg'] }}"></i>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- FILTROS AVANÇADOS - IGUAL AO MODELO DE OBRAS --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="p-20">
                <form method="GET" action="{{ route('contratos.index') }}">
                    <div class="row g-3 align-items-end">

                        <div class="col-md-3">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Busca Rápida</label>
                            <input type="text" name="q" class="form-control shadow-none" placeholder="Processo, Empresa..." value="{{ $q }}">
                        </div>

                        <div class="col-md-3">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Situação</label>
                            <select name="status" class="form-select shadow-none">
                                <option value="">Todas</option>
                                <option value="ativo" @selected(request('status') == 'ativo')>Ativo</option>
                                <option value="suspenso" @selected(request('status') == 'suspenso')>Suspenso</option>
                                <option value="encerrado" @selected(request('status') == 'encerrado')>Encerrado</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Tipo</label>
                            <select name="tipo" class="form-select shadow-none">
                                <option value="">Todos</option>
                                <option value="obras" @selected(request('tipo') == 'obras')>Obras</option>
                                <option value="servicos" @selected(request('tipo') == 'servicos')>Serviços</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="label d-block mb-2" style="visibility: hidden;">Ações</label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary w-100 fw-bold py-2 text-white" style="height: 44px; border-radius: 8px;">
                                    Filtrar
                                </button>
                                <a href="{{ route('contratos.index') }}" class="btn btn-light border d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; border-radius: 8px;">
                                    <i class="ri-refresh-line"></i>
                                </a>
                            </div>
                        </div>

                    </div>
                </form>
            </div>
        </div>

        {{-- TABELA DE LISTAGEM - ESTILO TO-DO LIST --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
                <h4 class="mb-0 fs-18 fw-bold">Relação de Contratos</h4>
                <a href="{{ route('contratos.create', ['licitacao_id' => $licitacaoIdContexto]) }}" class="bg-transparent text-primary fs-16 border-0 p-0 text-decoration-none fw-medium">
                    <span class="material-symbols-outlined position-relative top-5">add</span> Add New Contrato
                </a>
            </div>

            <div class="default-table-area mx-minus-1 table-to-do-list">
                <div class="table-responsive">
                    <table class="table align-middle w-100">
                        <thead>
                        <tr>
                            <th scope="col" class="fw-medium ps-20 text-secondary fs-12 text-uppercase">Processo / Empresa</th>
                            <th scope="col" class="fw-medium text-center text-secondary fs-12 text-uppercase">Nº / Tipo</th>
                            <th scope="col" class="fw-medium text-center text-secondary fs-12 text-uppercase">Status</th>
                            <th scope="col" class="fw-medium text-end text-secondary fs-12 text-uppercase">Vigência</th>
                            <th scope="col" class="fw-medium text-end text-secondary fs-12 text-uppercase">Valor</th>
                            <th scope="col" class="fw-medium text-end pe-20 text-secondary fs-12 text-uppercase">Ações</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($contratos as $c)
                            @php
                                $empresa = $c->empresaParticipante->agente ?? $c->empresa ?? null;
                                $dias = $c->data_fim ? Carbon::today()->diffInDays(Carbon::parse($c->data_fim), false) : null;
                                $st = strtolower($c->status);

                                $badge = match($st) {
                                    'ativo' => 'text-success bg-success',
                                    'suspenso' => 'text-warning bg-warning',
                                    'distratado' => 'text-danger bg-danger',
                                    default => 'text-secondary bg-secondary'
                                };
                            @endphp
                            <tr>
                                <td class="ps-20">
                                    <div class="text-primary fw-bold fs-14">№ {{ $c->licitacao->numero_processo ?? '—' }}</div>
                                    <div class="text-secondary fs-12 mt-1" style="max-width: 400px;">
                                        {{ Str::limit($empresa->nome ?? 'Não identificada', 60) }}
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="fw-bold text-dark fs-13">{{ $c->numero ?? '—' }}</div>
                                    <div class="text-muted fs-11 text-uppercase fw-medium">{{ $c->tipo_info }}</div>
                                </td>
                                <td class="text-center">
                                        <span class="{{ $badge }} bg-opacity-10 fs-12 fw-normal d-inline-block default-badge">
                                            {{ ucfirst($st) }}
                                        </span>
                                </td>
                                <td class="text-end">
                                    <div class="fs-13 fw-bold text-dark">{{ $fmtDate($c->data_fim) }}</div>
                                    <div class="fs-11">
                                        @if($dias < 0) <span class="text-danger">Vencido</span>
                                        @else <span class="text-success">{{ $dias }} dias</span> @endif
                                    </div>
                                </td>
                                <td class="text-end">
                                    <div class="s-14 fw-bold text-dark">{{ $fmtMoney($c->valor_final) }}</div>

                                    <div class="fs-11 text-muted f">{{ $fmtMoney($c->valor_total) }}</div>
                                </td>
                                <td class="pe-20 text-end">
                                    <div class="d-flex justify-content-end" style="gap: 12px;">

                                        <a href="{{ route('contratos.show', $c) }}"><i class="material-symbols-outlined fs-18 text-primary">visibility</i></a>
                                        <a href="{{ route('contratos.edit', $c) }}"><i class="material-symbols-outlined fs-18 text-body">edit</i></a>
                                        <form action="{{ route('contratos.destroy', $c) }}" method="POST" class="d-inline" onsubmit="return confirm('Deseja excluir?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="bg-transparent p-0 border-0"><i class="material-symbols-outlined fs-18 text-body">delete</i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-5 text-muted">Nenhum contrato encontrado.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                @if(method_exists($contratos, 'links'))
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 showing-wrap pt-15 p-20">
                        <span class="fs-14 text-body">Showing {{ $contratos->firstItem() }} to {{ $contratos->lastItem() }} of {{ $contratos->total() }} entries</span>
                        {{ $contratos->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
