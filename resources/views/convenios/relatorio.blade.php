@extends('layouts.print')

@section('content')
    @php
        use Illuminate\Support\Str;
        use Carbon\Carbon;

        $fmtMoney   = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
        $fmtDate    = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';
        $cleanLabel = fn($s) => preg_replace('/^[\p{So}\p{Sk}\p{Sm}\p{Sc}\p{Cn}]+\s*/u', '', (string)$s);
    @endphp

    {{-- Cabeçalho Institucional --}}
    <div class="text-center mb-4">
        @if($municipio?->foto)
            <img src="{{ asset('storage/'.$municipio->foto) }}" style="max-height: 70px;" class="mb-2">
        @endif
        <h5 class="fw-bold mb-0">PREFEITURA MUNICIPAL DE {{ strtoupper($municipio->nome ?? 'GESTÃO MUNICIPAL') }}</h5>
        <div class="small text-muted text-uppercase">Relatório de Convênios e Instrumentos de Repasse</div>
        <hr class="my-3" style="border-top: 2px solid #000;">
    </div>

    {{-- Resumo dos Convênios Filtrados --}}
    <div class="row mb-4">
        <div class="col-4">
            <div class="border p-2 rounded bg-light text-center">
                <small class="d-block text-uppercase fw-bold text-secondary">Qtd Convênios</small>
                <span class="fs-5 fw-bold">{{ $convenios->count() }}</span>
            </div>
        </div>
        <div class="col-4">
            <div class="border p-2 rounded bg-light text-center">
                <small class="d-block text-uppercase fw-bold text-secondary">Valor Global Total</small>
                <span class="fs-5 fw-bold text-primary">{{ $fmtMoney($convenios->sum('valor_global')) }}</span>
            </div>
        </div>
        <div class="col-4">
            <div class="border p-2 rounded bg-light text-center">
                <small class="d-block text-uppercase fw-bold text-secondary">Total Repasse</small>
                <span class="fs-5 fw-bold text-success">{{ $fmtMoney($convenios->sum('valor_repasse')) }}</span>
            </div>
        </div>
    </div>

    {{-- Listagem Principal --}}
    <table class="table-clean">
        <thead>
        <tr>
            <th style="width: 15%;">Número</th>
            <th style="width: 35%;">Concedente / Objeto</th>
            <th style="width: 15%;">Situação</th>
            <th style="width: 20%; text-align: right;">Valores (R$)</th>
            <th style="width: 15%; text-align: right;">Vigência</th>
        </tr>
        </thead>
        <tbody>
        @forelse($convenios as $c)
            @php
                $valGlobal  = (float)$c->valor_global;
                $valRepasse = (float)$c->valor_repasse;
                $sitLabel   = $situacoesMap[$c->situacao]['label'] ?? $c->situacao;
            @endphp
            <tr>
                <td class="fw-bold">№ {{ $c->numero ?? '---' }}</td>
                <td>
                    <div class="fw-bold text-uppercase" style="font-size: 11px;">{{ $c->concedente->sigla ?? '---' }}</div>
                    <div class="text-dark" style="font-size: 11px; line-height: 1.2;">{{ $c->objeto }}</div>
                </td>
                <td>
                        <span class="text-uppercase" style="font-size: 10px; font-weight: bold;">
                            {{ $cleanLabel($sitLabel) }}
                        </span>
                </td>
                <td style="text-align: right;">
                    <div class="fw-bold">{{ $fmtMoney($valGlobal) }}</div>
                    <div class="small text-muted">Rep: {{ $fmtMoney($valRepasse) }}</div>
                </td>
                <td style="text-align: right;">
                        <span class="{{ $c->dias_para_fim < 0 ? 'text-danger fw-bold' : '' }}">
                            {{ $fmtDate($c->vigencia_fim) }}
                        </span>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="text-center py-4">Nenhum convênio encontrado para os filtros selecionados.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    {{-- Rodapé de Emissão --}}
    <div class="mt-5 pt-4 text-center border-top">
        <p class="small text-muted">Documento extraído do Sistema SG-Obras em {{ now()->format('d/m/Y H:i') }}</p>
    </div>
@endsection
