@extends('layouts.print')

@section('content')
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; font-family: "Arial", sans-serif; font-size: 10px; }
            .document-wrapper { padding: 0 !important; border: none !important; }
            @page { size: A4 portrait; margin: 1.5cm; }
            .section-header { border-bottom: 2px solid #1e40af !important; color: #1e40af !important; -webkit-print-color-adjust: exact; }
        }

        .document-wrapper { background: #fff; color: #333; }
        .section-header {
            color: #1e40af; padding: 15px 0 5px 0; font-weight: 800;
            text-transform: uppercase; font-size: 11px; border-bottom: 2px solid #1e40af;
            margin-bottom: 10px; letter-spacing: 1px; margin-top: 15px;
        }
        .table-clean { width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 15px; }
        .table-clean th { text-align: left; padding: 8px; color: #64748b; text-transform: uppercase; font-size: 8px; border-bottom: 1px solid #e2e8f0; }
        .table-clean td { padding: 8px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }

        .table-financeira { width: 100%; border: 1px solid #e2e8f0; margin: 10px 0; border-collapse: collapse; }
        .table-financeira td { padding: 12px; border: 1px solid #e2e8f0; text-align: center; width: 25%; }

        .label-sm { font-size: 8px; color: #64748b; text-transform: uppercase; font-weight: 700; display: block; }
        .value-md { font-size: 10px; font-weight: 700; color: #1e293b; }
        .group-title { font-size: 9px; font-weight: 800; color: #1e40af; background: #f8fafc; padding: 6px 10px; margin-top: 10px; border-left: 3px solid #1e40af; }
    </style>

    <div class="container py-3">
        {{-- AÇÕES --}}
        <div class="no-print mb-4 d-flex justify-content-between align-items-center bg-light p-3 border rounded shadow-sm">
            <button onclick="window.history.back()" class="btn btn-sm btn-outline-secondary px-4">Voltar</button>
            <button onclick="window.print()" class="btn btn-sm btn-primary px-4">Imprimir Dossiê</button>
        </div>

        <div class="document-wrapper">
            {{-- CABEÇALHO --}}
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
                        </h4>
                        <span class="text-secondary fw-bold small">Dossiê Técnico Consolidado da Obra</span>
                    </div>
                </div>
                <div class="text-end text-muted small">
                    Data: {{ now()->format('d/m/Y') }}
                </div>
            </div>

            {{-- 01. IDENTIFICAÇÃO E LOCALIZAÇÃO --}}
            <div class="section-header">01. Identificação e Localização</div>
            <table class="table-clean">
                <tr>
                    <td colspan="2"><span class="label-sm">Objeto da Obra</span><span class="value-md" style="font-size: 13px;">{{ $obra->objeto }}</span></td>
                </tr>
                <tr>
                    <td style="width: 50%"><span class="label-sm">Situação / Status</span><span class="value-md" style="color: {{ $obra->status_visual['color'] }}">● {{ strtoupper($obra->situacao) }}</span></td>
                    <td><span class="label-sm">Secretaria Responsável</span><span class="value-md">{{ $obra->secretaria->nome ?? '—' }}</span></td>
                </tr>
            </table>

            <div class="group-title">Endereços e Coordenadas</div>
            <table class="table-clean">
                <thead>
                <tr>
                    <th>Logradouro/Bairro</th>
                    <th>Cidade/UF</th>
                    <th class="text-center">Latitude/Longitude</th>
                    <th class="text-center">Principal</th>
                </tr>
                </thead>
                <tbody>
                @forelse($obra->enderecos as $end)
                    <tr>
                        <td>{{ $end->logradouro }}, {{ $end->numero }} - {{ $end->bairro }}</td>
                        <td>{{ $end->cidade }} / {{ $end->uf }}</td>
                        <td class="text-center">{{ $end->latitude }}, {{ $end->longitude }}</td>
                        <td class="text-center">{{ $end->principal ? 'SIM' : 'NÃO' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center py-2 text-muted">Nenhum endereço cadastrado.</td></tr>
                @endforelse
                </tbody>
            </table>

            {{-- 02. VINCULAÇÕES E CONTRATO --}}
            <div class="section-header">02. Vinculações e Dados Contratuais</div>
            <table class="table-clean">
                <tr>
                    <td style="width: 33%"><span class="label-sm">Convênio</span><span class="value-md">{{ $obra->convenio->numero ?? 'RECURSO PRÓPRIO' }}</span></td>
                    <td style="width: 33%"><span class="label-sm">Processo Licitatório</span><span class="value-md">{{ $obra->licitacao->numero_processo ?? '—' }}</span></td>
                    <td><span class="label-sm">Contrato Vigente</span><span class="value-md">{{ $contratoObra->numero ?? 'AGUARDANDO' }}</span></td>
                </tr>
                <tr>
                    <td colspan="2"><span class="label-sm">Empresa Contratada</span><span class="value-md text-primary">{{ $contratoObra->empresa->nome ?? '—' }}</span></td>
                    <td><span class="label-sm">Período Previsto</span><span class="value-md">{{ $obra->data_inicio ? $obra->data_inicio->format('d/m/Y') : '—' }} a {{ $obra->data_fim ? $obra->data_fim->format('d/m/Y') : '—' }}</span></td>
                </tr>
            </table>

            {{-- ADITIVOS --}}
            @if($contratoObra && $contratoObra->aditivos->isNotEmpty())
                <div class="group-title">Termos Aditivos ao Contrato</div>
                <table class="table-clean">
                    <thead>
                    <tr>
                        <th style="width: 20%">Nº Aditivo</th>
                        <th style="width: 60%">Objeto</th>
                        <th class="text-end" style="width: 20%">Valor</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($contratoObra->aditivos as $ad)
                        <tr>
                            <td class="fw-bold">{{ $ad->numero_aditivo }}</td>
                            <td class="text-muted">{{ $ad->objeto }}</td>
                            <td class="text-end fw-bold">R$ {{ number_format($ad->valor_aditivo, 2, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif

            {{-- 03. FINANCEIRO --}}
            <div class="section-header">03. Resumo Financeiro da Execução</div>
            <table class="table-financeira">
                <tr>
                    <td><span class="label-sm">Valor Total (c/ Aditivos)</span><span class="value-md">R$ {{ number_format($valorTotalContrato, 2, ',', '.') }}</span></td>
                    <td><span class="label-sm">Total Medido</span><span class="value-md text-info">R$ {{ number_format($valorTotalMedido, 2, ',', '.') }}</span></td>
                    <td><span class="label-sm">Total Pago</span><span class="value-md text-success">R$ {{ number_format($valorTotalPago, 2, ',', '.') }}</span></td>
                    <td><span class="label-sm text-danger">Saldo a Pagar</span><span class="value-md text-danger">R$ {{ number_format($valorTotalContrato - $valorTotalPago, 2, ',', '.') }}</span></td>
                </tr>
            </table>

            {{-- 04. MEDIÇÕES E PAGAMENTOS --}}
            <div class="section-header">04. Histórico de Medições e Pagamentos</div>
            <table class="table-clean">
                <thead>
                <tr>
                    <th>Nº</th>
                    <th>Período</th>
                    <th class="text-end">Vlr. Medido</th>
                    <th class="text-end">Vlr. Pago</th>
                    <th class="text-center">Status</th>
                </tr>
                </thead>
                <tbody>
                @forelse($medicoes as $m)
                    <tr>
                        <td class="fw-bold">{{ $m->numero }}ª</td>
                        <td>{{ $m->data_inicio->format('d/m/y') }} a {{ $m->data_fim->format('d/m/y') }}</td>
                        <td class="text-end fw-bold">R$ {{ number_format($m->valor_medicao, 2, ',', '.') }}</td>
                        <td class="text-end text-success">R$ {{ number_format($m->pagamentos->sum('valor_pago'), 2, ',', '.') }}</td>
                        <td class="text-center small">{{ $m->status_medicao }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-2 text-muted">Sem medições registradas.</td></tr>
                @endforelse
                </tbody>
            </table>

            {{-- 05. DEMANDAS --}}
            <div class="section-header">05. Demandas e Ocorrências Externas</div>
            <table class="table-clean">
                <thead>
                <tr>
                    <th style="width: 15%">Data</th>
                    <th style="width: 65%">Objeto da Demanda</th>
                    <th style="width: 20%">Status</th>
                </tr>
                </thead>
                <tbody>
                @forelse($obra->demandas as $dem)
                    <tr>
                        <td>{{ $dem->data_cadastro ? $dem->data_cadastro->format('d/m/Y') : $dem->created_at->format('d/m/Y') }}</td>
                        <td>
                            <span class="fw-bold">{{ $dem->objeto }}</span><br>
                            <small class="text-muted">{{ Str::limit($dem->comentario, 120) }}</small>
                        </td>
                        <td>{{ strtoupper($dem->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center py-2 text-muted">Sem demandas registradas.</td></tr>
                @endforelse
                </tbody>
            </table>

            {{-- 06. ARQUIVOS --}}
            <div style="page-break-before: always;"></div>
            <div class="section-header">06. Repositório de Documentos Agrupados</div>
            @php
                $arquivosAgrupados = $todosArquivos->groupBy('tag');
                $labels = ['Convenio'=>'Doc. Convênio','Licitacao'=>'Doc. Licitação','Obra'=>'Doc. Obra','Medicao'=>'Fotos/Docs Medições'];
            @endphp

            @foreach($arquivosAgrupados as $tag => $arquivos)
                <div class="group-title">{{ $labels[$tag] ?? $tag }}</div>
                <table class="table-clean">
                    <thead>
                    <tr><th style="width: 75%">Arquivo</th><th style="width: 15%">Data</th><th class="text-center no-print">Link</th></tr>
                    </thead>
                    <tbody>
                    @foreach($arquivos as $arq)
                        <tr>
                            <td><span class="fw-bold">{{ $arq->nome }}</span><br><small class="text-muted">{{ $arq->descricao }}</small></td>
                            <td>{{ $arq->created_at->format('d/m/Y') }}</td>
                            <td class="text-center no-print"><a href="{{ asset('storage/'.$arq->caminho) }}" target="_blank" class="text-primary fw-bold">VER</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endforeach

            {{-- ASSINATURAS --}}
            <div class="mt-5 pt-4 text-center">
                <div class="d-flex justify-content-around">
                    <div style="width: 220px; border-top: 1px solid #333; padding-top: 5px;">
                        <span class="fw-bold d-block">Engenheiro Fiscal</span>
                        <span class="text-muted small">C.R.E.A / C.A.U</span>
                    </div>
                    <div style="width: 220px; border-top: 1px solid #333; padding-top: 5px;">
                        <span class="fw-bold d-block">Gestor de Infraestrutura</span>
                        <span class="text-muted small">Secretaria Responsável</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
