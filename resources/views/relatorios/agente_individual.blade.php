@extends('layouts.print')
@section('content')
<style>
    @page { size:A4 portrait; margin:12mm; }
    .single-report{color:#263247;font-size:9px}.single-report h1{margin:8px 0 3px;color:#1f56ad;font-size:18px;text-transform:uppercase}.report-head{padding-bottom:10px;border-top:4px solid #1f56ad;border-bottom:1px solid #b8c8de}.section{margin:11px 0 5px;padding:5px 8px;color:#1f56ad;font-weight:bold;text-transform:uppercase;background:#edf4ff;border-left:4px solid #1f56ad}.grid{width:100%;border-collapse:collapse}.grid th,.grid td{padding:7px;border:1px solid #d2dbe8;vertical-align:top}.grid th{color:#64748b;font-size:7px;text-align:left;text-transform:uppercase;background:#f5f8fc}@media print{.no-print{display:none!important}}
</style>
<div class="single-report">
    <div class="no-print d-flex justify-content-between mb-3"><button onclick="history.back()" class="btn btn-sm btn-outline-secondary">Voltar</button><a href="{{ request()->fullUrlWithQuery(['acao'=>'pdf']) }}" class="btn btn-sm btn-primary">Baixar PDF</a></div>
    <div class="report-head"><h1>Relatório Individual do Agente</h1><strong>{{ session('cliente_nome', $municipio->nome ?? 'Município') }}</strong><br>Cadastro #{{ $agente->id }} · {{ now()->format('d/m/Y H:i') }}</div>
    <div class="section">Dados cadastrais</div>
    <table class="grid"><tr><th>Nome / Razão social</th><th>Tipo</th><th>Status</th></tr><tr><td><strong>{{ $agente->nome }}</strong></td><td>{{ $agente->tipo === 'empresa' ? 'Pessoa Jurídica' : 'Pessoa Física' }}</td><td>{{ ucfirst($agente->status) }}</td></tr></table>
    <table class="grid"><tr><th>CPF</th><th>CNPJ</th><th>Matrícula</th><th>Categoria / Ocupação</th></tr><tr><td>{{ $agente->cpf ?: '—' }}</td><td>{{ $agente->cnpj ?: '—' }}</td><td>{{ $agente->matricula ?: '—' }}</td><td>{{ $agente->ocupacao->nome ?? $agente->categoria ?? '—' }}</td></tr></table>
    <div class="section">Contato e endereço</div>
    <table class="grid"><tr><th>E-mail</th><th>Telefone</th><th>Endereço</th></tr><tr><td>{{ $agente->email ?: '—' }}</td><td>{{ $agente->telefone ?: '—' }}</td><td>{{ $agente->endereco ?: '—' }}</td></tr></table>
    <div class="section">Período e observações</div>
    <table class="grid"><tr><th>Data inicial</th><th>Data final</th><th>Observações</th></tr><tr><td>{{ $agente->data_inicio ? \Carbon\Carbon::parse($agente->data_inicio)->format('d/m/Y') : '—' }}</td><td>{{ $agente->data_fim ? \Carbon\Carbon::parse($agente->data_fim)->format('d/m/Y') : '—' }}</td><td>{{ $agente->obs ?: 'Sem observações.' }}</td></tr></table>
</div>
@endsection
