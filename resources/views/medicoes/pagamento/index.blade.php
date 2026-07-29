@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Str;
        use Carbon\Carbon;

        $fmtMoney   = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
        $fmtDate    = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';

        $q = request('descricao');

        $tipoPagamentoOptions = [
            1  => 'Pagamento de Fornecedor',
            2  => 'Pagamento de Fornecedor e Tributos',
            3  => 'Pagamento de Tributos - INSS',
            4  => 'Pagamento de Tributos - ISS',
            5  => 'Pagamento de Tributos - IRRF',
            6  => 'Pagamento de Tributos - PIS',
            7  => 'Pagamento de Tributos - COFINS',
            8  => 'Pagamento de Tributos - CSLL',
            9  => 'Pagamento de Tributos - Outros',
            10 => 'Outro',
        ];
    @endphp

    <div class="main-content-container overflow-hidden">
        {{-- HEADER E BREADCRUMB --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0 fw-bold">Pagamentos da Medição № {{ $medicao->numero }}</h3>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('medicoes.show', $medicao) }}" class="text-decoration-none text-body fs-14">Medição</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary fs-14 text-uppercase fw-bold">Pagamentos</span>
                    </li>
                </ol>
            </nav>
        </div>

        {{-- CARDS DE RESUMO (KPIs) --}}
        <div class="row g-3 mb-4">
            @php
                $cards = [
                    ['label'=>'Total Medido',    'val' => $medicao->valor_medicao,    'bg'=>'info',    'icon'=>'ri-ruler-2-line', 'sub' => 'Valor da Medição'],
                    ['label'=>'Total Pago', 'val' => $stats['total_valor'],      'bg'=>'success', 'icon'=>'ri-checkbox-circle-line', 'sub' => $stats['total_qtd'].' pagamentos'],
                    ['label'=>'Aguardando',      'val' => $stats['aguard_valor'],     'bg'=>'warning', 'icon'=>'ri-time-line', 'sub' => $stats['aguard_qtd'].' registros'],
                    ['label'=>'Saldo Restante',  'val' => ($medicao->valor_medicao - $stats['total_valor']), 'bg'=>'danger',  'icon'=>'ri-money-dollar-circle-line', 'sub' => 'A liquidar'],
                ];
            @endphp
            @foreach($cards as $card)
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                        <div class="card-body p-20 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-secondary fs-14 fw-medium text-uppercase">{{ $card['label'] }}</div>
                                <h2 class="fs-24 fw-bold my-1 text-dark">{{ $fmtMoney($card['val']) }}</h2>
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
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="p-20">
                <form method="GET" action="{{ route('medicoes.pagamentos.index', $medicao) }}">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Busca Rápida</label>
                            <input type="text" name="descricao" class="form-control shadow-none" placeholder="ID, Observação..." value="{{ $q }}">
                        </div>

                        <div class="col-md-2">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Status</label>
                            <select name="status_pagamento" class="form-select shadow-none">
                                <option value="">Todos</option>
                                <option value="pago" @selected(request('status_pagamento') == 'pago')>Pago</option>
                                <option value="parcial" @selected(request('status_pagamento') == 'parcial')>Parcial</option>
                                <option value="aguardando" @selected(request('status_pagamento') == 'aguardando')>Aguardando</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Tipo de Pagamento</label>
                            <select name="tipo_pagamento" class="form-select shadow-none">
                                <option value="">Todos os Tipos</option>
                                @foreach($tipoPagamentoOptions as $id => $label)
                                    <option value="{{ $id }}" @selected(request('tipo_pagamento') == $id)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary w-100 fw-bold py-2 text-white" style="height: 44px; border-radius: 8px;">
                                    Filtrar
                                </button>
                                <a href="{{ route('medicoes.pagamentos.index', $medicao) }}" class="btn btn-light border d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; border-radius: 8px;" title="Limpar Filtros">
                                    <i class="ri-refresh-line"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- TABELA DE LISTAGEM --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
                <h4 class="mb-0 fs-18 fw-bold">Extrato de Pagamentos</h4>
                <a href="{{ route('medicoes.pagamentos.create', $medicao) }}" class="bg-transparent text-primary fs-16 border-0 p-0 text-decoration-none fw-medium d-flex align-items-center gap-1">
                    <span class="material-symbols-outlined fs-20">add</span> Registrar Pagamento
                </a>
            </div>

            <div class="default-table-area mx-minus-1">
                <div class="table-responsive">
                    <table class="table align-middle w-100">
                        <thead>
                        <tr>
                            <th scope="col" class="fw-medium ps-20 text-secondary fs-12 text-uppercase">Data</th>
                            <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Tipo / Observação</th>
                            <th scope="col" class="fw-medium text-center text-secondary fs-12 text-uppercase">Status</th>
                            <th scope="col" class="fw-medium text-end text-secondary fs-12 text-uppercase">Valor Pago</th>
                            <th scope="col" class="fw-medium text-end pe-20 text-secondary fs-12 text-uppercase">Ações</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($pagamentos as $pag)
                            @php
                                $st = strtolower($pag->status_pagamento);
                                $badge = match($st) {
                                    'pago' => 'text-success bg-success',
                                    'parcial' => 'text-warning bg-warning',
                                    'aguardando' => 'text-secondary bg-secondary',
                                    default => 'text-info bg-info'
                                };
                            @endphp
                            <tr>
                                <td class="ps-20">
                                    <div class="text-secondary fs-12 mt-1">{{ $fmtDate($pag->data_pagamento) }}</div>
                                </td>
                                <td>
                                    <div class="mb-1">
                                        <span class="badge bg-light text-dark border fw-normal fs-10 text-uppercase">
                                            {{ $tipoPagamentoOptions[$pag->tipo_pagamento] ?? 'Não Definido' }}
                                        </span>
                                    </div>
                                    <div class="fw-bold text-dark fs-13">{{ Str::limit($pag->observacao, 60) ?: 'Sem observações' }}</div>
                                    @if($pag->arquivos_count > 0)
                                        <div class="d-flex gap-2 mt-1">
                                            @foreach($pag->arquivos as $arq)
                                                <a href="{{ Storage::url($arq->arquivo) }}" target="_blank" class="text-decoration-none d-flex align-items-center fs-11 text-primary">
                                                    <i class="ri-attachment-line me-1"></i> Comprovante
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="{{ $badge }} bg-opacity-10 fs-12 fw-normal d-inline-block default-badge">
                                        {{ ucfirst($st) }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="fs-14 fw-bold text-dark">{{ $fmtMoney($pag->valor_pago) }}</div>
                                    <div class="fs-11 text-muted">Liquidado</div>
                                </td>
                                <td class="pe-20 text-end">
                                    <div class="d-flex justify-content-end" style="gap: 12px;">
                                        <a href="{{ route('medicoes.pagamentos.edit', [$medicao, $pag]) }}" title="Editar"><i class="material-symbols-outlined fs-18 text-body">edit</i></a>
                                        <form action="{{ route('medicoes.pagamentos.destroy', [$medicao, $pag]) }}" method="POST" class="d-inline" onsubmit="return confirm('Deseja excluir este pagamento?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="bg-transparent p-0 border-0" title="Excluir"><i class="material-symbols-outlined fs-18 text-body">delete</i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-5 text-muted">Nenhum pagamento registrado para esta medição.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                @if(method_exists($pagamentos, 'links'))
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 showing-wrap pt-15 p-20">
                        <span class="fs-14 text-body">Mostrando {{ $pagamentos->firstItem() }} a {{ $pagamentos->lastItem() }} de {{ $pagamentos->total() }} registros</span>
                        {{ $pagamentos->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
