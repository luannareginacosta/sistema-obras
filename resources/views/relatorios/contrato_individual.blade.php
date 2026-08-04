@extends('layouts.print')

@section('content')
    <style>
        /* CSS DE IMPRESSÃO - MINIMALISTA E SÓBRIO */
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; font-family: "Arial", sans-serif; font-size: 9px; }
            @page { size: A4 portrait; margin: 1cm; }
            .section-header { border-bottom: 2px solid #1e40af !important; color: #1e40af !important; -webkit-print-color-adjust: exact; }
        }

        .document-wrapper { background: #fff; color: #333; }

        .section-header {
            color: #1e40af; padding: 12px 0 5px 0; font-weight: 800;
            text-transform: uppercase; font-size: 10px; border-bottom: 2px solid #1e40af;
            margin-bottom: 8px; letter-spacing: 0.5px; margin-top: 15px;
        }

        .table-clean { width: 100%; border-collapse: collapse; font-size: 9px; margin-bottom: 12px; }
        .table-clean th {
            text-align: left; padding: 6px; color: #64748b;
            text-transform: uppercase; font-size: 8px; border-bottom: 1px solid #e2e8f0;
        }
        .table-clean td { padding: 6px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }

        .table-financeira { width: 100%; border: 1px solid #e2e8f0; margin: 10px 0; border-collapse: collapse; }
        .table-financeira td { padding: 8px; border: 1px solid #e2e8f0; text-align: center; width: 25%; }

        .label-sm { font-size: 8px; color: #64748b; text-transform: uppercase; font-weight: 700; display: block; }
        .value-md { font-size: 10px; font-weight: 700; color: #1e293b; display: block; }

        .group-title {
            font-size: 9px; font-weight: 800; color: #1e40af; background: #f8fafc;
            padding: 5px 10px; margin-top: 10px; border-left: 3px solid #1e40af;
        }

        .text-success-custom { color: #16a34a; font-weight: 700; }
        .text-danger-custom { color: #dc2626; font-weight: 700; }
    </style>

    <div class="container py-2">
        {{-- BOTÕES DE AÇÃO (SOMENTE TELA) --}}
        <div class="no-print mb-4 d-flex justify-content-between align-items-center">
            <button onclick="window.history.back()" class="btn btn-sm btn-outline-secondary px-4">Voltar</button>
            <a href="{{ request()->fullUrlWithQuery(['acao' => 'pdf']) }}" class="btn btn-sm btn-primary px-4">Baixar PDF</a>
        </div>

        <div class="document-wrapper">
            {{-- CABEÇALHO INSTITUCIONAL --}}
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-4">
                <div class="d-flex align-items-center">
                    @php
                        // 1. Buscamos os dados da base ativa via ID da sessão (mesma lógica do seu footer)
                        $clienteIdAtivo = session('cliente_id');
                        $baseDoc = \App\Models\Cliente::find($clienteIdAtivo) ?? \App\Models\Cliente::first();
                    @endphp

                    {{-- 2. Verificação robusta: Existe o registro? Existe o caminho do arquivo? O arquivo físico existe no storage? --}}
                    @if($baseDoc && $baseDoc->logo && \Illuminate\Support\Facades\Storage::disk('public')->exists($baseDoc->logo))
                        <img src="{{ asset('storage/' . $baseDoc->logo) }}"
                             alt="Logotipo {{ $baseDoc->nome }}"
                             style="max-height: 60px; width: auto; object-fit: contain;"
                             class="me-3">
                    @else
                        {{-- Fallback: Caso não tenha logo, podemos exibir um ícone padrão ou apenas um espaçamento --}}
                        <div class="me-3 text-primary">
                            <i class="fas fa-city fa-2x"></i>
                        </div>
                    @endif
                    <div>
                        <h4 class="mb-0 fw-bold text-primary" style="letter-spacing: -0.5px;">
                            {{ session('cliente_nome', $municipio->nome ?? 'Município') }}
                        </h4>                        <span class="text-secondary fw-bold small">Dossiê de Execução Contratual - SG-OBRAS</span>
                    </div>
                </div>
                <div class="text-end text-muted small">
                    <span class="d-block fw-bold text-dark">CONTRATO Nº: {{ $contrato->numero }}</span>
                    Gerado em: {{ now()->format('d/m/Y H:i') }}
                </div>
            </div>

            {{-- 01. IDENTIFICAÇÃO E CONTRATADA --}}
            {{-- 01. IDENTIFICAÇÃO E CONTRATADA --}}
            <div class="section-header">01. Identificação e Contratada</div>

            @php
                // Pega o agente direto do relacionamento 'empresa' que definimos no Model
                $agente = $contrato->empresa;
                $objetoObra = $contrato->obra->objeto ?? 'Objeto não detalhado na obra';
            @endphp

            <table class="table-clean">
                <tr>

                    <td style="width: 30%">
                        <span class="label-sm">Situação do Contrato</span>
                        <span class="value-md">{!! $contrato->situacao_badge !!}</span>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" class="bg-light-subtle">
                        <span class="label-sm">Objeto Detalhado</span>
                        <div class="fw-bold text-dark" style="font-size: 10px; line-height: 1.4;">
                            {{ $objetoObra }}
                        </div>
                    </td>
                </tr>
            </table>

            {{-- 02. VIGÊNCIA E CRONOGRAMA --}}
            <div class="section-header">02. Vigência e Prazos</div>
            <table class="table-clean">
                <tr>
                    <td><span class="label-sm">Início da Vigência</span><span class="value-md">{{ $contrato->data_inicio?->format('d/m/Y') ?? '—' }}</span></td>
                    <td><span class="label-sm">Fim da Vigência</span><span class="value-md">{{ $contrato->data_fim?->format('d/m/Y') ?? '—' }}</span></td>
                    <td><span class="label-sm">Prazo Total</span><span class="value-md">{{ $contrato->duracao_dias }} Dias</span></td>
                    <td><span class="label-sm">Execução</span><span class="value-md">{{ $contrato->tipo_execucao_label }}</span></td>
                </tr>
            </table>

            {{-- 03. COMPOSIÇÃO FINANCEIRA --}}
            <div class="section-header">03. Equilíbrio Financeiro e Execução</div>
            <table class="table-financeira">
                <tr>
                    <td><span class="label-sm">Valor Inicial</span><span class="value-md">R$ {{ number_format($valorInicial, 2, ',', '.') }}</span></td>
                    <td><span class="label-sm">Total Aditivos</span><span class="value-md text-success-custom">+ R$ {{ number_format($totalAditivos, 2, ',', '.') }}</span></td>
                    <td style="background-color: #f8fafc;"><span class="label-sm fw-bold">Valor Global Atual</span><span class="value-md fw-bold">R$ {{ number_format($valorAtualizado, 2, ',', '.') }}</span></td>
                </tr>
                <tr>
                    <td><span class="label-sm">Total Medido</span><span class="value-md text-primary">R$ {{ number_format($totalMedido, 2, ',', '.') }}</span></td>
                    <td><span class="label-sm">Total Pago</span><span class="value-md text-success-custom">R$ {{ number_format($totalPago, 2, ',', '.') }}</span></td>
                    <td><span class="label-sm">Saldo a Executar</span><span class="value-md text-danger-custom">R$ {{ number_format($saldoRemanescente, 2, ',', '.') }}</span></td>
                    <td style="background-color: #f1f5f9;"><span class="label-sm">% Execução Real</span><span class="value-md">{{ number_format($percentualExecucao, 2, ',', '.') }}%</span></td>
                </tr>
            </table>

            {{-- 04. VINCULAÇÕES INSTITUCIONAIS --}}
            <div class="section-header">04. Vinculações (Licitação e Convênio)</div>
            <table class="table-clean">
                <thead>
                <tr>
                    <th style="width: 33%">Processo Licitatório</th>
                    <th style="width: 33%">Obra Relacionada</th>
                    <th style="width: 34%">Convênio Originário</th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>{{ $contrato->licitacao->numero ?? '—' }} <br><small class="text-muted">{{ $contrato->licitacao->modalidade ?? '' }}</small></td>
                    <td>{{ $contrato->obra->nome ?? '—' }}</td>
                    <td>
                        @if($contrato->obra && $contrato->obra->convenio)
                            <span class="fw-bold">{{ $contrato->obra->convenio->numero }}</span><br>
                            <small class="text-muted">{{ $contrato->obra->convenio->concedente->sigla ?? '' }}</small>
                        @else
                            <span class="text-muted">RECURSOS PRÓPRIOS</span>
                        @endif
                    </td>
                </tr>
                </tbody>
            </table>

            {{-- 05. MEDIÇÕES --}}
            <div class="section-header">05. Histórico de Medições Realizadas</div>
            <table class="table-clean">
                <thead>
                <tr>
                    <th style="width: 10%">Nº</th>
                    <th style="width: 25%">Período</th>
                    <th style="width: 20%">Nota Fiscal</th>
                    <th style="width: 18%">Pagamentos</th>
                    <th style="width: 18%" class="text-end">Valor Medido</th>
                    <th style="width: 18%" class="text-end">Valor Pago</th>
                </tr>
                </thead>
                <tbody>
                @forelse($contrato->medicoes as $med)
                    <tr>
                        <td class="fw-bold">{{ $med->numero }}ª</td>
                        <td>{{ $med->periodo ?? '—' }}</td>
                        <td>{{ $med->nota_fiscal ?? '—' }}</td>
                        <td>{{ $med->pagamentos->pluck('data_pagamento')->filter()->map(fn ($data) => \Carbon\Carbon::parse($data)->format('d/m/Y'))->join(', ') ?: 'Pendente' }}</td>
                        <td class="text-end fw-bold">R$ {{ number_format($med->valor_medicao, 2, ',', '.') }}</td>
                        <td class="text-end fw-bold text-success">R$ {{ number_format($med->pagamentos->sum('valor_pago'), 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-3 text-muted">Nenhuma medição processada até o momento.</td></tr>
                @endforelse
                </tbody>
            </table>

            {{-- 06. ADITIVOS --}}
            <div class="section-header">06. Termos Aditivos e Apostilamentos</div>
            <table class="table-clean">
                <thead>
                <tr>
                    <th style="width: 10%">Nº</th>
                    <th style="width: 15%">Data Assin.</th>
                    <th style="width: 20%">Tipo</th>
                    <th style="width: 30%">Subtipo/Motivo</th>
                    <th style="width: 25%" class="text-end">Valor Aditivado</th>
                </tr>
                </thead>
                <tbody>
                @forelse($contrato->aditivos as $adi)
                    <tr>
                        <td class="fw-bold">{{ $adi->numero }}</td>
                        <td>{{ $adi->data_assinatura?->format('d/m/Y') }}</td>
                        <td>{{ $adi->tipo }}</td>
                        <td>{{ $adi->subtipo->nome ?? '—' }}</td>
                        <td class="text-end fw-bold">R$ {{ number_format($adi->acrescimo_global, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-3 text-muted">Nenhum aditivo registrado para este contrato.</td></tr>
                @endforelse
                </tbody>
            </table>

            {{-- 07. DEMANDAS E REPOSITÓRIO --}}
            <div class="row">
                <div class="col-6">
                    <div class="group-title">Ocorrências / Demandas Vinculadas</div>
                    <table class="table-clean">
                        @forelse($contrato->demandas as $dem)
                            <tr>
                                <td>
                                    <span class="fw-bold">{{ $dem->objeto ?? $dem->titulo }}</span><br>
                                    <small class="text-muted">Responsável: {{ $dem->responsavel->nome ?? 'N/D' }} | Status: {{ $dem->status }}</small>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="text-muted small">Sem demandas ativas para este contrato.</td></tr>
                        @endforelse
                    </table>
                </div>
                <div class="col-6">
                    <div class="group-title">Arquivos e Documentos Digitais</div>
                    <table class="table-clean">
                        @forelse($arquivos as $arq)
                            <tr>
                                <td>
                                    <span class="fw-bold">{{ $arq->nome }}</span><br>
                                    <small class="text-muted">Ref: {{ strtoupper($arq->tag) }} | Anexado em: {{ $arq->created_at->format('d/m/Y') }}</small>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="text-muted small">Nenhum documento anexado ao repositório digital.</td></tr>
                        @endforelse
                    </table>
                </div>
            </div>

            {{-- ESPAÇO PARA ASSINATURAS --}}
            <div class="mt-5 pt-5 text-center">
                <div class="d-flex justify-content-around">
                    <div style="width: 250px; border-top: 1px solid #333; padding-top: 5px;">
                        <span class="small fw-bold d-block text-uppercase">Fiscal do Contrato / Gestor</span>
                        <small class="text-muted">Assinatura e Carimbo</small>
                    </div>
                    <div style="width: 250px; border-top: 1px solid #333; padding-top: 5px;">
                        <span class="small fw-bold d-block text-uppercase">Representante da Contratada</span>
                        <small class="text-muted">Data: ___/___/___</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
