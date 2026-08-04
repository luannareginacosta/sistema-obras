@extends('layouts.print')

@section('content')
<style>
    @page { size: A4 portrait; margin: 12mm; }
    .report-individual { color: #263247; font-size: 9px; }
    .actions { margin-bottom: 16px; }
    .header-report { padding: 0 0 12px; border-top: 4px solid #1f56ad; border-bottom: 1px solid #b8c8de; }
    .header-report h1 { margin: 10px 0 3px; color: #1f56ad; font-size: 19px; text-transform: uppercase; }
    .section-title { margin: 12px 0 5px; padding: 5px 8px; color: #1f56ad; font-size: 10px; font-weight: bold; text-transform: uppercase; border-left: 4px solid #1f56ad; background: #f5f8fc; }
    .data-table { width: 100%; border-collapse: collapse; }
    .data-table th, .data-table td { padding: 6px; vertical-align: top; border: 1px solid #d2dbe8; }
    .data-table th { color: #64748b; font-size: 7px; text-align: left; text-transform: uppercase; background: #edf4ff; }
    .label { display: block; color: #64748b; font-size: 7px; font-weight: bold; text-transform: uppercase; }
    .value { font-size: 10px; font-weight: bold; }
    .money { text-align: right; white-space: nowrap; }
    @media print { .no-print { display: none !important; } .report-individual { font-size: 8px; } }
</style>

<div class="report-individual">
    <div class="actions no-print d-flex justify-content-between">
        <button onclick="history.back()" class="btn btn-sm btn-outline-secondary">Voltar</button>
        <a href="{{ request()->fullUrlWithQuery(['acao' => 'pdf']) }}" class="btn btn-sm btn-primary">Baixar PDF</a>
    </div>

    <div class="header-report">
        <h1>Relatório Individual da Licitação</h1>
        <strong>{{ session('cliente_nome', $municipio->nome ?? 'Município') }}</strong><br>
        Processo nº {{ $licitacao->numero_processo }} · Emitido em {{ now()->format('d/m/Y H:i') }}
    </div>

    <div class="section-title">Identificação do processo</div>
    <table class="data-table">
        <tr>
            <td><span class="label">Número</span><span class="value">{{ $licitacao->numero_processo }}</span></td>
            <td><span class="label">Modalidade</span><span class="value">{{ $licitacao->modalidade ?? '—' }}</span></td>
            <td><span class="label">Situação</span><span class="value">{{ ucfirst(str_replace('_', ' ', $licitacao->situacao ?? $licitacao->status)) }}</span></td>
        </tr>
        <tr><td colspan="3"><span class="label">Objeto</span><span class="value">{{ $licitacao->objeto }}</span></td></tr>
        <tr>
            <td><span class="label">Abertura</span><span class="value">{{ $licitacao->data_abertura?->format('d/m/Y') ?? '—' }}</span></td>
            <td><span class="label">Homologação</span><span class="value">{{ $licitacao->data_homologacao?->format('d/m/Y') ?? '—' }}</span></td>
            <td><span class="label">Forma de execução</span><span class="value">{{ $licitacao->forma_execucao ?? '—' }}</span></td>
        </tr>
    </table>

    <div class="section-title">Resumo financeiro</div>
    <table class="data-table">
        <tr>
            <td><span class="label">Valor estimado</span><span class="value">R$ {{ number_format($valorEstimado, 2, ',', '.') }}</span></td>
            <td><span class="label">Valor homologado</span><span class="value">R$ {{ number_format($valorHomologado, 2, ',', '.') }}</span></td>
            <td><span class="label">Economia apurada</span><span class="value">R$ {{ number_format($economia, 2, ',', '.') }}</span></td>
        </tr>
    </table>

    <div class="section-title">Obras vinculadas</div>
    <table class="data-table">
        <thead><tr><th>Objeto</th><th>Secretaria</th><th class="money">Valor contratado</th></tr></thead>
        <tbody>@forelse($licitacao->obras as $obra)<tr><td>{{ $obra->objeto }}</td><td>{{ $obra->secretaria->nome ?? '—' }}</td><td class="money">R$ {{ number_format($obra->valor_contrato, 2, ',', '.') }}</td></tr>@empty<tr><td colspan="3">Nenhuma obra vinculada.</td></tr>@endforelse</tbody>
    </table>

    <div class="section-title">Participantes e propostas</div>
    <table class="data-table">
        <thead><tr><th>Empresa</th><th>Obra</th><th>Classificação</th><th class="money">Valor proposto</th></tr></thead>
        <tbody>@forelse($licitacao->lances as $lance)<tr><td>{{ $lance->vinculoParticipante?->agente?->nome ?? '—' }}</td><td>{{ $lance->obra->objeto ?? '—' }}</td><td>{{ $lance->classificacao ?? '—' }}</td><td class="money">R$ {{ number_format($lance->valor_proposto, 2, ',', '.') }}</td></tr>@empty<tr><td colspan="4">Nenhuma proposta cadastrada.</td></tr>@endforelse</tbody>
    </table>

    <div class="section-title">Contratos gerados</div>
    <table class="data-table">
        <thead><tr><th>Número</th><th>Empresa</th><th>Vigência</th><th class="money">Valor inicial</th></tr></thead>
        <tbody>@forelse($licitacao->contratos as $contrato)<tr><td>{{ $contrato->numero }}</td><td>{{ $contrato->empresaParticipante?->agente?->nome ?? '—' }}</td><td>{{ $contrato->data_inicio?->format('d/m/Y') ?? '—' }} a {{ $contrato->data_fim?->format('d/m/Y') ?? '—' }}</td><td class="money">R$ {{ number_format($contrato->valor_inicial ?? $contrato->valor_total, 2, ',', '.') }}</td></tr>@empty<tr><td colspan="4">Nenhum contrato gerado.</td></tr>@endforelse</tbody>
    </table>
</div>
@endsection
