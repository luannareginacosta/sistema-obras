@extends('layouts.template')

@section('content')
    <style>
        .main-content-container { background: #f4f7fa; min-height: 100vh; font-family: 'Inter', sans-serif; }
        .white-card {
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 16px;
            background: #ffffff;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            position: relative;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .card-indicator { position: absolute; left: 0; top: 0; height: 100%; width: 5px; }
        .white-card:hover { transform: translateY(-4px); box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); border-color: #cbd5e0; }
        .value-text { font-size: 1.45rem; font-weight: 800; color: #1a202c; display: block; line-height: 1.2; letter-spacing: -0.02em; }
        .card-header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .qty-tag { background: #f8fafc; color: #64748b; font-size: 0.75rem; font-weight: 700; padding: 2px 8px; border-radius: 6px; border: 1px solid #f1f5f9; }
        .bg-obras { background: #10b981; }
        .bg-licitacoes { background: #f59e0b; }
        .bg-convenios { background: #6366f1; }
        .bg-projetos { background: #0ea5e9; }
        .chart-title { font-size: 1rem; font-weight: 700; color: #334155; margin-bottom: 1.5rem; display: flex; align-items: center; }
        .chart-title::before { content: ''; width: 4px; height: 16px; background: #cbd5e0; margin-right: 10px; border-radius: 2px; }
    </style>

    <div class="main-content-container p-4">
        {{-- CARDS DASHBOARD --}}
        <div class="row">
            @foreach([
                ['Obras', 'bg-obras', 'obras'],
                ['Licitações', 'bg-licitacoes', 'licitacoes'],
                ['Convênios', 'bg-convenios', 'convenios'],
                ['Em Projeto', 'bg-projetos', 'projetos']
            ] as $c)
                @php
                    $valorCard = (float)($cards[$c[2].'_valor'] ?? 0);
                    $qtdCard   = $cards[$c[2].'_qtd'] ?? 0;
                @endphp
                <div class="col-xxl-3 col-lg-6 mb-4">
                    <div class="card white-card p-4 h-100">
                        <div class="card-indicator {{ $c[1] }}"></div>
                        <div class="card-header-flex" style="padding-left: 8px;">
                            <span class="fs-11 fw-bold text-uppercase text-muted tracking-wider">{{ $c[0] }}</span>
                            <div class="qty-tag">{{ $qtdCard }}</div>
                        </div>
                        <div class="mt-2" style="padding-left: 8px;">
                            <span class="value-text">
                                R$ {{ number_format($valorCard, 2, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- RESTANTE DOS GRÁFICOS (APEXCHARTS) --}}
        <div class="row">
            <div class="col-12">
                <div class="card white-card p-4 mb-4">
                    <h3 class="chart-title">Evolução Financeira (Medições Mensais)</h3>
                    <div id="chart_medicoes"></div>
                </div>
            </div>
        </div>

        <div class="row mt-2">
            <div class="col-lg-8">
                <div class="card white-card p-4 mb-4">
                    <h3 class="chart-title">Fluxo de Obras e Projetos</h3>
                    <div id="chart_main"></div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card white-card p-4 mb-4">
                    <h3 class="chart-title">Obras por Fonte de Recurso</h3>
                    <div id="chart_investimento_fonte"></div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-12">
                <div class="card white-card p-4 mb-4">
                    <h3 class="chart-title">Distribuição por Secretaria (Siglas)</h3>
                    <div id="chart_sec"></div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const mesesAbrev = ['Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];

            // 1. MEDIÇÕES
            const dadosMed = @json($grafico_medicoes);
            new ApexCharts(document.querySelector("#chart_medicoes"), {
                series: [{ name: 'Valor Medido', data: dadosMed.map(i => parseFloat(i.total_valor)) }],
                chart: { height: 300, type: 'area', toolbar: { show: false } },
                colors: ['#10b981'],
                stroke: { curve: 'smooth', width: 3 },
                xaxis: {
                    categories: dadosMed.map(i => {
                        if(!i.mes_ref) return 'S/D';
                        const p = i.mes_ref.split('-');
                        return mesesAbrev[parseInt(p[1])-1] + '/' + p[0].substring(2);
                    })
                },
                yaxis: { labels: { formatter: (v) => "R$ " + v.toLocaleString('pt-BR') } }
            }).render();

            // 2. OBRAS X PROJETOS
            const dadosComp = @json($grafico_comparativo);
            new ApexCharts(document.querySelector("#chart_main"), {
                series: [
                    { name: 'Obras', data: dadosComp.map(i => parseInt(i.total_obras)) },
                    { name: 'Projetos', data: dadosComp.map(i => parseInt(i.total_projetos)) }
                ],
                chart: { height: 350, type: 'bar', toolbar: { show: false } },
                colors: ['#10b981', '#6366f1'],
                plotOptions: { bar: { horizontal: false, columnWidth: '55%', borderRadius: 4 } },
                xaxis: {
                    categories: dadosComp.map(i => {
                        if(!i.mes_ref) return 'S/D';
                        const p = i.mes_ref.split('-');
                        return mesesAbrev[parseInt(p[1])-1] + '/' + p[0].substring(2);
                    })
                },
                legend: { position: 'top', horizontalAlign: 'right' }
            }).render();

            // 3. INVESTIMENTO POR FONTE
            const f = @json($fontes_dados);
            new ApexCharts(document.querySelector("#chart_investimento_fonte"), {
                series: [parseInt(f.qtd_convenio), parseInt(f.qtd_proprio)],
                chart: { type: 'pie', height: 350, toolbar: { show: false } },
                labels: ['Convênio', 'R. Próprio'],
                colors: ['#6366f1', '#94a3b8'],
                tooltip: {
                    y: {
                        formatter: function (val, { seriesIndex }) {
                            const vFinanceiro = seriesIndex === 0 ? f.valor_convenio : f.valor_proprio;
                            const valorStr = Number(vFinanceiro).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
                            return "Qtd: " + val + " | Valor: " + valorStr;
                        }
                    }
                },
                legend: { position: 'bottom' }
            }).render();

            // 4. SECRETARIAS
            const dadosSec = @json($obras_secretaria);
            new ApexCharts(document.querySelector("#chart_sec"), {
                series: [{ name: 'Obras', data: dadosSec.map(i => i.total) }],
                chart: { type: 'bar', height: 300, toolbar: { show: false } },
                xaxis: { categories: dadosSec.map(i => (i.secretaria_sigla || i.secretaria_nome).toUpperCase()) },
                plotOptions: { bar: { horizontal: true, distributed: true } }
            }).render();
        });
    </script>
@endsection
