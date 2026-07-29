@extends('layouts.print')

@section('content')
    @php
        use Illuminate\Support\Str;
        $fmtMoney = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
        $fmtDate  = fn($d) => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : '—';
    @endphp

    {{-- Cabeçalho Institucional --}}
    <div class="text-center mb-4">
        @if($municipio?->foto)
            <img src="{{ asset('storage/'.$municipio->foto) }}" style="max-height: 80px;" class="mb-2">
        @endif
        <h5 class="fw-bold mb-0">PREFEITURA MUNICIPAL DE {{ strtoupper($municipio->nome ?? 'GESTÃO MUNICIPAL') }}</h5>
        <div class="small text-muted">RELATÓRIO DE PROCESSOS LICITATÓRIOS</div>
        <hr class="my-3" style="border-top: 2px solid #000;">
    </div>

    {{-- Resumo do Relatório --}}
    <div class="row mb-4">
        <div class="col-6">
            <div class="border p-2 rounded bg-light">
                <small class="d-block text-uppercase fw-bold text-secondary">Total de Processos</small>
                <span class="fs-5 fw-bold">{{ $licitacoes->count() }}</span>
            </div>
        </div>
        <div class="col-6 text-end">
            <div class="border p-2 rounded bg-light text-end">
                <small class="d-block text-uppercase fw-bold text-secondary text-end">Valor Total Homologado</small>
                <span class="fs-5 fw-bold text-success">{{ $fmtMoney($licitacoes->sum('valor_homologado')) }}</span>
            </div>
        </div>
    </div>

    {{-- Tabela de Dados --}}
    <table class="table-clean">
        <thead>
        <tr>
            <th style="width: 15%;">Nº Processo</th>
            <th style="width: 35%;">Objeto</th>
            <th style="width: 20%;">Modalidade / Data</th>
            <th style="width: 15%;">Situação</th>
            <th style="width: 15%; text-align: right;">Vl. Homologado</th>
        </tr>
        </thead>
        <tbody>
        @forelse($licitacoes as $l)
            @php $sit = $situacoesMap[$l->situacao] ?? ['label'=>'—']; @endphp
            <tr>
                <td class="fw-bold">{{ $l->numero_processo }}</td>
                <td>
                    <div style="font-size: 11px; line-height: 1.2;">{{ $l->objeto }}</div>
                </td>
                <td>
                    <div>{{ $l->modalidade }}</div>
                    <small class="text-muted">Abertura: {{ $fmtDate($l->data_abertura) }}</small>
                </td>
                <td>
                        <span class="text-uppercase" style="font-size: 10px; font-weight: bold;">
                            {{ $sit['label'] }}
                        </span>
                </td>
                <td style="text-align: right;">
                    <strong>{{ $fmtMoney($l->valor_homologado) }}</strong>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="text-center py-4">Nenhum registro encontrado.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    {{-- Rodapé --}}
    <div class="mt-5 pt-4 text-center border-top">
        <p class="small text-muted">Relatório gerado em {{ now()->format('d/m/Y H:i') }} pelo Sistema de Gestão</p>
    </div>
@endsection
