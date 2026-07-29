@extends('layouts.print')

@section('content')
    <style>
        /* CSS DE IMPRESSÃO */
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
            text-transform: uppercase; font-size: 7.5px; border-bottom: 1px solid #e2e8f0;
        }
        .table-clean td { padding: 6px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }

        .table-financeira { width: 100%; border: 1px solid #e2e8f0; margin: 10px 0; border-collapse: collapse; }
        .table-financeira td { padding: 10px; border: 1px solid #e2e8f0; text-align: center; width: 33.3%; }

        .label-sm { font-size: 8px; color: #64748b; text-transform: uppercase; font-weight: 700; display: block; }
        .value-md { font-size: 10px; font-weight: 700; color: #1e293b; display: block; }

        .group-title {
            font-size: 9px; font-weight: 800; color: #1e40af; background: #f8fafc;
            padding: 5px 10px; margin-top: 10px; border-left: 3px solid #1e40af;
        }
    </style>

    <div class="container py-2">
        {{-- BOTÕES DE AÇÃO --}}
        <div class="no-print mb-4 d-flex justify-content-between align-items-center bg-light p-3 border rounded shadow-sm">
            <button onclick="window.history.back()" class="btn btn-sm btn-outline-secondary px-4">Voltar</button>
            <button onclick="window.print()" class="btn btn-sm btn-primary px-4">Imprimir Ficha de Medição</button>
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
                        </h4>                        <span class="text-secondary fw-bold small">Dossiê Técnico de Medição</span>
                    </div>
                </div>
                <div class="text-end text-muted small">
                    <span class="d-block fw-bold text-dark">{{ $medicao->numero }}ª MEDIÇÃO</span>
                    Competência: {{ $medicao->competencia }}
                </div>
            </div>

            {{-- 01. IDENTIFICAÇÃO DA OBRA E CONTRATO --}}
            <div class="section-header">01. Identificação do Vínculo</div>
            <table class="table-clean">
                <tr>
                    <td colspan="2">
                        <span class="label-sm">Objeto da Obra</span>
                        <span class="value-md">{{ $medicao->obra->objeto ?? '—' }}</span>
                    </td>
                </tr>
                <tr>
                    <td style="width: 70%">
                        <span class="label-sm">Empresa Contratada / Executora</span>
                        <span class="value-md">{{ $medicao->contrato->empresa->nome ?? '—' }}</span>
                    </td>
                    <td style="width: 30%">
                        <span class="label-sm">Instrumento Contratual</span>
                        <span class="value-md text-primary">Nº {{ $medicao->contrato->numero ?? '—' }}</span>
                    </td>
                </tr>
            </table>

            {{-- 02. PERÍODO E EXECUÇÃO --}}
            <div class="section-header">02. Cronograma de Execução</div>
            <table class="table-clean">
                <tr>
                    <td><span class="label-sm">Data Início</span><span class="value-md">{{ $medicao->data_inicio?->format('d/m/Y') ?? '—' }}</span></td>
                    <td><span class="label-sm">Data Fim</span><span class="value-md">{{ $medicao->data_fim?->format('d/m/Y') ?? '—' }}</span></td>
                    <td><span class="label-sm">Status</span><span class="value-md text-uppercase">{{ $medicao->status_medicao }}</span></td>
                    <td><span class="label-sm">Ordem de Serviço</span><span class="value-md">{{ $medicao->ordemServico->numero ?? '—' }}</span></td>
                </tr>
            </table>

            {{-- 03. RESUMO FINANCEIRO --}}
            <div class="section-header">03. Demonstrativo de Valores</div>
            <table class="table-financeira">
                <tr>
                    <td style="background-color: #f8fafc;">
                        <span class="label-sm">Valor Bruto Medido</span>
                        <span class="value-md text-primary" style="font-size: 13px;">R$ {{ number_format($valorMedido, 2, ',', '.') }}</span>
                    </td>
                    <td>
                        <span class="label-sm">Total Quitado</span>
                        <span class="value-md text-success">R$ {{ number_format($valorPago, 2, ',', '.') }}</span>
                    </td>
                    <td>
                        <span class="label-sm">Saldo Pendente</span>
                        <span class="value-md text-danger">R$ {{ number_format($valorMedido - $valorPago, 2, ',', '.') }}</span>
                    </td>
                </tr>
            </table>

            {{-- 04. PLANILHA DE ITENS (Onde deu o erro anteriormente) --}}
            <div class="section-header">04. Planilha de Itens Medidos</div>
            <table class="table-clean">
                <thead>
                <tr style="background: #f8fafc;">
                    <th style="width: 80px;">Código</th>
                    <th>Descrição do Serviço</th>
                    <th style="width: 50px;" class="text-center">UND</th>
                    <th style="width: 70px;" class="text-center">QTD</th>
                    <th style="width: 90px;" class="text-end">Unitário</th>
                    <th style="width: 100px;" class="text-end">Subtotal</th>
                </tr>
                </thead>
                <tbody>
                @forelse($medicao->itens as $item)
                    <tr>
                        <td class="fw-bold">{{ $item->codigo }}</td>
                        <td style="font-size: 8.5px;">{{ $item->descricao }}</td>
                        <td class="text-center">{{ $item->unidade }}</td>
                        <td class="text-center">{{ number_format($item->quantidade, 3, ',', '.') }}</td>
                        <td class="text-end">R$ {{ number_format($item->valor_unitario, 2, ',', '.') }}</td>
                        <td class="text-end fw-bold">R$ {{ number_format($item->valor_total, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-3 text-muted">Planilha de itens não disponível para esta medição.</td></tr>
                @endforelse
                </tbody>
            </table>

            {{-- 05. FLUXO DE PAGAMENTOS --}}
            <div class="section-header">05. Fluxo de Pagamentos e Desembolsos</div>
            <table class="table-clean">
                <thead>
                <tr>
                    <th style="width: 15%">Data</th>
                    <th style="width: 20%">Tipo</th>
                    <th>Observação / Referência</th>
                    <th style="width: 20%" class="text-end">Valor Pago</th>
                </tr>
                </thead>
                <tbody>
                @forelse($medicao->pagamentos as $pag)
                    <tr>
                        <td>{{ $pag->data_pagamento?->format('d/m/Y') }}</td>
                        <td class="text-uppercase small">{{ $pag->tipo_pagamento ?? 'N/D' }}</td>
                        <td class="text-muted small">{{ $pag->observacao ?? '—' }}</td>
                        <td class="text-end fw-bold text-success">R$ {{ number_format($pag->valor_pago, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center py-2 text-muted">Nenhum pagamento registrado.</td></tr>
                @endforelse
                </tbody>
            </table>

            {{-- 06. ANEXOS E ARQUIVOS --}}
            <div class="row">
                <div class="col-8">
                    <div class="group-title">Observações Complementares</div>
                    <div class="p-2 border rounded mt-1 small" style="min-height: 50px;">
                        {{ $medicao->observacao ?? 'Sem observações.' }}
                    </div>
                </div>
                <div class="col-4">
                    <div class="group-title">Documentos Digitais</div>
                    <table class="table-clean">
                        @forelse($medicao->arquivos as $arq)
                            <tr><td style="font-size: 8px;">📁 {{ $arq->nome }}</td></tr>
                        @empty
                            <tr><td class="text-muted small">Sem anexos.</td></tr>
                        @endforelse
                    </table>
                </div>
            </div>

            {{-- ASSINATURAS --}}
            <div class="mt-5 pt-5">
                <div class="d-flex justify-content-around text-center">
                    <div style="width: 220px; border-top: 1px solid #333; padding-top: 5px;">
                        <span class="fw-bold small d-block">FISCAL DA OBRA</span>
                        <small>Responsável Técnico Prefeitura</small>
                    </div>
                    <div style="width: 220px; border-top: 1px solid #333; padding-top: 5px;">
                        <span class="fw-bold small d-block">CONTRATADA</span>
                        <small>Representante Legal / Engenheiro</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
