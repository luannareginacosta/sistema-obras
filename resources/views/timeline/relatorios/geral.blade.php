@extends('layouts.template')

@section('content')

    <style>
        .document-wrapper {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            padding: 24px 18px;
            font-size: 13px;
            line-height: 1.45;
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
            margin-top: 20px;
            margin-bottom: 6px;
        }

        .timeline-entry {
            border-left: 3px solid #0d6efd;
            padding-left: 10px;
            margin-bottom: 18px;
        }

        .timeline-entry .title {
            font-size: 14px;
            font-weight: 600;
        }

        .timeline-entry .desc {
            font-size: 13px;
            margin: 4px 0 6px;
        }

        .timeline-entry .meta {
            font-size: 11px;
            color: #666;
        }

        /* PRINT */
        @media print {
            @page {
                size: A4;
                margin: 12mm;
            }

            body * {
                visibility: hidden !important;
            }

            #print-area, #print-area * {
                visibility: visible !important;
            }

            #print-area {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>

    @php
        use Illuminate\Support\Carbon;
        use Illuminate\Support\Str;
        Carbon::setLocale('pt_BR');

        $fmtDateTime = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y H:i') : '—';
    @endphp

    {{-- AÇÕES --}}
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <button class="btn btn-light border" onclick="window.history.back()">
            <i class="material-symbols-outlined me-1">arrow_back</i>
            Voltar
        </button>

        <button class="btn btn-outline-primary" onclick="window.print()">
            <i class="material-symbols-outlined me-1">print</i>
            Imprimir relatório
        </button>
    </div>

    <div id="print-area">
        <div class="document-wrapper">

            {{-- Linha superior --}}
            <div class="d-flex justify-content-between small text-muted mb-2">
                <span>{{ now()->format('d/m/Y H:i') }}</span>
                <span>SG-Obras</span>
            </div>

            {{-- Cabeçalho institucional --}}
            <div class="text-center mb-2">
                @if(!empty($municipio?->foto))
                    <img src="{{ asset('storage/'.$municipio->foto) }}"
                         alt="Brasão"
                         style="max-height: 75px;">
                @endif

                <div class="fw-semibold mt-1">
                    PREFEITURA MUNICIPAL DE {{ strtoupper($municipio->nome ?? '________') }}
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

            {{-- TÍTULO --}}
            <div class="text-center mb-3">
                <div class="doc-title">Relatório Geral da Timeline</div>
                <div class="text-muted">Eventos consolidados</div>
            </div>

            {{-- RESUMO --}}
            <div>
                <div class="section-title">Resumo</div>

                <p class="mb-1">
                    <strong>Total de registros:</strong> {{ $timeline->count() }}
                </p>

                @if($fTipo || $fVinculoId || $fUsuarioId || $fAcao || $fDataIni || $fDataFim || $q)
                    <p class="small text-muted mb-0">
                        <strong>Filtros aplicados:</strong>
                        @if($fTipo) Tipo={{ Str::afterLast($fTipo, '\\') }}; @endif
                        @if($fVinculoId) ID={{ $fVinculoId }}; @endif
                        @if($fUsuarioId) Usuário={{ $fUsuarioId }}; @endif
                        @if($fAcao) Ação={{ $fAcao }}; @endif
                        @if($fDataIni) De={{ $fDataIni }}; @endif
                        @if($fDataFim) Até={{ $fDataFim }}; @endif
                        @if($q) Busca="{{ $q }}"; @endif
                    </p>
                @endif
            </div>

            {{-- LISTAGEM DA TIMELINE --}}
            <div>
                <div class="section-title">Registros</div>

                @forelse($timeline as $item)
                    @php
                        $user      = $item->usuario?->name ?? 'Usuário não identificado';
                        $tipoLabel = $item->vinculo_tipo ? Str::afterLast($item->vinculo_tipo, '\\') : '—';
                        $desc      = $item->descricao ?: 'Atualização registrada.';
                    @endphp

                    <div class="timeline-entry">
                        <div class="title">
                            {{ $tipoLabel }} #{{ $item->vinculo_id }}
                            <span class="text-muted">– {{ str_replace('_',' ', $item->acao) }}</span>
                        </div>

                        <div class="desc">
                            {{ $desc }}
                        </div>

                        <div class="meta">
                            Por: {{ $user }} —
                            {{ $fmtDateTime($item->created_at) }}
                        </div>

                        @if($item->meta || $item->dados_anteriores || $item->dados_novos)
                            <pre class="small bg-light border rounded p-2 mt-1">
{{ json_encode([
    'antes'  => $item->dados_anteriores ?? null,
    'depois' => $item->dados_novos ?? null,
    'meta'   => $item->meta ?? null,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}
                        </pre>
                        @endif
                    </div>

                @empty
                    <p class="text-secondary">Nenhum registro encontrado.</p>
                @endforelse
            </div>

            {{-- RODAPÉ --}}
            <div class="text-center small text-muted mt-4 pt-2 border-top">
                Relatório gerado automaticamente pelo SG-Obras em {{ now()->format('d/m/Y H:i') }}
            </div>

        </div>
    </div>

@endsection
