<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Impressão - SG-Obras</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        /* --- ESTILOS GERAIS (TELA) --- */
        body {
            background-color: #f8f9fa !important;
            color: #333;
            font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
            -webkit-print-color-adjust: exact;
        }

        .document-wrapper {
            background: #fff;
            max-width: 1000px;
            margin: 30px auto;
            padding: 40px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            border-radius: 8px;
        }

        /* Mantém apenas a folha externa quando uma view antiga possui wrappers internos. */
        .document-wrapper > .container,
        .document-wrapper > .container-fluid {
            width: 100%;
            max-width: 100%;
            margin: 0;
            padding: 0 !important;
        }

        .document-wrapper .document-wrapper {
            width: 100%;
            max-width: 100%;
            margin: 0;
            padding: 0;
            box-shadow: none;
            border-radius: 0;
        }

        /* --- ESTILOS ESPECÍFICOS DA TABELA CLEAN --- */
        .table-clean { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .table-clean th {
            background: #f1f1f1 !important;
            padding: 10px;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            border-bottom: 2px solid #333;
        }
        .table-clean td {
            padding: 10px;
            border-bottom: 1px solid #eee;
            font-size: 12px;
            vertical-align: top;
        }

        /* --- CONFIGURAÇÕES DE IMPRESSÃO --- */
        @media print {
            /* 1. Esconde absolutamente tudo que não for o conteúdo principal */
            nav, .sidebar, .header, .footer, .no-print, .btn, .breadcrumb {
                display: none !important;
            }

            /* 2. Reseta o corpo da página para ocupar 100% da folha */
            body {
                background-color: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .container-fluid {
                padding: 0 !important;
                margin: 0 !important;
            }

            /* 3. Remove sombras e centralização forçada do wrapper */
            .document-wrapper {
                box-shadow: none !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                padding: 0 !important;
            }

            /* 4. Configuração de margem da folha A4 */
            @page {
                size: portrait;
                margin: 1.5cm;
            }

            /* Evita quebras de linha estranhas no meio de uma obra */
            tr { page-break-inside: avoid; }
            thead { display: table-header-group; }
        }
    </style>
</head>
@php
    $reportName = request()->route()?->getName();
    $pdfMode = request('acao') === 'pdf' && !str_contains((string) $reportName, 'individual');
    $reportMeta = [
        'relatorios.geral' => ['Relatório Geral de Obras', 'Visão técnica e financeira consolidada das obras e projetos.'],
        'relatorios.convenios' => ['Relatório Geral de Convênios', 'Instrumentos de repasse, contrapartidas, execução e saldos.'],
        'relatorios.licitacoes' => ['Relatório Geral de Licitações', 'Processos licitatórios, valores homologados e economia apurada.'],
        'relatorios.contratos' => ['Relatório Geral de Contratos', 'Vigências, aditivos, execução financeira e saldos contratuais.'],
        'relatorios.medicoes' => ['Relatório de Medições e Pagamentos', 'Medições atestadas, pagamentos realizados e valores pendentes.'],
        'relatorios.demandas' => ['Relatório Geral de Demandas', 'Responsáveis, prazos, checklists e andamento das atividades.'],
        'relatorios.agentes' => ['Relatório de Agentes e Empresas', 'Pessoas e empresas vinculadas à gestão das obras.'],
        'relatorios.obra.individual' => ['Dossiê Individual da Obra', 'Dados técnicos, contratuais e financeiros consolidados da obra.'],
        'relatorios.convenio.individual' => ['Dossiê Individual do Convênio', 'Informações completas do instrumento e de sua execução.'],
        'relatorios.contrato.individual' => ['Dossiê Individual do Contrato', 'Informações contratuais, vigência, medições e execução financeira.'],
        'relatorios.medicao.individual' => ['Ficha Individual de Medição', 'Dados da medição, itens, pagamentos e saldo financeiro.'],
    ][$reportName] ?? ['Relatório SG-Obras', 'Documento gerencial emitido pelo Sistema de Gestão de Obras.'];
    $reportRows = isset($dadosFormatados) && is_countable($dadosFormatados) ? count($dadosFormatados) : null;
    $selectedColumns = request()->input('colunas', []);
    $activeFilters = collect(request()->except(['acao', 'colunas']))
        ->filter(fn ($value) => $value !== null && $value !== '')
        ->count();
    $reportCode = 'SGO-'.strtoupper(substr(hash('crc32b', $reportName.'|'.now()->format('YmdHi')), 0, 7));
@endphp
<body class="{{ $pdfMode ? 'report-pdf-mode' : '' }}">


<div class="{{ $pdfMode ? 'report-pdf-sheet' : 'container-fluid' }}">
    @if($pdfMode)
        <table class="report-pdf-header">
            <tr>
            <td class="report-pdf-brand">
                <img src="{{ asset('assets/images/logo-sgo.png') }}" alt="SG-Obras">
            </td>
            <td class="report-pdf-heading">
                <h1>{{ $reportMeta[0] }}</h1>
                <p>{{ $reportMeta[1] }}</p>
                <span>Base operacional: {{ session('cliente_nome', $municipio->nome ?? 'Município') }}</span>
            </td>
            <td class="report-pdf-meta-cell"><table class="report-pdf-identification">
                <tr><th>Código</th><td>{{ $reportCode }}</td></tr>
                <tr><th>Emissão</th><td>{{ now()->format('d/m/Y H:i') }}</td></tr>
                <tr><th>Registros</th><td>{{ $reportRows ?? '—' }}</td></tr>
            </table></td>
            </tr>
        </table>

        <section class="report-pdf-parameters">
            <h2>Parâmetros de emissão</h2>
            <table class="report-pdf-parameter-grid"><tr>
                <td><span>Critério</span><strong>{{ request('q') ?: 'Base completa' }}</strong></td>
                <td><span>Filtros aplicados</span><strong>{{ $activeFilters ?: 'Nenhum' }}</strong></td>
                <td><span>Colunas</span><strong>{{ count($selectedColumns) ?: 'Padrão do relatório' }}</strong></td>
                <td><span>Município</span><strong>{{ session('cliente_nome', $municipio->nome ?? 'Todos') }}</strong></td>
            </tr></table>
        </section>

        <section class="report-pdf-summary">
            <div class="report-pdf-summary-title">
                <h2>Resumo executivo</h2>
                <span>Indicadores consolidados da consulta</span>
            </div>
            <table class="report-pdf-summary-grid"><tr>
                <td><span>Registros encontrados</span><strong>{{ $reportRows ?? '—' }}</strong></td>
                <td><span>Filtros utilizados</span><strong>{{ $activeFilters }}</strong></td>
                <td><span>Data de referência</span><strong>{{ now()->format('d/m/Y') }}</strong></td>
            </tr></table>
        </section>

        <div class="report-pdf-data-title">Dados do relatório</div>
    @endif

    <div class="document-wrapper" id="report-content">
        @yield('content')
    </div>

    @if($pdfMode)
        <table class="report-pdf-footer"><tr>
            <td class="report-pdf-footer-brand">
                <img src="{{ asset('assets/images/logo-sgo.png') }}" alt="SG-Obras">
            </td>
            <td>
                <strong>{{ session('cliente_nome', $municipio->nome ?? 'Administração Municipal') }}</strong>
                <span>Documento emitido eletronicamente para acompanhamento gerencial.</span>
            </td>
            <td class="report-pdf-footer-note">Relatório gerado automaticamente pelo SG-Obras em {{ now()->format('d/m/Y H:i') }}.</td>
        </tr></table>
    @endif
</div>

@if($pdfMode)
    <style>
        :root { --report-blue: #1f56ad; --report-ink: #111827; --report-line: #cbd7e8; }
        body.report-pdf-mode {
            margin: 0;
            padding: 0;
            color: var(--report-ink);
            background: #fff !important;
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 7px;
        }
        .report-pdf-mode .no-print { display: none !important; }
        .report-pdf-sheet {
            width: 100%;
            margin: 0;
            padding: 0;
            background: #fff;
            border-top: 4px solid var(--report-blue);
            box-shadow: none;
        }
        .report-pdf-header {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 1px solid #aebfd7;
        }
        .report-pdf-header > tbody > tr > td { padding: 10px 8px; vertical-align: middle; }
        .report-pdf-brand { width: 18%; text-align: center; }
        .report-pdf-heading { width: 57%; }
        .report-pdf-meta-cell { width: 25%; }
        .report-pdf-brand img { display: block; max-width: 105px; max-height: 58px; margin: 0 auto; object-fit: contain; }
        .report-pdf-heading h1 {
            margin: 0 0 4px;
            color: var(--report-blue);
            font-size: 19px;
            font-weight: 900;
            letter-spacing: .015em;
            text-transform: uppercase;
        }
        .report-pdf-heading p { margin: 0 0 3px; color: #344156; font-size: 9px; font-weight: 700; }
        .report-pdf-heading span { color: #63738d; font-size: 8px; }
        .report-pdf-identification { width: 100%; border-collapse: collapse; font-size: 7px; }
        .report-pdf-identification th, .report-pdf-identification td { padding: 5px 6px; border: 1px solid var(--report-line); }
        .report-pdf-identification th { width: 42%; color: #62718a; text-transform: uppercase; }
        .report-pdf-identification td { font-weight: 800; }
        .report-pdf-parameters { margin-top: 10px; border: 1px solid var(--report-line); }
        .report-pdf-parameters h2 {
            margin: 0;
            padding: 6px 8px;
            color: var(--report-blue);
            font-size: 8px;
            font-weight: 900;
            text-transform: uppercase;
            background: #f7f9fc;
            border-bottom: 1px solid var(--report-line);
        }
        .report-pdf-parameter-grid, .report-pdf-summary-grid { width: 100%; border-collapse: collapse; }
        .report-pdf-parameter-grid td { width: 25%; padding: 6px 8px; border-right: 1px solid var(--report-line); }
        .report-pdf-summary-grid td { width: 33.33%; padding: 7px 9px; border-right: 1px solid var(--report-line); }
        .report-pdf-parameter-grid td:last-child, .report-pdf-summary-grid td:last-child { border-right: 0; }
        .report-pdf-parameter-grid span, .report-pdf-summary-grid span {
            display: block; margin-bottom: 2px; color: #62718a; font-size: 6px; font-weight: 800; text-transform: uppercase;
        }
        .report-pdf-parameter-grid strong { font-size: 7px; }
        .report-pdf-summary { margin-top: 10px; border: 1px solid #afc3df; }
        .report-pdf-summary-title {
            padding: 6px 8px; color: #fff; background: var(--report-blue);
        }
        .report-pdf-summary-title h2 { display: inline; margin: 0; font-size: 8px; font-weight: 900; text-transform: uppercase; }
        .report-pdf-summary-title span { float: right; font-size: 6px; font-weight: 800; text-transform: uppercase; }
        .report-pdf-summary-grid strong { font-size: 12px; }
        .report-pdf-data-title {
            margin: 10px 0 6px;
            padding: 5px 8px;
            color: var(--report-blue);
            font-size: 10px;
            font-weight: 900;
            text-transform: uppercase;
            border-left: 6px solid var(--report-blue);
            border-bottom: 1px solid #afc3df;
        }
        .report-pdf-mode #report-content {
            width: 100% !important; max-width: none !important; margin: 0 !important; padding: 0 !important;
            box-shadow: none !important; border-radius: 0 !important;
        }
        .report-pdf-mode #report-content .filter-area { display: none !important; }
        .report-pdf-mode #report-content > .container-fluid { padding: 0 !important; }
        .report-pdf-mode #report-content .document-wrapper {
            width: 100% !important; max-width: none !important; margin: 0 !important; padding: 0 !important; box-shadow: none !important;
        }
        .report-pdf-mode #report-content .document-wrapper > .d-flex.justify-content-between.align-items-end { display: none !important; }
        .report-pdf-mode #report-content .table-clean { margin-top: 0; font-size: 9px; }
        .report-pdf-mode #report-content .table-clean th {
            color: #174e9f; background: #edf4ff !important; border: 1px solid #c6d4e7; border-bottom: 1px solid #c6d4e7;
        }
        .report-pdf-mode #report-content .table-clean td { border: 1px solid #d2dbe8; }
        .report-pdf-footer {
            width: 100%;
            margin-top: 11px;
            padding-top: 8px;
            border-collapse: collapse;
            border-top: 1px solid #afc3df;
        }
        .report-pdf-footer td { padding-top: 8px; vertical-align: middle; }
        .report-pdf-footer img { width: 105px; max-height: 55px; object-fit: contain; }
        .report-pdf-footer-brand { width: 18%; }
        .report-pdf-footer strong, .report-pdf-footer span { display: block; }
        .report-pdf-footer-note { width: 35%; color: #65748c; text-align: right; }
        @media print {
            @page { size: A4 landscape; margin: 11mm 8mm 13mm; }
            body.report-pdf-mode { padding: 0 !important; background: #fff !important; }
            .report-pdf-sheet {
                width: 100% !important; min-height: 0; margin: 0; padding: 0; border-top-width: 4px;
                box-shadow: none !important;
            }
            .report-pdf-heading h1 { font-size: 19px; }
            .report-pdf-footer { break-inside: avoid; }
        }
    </style>
@endif

</body>
</html>
