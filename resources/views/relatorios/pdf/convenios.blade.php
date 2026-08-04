<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatório Geral de Convênios</title>
    <style>
        @page { margin: 11mm 8mm 13mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #172033; font-family: DejaVu Sans, sans-serif; font-size: 7px; }
        .header { width: 100%; padding: 11px 0; border-top: 4px solid #1f56ad; border-bottom: 1px solid #b8c8de; }
        .header td { vertical-align: middle; }
        .brand { width: 19%; text-align: center; }
        .header-municipal-logo { display: block; max-width: 120px; max-height: 55px; margin: 0 auto 3px; }
        .municipal-name { color: #344156; font-size: 7px; font-weight: bold; text-align: center; }
        .heading { width: 56%; padding: 0 12px; }
        h1 { margin: 0 0 4px; color: #1f56ad; font-size: 19px; text-transform: uppercase; }
        .subtitle { margin: 0 0 3px; color: #344156; font-size: 9px; font-weight: bold; }
        .base { color: #68778e; font-size: 8px; }
        .meta { width: 100%; border-collapse: collapse; font-size: 7px; }
        .meta th, .meta td { padding: 5px 6px; border: 1px solid #cbd7e8; }
        .meta th { width: 42%; color: #64748b; text-align: left; text-transform: uppercase; }
        .meta td { font-weight: bold; }
        .filters { margin: 10px 0; border: 1px solid #cbd7e8; }
        .filters-title { padding: 6px 8px; color: #1f56ad; font-weight: bold; text-transform: uppercase; background: #f5f8fc; border-bottom: 1px solid #cbd7e8; }
        .filters table { width: 100%; border-collapse: collapse; }
        .filters td { width: 16.66%; padding: 6px 8px; border-right: 1px solid #d8e1ee; }
        .filters td:last-child { border-right: 0; }
        .filters span { display: block; margin-bottom: 2px; color: #64748b; font-size: 6px; font-weight: bold; text-transform: uppercase; }
        .summary { margin: 10px 0; border: 1px solid #aac0de; }
        .summary-header { width: 100%; padding: 6px 8px; color: #fff; background: #1f56ad; }
        .summary-header strong { font-size: 8px; text-transform: uppercase; }
        .summary-header span { float: right; font-size: 6px; font-weight: bold; text-transform: uppercase; }
        .summary table { width: 100%; border-collapse: collapse; }
        .summary td { padding: 7px 9px; border-right: 1px solid #cbd7e8; border-bottom: 1px solid #cbd7e8; }
        .summary tr:last-child td { border-bottom: 0; }
        .summary td:last-child { border-right: 0; }
        .summary-label { display: block; margin-bottom: 3px; color: #64748b; font-size: 6px; font-weight: bold; text-transform: uppercase; }
        .summary-value { color: #172033; font-size: 12px; font-weight: bold; }
        .summary-value.green { color: #168343; }
        .summary-value.orange { color: #c44a13; }
        .section-title { margin: 10px 0 6px; padding: 5px 8px; color: #1f56ad; font-size: 10px; font-weight: bold; text-transform: uppercase; border-left: 5px solid #1f56ad; border-bottom: 1px solid #b8c8de; }
        .report { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 5.5px; }
        .report th { padding: 5px 2px; color: #174e9f; text-align: center; vertical-align: middle; text-transform: uppercase; background: #edf4ff; border: 1px solid #c6d4e7; }
        .report td { padding: 5px 2px; text-align: center; vertical-align: middle; overflow-wrap: break-word; border: 1px solid #d2dbe8; }
        .report tbody tr:nth-child(even) { background: #fafcff; }
        .center { text-align: center !important; }
        .right { text-align: center !important; }
        .money { white-space: nowrap; }
        .positive { color: #168343; font-weight: bold; }
        .info { color: #0284c7; font-weight: bold; }
        .negative, .expired { color: #c62828; font-weight: bold; }
        .footer { width: 100%; margin-top: 11px; padding-top: 8px; color: #64748b; border-top: 1px solid #b8c8de; }
        .footer td { vertical-align: middle; }
        .system-logo-cell { width: 17%; }
        .footer-system-logo { display: block; width: 115px; max-height: 62px; }
        .footer-info { width: 48%; padding-left: 10px; }
        .footer-info strong { display: block; margin-bottom: 3px; color: #344156; font-size: 9px; }
        .footer-system { color: #1f56ad; font-size: 8px; font-weight: bold; text-align: right; }
        .footer-note { margin-top: 3px; color: #64748b; font-size: 6px; text-align: right; }
    </style>
</head>
<body>
@php
    $labels = $colunasDisponiveis;
    $codigo = 'SGO-'.strtoupper(substr(hash('crc32b', 'convenios|'.now()->format('YmdHi')), 0, 7));
    $dataFiltro = fn ($data) => $data ? \Carbon\Carbon::parse($data)->format('d/m/Y') : 'Todas';
    $statusLabel = fn ($status) => $status ? ucfirst(str_replace('_', ' ', $status)) : 'Todas';
    $toDataUri = function ($path) {
        if (!$path || !is_file($path)) {
            return null;
        }

        $mime = mime_content_type($path) ?: 'image/png';
        return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
    };
    $systemLogo = $toDataUri(public_path('assets/images/logo-sgo.png'));
    $clienteIdAtivo = session('cliente_id');
    $baseDoc = $baseDoc ?? (\App\Models\Cliente::find($clienteIdAtivo) ?? \App\Models\Cliente::first());
    $municipalLogoPath = $baseDoc?->logo ? storage_path('app/public/'.$baseDoc->logo) : null;
    $municipalLogo = $toDataUri($municipalLogoPath);
    $nomeMunicipio = session('cliente_nome', $municipio->nome ?? 'Administração Municipal');
    $totalGlobal = $dadosFormatados->sum('valor_global');
    $totalEntradas = $dadosFormatados->sum('entradas');
    $totalPago = $dadosFormatados->sum('valor_pago');
    $totalSaldo = $dadosFormatados->sum('saldo_convenio');
    $totalVigentes = $dadosFormatados->filter(fn ($item) => $item->vigencia_conv_data !== '—' && $item->vigencia_conv >= 0)->count();
    $totalVencidos = $dadosFormatados->filter(fn ($item) => $item->vigencia_conv_data !== '—' && $item->vigencia_conv < 0)->count();
@endphp

<table class="header">
    <tr>
        <td class="brand">
            @if($municipalLogo)
                <img class="header-municipal-logo" src="{{ $municipalLogo }}" alt="Logo do município">
            @else
                <strong style="color:#344156; font-size:11px;">{{ session('cliente_nome', $municipio->nome ?? 'MUNICÍPIO') }}</strong>
            @endif
            <div class="municipal-name">{{ $nomeMunicipio }}</div>
        </td>
        <td class="heading">
            <h1>Relatório Geral de Convênios</h1>
            <p class="subtitle">Instrumentos de repasse, execução financeira, obras vinculadas e vigências.</p>
            <span class="base">Base operacional: {{ session('cliente_nome', $municipio->nome ?? 'Município') }}</span>
        </td>
        <td>
            <table class="meta">
                <tr><th>Código</th><td>{{ $codigo }}</td></tr>
                <tr><th>Emissão</th><td>{{ now()->format('d/m/Y H:i') }}</td></tr>
                <tr><th>Registros</th><td>{{ count($dadosFormatados) }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<div class="filters">
    <div class="filters-title">Parâmetros de emissão</div>
    <table>
        <tr>
            <td><span>Busca</span><strong>{{ $q ?: 'Base completa' }}</strong></td>
            <td><span>Esfera</span><strong>{{ $esfera ? ucfirst($esfera) : 'Todas' }}</strong></td>
            <td><span>Concedente</span><strong>{{ $concedente_id ? ($concedentes->firstWhere('id', $concedente_id)->sigla ?? 'Selecionado') : 'Todos' }}</strong></td>
            <td><span>Situação</span><strong>{{ $statusLabel($situacao) }}</strong></td>
            <td><span>Vigência inicial</span><strong>{{ $dataFiltro($vigencia_inicio) }}</strong></td>
            <td><span>Vigência final</span><strong>{{ $dataFiltro($vigencia_fim) }}</strong></td>
        </tr>
    </table>
</div>

<div class="summary">
    <div class="summary-header">
        <strong>Resumo executivo</strong>
        <span>Indicadores consolidados da consulta</span>
    </div>
    <table>
        <tr>
            <td>
                <span class="summary-label">Valor global</span>
                <span class="summary-value">R$ {{ number_format($totalGlobal, 2, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Entradas financeiras</span>
                <span class="summary-value green">R$ {{ number_format($totalEntradas, 2, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Valor pago</span>
                <span class="summary-value">R$ {{ number_format($totalPago, 2, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Saldo dos convênios</span>
                <span class="summary-value orange">R$ {{ number_format($totalSaldo, 2, ',', '.') }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="summary-label">Convênios</span>
                <span class="summary-value">{{ count($dadosFormatados) }}</span>
            </td>
            <td>
                <span class="summary-label">Vigentes</span>
                <span class="summary-value green">{{ $totalVigentes }}</span>
            </td>
            <td>
                <span class="summary-label">Vencidos</span>
                <span class="summary-value orange">{{ $totalVencidos }}</span>
            </td>
            <td>
                <span class="summary-label">Sem vigência informada</span>
                <span class="summary-value">{{ count($dadosFormatados) - $totalVigentes - $totalVencidos }}</span>
            </td>
        </tr>
    </table>
</div>

<div class="section-title">Dados do relatório</div>

<table class="report">
    <thead>
    <tr>
        @foreach($colunasSelecionadas as $coluna)
            <th class="{{ in_array($coluna, ['valor_repasse','contrapartida','valor_global','entradas_financeiro','valor_pago_financeiro','saldo_em_conta','valor_medido','saldo_convenio']) ? 'right' : '' }}">
                {{ $labels[$coluna] ?? $coluna }}
            </th>
        @endforeach
    </tr>
    </thead>
    <tbody>
    @forelse($dadosFormatados as $d)
        <tr>
            @foreach($colunasSelecionadas as $coluna)
                @switch($coluna)
                    @case('numero') <td><strong>{{ $d->numero }}</strong></td> @break
                    @case('numero_complementar') <td>{{ $d->numero_complementar }}</td> @break
                    @case('objeto_convenio') <td>{{ $d->objeto }}</td> @break
                    @case('obra_vinculada') <td>{{ $d->obra_vinculada }}</td> @break
                    @case('numero_contrato') <td>{{ $d->numero_contrato }}</td> @break
                    @case('vigencia_contrato')
                        <td class="{{ $d->vigencia_contrato_dias < 0 ? 'expired' : '' }}">{{ $d->vigencia_contrato_data }}<br>{{ $d->vigencia_contrato_dias }}d</td>
                        @break
                    @case('concedente') <td>{{ $d->concedente_sigla }}</td> @break
                    @case('valor_repasse') <td class="right money">R$ {{ number_format($d->valor_repasse, 2, ',', '.') }}</td> @break
                    @case('contrapartida') <td class="right money">R$ {{ number_format($d->contrapartida, 2, ',', '.') }}</td> @break
                    @case('valor_global') <td class="right money">R$ {{ number_format($d->valor_global, 2, ',', '.') }}</td> @break
                    @case('entradas_financeiro') <td class="right money">R$ {{ number_format($d->entradas, 2, ',', '.') }}</td> @break
                    @case('valor_pago_financeiro') <td class="right money">R$ {{ number_format($d->valor_pago, 2, ',', '.') }}</td> @break
                    @case('saldo_em_conta') <td class="right money positive">R$ {{ number_format($d->saldo_conta, 2, ',', '.') }}</td> @break
                    @case('valor_medido') <td class="right money info">R$ {{ number_format($d->valor_medido, 2, ',', '.') }}</td> @break
                    @case('saldo_convenio') <td class="right money negative">R$ {{ number_format($d->saldo_convenio, 2, ',', '.') }}</td> @break
                    @case('vigencia')
                        <td class="{{ $d->vigencia_conv < 0 ? 'expired' : '' }}">{{ $d->vigencia_conv_data }}<br>{{ $d->vigencia_conv_data !== '—' ? $d->vigencia_conv.'d' : '' }}</td>
                        @break
                    @case('situacao') <td>{{ $d->situacao_label }}</td> @break
                    @default <td>—</td>
                @endswitch
            @endforeach
        </tr>
    @empty
        <tr><td colspan="{{ max(count($colunasSelecionadas), 1) }}" class="center">Nenhum convênio encontrado para os filtros informados.</td></tr>
    @endforelse
    </tbody>
</table>

<table class="footer">
    <tr>
        <td class="system-logo-cell">
            @if($systemLogo)
                <img class="footer-system-logo" src="{{ $systemLogo }}" alt="SG-Obras">
            @else
                <strong style="color:#1f56ad; font-size:14px;">SG-OBRAS</strong>
            @endif
        </td>
        <td class="footer-info">
            <strong>{{ session('cliente_nome', $municipio->nome ?? 'Administração Municipal') }}</strong>
            Relatório oficial para acompanhamento gerencial e conferência.
        </td>
        <td>
            <div class="footer-system">SG-Obras - Sistema de Gestão de Obras</div>
            <div class="footer-note">Documento gerado automaticamente em {{ now()->format('d/m/Y H:i') }}.</div>
        </td>
    </tr>
</table>
</body>
</html>
