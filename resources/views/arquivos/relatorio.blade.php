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
        @page { size: A4; margin: 12mm; }

        body * { visibility: hidden; }
        #print-area { position: absolute; top: 0; left: 0; width: 100%; }
        #print-area, #print-area * { visibility: visible; }

        .no-print { display: none !important; }
    }
</style>

@php
    use Illuminate\Support\Carbon;
    $fmtDate = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y H:i') : '—';
@endphp

{{-- Ações --}}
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

        {{-- Cabeçalho topo --}}
        <div class="d-flex justify-content-between small text-muted mb-2">
            <span>{{ now()->format('d/m/Y, H:i') }}</span>
            <span>SG-Obras</span>
        </div>

        {{-- Cabeçalho institucional --}}
        <div class="text-center mb-2">
            @if(!empty($municipio?->foto))
                <img src="{{ asset('storage/'.$municipio->foto) }}"
                     alt="Logo"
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
            <div class="doc-title">Relatório de Arquivos</div>

            @if($tag)
                <div class="text-muted">Filtro: {{ $tag }}</div>
            @else
                <div class="text-muted">Listagem geral</div>
            @endif
        </div>

        {{-- Resumo --}}
        <div>
            <div class="section-title">Resumo</div>
            <p class="mb-1"><strong>Total de arquivos:</strong> {{ $arquivos->count() }}</p>
        </div>

        {{-- Tabela clean --}}
        <div>
            <div class="section-title">Lista de Arquivos</div>

            <table class="table-clean">
                <thead>
                    <tr>
                        <th style="width: 32%;">Nome</th>
                        <th style="width: 20%;">Tipo</th>
                        <th style="width: 16%;">Tamanho</th>
                        <th style="width: 16%;">Data</th>
                        <th>Tag</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($arquivos as $arq)
                        @php
                            $ext  = strtolower(pathinfo($arq->nome, PATHINFO_EXTENSION));
                            $mime = strtolower($arq->mime ?? '');

                            $tipo = 'Arquivo';
                            if (str_contains($mime, 'image'))          $tipo = 'Imagem';
                            elseif ($ext === 'pdf')                   $tipo = 'PDF';
                            elseif (in_array($ext, ['doc','docx']))   $tipo = 'Documento';
                            elseif (in_array($ext, ['xls','xlsx','csv'])) $tipo = 'Planilha';

                            $size = $arq->tamanho
                                        ? number_format($arq->tamanho / 1024, 1, ',', '.') . ' KB'
                                        : '—';
                        @endphp

                        <tr>
                            <td>{{ $arq->nome }}</td>
                            <td>{{ $tipo }}</td>
                            <td>{{ $size }}</td>
                            <td>{{ $fmtDate($arq->created_at) }}</td>
                            <td>{{ $arq->tag ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-3">Nenhum arquivo encontrado.</td>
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
