@extends('layouts.template')

@section('content')
    @php
        $fmtMoney = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
    @endphp

    <div class="main-content-container overflow-hidden">
        {{-- Cabeçalho e Breadcrumb --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0">Gestão de Medições</h3>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary">Obras</span>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary">Medições</span>
                    </li>
                </ol>
            </nav>
        </div>

        {{-- CARDS DE RESUMO (KPIs) - Estilo do Template (Conforme solicitado) --}}
        <div class="row g-3 mb-4">
            @php
                // Mapeamento direto das chaves do seu Controller ($stats) para o visual de 3 linhas
                $cards = [
                    [
                        'label' => 'Total Contratado',
                        'valor' => $stats['total_contrato'],
                        'sub'   => 'Valor Global do Contrato',
                        'bg'    => 'primary',
                        'icon'  => 'ri-folders-line'
                    ],
                    [
                        'label' => 'Total Medido',
                        'valor' => $stats['total_medido'],
                        'sub'   => $medicoes->total() . ' Medições registradas',
                        'bg'    => 'warning',
                        'icon'  => 'ri-edit-box-line'
                    ],
                    [
                        'label' => 'Saldo Restante',
                        'valor' => $stats['saldo_restante'],
                        'sub'   => 'Pendente para medição',
                        'bg'    => 'success',
                        'icon'  => 'ri-checkbox-circle-line'
                    ],
                    [
                        'label' => 'Execução Física',
                        'valor' => $stats['percent_geral'], // Tratado abaixo para não formatar como moeda
                        'sub'   => 'Percentual Medido',
                        'bg'    => 'info',
                        'icon'  => 'ri-pie-chart-2-line'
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
                                    {{ $card['label'] == 'Execução Física' ? number_format($card['valor'], 1, ',', '.') . '%' : $fmtMoney($card['valor']) }}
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

        {{-- FILTROS AVANÇADOS - Estilo do Template --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="p-20">
                <form method="GET" action="{{ route('medicoes.index') }}">
                    @if($contratoId) <input type="hidden" name="contrato_id" value="{{ $contratoId }}"> @endif

                    <div class="row g-3 align-items-end">

                        <div class="col-md-3">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Busca Rápida</label>
                            <input type="text" name="q" class="form-control" placeholder="Nº medição, competência..." value="{{ $q }}">
                        </div>

                        <div class="col-md-4">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Filtrar Obra</label>
                            <select name="f_obra_id" class="form-select">
                                <option value="">Todas as Obras</option>
                                @foreach($obras as $o)
                                    <option value="{{ $o->id }}" @selected(request('f_obra_id') == $o->id)>{{ $o->objeto }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Status</label>
                            <select name="f_status" class="form-select">
                                <option value="">Todos</option>
                                <option value="rascunho" @selected(request('f_status') == 'rascunho')>Rascunho</option>
                                <option value="aprovada" @selected(request('f_status') == 'aprovada')>Aprovada</option>
                                <option value="paga" @selected(request('f_status') == 'paga')>Paga</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="label d-block mb-2" style="visibility: hidden;">Ações</label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary w-100 fw-bold py-2 text-white" style="height: 44px; border-radius: 8px;">
                                    Filtrar
                                </button>
                                <a href="{{ route('medicoes.index', array_filter(['contrato_id' => $contratoId])) }}" class="btn btn-light border d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; border-radius: 8px;">
                                    <i class="ri-refresh-line"></i>
                                </a>
                            </div>
                        </div>

                    </div>
                </form>
            </div>
        </div>

        {{-- TABELA DE LISTAGEM - Estilo To-Do List --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
                <h4 class="mb-0 fs-18 fw-bold">Lista de Medições</h4>
                @if(session('warning'))
                    <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm mb-4 mx-4 mt-3" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="ri-alert-line fs-20 me-2"></i>
                            <div>{{ session('warning') }}</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                {{-- Dentro de medicoes/index.blade.php --}}
                <a href="{{ route('medicoes.create', ['f_obra_id' => request('f_obra_id'), 'contrato_id' => request('contrato_id')]) }}"
                   class="bg-transparent text-primary fs-14 border-0 p-0 text-decoration-none fw-medium d-flex align-items-center gap-1">
                    <span class="material-symbols-outlined fs-20">add</span> Nova Medição


                </a>
            </div>
            <div class="default-table-area mx-minus-1 table-to-do-list">
                <div class="table-responsive">
                    <table class="table align-middle w-100">
                        <thead>
                        <tr>
                            <th scope="col" class="fw-medium ps-20 text-uppercase fs-12 text-secondary">№ / Comp.</th>
                            <th scope="col" class="fw-medium text-uppercase fs-12 text-secondary">Obra Alocada</th>
                            <th scope="col" class="fw-medium text-center text-uppercase fs-12 text-secondary">Período</th>
                            <th scope="col" class="fw-medium text-uppercase fs-12 text-secondary">Financeiro</th>
                            <th scope="col" class="fw-medium text-uppercase fs-12 text-secondary">Status</th>
                            <th scope="col" class="fw-medium text-end pe-20 text-uppercase fs-12 text-secondary">Ações</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($medicoes as $m)
                            @php
                                $vMedido = (float) $m->valor_medicao;
                                $vPago = (float) $m->total_pago; // Atributo gerado pelo withSum no Controller
                                $vAPagar = $vMedido - $vPago;
                                if ($vAPagar < 0) $vAPagar = 0;
                            @endphp
                            <tr>
                                <td class="text-body fw-medium ps-20">
                                    № {{ $m->numero }} <br>
                                    <span class="fs-12 text-muted fw-normal text-mono">{{ $m->competencia }}</span>
                                </td>
                                <td class="text-secondary">{{ Str::limit($m->obra->objeto ?? 'N/A', 60) }}</td>
                                <td class="text-body text-center">
                                    <span class="fs-13">{{ $m->data_inicio?->format('d/m/Y') }}</span><br>
                                    <span class="fs-12 text-muted">{{ $m->data_fim?->format('d/m/Y') }}</span>
                                </td>

                                {{-- COLUNA FINANCEIRO (MEDIDO / PAGO / A PAGAR) --}}
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <div>
                                            <span class="fs-11 text-uppercase text-secondary fw-medium">Medido:</span>
                                            <span class="text-dark fw-bold fs-13">{{ $fmtMoney($vMedido) }}</span>
                                        </div>
                                        <div>
                                            <span class="fs-11 text-uppercase text-success fw-medium">Pago:</span>
                                            <span class="text-success fw-bold fs-13">{{ $fmtMoney($vPago) }}</span>
                                        </div>
                                        <div>
                                            <span class="fs-11 text-uppercase text-danger fw-medium">A Pagar:</span>
                                            <span class="text-danger fw-bold fs-13">{{ $fmtMoney($vAPagar) }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    @php
                                        $st = strtolower($m->status_medicao);
                                        $badge = match($st) {
                                            'paga' => 'text-success bg-success',
                                            'aprovada' => 'text-primary bg-primary',
                                            'rascunho' => 'text-warning bg-warning',
                                            default => 'text-secondary bg-secondary'
                                        };
                                    @endphp
                                    <span class="{{ $badge }} bg-opacity-10 fs-13 fw-normal d-inline-block default-badge">
                        {{ ucfirst($st) }}
                    </span>
                                </td>
                                <td class="pe-20">
                                    <div class="d-flex justify-content-end" style="gap: 12px;">
                                        <a href="{{ route('medicoes.show', $m) }}" title="View"><i class="material-symbols-outlined fs-18 text-primary">visibility</i></a>
                                        <a href="{{ route('medicoes.edit', ['medicao' => $m->id, 'f_obra_id' => request('f_obra_id'), 'contrato_id' => request('contrato_id')]) }}" title="Edit">
                                            <i class="material-symbols-outlined fs-18 text-body">edit</i>
                                        </a>
                                        <form action="{{ route('medicoes.destroy', $m) }}" method="POST" class="d-inline" onsubmit="return confirm('Deseja excluir?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="bg-transparent border-0 p-0"><i class="material-symbols-outlined fs-18 text-body">delete</i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-5">Nenhuma medição encontrada.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 showing-wrap pt-15 p-20">
                    <span class="fs-14 text-body">Showing {{ $medicoes->firstItem() }} to {{ $medicoes->lastItem() }} of {{ $medicoes->total() }} entries</span>
                    {{ $medicoes->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection
