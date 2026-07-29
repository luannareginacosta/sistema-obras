@extends('layouts.template')

@section('content')
<style>
    .document-wrapper {
        max-width: 820px;
        margin: 0 auto;
        background: #ffffff;
        padding: 24px 18px;
        font-size: 13px;
        line-height: 1.4;
    }

    .doc-title {
        font-size: 18px;
        font-weight: 700;
        text-transform: uppercase;
        margin-bottom: 2px;
        letter-spacing: .05em;
    }

    .section-title {
        font-size: 13px;
        font-weight: 600;
        text-transform: uppercase;
        margin-top: 18px;
        margin-bottom: 4px;
    }

    table.table-clean {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }

    table.table-clean th {
        text-align: left;
        border-bottom: 1px solid #ccc;
        padding: 6px 4px;
        font-weight: 600;
        background: #f8f8f8;
    }

    table.table-clean td {
        border-bottom: 1px solid #e6e6e6;
        padding: 6px 4px;
    }

    @media print {
        @page {
            size: A4;
            margin: 12mm;
        }

        body * {
            visibility: hidden;
        }

        #print-area {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            padding: 0;
        }

        #print-area, #print-area * {
            visibility: visible;
        }

        .no-print {
            display: none !important;
        }
    }
</style>

@php
    use Illuminate\Support\Carbon;

    $fmtDate = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';

    $statusMap = [
        'cadastrado'   => 'Cadastrada',
        'em_andamento' => 'Em andamento',
        'concluido'    => 'Concluída',
        'pausado'      => 'Em pausa',
    ];

    $totalDemandas = $demandas->count();
@endphp

{{-- Barra de ações --}}
<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <button type="button" class="btn btn-light border" onclick="window.history.back()">
        <i class="material-symbols-outlined me-1">arrow_back</i> Voltar
    </button>

    <button type="button" class="btn btn-outline-primary" onclick="window.print()">
        <i class="material-symbols-outlined me-1">print</i> Imprimir
    </button>
</div>

<div id="print-area">
    <div class="document-wrapper">

        {{-- Linha superior --}}
        <div class="d-flex justify-content-between small text-muted mb-2">
            <span>{{ now()->format('d/m/Y, H:i') }}</span>
            <span>SG-Obras</span>
        </div>

        {{-- Cabeçalho institucional --}}
        <div class="text-center mb-2">
            @if(!empty($municipio?->foto))
                <img src="{{ asset('storage/'.$municipio->foto) }}"
                     alt="Brasão"
                     style="max-height: 80px;">
            @endif

            <div class="fw-semibold mt-1">
                PREFEITURA MUNICIPAL DE {{ strtoupper($municipio->nome ?? '_______') }}
            </div>

            @if(!empty($municipio?->endereco))
                <div class="small mt-1">{{ $municipio->endereco }}</div>
            @endif

            <div class="small text-muted">
                @if($municipio?->cnpj) CNPJ: {{ $municipio->cnpj }} @endif
                @if($municipio?->telefone) — Tel: {{ $municipio->telefone }} @endif
                @if($municipio?->site) — Site: {{ $municipio->site }} @endif
            </div>
        </div>

        <hr class="my-3">

        {{-- Título --}}
        <div class="text-center mb-3">
            <div class="doc-title">Relatório Geral de Demandas</div>
            <div class="text-muted">Listagem consolidada das demandas cadastradas</div>
        </div>

        {{-- Resumo --}}
        <div>
            <div class="section-title">Resumo</div>

            <p class="mb-1">
                <strong>Total de demandas:</strong> {{ $totalDemandas }}
            </p>

            @php
                $porStatus = $demandas
                    ->groupBy(fn($d) => strtolower($d->status ?? 'indefinido'))
                    ->map->count();
            @endphp

            <p class="mb-0">
                <strong>Por status:</strong>
                @foreach($porStatus as $st => $qt)
                    @php
                        $label = $statusMap[$st] ?? ucfirst(str_replace('_',' ',$st));
                    @endphp
                    <span class="me-2">
                        {{ $label }}: {{ $qt }}
                    </span>
                @endforeach
            </p>
        </div>

        {{-- Tabela clean --}}
        <div>
            <div class="section-title">Lista de demandas</div>

            <table class="table-clean">
                <thead>
                    <tr>
                        <th style="width: 26%;">Descrição</th>
                        <th style="width: 16%;">Vínculo</th>
                        <th style="width: 18%;">Responsável</th>
                        <th style="width: 12%;">Cadastro</th>
                        <th style="width: 12%;">Início</th>
                        <th style="width: 8%;">Prazo</th>
                        <th style="width: 8%;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($demandas as $d)
                        @php
                            $stKey   = strtolower($d->status ?? '');
                            $stLabel = $statusMap[$stKey] ?? ucfirst(str_replace('_',' ',$stKey));
                        @endphp
                        <tr>
                            {{-- Descrição (objeto) --}}
                            <td>
                                {{ \Illuminate\Support\Str::limit($d->objeto ?? '—', 80) }}
                            </td>

                            {{-- Vínculo --}}
                            <td>
                                @if($d->vinculo_tipo === 'convenio' && $d->convenio)
                                    Convênio {{ $d->convenio->numero }}
                                @elseif($d->vinculo_tipo && $d->vinculo_id)
                                    {{ ucfirst($d->vinculo_tipo) }} #{{ $d->vinculo_id }}
                                @else
                                    —
                                @endif
                            </td>

                            {{-- Responsável --}}
                            <td>{{ optional($d->responsavel)->nome ?? '—' }}</td>

                            {{-- Datas --}}
                            <td>{{ $fmtDate($d->data_cadastro) }}</td>
                            <td>{{ $fmtDate($d->data_inicio) }}</td>

                            {{-- Prazo / sistemático --}}
                            <td>
                                {{ $d->sistematico ? $d->sistematico.'d' : '—' }}
                            </td>

                            {{-- Status --}}
                            <td>{{ $stLabel }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Nenhuma demanda encontrada com os filtros informados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Rodapé --}}
        <div class="text-center small text-muted mt-4 pt-2 border-top">
            Relatório gerado pelo SG-Obras em {{ now()->format('d/m/Y, H:i') }}
        </div>

    </div>
</div>
@endsection
