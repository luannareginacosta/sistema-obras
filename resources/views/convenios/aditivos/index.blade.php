@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Str;
        use Carbon\Carbon;

        $fmtMoney   = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
        $fmtDate    = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';

        $statusClasses = [
            'VIGENTE'  => 'text-dark bg-light border',
            'RASCUNHO' => 'text-secondary bg-light border',
            'REVOGADO' => 'text-danger bg-light border',
        ];

        $tipoMap = [
            'PRORROGACAO'   => 'Prorrogação de Prazo',
            'VALOR'         => 'Acréscimo de Valor',
            'REMANEJAMENTO' => 'Remanejamento Financeiro',
            'OUTRO'         => 'Outro'
        ];
    @endphp

    <div class="main-content-container overflow-hidden">
        {{-- Header + Breadcrumb --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0">Aditivos do Convênio</h3>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('convenios.index') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Convênios</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary">Aditivos</span>
                    </li>
                </ol>
            </nav>
        </div>

        {{-- KPIs --}}
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                    <div class="card-body p-20 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary fs-14 fw-medium text-uppercase">Δ REPASSE</div>
                            <h2 class="fs-24 fw-bold my-1 text-dark">{{ $fmtMoney($aditivos->sum('acrescimo_repasse')) }}</h2>
                        </div>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary bg-opacity-10" style="width:50px;height:50px;">
                            <i class="ri-money-dollar-circle-line fs-24 text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                    <div class="card-body p-20 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary fs-14 fw-medium text-uppercase">VIGÊNCIA ATUAL</div>
                            <h2 class="fs-24 fw-bold my-1 text-dark">{{ $fmtDate($convenio->vigencia_fim_efetiva) }}</h2>
                        </div>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-success bg-opacity-10" style="width:50px;height:50px;">
                            <i class="ri-calendar-check-line fs-24 text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                    <div class="card-body p-20 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary fs-14 fw-medium text-uppercase">TOTAL TERMOS</div>
                            <h2 class="fs-24 fw-bold my-1 text-dark">{{ $aditivos->total() }}</h2>
                        </div>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-info bg-opacity-10" style="width:50px;height:50px;">
                            <i class="ri-file-list-3-line fs-24 text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- TABELA E BOTÃO ADICIONAR --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">

            {{-- BOTÃO IGUAL À IMAGEM --}}
            <div class="p-20 border-bottom">
                <a href="{{ route('convenios.aditivos.create', $convenio) }}" class="text-primary fs-15 fw-bold text-decoration-none d-flex align-items-center">
                    <span class="fs-18 me-1">+</span> Adicionar Novo Aditivo
                </a>
            </div>

            <div class="default-table-area mx-minus-1">
                <div class="table-responsive">
                    <table class="table align-middle w-100">
                        <thead class="bg-light bg-opacity-50">
                        <tr>
                            <th scope="col" class="fw-medium ps-20 text-secondary">Número / Tipo</th>
                            <th scope="col" class="fw-medium text-secondary">Assinatura / Vigência</th>
                            <th scope="col" class="fw-medium text-center text-secondary">Situação</th>
                            <th scope="col" class="fw-medium text-end text-secondary">Acréscimo Financeiro</th>
                            <th scope="col" class="fw-medium text-end pe-20 text-secondary">Ação</th>
                        </tr>
                        </thead>
                        <tbody id="tbodyAditivos">
                        @forelse($aditivos as $a)
                            <tr class="row-aditivo">
                                <td class="ps-20">
                                    <div class="text-dark fw-bold fs-13">№ {{ $a->numero ?: '—' }}</div>
                                    <div class="text-dark fw-bold fs-15 mt-1">{{ $tipoMap[$a->tipo] ?? $a->tipo }}</div>
                                </td>
                                <td>
                                    <div class="text-secondary fs-13">Assinatura: {{ $fmtDate($a->data_assinatura) }}</div>
                                    <div class="text-success fw-bold fs-12 mt-1">
                                        <i class="ri-calendar-event-line"></i> {{ $fmtDate($a->novo_vigencia_fim) }}
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="{{ $statusClasses[$a->status] ?? 'bg-light' }} fs-13 fw-medium d-inline-block px-3 py-1" style="border-radius: 20px;">
                                        {{ ucfirst(strtolower($a->status)) }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="fs-15 fw-bold text-dark">{{ $fmtMoney($a->acrescimo_global) }}</div>
                                    <div class="fs-11 text-muted">Repasse: {{ $fmtMoney($a->acrescimo_repasse) }}</div>
                                </td>
                                <td class="pe-20 text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="{{ route('convenios.aditivos.edit', [$convenio, $a]) }}" class="text-primary" data-bs-toggle="tooltip" title="Editar">
                                            <i class="ri-edit-line fs-18"></i>
                                        </a>
                                        <form action="{{ route('convenios.aditivos.destroy', [$convenio, $a]) }}" method="POST" class="d-inline" onsubmit="return confirm('Excluir?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="bg-transparent border-0 text-secondary p-0">
                                                <i class="ri-delete-bin-line fs-18 hover-text-danger"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-5 text-muted">Nenhum aditivo encontrado.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-20 border-top d-flex justify-content-between align-items-center">
                    <span class="fs-14 text-secondary fw-bold">Total: {{ $aditivos->total() }} registros</span>
                    {{ $aditivos->links('pagination::bootstrap-4') }}
                </div>
            </div>
        </div>
    </div>
@endsection
