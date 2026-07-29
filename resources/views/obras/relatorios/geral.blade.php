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
            vertical-align: top;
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

        $fmtDate  = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';
        $fmtMoney = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');

        $totalObras  = $obras->count();
        $somaContrato = (float) $obras->sum('valor_contrato');
        $somaEstimado = (float) $obras->sum('valor_estimado');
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
                <div class="doc-title">Relatório Geral de Obras</div>
                <div class="text-muted">Listagem consolidada</div>
            </div>

            {{-- Resumo --}}
            <div>
                <div class="section-title">Resumo</div>

                <p class="mb-1"><strong>Total de obras:</strong> {{ $totalObras }}</p>
                <p class="mb-1"><strong>Somatório contratado:</strong> {{ $fmtMoney($somaContrato) }}</p>
                <p class="mb-0"><strong>Somatório estimado:</strong> {{ $fmtMoney($somaEstimado) }}</p>
            </div>

            {{-- Tabela clean --}}
            <div>
                <div class="section-title">Lista de obras</div>

                <table class="table-clean">
                    <thead>
                    <tr>
                        <th style="width: 28%;">Objeto</th>
                        <th style="width: 14%;">Secretaria</th>
                        <th style="width: 12%;">Tipo</th>
                        <th style="width: 12%;">Fonte</th>
                        <th style="width: 14%;">Período</th>
                        <th style="width: 10%;" class="text-end">Contratado</th>
                        <th style="width: 10%;">Situação</th>
                    </tr>
                    </thead>

                    <tbody>
                    @foreach($obras as $o)
                        @php
                            $objFull  = $o->objeto ?? null;
                            $objShort = $objFull;
                        @endphp

                        <tr>
                            {{-- Objeto --}}
                            <td>
                                @if($objShort)
                                    <span title="{{ $objFull ?? $objShort }}">
                                        {{ \Illuminate\Support\Str::limit($objShort, 90) }}
                                    </span>
                                @else
                                    —
                                @endif
                            </td>

                            {{-- Secretaria --}}
                            <td>{{ $o->secretaria->nome ?? '—' }}</td>

                            {{-- Tipo --}}
                            <td>{{ $o->tipoObra->nome ?? '—' }}</td>

                            {{-- Fonte --}}
                            <td>{{ $o->fonteRecurso->descricao ?? '—' }}</td>

                            {{-- Período --}}
                            <td>{{ $fmtDate($o->data_inicio) }} → {{ $fmtDate($o->data_fim) }}</td>

                            {{-- Valor contratado --}}
                            <td class="text-end">{{ $fmtMoney($o->valor_contrato) }}</td>

                            {{-- Situação --}}
                            <td>{{ ucfirst(str_replace('_',' ', $o->situacao ?? '—')) }}</td>
                        </tr>
                    @endforeach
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
