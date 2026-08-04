@extends('layouts.print')
@section('content')
<style>
    @page { size: A4 portrait; margin: 12mm; }
    .single-report { color:#263247; font-size:9px; }
    .single-report h1 { margin:8px 0 3px; color:#1f56ad; font-size:18px; text-transform:uppercase; }
    .report-head { padding-bottom:10px; border-top:4px solid #1f56ad; border-bottom:1px solid #b8c8de; }
    .section { margin:11px 0 5px; padding:5px 8px; color:#1f56ad; font-weight:bold; text-transform:uppercase; background:#edf4ff; border-left:4px solid #1f56ad; }
    .grid { width:100%; border-collapse:collapse; }
    .grid th,.grid td { padding:6px; border:1px solid #d2dbe8; vertical-align:top; }
    .grid th { color:#64748b; font-size:7px; text-align:left; text-transform:uppercase; background:#f5f8fc; }
    @media print { .no-print{display:none!important;} .single-report{font-size:8px;} }
</style>
<div class="single-report">
    <div class="no-print d-flex justify-content-between mb-3"><button onclick="history.back()" class="btn btn-sm btn-outline-secondary">Voltar</button><a href="{{ request()->fullUrlWithQuery(['acao'=>'pdf']) }}" class="btn btn-sm btn-primary">Baixar PDF</a></div>
    <div class="report-head"><h1>Relatório Individual da Demanda</h1><strong>{{ session('cliente_nome', $municipio->nome ?? 'Município') }}</strong><br>Demanda #{{ $demanda->id }} · {{ now()->format('d/m/Y H:i') }}</div>
    <div class="section">Identificação e acompanhamento</div>
    <table class="grid"><tr><th>Demanda</th><th>Responsável</th><th>Status</th></tr><tr><td>{{ $demanda->objeto }}</td><td>{{ $demanda->responsavel->nome ?? '—' }}</td><td>{{ ucfirst(str_replace('_',' ',$demanda->status)) }}</td></tr></table>
    <table class="grid"><tr><th>Cadastro</th><th>Início</th><th>Conclusão / Prazo</th><th>Vínculo</th></tr><tr><td>{{ $demanda->data_cadastro?->format('d/m/Y') ?? '—' }}</td><td>{{ $demanda->data_inicio?->format('d/m/Y') ?? '—' }}</td><td>{{ ($demanda->data_conclusao ?? $demanda->data_fim)?->format('d/m/Y') ?? 'Em aberto' }}</td><td>{{ ucfirst($demanda->vinculo_tipo) }} #{{ $demanda->vinculo_id }}</td></tr></table>
    <div class="section">Comentário</div><table class="grid"><tr><td>{{ $demanda->comentario ?: 'Sem observações.' }}</td></tr></table>
    <div class="section">Checklists</div>
    <table class="grid"><thead><tr><th>Checklist</th><th>Itens</th><th>Concluídos</th></tr></thead><tbody>@forelse($demanda->checklists as $checklist)<tr><td>{{ $checklist->titulo ?? $checklist->nome ?? 'Checklist' }}</td><td>{{ $checklist->itens->count() }}</td><td>{{ $checklist->itens->where('feito', true)->count() }}</td></tr>@empty<tr><td colspan="3">Nenhum checklist cadastrado.</td></tr>@endforelse</tbody></table>
</div>
@endsection
