<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatório Geral de Obras</title>
    <style>
        @page { size: A4 landscape; margin: 11mm 8mm 13mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #172033; font-family: DejaVu Sans, sans-serif; font-size: 7px; }
        .header { width: 100%; padding: 11px 0; border-top: 4px solid #1f56ad; border-bottom: 1px solid #b8c8de; }
        .header td { vertical-align: middle; }
        .brand { width: 19%; text-align: center; }
        .municipal-logo { display: block; max-width: 120px; max-height: 55px; margin: 0 auto 3px; }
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
        .filters table, .summary table { width: 100%; border-collapse: collapse; }
        .filters td { width: 33.33%; padding: 7px 9px; border-right: 1px solid #d8e1ee; }
        .filters td:last-child { border-right: 0; }
        .filters span, .summary-label { display: block; margin-bottom: 2px; color: #64748b; font-size: 6px; font-weight: bold; text-transform: uppercase; }
        .summary { margin: 10px 0; border: 1px solid #aac0de; }
        .summary-header { padding: 6px 8px; color: #fff; background: #1f56ad; }
        .summary-header strong { font-size: 8px; text-transform: uppercase; }
        .summary-header span { float: right; font-size: 6px; font-weight: bold; text-transform: uppercase; }
        .summary td { width: 25%; padding: 8px 9px; border-right: 1px solid #cbd7e8; }
        .summary td:last-child { border-right: 0; }
        .summary-value { color: #172033; font-size: 12px; font-weight: bold; }
        .summary-value.green { color: #168343; }
        .summary-value.blue { color: #0284c7; }
        .summary-value.orange { color: #c44a13; }
        .section-title { margin: 10px 0 6px; padding: 5px 8px; color: #1f56ad; font-size: 10px; font-weight: bold; text-transform: uppercase; border-left: 5px solid #1f56ad; border-bottom: 1px solid #b8c8de; }
        .report { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 5.8px; }
        .report th { padding: 5px 2px; color: #174e9f; text-align: center; vertical-align: middle; text-transform: uppercase; background: #edf4ff; border: 1px solid #c6d4e7; }
        .report td { padding: 5px 3px; text-align: center; vertical-align: middle; overflow-wrap: break-word; border: 1px solid #d2dbe8; }
        .report tbody tr:nth-child(even) { background: #fafcff; }
        .report tfoot td { font-weight: bold; background: #edf4ff; border-top: 2px solid #1f56ad; }
        .left { text-align: left !important; }
        .money { white-space: nowrap; }
        .positive { color: #168343; font-weight: bold; }
        .info { color: #0284c7; font-weight: bold; }
        .negative, .expired { color: #c62828; font-weight: bold; }
        .footer { width: 100%; margin-top: 11px; padding-top: 8px; color: #64748b; border-top: 1px solid #b8c8de; }
        .footer td { vertical-align: middle; }
        .system-logo-cell { width: 17%; }
        .system-logo { display: block; width: 115px; max-height: 62px; }
        .footer-info { width: 48%; padding-left: 10px; }
        .footer-info strong { display: block; margin-bottom: 3px; color: #344156; font-size: 9px; }
        .footer-system { color: #1f56ad; font-size: 8px; font-weight: bold; text-align: right; }
        .footer-note { margin-top: 3px; color: #64748b; font-size: 6px; text-align: right; }
    </style>
</head>
<body>
@php
    $codigo = 'SGO-'.strtoupper(substr(hash('crc32b', 'obras|'.now()->format('YmdHi')), 0, 7));
    $toDataUri = function ($path) {
        if (!$path || !is_file($path)) return null;
        $mime = mime_content_type($path) ?: 'image/png';
        return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
    };
    $systemLogo = $toDataUri(public_path('assets/images/logo-sgo.png'));
    $clienteIdAtivo = session('cliente_id');
    $baseDoc = $baseDoc ?? (\App\Models\Cliente::find($clienteIdAtivo) ?? \App\Models\Cliente::first());
    $municipalLogo = $toDataUri($baseDoc?->logo ? storage_path('app/public/'.$baseDoc->logo) : null);
    $nomeMunicipio = session('cliente_nome', $municipio->nome ?? 'Administração Municipal');
    $secretariaNome = $secretariaFilter ? ($secretarias->firstWhere('id', $secretariaFilter)->nome ?? 'Selecionada') : 'Todas';
    $tipoNome = match ($projetoFilter) { 'S' => 'Projetos', 'N' => 'Obras', default => 'Todos' };
    $totalContratado = $dadosFormatados->sum(fn ($d) => (float) $d->raw->valor_contrato);
    $totalMedido = $dadosFormatados->sum('valor_medido');
    $totalPago = $dadosFormatados->sum('valor_pago');
    $totalSaldo = $dadosFormatados->sum('valor_a_pagar');
@endphp

<table class="header">
    <tr>
        <td class="brand">
            @if($municipalLogo)
                <img class="municipal-logo" src="{{ $municipalLogo }}" alt="Logo do município">
            @else
                <strong style="color:#344156; font-size:11px;">{{ $nomeMunicipio }}</strong>
            @endif
            <div class="municipal-name">{{ $nomeMunicipio }}</div>
        </td>
        <td class="heading">
            <h1>Relatório Geral de Obras</h1>
            <p class="subtitle">Acompanhamento físico, financeiro e contratual das obras e projetos.</p>
            <span class="base">Base operacional: {{ $nomeMunicipio }}</span>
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
    <table><tr>
        <td><span>Busca</span><strong>{{ $q ?: 'Base completa' }}</strong></td>
        <td><span>Tipo</span><strong>{{ $tipoNome }}</strong></td>
        <td><span>Secretaria</span><strong>{{ $secretariaNome }}</strong></td>
    </tr></table>
</div>

<div class="summary">
    <div class="summary-header"><strong>Resumo executivo</strong><span>Indicadores consolidados da consulta</span></div>
    <table><tr>
        <td><span class="summary-label">Valor contratado</span><span class="summary-value">R$ {{ number_format($totalContratado, 2, ',', '.') }}</span></td>
        <td><span class="summary-label">Valor medido</span><span class="summary-value blue">R$ {{ number_format($totalMedido, 2, ',', '.') }}</span></td>
        <td><span class="summary-label">Valor pago</span><span class="summary-value green">R$ {{ number_format($totalPago, 2, ',', '.') }}</span></td>
        <td><span class="summary-label">Saldo a pagar</span><span class="summary-value orange">R$ {{ number_format($totalSaldo, 2, ',', '.') }}</span></td>
    </tr></table>
</div>

<div class="section-title">Dados do relatório</div>
<table class="report">
    <thead><tr>
        @foreach($colunasSelecionadas as $coluna)
            <th>{{ $colunasDisponiveis[$coluna] ?? $coluna }}</th>
        @endforeach
    </tr></thead>
    <tbody>
    @forelse($dadosFormatados as $d)
        <tr>
            @foreach($colunasSelecionadas as $coluna)
                @switch($coluna)
                    @case('objeto') <td class="left"><strong>{{ $d->raw->objeto }}</strong></td> @break
                    @case('secretaria') <td>{{ $d->raw->secretaria->nome ?? '—' }}</td> @break
                    @case('vprojeto') <td>{{ $d->tipo_label }}</td> @break
                    @case('empresa') <td>{{ $d->empresa }}</td> @break
                    @case('vencimento') <td>{{ $d->data_final ? \Carbon\Carbon::parse($d->data_final)->format('d/m/Y') : '—' }}</td> @break
                    @case('vigencia') <td class="{{ $d->vigencia < 0 ? 'expired' : '' }}">{{ (int) $d->vigencia }}d</td> @break
                    @case('valor_contrato') <td class="money">R$ {{ number_format($d->raw->valor_contrato, 2, ',', '.') }}</td> @break
                    @case('valor_medido') <td class="money info">R$ {{ number_format($d->valor_medido, 2, ',', '.') }}</td> @break
                    @case('valor_pago') <td class="money positive">R$ {{ number_format($d->valor_pago, 2, ',', '.') }}</td> @break
                    @case('saldo') <td class="money negative">R$ {{ number_format($d->valor_a_pagar, 2, ',', '.') }}</td> @break
                    @case('situacao') <td>{{ ucfirst(str_replace('_', ' ', $d->raw->situacao)) }}</td> @break
                    @default <td>—</td>
                @endswitch
            @endforeach
        </tr>
    @empty
        <tr><td colspan="{{ max(count($colunasSelecionadas), 1) }}">Nenhuma obra encontrada para os filtros informados.</td></tr>
    @endforelse
    </tbody>
    <tfoot><tr>
        @foreach($colunasSelecionadas as $coluna)
            @php
                $total = match ($coluna) {
                    'valor_contrato' => $totalContratado,
                    'valor_medido' => $totalMedido,
                    'valor_pago' => $totalPago,
                    'saldo' => $totalSaldo,
                    default => null,
                };
            @endphp
            <td>{{ $total !== null ? 'R$ '.number_format($total, 2, ',', '.') : ($loop->first ? 'TOTAL' : '—') }}</td>
        @endforeach
    </tr></tfoot>
</table>

<table class="footer">
    <tr>
        <td class="system-logo-cell">
            @if($systemLogo)<img class="system-logo" src="{{ $systemLogo }}" alt="SG-Obras">@else<strong style="color:#1f56ad; font-size:14px;">SG-OBRAS</strong>@endif
        </td>
        <td class="footer-info"><strong>{{ $nomeMunicipio }}</strong>Relatório oficial para acompanhamento gerencial e conferência.</td>
        <td><div class="footer-system">SG-Obras - Sistema de Gestão de Obras</div><div class="footer-note">Documento gerado automaticamente em {{ now()->format('d/m/Y H:i') }}.</div></td>
    </tr>
</table>
</body>
</html>
