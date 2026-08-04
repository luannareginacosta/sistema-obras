@extends('layouts.print')

@section('content')
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; font-family: "Arial", sans-serif; font-size: 9px; }
            @page { size: A4 portrait; margin: 1.5cm; }
            .convenio-individual-report {
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .section-header { border-bottom: 2px solid #1e40af !important; color: #1e40af !important; -webkit-print-color-adjust: exact; }
        }

        .convenio-individual-report {
            width: 100%;
            max-width: 100%;
            margin: 0;
            padding: 0;
            color: #333;
            background: transparent;
            box-sizing: border-box;
        }

        .convenio-report-actions {
            margin-bottom: 20px;
            padding: 0;
            background: transparent;
            border: 0;
            box-shadow: none;
        }
        .section-header {
            color: #1e40af; padding: 12px 0 5px 0; font-weight: 800;
            text-transform: uppercase; font-size: 10px; border-bottom: 2px solid #1e40af;
            margin-bottom: 8px; letter-spacing: 0.5px; margin-top: 15px;
        }
        .table-clean { width: 100%; border-collapse: collapse; font-size: 9px; margin-bottom: 12px; }
        .table-clean th { text-align: left; padding: 6px; color: #64748b; text-transform: uppercase; font-size: 8px; border-bottom: 1px solid #e2e8f0; }
        .table-clean td { padding: 6px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }

        .table-financeira { width: 100%; border: 1px solid #e2e8f0; margin: 10px 0; border-collapse: collapse; }
        .table-financeira td { padding: 10px; border: 1px solid #e2e8f0; text-align: center; width: 25%; }

        .label-sm { font-size: 8px; color: #64748b; text-transform: uppercase; font-weight: 700; display: block; }
        .value-md { font-size: 10px; font-weight: 700; color: #1e293b; }
        .group-title { font-size: 9px; font-weight: 800; color: #1e40af; background: #f8fafc; padding: 5px 10px; margin-top: 10px; border-left: 3px solid #1e40af; }

        .text-entrada { color: #16a34a; font-weight: 700; }
        .text-saida { color: #dc2626; font-weight: 700; }
    </style>

    <div class="convenio-individual-report">
        <div class="convenio-report-actions no-print d-flex justify-content-between align-items-center">
            <button onclick="window.history.back()" class="btn btn-sm btn-outline-secondary px-4">Voltar</button>
            <a href="{{ request()->fullUrlWithQuery(['acao' => 'pdf']) }}" class="btn btn-sm btn-primary px-4">Baixar PDF</a>
        </div>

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
                        </h4>                        <span class="text-secondary fw-bold small">Dossiê Técnico Consolidado de Convênio</span>
                    </div>
                </div>
                <div class="text-end text-muted small">
                    @foreach($convenio->numeracoes as $num)
                        <span class="d-block fw-bold text-dark">REF: {{ $num->numero_interno }}</span>
                    @endforeach
                    Gerado em: {{ now()->format('d/m/Y H:i') }}
                </div>
            </div>

            {{-- 01. IDENTIFICAÇÃO E VIGÊNCIA --}}
            <div class="section-header">01. Identificação e Vigência</div>
            <table class="table-clean">
                <tr>
                    <td style="width: 25%"><span class="label-sm">Nº do Convênio</span><span class="value-md">{{ $convenio->numero }}</span></td>
                    <td style="width: 50%"><span class="label-sm">Concedente</span><span class="value-md">{{ $convenio->concedente->nome ?? '—' }}</span></td>
                    <td><span class="label-sm">Situação</span><span class="value-md">● {{ strtoupper($convenio->situacao) }}</span></td>
                </tr>
                <tr>
                    <td colspan="2"><span class="label-sm">Objeto Resumido</span><span class="value-md">{{ $convenio->objeto_resumido }}</span></td>
                    <td><span class="label-sm">Vigência Atual</span><span class="value-md">{{ $convenio->vigencia_inicio->format('d/m/Y') }} a {{ $convenio->vigencia_fim->format('d/m/Y') }}</span></td>
                </tr>
            </table>

            {{-- 02. FINANCEIRO --}}
            <div class="section-header">02. Composição Financeira Atualizada</div>
            <table class="table-financeira">
                <tr>
                    <td><span class="label-sm">Valor Repasse</span><span class="value-md text-primary">R$ {{ number_format($valorRepasse, 2, ',', '.') }}</span></td>
                    <td><span class="label-sm">Contrapartida</span><span class="value-md text-secondary">R$ {{ number_format($valorContrapartida, 2, ',', '.') }}</span></td>
                    <td><span class="label-sm">Valor Global Original</span><span class="value-md">R$ {{ number_format($valorTotalOriginal, 2, ',', '.') }}</span></td>
                    <td style="background-color: #f8fafc;"><span class="label-sm text-dark fw-bold">Global Atualizado</span><span class="value-md fw-bold">R$ {{ number_format($valorTotalAtualizado, 2, ',', '.') }}</span></td>
                </tr>
            </table>

            {{-- 03. CRONOGRAMA DE METAS --}}
            <div class="section-header">03. Cronograma de Desembolso / Parcelas</div>
            <table class="table-clean">
                <thead>
                <tr>
                    <th>Parcela</th>
                    <th>Competência</th>
                    <th>Data Prevista</th>
                    <th class="text-end">Vlr. Previsto</th>
                    <th class="text-end">Vlr. Executado</th>
                    <th class="text-center">Status</th>
                </tr>
                </thead>
                <tbody>
                @forelse($convenio->cronogramas as $cro)
                    <tr>
                        <td class="fw-bold">{{ $cro->parcela }}ª Parcela</td>
                        <td>{{ $cro->competencia }}</td>
                        <td>{{ $cro->data_prevista->format('d/m/Y') }}</td>
                        <td class="text-end">R$ {{ number_format($cro->valor_previsto, 2, ',', '.') }}</td>
                        <td class="text-end">R$ {{ number_format($cro->valor_executado, 2, ',', '.') }}</td>
                        <td class="text-center small">{{ $cro->status }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-2 text-muted">Nenhum cronograma cadastrado.</td></tr>
                @endforelse
                </tbody>
            </table>

            {{-- 04. HISTÓRICO FINANCEIRO --}}
            <div class="section-header">04. Movimentação Financeira (Extrato)</div>
            <table class="table-clean">
                <thead>
                <tr>
                    <th>Data</th>
                    <th>Tipo</th>
                    <th>Conta</th>
                    <th>Documento</th>
                    <th class="text-end">Valor</th>
                </tr>
                </thead>
                <tbody>
                @forelse($convenio->financeiros as $fin)
                    <tr>
                        <td>{{ $fin->data->format('d/m/Y') }}</td>
                        <td class="{{ $fin->tipo == 'ENTRADA' ? 'text-entrada' : 'text-saida' }} fw-bold">{{ $fin->tipo }}</td>
                        <td>{{ $fin->conta->nome ?? '—' }}</td>
                        <td>{{ $fin->documento }} <small class="text-muted">({{ $fin->fonte }})</small></td>
                        <td class="text-end fw-bold">R$ {{ number_format($fin->valor, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center py-2 text-muted">Sem movimentações registradas.</td></tr>
                @endforelse
                </tbody>
            </table>

            {{-- 05. OBRAS E LICITAÇÕES --}}
            <div class="section-header">05. Vinculações (Obras e Licitações)</div>
            <table class="table-clean">
                <thead>
                <tr>
                    <th>ID Obra</th>
                    <th>Objeto / Secretaria</th>
                    <th class="text-center">Licitação</th>
                    <th class="text-end">Vlr. Contratado</th>
                </tr>
                </thead>
                <tbody>
                @foreach($convenio->obras as $obra)
                    <tr>
                        <td class="fw-bold">#{{ $obra->id }}</td>
                        <td>{{ $obra->objeto }} <br><small class="text-muted">{{ $obra->secretaria->nome ?? '' }}</small></td>
                        <td class="text-center">{{ $obra->licitacao->numero_processo ?? '—' }}</td>
                        <td class="text-end fw-bold">R$ {{ number_format($obra->valor_contrato, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>

            {{-- 06. LINKS E DEMANDAS --}}
            <div class="row">
                <div class="col-6">
                    <div class="group-title">Sistemas e Links Externos</div>
                    <table class="table-clean">
                        @forelse($convenio->links as $link)
                            <tr>
                                <td class="fw-bold">{{ $link->label ?? 'Link' }}</td>
                                <td class="text-end no-print"><a href="{{ $link->url }}" target="_blank">Acessar</a></td>
                                <td class="text-end print-only"><small>{{ $link->url }}</small></td>
                            </tr>
                        @empty
                            <tr><td class="text-muted small">Sem links vinculados.</td></tr>
                        @endforelse
                    </table>
                </div>
                <div class="col-6">
                    <div class="group-title">Ocorrências / Demandas</div>
                    <table class="table-clean">
                        @forelse($convenio->demandas as $dem)
                            <tr>
                                <td>{{ $dem->objeto }} <br><small class="text-muted">{{ $dem->status }}</small></td>
                            </tr>
                        @empty
                            <tr><td class="text-muted small">Sem demandas ativas.</td></tr>
                        @endforelse
                    </table>
                </div>
            </div>

            {{-- 07. ARQUIVOS --}}
            <div style="page-break-before: always;"></div>
            <div class="section-header">07. Repositório de Arquivos (Convênio + Obras)</div>
            @php
                $arquivosAgrupados = $todosArquivos->groupBy('tag');
                $labels = ['Convenio' => 'Documentos do Convênio', 'Obra' => 'Arquivos das Obras Vinculadas'];
            @endphp

            @foreach($arquivosAgrupados as $tag => $arquivos)
                <div class="group-title">{{ $labels[$tag] ?? $tag }}</div>
                <table class="table-clean">
                    <tbody>
                    @foreach($arquivos as $arq)
                        <tr>
                            <td style="width: 80%">
                                <span class="fw-bold">{{ $arq->nome }}</span><br>
                                <small class="text-muted">{{ $arq->descricao }}</small>
                            </td>
                            <td class="text-center no-print">
                                <a href="{{ asset('storage/'.$arq->caminho) }}" target="_blank" class="text-primary fw-bold">VER</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endforeach

            {{-- ASSINATURAS --}}
            <div class="mt-5 pt-5 text-center">
                <div class="d-flex justify-content-around">
                    <div style="width: 250px; border-top: 1px solid #333; padding-top: 5px;">
                        <span class="small fw-bold d-block text-uppercase">Responsável Convênios</span>
                    </div>
                    <div style="width: 250px; border-top: 1px solid #333; padding-top: 5px;">
                        <span class="small fw-bold d-block text-uppercase">Controladoria / Visto</span>
                    </div>
                </div>
            </div>
    </div>
@endsection
