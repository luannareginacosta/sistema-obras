<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatório Individual da Obra</title>
    <style>
        @page { size: A4 portrait; margin: 11mm 10mm 13mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #172033; font-family: DejaVu Sans, sans-serif; font-size: 7px; }
        .header { width: 100%; padding: 9px 0; border-top: 4px solid #1f56ad; border-bottom: 1px solid #b8c8de; }
        .header td { vertical-align: middle; }
        .brand { width: 20%; text-align: center; }
        .municipal-logo { display: block; max-width: 100px; max-height: 48px; margin: 0 auto 2px; }
        .heading { width: 55%; padding: 0 10px; }
        h1 { margin: 0 0 3px; color: #1f56ad; font-size: 17px; text-transform: uppercase; }
        .subtitle { margin: 0 0 2px; color: #344156; font-size: 8px; font-weight: bold; }
        .meta { width: 100%; border-collapse: collapse; font-size: 6px; }
        .meta th, .meta td { padding: 4px 5px; border: 1px solid #cbd7e8; }
        .meta th { color: #64748b; text-align: left; text-transform: uppercase; }
        .section { margin: 9px 0 4px; padding: 4px 7px; color: #1f56ad; font-size: 8px; font-weight: bold; text-transform: uppercase; background: #f5f8fc; border-left: 4px solid #1f56ad; border-bottom: 1px solid #cbd7e8; }
        .data { width: 100%; border-collapse: collapse; page-break-inside: avoid; }
        .data th, .data td { padding: 5px; vertical-align: top; border: 1px solid #d2dbe8; }
        .data th { color: #174e9f; font-size: 6px; text-align: left; text-transform: uppercase; background: #edf4ff; }
        .label { display: block; margin-bottom: 2px; color: #64748b; font-size: 6px; font-weight: bold; text-transform: uppercase; }
        .value { color: #172033; font-size: 8px; font-weight: bold; }
        .money { text-align: right; white-space: nowrap; }
        .info { color: #0284c7; font-weight: bold; }
        .positive { color: #168343; font-weight: bold; }
        .negative { color: #c62828; font-weight: bold; }
        tr { page-break-inside: avoid; }
        thead { display: table-header-group; }
        .footer { width: 100%; margin-top: 10px; padding-top: 7px; color: #64748b; border-top: 1px solid #b8c8de; }
        .footer td { vertical-align: middle; }
        .system-logo { width: 90px; max-height: 45px; }
        .footer-right { text-align: right; }
    </style>
</head>
<body>
@php
    $toDataUri = function ($path) {
        if (!$path || !is_file($path)) return null;
        $mime = mime_content_type($path) ?: 'image/png';
        return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
    };
    $systemLogo = $toDataUri(public_path('assets/images/logo-sgo.png'));
    $clienteIdAtivo = session('cliente_id');
    $baseDoc = \App\Models\Cliente::find($clienteIdAtivo) ?? \App\Models\Cliente::first();
    $municipalLogo = $toDataUri($baseDoc?->logo ? storage_path('app/public/'.$baseDoc->logo) : null);
    $municipioNome = session('cliente_nome', $municipio->nome ?? 'Administração Municipal');
    $codigo = 'SGO-'.strtoupper(substr(hash('crc32b', 'obra-'.$obra->id.'|'.now()->format('YmdHi')), 0, 7));
    $saldoExecutar = $valorTotalContrato - $valorTotalMedido;
    $saldoPagar = $valorTotalMedido - $valorTotalPago;
@endphp

<table class="header"><tr>
    <td class="brand">@if($municipalLogo)<img class="municipal-logo" src="{{ $municipalLogo }}">@else<strong>{{ $municipioNome }}</strong>@endif</td>
    <td class="heading"><h1>Relatório Individual da Obra</h1><p class="subtitle">Dossiê técnico, contratual e financeiro consolidado.</p><span>{{ $municipioNome }}</span></td>
    <td><table class="meta"><tr><th>Código</th><td>{{ $codigo }}</td></tr><tr><th>Obra</th><td>#{{ $obra->id }}</td></tr><tr><th>Emissão</th><td>{{ now()->format('d/m/Y H:i') }}</td></tr></table></td>
</tr></table>

<div class="section">Identificação da obra</div>
<table class="data">
    <tr><td colspan="3"><span class="label">Objeto</span><span class="value">{{ $obra->objeto }}</span></td></tr>
    <tr><td><span class="label">Situação</span><span class="value">{{ ucfirst(str_replace('_', ' ', $obra->situacao)) }}</span></td><td><span class="label">Secretaria</span><span class="value">{{ $obra->secretaria->nome ?? '—' }}</span></td><td><span class="label">Tipo</span><span class="value">{{ $obra->tipoObra->nome ?? ($obra->VProjeto === 'S' ? 'Projeto' : 'Obra') }}</span></td></tr>
    <tr><td><span class="label">Início previsto</span><span class="value">{{ $obra->data_inicio?->format('d/m/Y') ?? '—' }}</span></td><td><span class="label">Fim previsto</span><span class="value">{{ $obra->data_fim?->format('d/m/Y') ?? '—' }}</span></td><td><span class="label">Fonte de recurso</span><span class="value">{{ $obra->fonteRecurso->nome ?? '—' }}</span></td></tr>
</table>

<div class="section">Vínculos e contrato</div>
<table class="data">
    <tr><td><span class="label">Convênio</span><span class="value">{{ $obra->convenio->numero ?? 'Recurso próprio' }}</span></td><td><span class="label">Licitação</span><span class="value">{{ $obra->licitacao->numero_processo ?? '—' }}</span></td><td><span class="label">Contrato</span><span class="value">{{ $contratoObra->numero ?? 'Aguardando' }}</span></td></tr>
    <tr><td colspan="2"><span class="label">Empresa contratada</span><span class="value">{{ $empresaContratada?->nome ?? '—' }}</span></td><td><span class="label">Vigência contratual</span><span class="value">{{ $contratoObra?->data_inicio?->format('d/m/Y') ?? '—' }} a {{ $contratoObra?->data_fim?->format('d/m/Y') ?? '—' }}</span></td></tr>
</table>

<div class="section">Resumo financeiro</div>
<table class="data"><tr>
    <td><span class="label">Valor atualizado</span><span class="value">R$ {{ number_format($valorTotalContrato, 2, ',', '.') }}</span></td>
    <td><span class="label">Total medido</span><span class="value info">R$ {{ number_format($valorTotalMedido, 2, ',', '.') }}</span></td>
    <td><span class="label">Total pago</span><span class="value positive">R$ {{ number_format($valorTotalPago, 2, ',', '.') }}</span></td>
    <td><span class="label">Saldo a executar</span><span class="value negative">R$ {{ number_format($saldoExecutar, 2, ',', '.') }}</span></td>
</tr><tr><td colspan="4"><span class="label">Saldo medido a pagar</span><span class="value">R$ {{ number_format($saldoPagar, 2, ',', '.') }}</span></td></tr></table>

@if($contratoObra && $contratoObra->aditivos->isNotEmpty())
<div class="section">Aditivos contratuais</div>
<table class="data"><thead><tr><th>Número</th><th>Assinatura</th><th>Descrição</th><th class="money">Valor</th></tr></thead><tbody>
@foreach($contratoObra->aditivos as $aditivo)<tr><td>{{ $aditivo->numero ?? $aditivo->numero_aditivo ?? '—' }}</td><td>{{ $aditivo->data_assinatura?->format('d/m/Y') ?? '—' }}</td><td>{{ $aditivo->objeto ?? $aditivo->subtipo->nome ?? '—' }}</td><td class="money">R$ {{ number_format($aditivo->acrescimo_global ?? 0, 2, ',', '.') }}</td></tr>@endforeach
</tbody></table>
@endif

<div class="section">Medições e pagamentos</div>
<table class="data"><thead><tr><th>Nº</th><th>Período</th><th class="money">Valor medido</th><th class="money">Valor pago</th><th class="money">Saldo</th></tr></thead><tbody>
@forelse($medicoes as $medicao)
@php $pago = (float) $medicao->pagamentos->sum('valor_pago'); @endphp
<tr><td>{{ $medicao->numero }}ª</td><td>{{ $medicao->data_inicio?->format('d/m/Y') ?? '—' }} a {{ $medicao->data_fim?->format('d/m/Y') ?? '—' }}</td><td class="money info">R$ {{ number_format($medicao->valor_medicao, 2, ',', '.') }}</td><td class="money positive">R$ {{ number_format($pago, 2, ',', '.') }}</td><td class="money">R$ {{ number_format((float)$medicao->valor_medicao - $pago, 2, ',', '.') }}</td></tr>
@empty<tr><td colspan="5">Nenhuma medição cadastrada.</td></tr>@endforelse
</tbody></table>

<div class="section">Endereços</div>
<table class="data"><thead><tr><th>Endereço</th><th>Cidade/UF</th><th>Coordenadas</th></tr></thead><tbody>@forelse($obra->enderecos as $endereco)<tr><td>{{ $endereco->logradouro }}, {{ $endereco->numero }} - {{ $endereco->bairro }}</td><td>{{ $endereco->cidade }}/{{ $endereco->uf }}</td><td>{{ $endereco->latitude }}, {{ $endereco->longitude }}</td></tr>@empty<tr><td colspan="3">Nenhum endereço cadastrado.</td></tr>@endforelse</tbody></table>

<table class="footer"><tr><td>@if($systemLogo)<img class="system-logo" src="{{ $systemLogo }}">@else<strong>SG-OBRAS</strong>@endif</td><td><strong>{{ $municipioNome }}</strong><br>Relatório oficial para acompanhamento gerencial.</td><td class="footer-right">SG-Obras - Sistema de Gestão de Obras<br>Gerado em {{ now()->format('d/m/Y H:i') }}</td></tr></table>
</body>
</html>
