@extends('layouts.template')

@section('content')

{{-- ========================= --}}
{{-- ESTILO CLEAN E IMPRESSÃO --}}
{{-- ========================= --}}
<style>
    .report-container {
        max-width: 850px;
        margin: 0 auto;
        background: #fff;
        padding: 18px 28px;
        border: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
    }

    .report-header-title {
        font-size: 18px;
        font-weight: 700;
        text-transform: uppercase;
        margin-bottom: 4px;
    }

    .report-section-title {
        font-size: 14px;
        font-weight: 600;
        margin-top: 24px;
        margin-bottom: 6px;
        text-transform: uppercase;
        border-bottom: 1px solid #ddd;
        padding-bottom: 3px;
    }

    table {
        width: 100%;
        border-collapse: collapse !important;
        font-size: 12px;
    }

    table th {
        background: #f5f5f5;
        border: 1px solid #ccc;
        padding: 6px;
        font-weight: 600;
    }

    table td {
        border: 1px solid #eee;
        padding: 6px;
    }

    .info-table th {
        width: 160px;
    }

    /* Impressão: limpa tudo e centraliza */
    @media print {

        @page {
            size: A4;
            margin: 15mm;
        }

        body * {
            visibility: hidden !important;
        }

        #print-area, #print-area * {
            visibility: visible !important;
        }

        #print-area {
            position: absolute;
            top: 0; left: 0;
            width: 100%;
            margin: 0;
        }

        .no-print {
            display: none !important;
        }
    }
</style>


@php
    $fmtDate  = fn($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '—';
    $fmtMoney = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');

    $totalEntradas = (float) $convenio->financeiro->where('tipo', 'ENTRADA')->sum('valor');
    $totalSaidas   = (float) $convenio->financeiro->where('tipo', 'SAIDA')->sum('valor');
    $saldoFinanceiro = $totalEntradas - $totalSaidas;
@endphp


{{-- ========================= --}}
{{-- BARRA DE AÇÕES (NÃO IMPRIME) --}}
{{-- ========================= --}}
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <button onclick="window.history.back()" class="btn btn-light border">
        <i class="material-symbols-outlined me-1">arrow_back</i> Voltar
    </button>

    <button onclick="window.print()" class="btn btn-outline-primary">
        <i class="material-symbols-outlined me-1">print</i> Imprimir
    </button>
</div>


{{-- ========================= --}}
{{-- INÍCIO DO RELATÓRIO --}}
{{-- ========================= --}}
<div id="print-area">
    <div class="report-container">

        {{-- Cabeçalho institucional --}}
        <div class="text-center mb-3">

            @if(!empty($municipio?->foto))
                <img src="{{ asset('storage/'.$municipio->foto) }}"
                     alt="Brasão"
                     style="max-height: 60px;"
                     class="mb-2">
            @endif

            <h5 class="mb-0 fw-semibold">
                PREFEITURA MUNICIPAL DE {{ strtoupper($municipio->nome ?? '__________') }}
            </h5>

            @if(!empty($municipio?->endereco))
                <div class="small">{{ $municipio->endereco }}</div>
            @endif

            <div class="small text-muted">
                @if($municipio?->cnpj) CNPJ: {{ $municipio->cnpj }} @endif
                @if($municipio?->telefone) — Tel: {{ $municipio->telefone }} @endif
                @if($municipio?->site) — Site: {{ $municipio->site }} @endif
            </div>
        </div>

        <hr class="my-3">

        {{-- Título --}}
        <div class="text-center mb-4">
            <div class="report-header-title">Relatório do Convênio</div>
            <div class="text-muted">Número: {{ $convenio->numero }}</div>
        </div>


        {{-- ========================= --}}
        {{-- INFORMAÇÕES GERAIS --}}
        {{-- ========================= --}}
        <div class="report-section-title">Informações gerais</div>

        <table class="clean-table info-table">
            <tr>
                <th>Concedente</th>
                <td>{{ $convenio->concedenteRotulo ?? '—' }}</td>
            </tr>
            <tr>
                <th>Objeto resumido</th>
                <td>{{ $convenio->objeto_resumido }}</td>
            </tr>
            <tr>
                <th>Vigência</th>
                <td>
                    {{ $fmtDate($convenio->vigencia_inicio) }}
                    →
                    {{ $fmtDate($convenio->vigencia_fim) }}
                </td>
            </tr>
            <tr>
                <th>Valor global</th>
                <td>{{ $fmtMoney($convenio->valor_global) }}</td>
            </tr>
            <tr>
                <th>Situação</th>
                <td>{{ ucfirst($convenio->situacao) }}</td>
            </tr>
        </table>


        {{-- ========================= --}}
        {{-- NUMERAÇÕES --}}
        {{-- ========================= --}}
        <div class="report-section-title">Numerações</div>

        @if($convenio->numeracoes->count())
        <table class="clean-table">
            <thead>
                <tr>
                    <th>Número</th>
                    <th>Descrição</th>
                </tr>
            </thead>
            <tbody>
                @foreach($convenio->numeracoes as $n)
                <tr>
                    <td>{{ $n->numero }}</td>
                    <td>{{ $n->descricao }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
            <p class="text-muted">Nenhuma numeração cadastrada.</p>
        @endif


        {{-- ========================= --}}
        {{-- LINKS --}}
        {{-- ========================= --}}
        <div class="report-section-title">Links</div>

        @if($convenio->links->count())
        <table class="clean-table">
            <thead>
                <tr>
                    <th>Descrição</th>
                    <th>URL</th>
                </tr>
            </thead>
            <tbody>
                @foreach($convenio->links as $l)
                <tr>
                    <td>{{ $l->descricao }}</td>
                    <td>{{ $l->url }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
            <p class="text-muted">Nenhum link cadastrado.</p>
        @endif


        {{-- ========================= --}}
        {{-- CRONOGRAMA --}}
        {{-- ========================= --}}
        <div class="report-section-title">Cronograma de execução</div>

        @if($convenio->cronogramas->count())
        <table class="clean-table">
            <thead>
                <tr>
                    <th>Parcela</th>
                    <th>Competência</th>
                    <th>Data prevista</th>
                    <th class="text-end">Valor previsto</th>
                    <th class="text-end">Executado</th>
                    <th class="text-end">Saldo</th>
                </tr>
            </thead>
            <tbody>
                @foreach($convenio->cronogramas as $c)
                <tr>
                    <td>{{ $c->parcela }}</td>
                    <td>{{ $c->competencia }}</td>
                    <td>{{ $fmtDate($c->data_prevista) }}</td>
                    <td class="text-end">{{ $fmtMoney($c->valor_previsto) }}</td>
                    <td class="text-end">{{ $fmtMoney($c->valor_executado) }}</td>
                    <td class="text-end">{{ $fmtMoney($c->valor_previsto - $c->valor_executado) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
            <p class="text-muted">Nenhum cronograma cadastrado.</p>
        @endif



        {{-- ========================= --}}
        {{-- ADITIVOS --}}
        {{-- ========================= --}}
        <div class="report-section-title">Aditivos</div>

        @if($convenio->aditivos->count())
        <table class="clean-table">
            <thead>
                <tr>
                    <th>Número</th>
                    <th>Data</th>
                    <th>Tipo</th>
                    <th>Status</th>
                    <th>Nova vigência fim</th>
                    <th class="text-end">Acréscimo repasse</th>
                    <th class="text-end">Acréscimo contrap.</th>
                </tr>
            </thead>
            <tbody>
                @foreach($convenio->aditivos as $ad)
                <tr>
                    <td>{{ $ad->numero }}</td>
                    <td>{{ $fmtDate($ad->data_assinatura) }}</td>
                    <td>{{ $ad->tipo }}</td>
                    <td>{{ $ad->status }}</td>
                    <td>{{ $fmtDate($ad->novo_vigencia_fim) }}</td>
                    <td class="text-end">{{ $fmtMoney($ad->acrescimo_repasse) }}</td>
                    <td class="text-end">{{ $fmtMoney($ad->acrescimo_contrapartida) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
            <p class="text-muted">Nenhum aditivo cadastrado.</p>
        @endif



        {{-- ========================= --}}
        {{-- MOVIMENTAÇÃO FINANCEIRA --}}
        {{-- ========================= --}}
        <div class="report-section-title">Movimentação financeira</div>

        @if($convenio->financeiro->count())

        <p><strong>Total de entradas:</strong> {{ $fmtMoney($totalEntradas) }}</p>
        <p><strong>Total de saídas:</strong> {{ $fmtMoney($totalSaidas) }}</p>
        <p><strong>Saldo:</strong> {{ $fmtMoney($saldoFinanceiro) }}</p>

        <table class="clean-table">
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Tipo</th>
                    <th>Conta</th>
                    <th>Fonte</th>
                    <th>Documento</th>
                    <th class="text-end">Valor</th>
                </tr>
            </thead>
            <tbody>
                @foreach($convenio->financeiro as $mov)
                <tr>
                    <td>{{ $fmtDate($mov->data) }}</td>
                    <td>{{ $mov->tipo }}</td>
                    <td>{{ $mov->conta->descricao ?? '—' }}</td>
                    <td>{{ $mov->fonte_recurso ?? $mov->fonte ?? '—' }}</td>
                    <td>{{ $mov->documento ?? '—' }}</td>
                    <td class="text-end">{{ $fmtMoney($mov->valor) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        @else
            <p class="text-muted">Nenhuma movimentação financeira cadastrada.</p>
        @endif


        {{-- ========================= --}}
        {{-- RODAPÉ --}}
        {{-- ========================= --}}
        <div class="text-center small text-muted mt-4 pt-2 border-top">
            Relatório gerado pelo SG-Obras em {{ now()->format('d/m/Y, H:i') }}
        </div>

    </div>
</div>

@endsection
