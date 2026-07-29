@extends('layouts.print')

@section('content')
    @php
        use Illuminate\Support\Str;
        use Carbon\Carbon;

        $fmtMoney = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
        $fmtDate  = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';

        // Limpa emojis e símbolos das labels das situações
        $cleanLabel = fn($s) => preg_replace('/^[\p{So}\p{Sk}\p{Sm}\p{Sc}\p{Cn}]+\s*/u', '', (string)$s);
    @endphp

    {{-- CABEÇALHO INSTITUCIONAL --}}
    <div class="text-center mb-4">
        @if(!empty($municipio?->foto))
            <img src="{{ asset('storage/'.$municipio->foto) }}" alt="Logo" style="max-height: 80px;" class="mb-2">
        @endif

        <h5 class="fw-bold mb-1">PREFEITURA MUNICIPAL DE {{ strtoupper($municipio->nome ?? 'Sua Cidade') }}</h5>
        <div class="small text-muted mb-1">
            @if($municipio?->cnpj) CNPJ: {{ $municipio->cnpj }} @endif
            @if($municipio?->endereco) | {{ $municipio->endereco }} @endif
        </div>
        <hr class="my-3" style="border-top: 2px solid #000;">
        <h4 class="fw-bold text-uppercase" style="letter-spacing: 1px;">Relatório Gerencial de Obras e Projetos</h4>
        <p class="text-muted small">Gerado em {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    {{-- RESUMO FINANCEIRO DO FILTRO --}}
    <div class="row mb-4">
        <div class="col-12">
            <div class="p-3 bg-light border rounded">
                <div class="row text-center">
                    <div class="col-md-4">
                        <small class="text-uppercase fw-bold text-secondary">Total de Registros</small>
                        <div class="fs-5 fw-bold">{{ $obras->count() }}</div>
                    </div>
                    <div class="col-md-4">
                        <small class="text-uppercase fw-bold text-secondary">Investimento Total</small>
                        <div class="fs-5 fw-bold text-primary">{{ $fmtMoney($obras->sum('valor_contrato')) }}</div>
                    </div>
                    <div class="col-md-4">
                        <small class="text-uppercase fw-bold text-secondary">Total Executado</small>
                        <div class="fs-5 fw-bold text-success">{{ $fmtMoney($obras->sum('valor_executado')) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- TABELA DE DADOS --}}
    <table class="table-clean">
        <thead>
        <tr>
            <th style="width: 40%;">Objeto / Detalhes</th>
            <th style="width: 20%;">Vínculos</th>
            <th style="width: 15%;">Situação</th>
            <th style="width: 25%; text-align: right;">Financeiro / Progresso</th>
        </tr>
        </thead>
        <tbody>
        @forelse($obras as $obra)
            @php
                $isProjeto = ($obra->VProjeto == 'S');
                $valContrato = (float)($obra->valor_contrato ?? 0);
                $valExec = (float)($obra->valor_executado ?? 0);
                $percent = $valContrato > 0 ? (($valExec / $valContrato) * 100) : 0;

                // Busca a configuração da situação ou usa padrão
                $sitCfg = $situacoesMap[$obra->situacao] ?? ['label' => $obra->situacao];
                $labelPura = $cleanLabel($sitCfg['label']);
            @endphp
            <tr>
                <td>
                    <div class="fw-bold mb-1" style="font-size: 13px;">
                        <span class="text-primary">[{{ $isProjeto ? 'PROJETO' : 'OBRA' }}]</span>
                        {{ $obra->secretaria->sigla ?? 'SEC' }}
                    </div>
                    <div class="text-dark" style="line-height: 1.2;">{{ $obra->objeto }}</div>
                    @if($obra->enderecoPrincipal)
                        <div class="text-muted mt-1" style="font-size: 10px;">
                            📍 {{ $obra->enderecoPrincipal->logradouro }}, {{ $obra->enderecoPrincipal->bairro }}
                        </div>
                    @endif
                </td>
                <td>
                    @if($obra->convenio_id)
                        <div class="mb-1"><strong>CNV:</strong> {{ $obra->convenio->numero }}</div>
                    @endif
                    @if($obra->licitacao_id)
                        <div><strong>LIC:</strong> {{ $obra->licitacao->numero_processo }}</div>
                    @endif
                    @if(!$obra->convenio_id && !$obra->licitacao_id)
                        <span class="text-muted">Sem vínculos</span>
                    @endif
                </td>
                <td>
                        <span class="badge-situacao border px-2 py-1 text-uppercase" style="font-size: 10px;">
                            {{ $labelPura }}
                        </span>
                </td>
                <td style="text-align: right;">
                    <div class="fw-bold">{{ $fmtMoney($valContrato) }}</div>
                    <div class="text-muted small">Executado: {{ $fmtMoney($valExec) }}</div>
                    <div class="fw-bold mt-1 {{ $percent >= 100 ? 'text-success' : 'text-primary' }}">
                        {{ number_format($percent, 1, ',', '.') }}% concluído
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="text-center py-5 text-muted">Nenhuma obra encontrada para os filtros aplicados.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    {{-- RODAPÉ DE AUTENTICAÇÃO --}}
    <div class="mt-5 pt-4">
        <div class="row">
            <div class="col-6 text-center">
                <div style="border-top: 1px solid #000; width: 80%; margin: 0 auto;" class="mt-4"></div>
                <p class="small text-uppercase mt-2">Responsável Técnico / Fiscal</p>
            </div>
            <div class="col-6 text-center">
                <div style="border-top: 1px solid #000; width: 80%; margin: 0 auto;" class="mt-4"></div>
                <p class="small text-uppercase mt-2">Secretaria Municipal</p>
            </div>
        </div>
        <div class="text-center mt-5 small text-muted">
            Este documento é uma listagem oficial extraída do Sistema SG-Obras em {{ now()->format('d/m/Y \à\s H:i') }}.
        </div>
    </div>
@endsection
