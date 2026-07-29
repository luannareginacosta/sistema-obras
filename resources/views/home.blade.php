@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Str;

        $isCitizen = $dashboard['isCitizen'] ?? false;

        $fmtInt   = fn($v) => number_format((int)($v ?? 0), 0, ',', '.');
        $fmtMoney = fn($v) => 'R$ ' . number_format((float)($v ?? 0), 2, ',', '.');

        $kpi     = $dashboard['kpi']    ?? [];
        $series  = $dashboard['series'] ?? [];

        $atrasadasTotal = $kpi['atrasadasTotal'] ?? 0;
        $conveniosTotal = $kpi['conveniosTotal'] ?? 0;

        $counts  = $kpi['counts'] ?? [];
        $valores = $kpi['totais'] ?? [];

        $labMes = $series['meses12']['labels']  ?? [];
        $crMes  = $series['meses12']['criadas'] ?? [];

        $userName  = Str::before(auth()->user()->name ?? 'Usuária', ' ');
        $heroTitle = 'Sistema de Gestão de Obras';
    @endphp

    <div class="main-content-container overflow-hidden">
        <div class="row">
            <div class="col-xxl-6 col-xxxxxl-12">
                <div class="card rounded-10 border-0 mb-4"
                     style="background: linear-gradient(100deg, #0F3D25 0%, #155D34 20%, #1B813F 100%);
                  padding:35px 45px; box-shadow:0 8px 28px rgba(11,61,11,0.45);">
                    <div class="row align-items-center">
                        <div class="col-sm-7">
                            <h2 class="fs-26 fw-normal text-white mb-2">{{ $heroTitle }}</h2>
                            <h2 class="fs-26 fw-normal text-white mb-2">
                                Olá, <span class="fw-900">{{ $userName }}</span>
                            </h2>
                            <p class="fs-16" style="color:#A5D6A7; margin-bottom:22px;">
                                Obras Atrasadas: <strong>{{ $fmtInt($atrasadasTotal) }}</strong> &nbsp;•&nbsp;
                                Convênios Ativos: <strong>{{ $fmtInt($conveniosTotal) }}</strong>
                            </p>

                            <div class="d-flex flex-wrap gap-3">
                                <div class="d-flex rounded-1" style="padding:9px 12px; background:rgba(255,255,255,.1);">
                                    <div class="flex-shrink-0">
                                        <i class="ri-calendar-line fs-18 text-center rounded-circle d-inline-block"
                                           style="background:#A5D6A7; color:#0B3D0B; width:36px; height:36px; line-height:36px;"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-10">
                                        <span class="fs-15" style="color:#C8E6C9;">Média/mês</span>
                                        <h2 class="fs-16 mb-0 lh-1 text-white">{{ $fmtInt($kpi['medias']['mes'] ?? 0) }}</h2>
                                    </div>
                                </div>

                                <div class="d-flex rounded-1" style="padding:9px 12px; background:rgba(255,255,255,.1);">
                                    <div class="flex-shrink-0">
                                        <i class="ri-time-line fs-18 text-center rounded-circle d-inline-block"
                                           style="background:#A5D6A7; color:#0B3D0B; width:36px; height:36px; line-height:36px;"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-10">
                                        <span class="fs-15" style="color:#C8E6C9;">Média/dia</span>
                                        <h2 class="fs-16 mb-0 lh-1 text-white">{{ $fmtInt($kpi['medias']['dia'] ?? 0) }}</h2>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-sm-5 d-flex justify-content-center align-items-center mt-4 mt-sm-0">
                            <a href="{{ route('obras.create') }}"
                               class="btn btn-success fw-semibold d-flex align-items-center justify-content-center shadow-lg"
                               style="font-size:18px;border-radius:14px;padding:16px 36px;
                      background:linear-gradient(102deg,#14532D 0%,#166534 45%,#22C55E 100%);
                      color:#fff;box-shadow:0 6px 18px rgba(34,197,94,0.35);transition:all .3s ease;">
                                <i class="ri-add-circle-line me-2 fs-22"></i>
                                Cadastrar Obra
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xxl-6 col-xxxxxl-12">
                <div class="card bg-white p-40 rounded-10 border-0 mb-4 position-relative z-1 quick-view-bg" style="padding-top:29px;">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-20">
                        <h3 class="text-white fs-26">Visão Rápida — Engenharia</h3>
                    </div>

                    <div class="card bg-white rounded-10 border-0" style="box-shadow:0 4px 54px 0 rgba(215,231,223,.4);">
                        <div class="row g-0">
                            <div class="col-sm-6 border-bottom border-border-color-90">
                                <div class="card bg-white p-40 rounded-10 border border-white mb-0 position-relative z-1 h-100">
                                    <div class="d-flex">
                                        <div class="flex-grow-1">
                                            <h3 class="mb-10 lh-1 fs-14 text-body fw-medium">Convênios ({{ $counts['convenios'] }})</h3>
                                            <h2 class="fs-18 fw-bold mb-10 text-success">{{ $fmtMoney($valores['convenios']) }}</h2>
                                            <p class="mb-0 fs-14">Recursos externos</p>
                                        </div>
                                        <div class="flex-shrink-0 ms-3 position-relative" style="width:64px;">
                                            <i class="ri-handshake-line d-flex justify-content-center align-items-center bg-success bg-opacity-10 fs-36 text-success rounded-1" style="width:70px;height:70px;"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-sm-6 border-bottom border-start border-border-color-90">
                                <div class="card bg-white p-40 rounded-10 border border-white mb-0 position-relative z-1 h-100">
                                    <div class="d-flex">
                                        <div class="flex-grow-1">
                                            <h3 class="mb-10 lh-1 fs-14 text-body fw-medium">Projetos ({{ $counts['projetos'] }})</h3>
                                            <h2 class="fs-18 fw-bold mb-10 text-info">{{ $fmtMoney($valores['projetos']) }}</h2>
                                            <p class="mb-0 fs-14">Valor Estimado</p>
                                        </div>
                                        <div class="flex-shrink-0 ms-3 position-relative" style="width:64px;">
                                            <i class="ri-pencil-ruler-2-line d-flex justify-content-center align-items-center bg-info-50 bg-opacity-10 fs-36 text-info-50 rounded-1" style="width:70px;height:70px;"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <div class="card bg-white p-40 rounded-10 border border-white mb-0 position-relative z-1 h-100">
                                    <div class="d-flex">
                                        <div class="flex-grow-1">
                                            <h3 class="mb-10 lh-1 fs-14 text-body fw-medium">Execução ({{ $counts['execucao'] }})</h3>
                                            <h2 class="fs-18 fw-bold mb-10 text-primary">{{ $fmtMoney($valores['execucao']) }}</h2>
                                            <p class="mb-0 fs-14">Valor Contratado</p>
                                        </div>
                                        <div class="flex-shrink-0 ms-3 position-relative" style="width:64px;">
                                            <i class="ri-building-line d-flex justify-content-center align-items-center bg-primary-50 bg-opacity-10 fs-36 text-primary-50 rounded-1" style="width:70px;height:70px;"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-sm-6 border-start border-border-color-90">
                                <div class="card bg-white p-40 rounded-10 border border-white mb-0 position-relative z-1 h-100">
                                    <div class="d-flex">
                                        <div class="flex-grow-1">
                                            <h3 class="mb-10 lh-1 fs-14 text-body fw-medium">Licitações ({{ $counts['licitacoes'] }})</h3>
                                            <h2 class="fs-18 fw-bold mb-10 text-warning">{{ $fmtMoney($valores['licitacoes']) }}</h2>
                                            <p class="mb-0 fs-14">Valor Estimado</p>
                                        </div>
                                        <div class="flex-shrink-0 ms-3 position-relative" style="width:64px;">
                                            <i class="ri-gavel-line d-flex justify-content-center align-items-center bg-warning-90 bg-opacity-10 fs-36 text-warning-90 rounded-1" style="width:70px;height:70px;"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xxl-6">
                <div class="card bg-white p-20 rounded-10 border border-white mb-4">
                    <h5 class="mb-3">Crescimento de Obras (Início)</h5>
                    <div id="chart_obras_mes"></div>
                </div>
            </div>
            <div class="col-xxl-6">
                <div class="card bg-white p-20 rounded-10 border border-white mb-4">
                    <h6 class="mb-2">Acompanhamento Cronológico</h6>
                    <div id="mini_spark_obras"></div>
                </div>
            </div>
        </div>
    </div>
@endsection
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
@push('scripts')
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            try {
                const labels = {!! json_encode($dashboard['series']['meses12']['labels'] ?? []) !!};
                const valores = {!! json_encode($dashboard['series']['meses12']['criadas'] ?? []) !!}.map(Number);

                if (labels.length === 0) {
                    const msg = "<div class='text-center p-5 text-muted'>Sem dados para exibir</div>";
                    document.querySelector("#chart_obras_mes").innerHTML = msg;
                    document.querySelector("#mini_spark_obras").innerHTML = msg;
                    return;
                }

                // 1. Gráfico de Crescimento (Barras) com Números
                const optionsBar = {
                    chart: { type: 'bar', height: 300, toolbar: { show: false } },
                    series: [{ name: 'Obras Iniciadas', data: valores }],
                    xaxis: { categories: labels },
                    colors: ['#1B813F'],
                    plotOptions: {
                        bar: {
                            borderRadius: 4,
                            dataLabels: { position: 'top' } // Números no topo da barra
                        }
                    },
                    dataLabels: {
                        enabled: true, // ATIVA OS NÚMEROS
                        offsetY: -20,
                        style: { fontSize: '12px', colors: ["#304758"] }
                    }
                };
                new ApexCharts(document.querySelector("#chart_obras_mes"), optionsBar).render();

                // 2. Gráfico de Acompanhamento (Área) com Números
                const optionsArea = {
                    chart: { type: 'area', height: 150, sparkline: { enabled: false } }, // Desativei sparkline para aparecer os eixos e labels
                    series: [{ name: 'Total', data: valores }],
                    stroke: { curve: 'smooth', width: 2 },
                    dataLabels: {
                        enabled: true, // ATIVA OS NÚMEROS
                        style: { fontSize: '10px' }
                    },
                    fill: {
                        type: 'gradient',
                        gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.1 }
                    },
                    colors: ['#3ec28f'],
                    xaxis: { categories: labels, labels: { show: false }, axisBorder: { show: false } },
                    yaxis: { show: false }
                };
                new ApexCharts(document.querySelector("#mini_spark_obras"), optionsArea).render();

            } catch (e) {
                console.error("Erro ao carregar gráficos:", e);
            }
        });
    </script>

@endpush
