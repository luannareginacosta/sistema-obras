@extends('layouts.print')

@section('content')
    <style>
        /* CSS DE IMPRESSÃO - MINIMALISTA */
        @media print {
            .no-print, .sidebar, .navbar, .header, aside, nav, .breadcrumb-container { display: none !important; }
            body { background: #fff !important; padding: 0 !important; margin: 0 !important; font-family: "Arial", sans-serif; -webkit-print-color-adjust: exact; }
            .container-fluid { padding: 0 !important; max-width: 100% !important; }
            .document-wrapper { border: none !important; width: 100% !important; margin: 0 !important; padding: 0 !important; }
            @page { size: A4 landscape; margin: 0.8cm; }
            tfoot { display: table-row-group !important; }
        }

        /* LAYOUT GERAL SÓBRIO */
        .document-wrapper { background: #fff; padding: 10px; color: #333; width: 100%; max-width: 100%; }

        /* TABELA COM IDENTIDADE VISUAL SG-OBRAS */
        .table-clean { width: 100%; border-collapse: collapse; font-size: 8.5px; table-layout: fixed; margin-top: 10px; }
        .table-clean th {
            background: #f8fafc; color: #1e40af;
            font-weight: 800; text-transform: uppercase; padding: 12px 4px;
            border-bottom: 3px solid #1e40af;
            border-top: 1px solid #e2e8f0;
        }
        .table-clean td { padding: 10px 4px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; word-wrap: break-word; }

        /* DESTAQUES FINANCEIROS */
        .val-medido { color: #0284c7; font-weight: 700; }
        .val-saldo { color: #dc2626; font-weight: 800; }

        .text-end { text-align: right !important; }
        .text-center { text-align: center !important; }
        .fw-bold { font-weight: 700 !important; }

        /* FILTROS CLEAN */
        .filter-area { border-bottom: 2px solid #1e40af; padding-bottom: 20px; margin-bottom: 25px; }
        .label-filter { font-size: 10px; font-weight: 800; color: #1e40af; text-transform: uppercase; letter-spacing: 0.5px; }
        .bg-custom-light { background-color: #f1f5f9 !important; border: none !important; }

        /* Estilo do Botão Individual (Padrão SG-Obras) */
        .btn-view-ficha {
            color: #1e40af;
            text-decoration: none;
            transition: all 0.2s;
            display: inline-block;
        }
        .btn-view-ficha:hover {
            color: #1d4ed8;
            transform: scale(1.2);
        }
    </style>

    <div class="container-fluid py-3">

        {{-- ÁREA DE FILTROS (NO-PRINT) --}}
        <div class="filter-area no-print">
            <form action="{{ route('relatorios.contratos') }}" method="GET" id="formRelatorio">
                <input type="hidden" name="acao" id="acao_input" value="visualizar">

                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <span class="label-filter">Busca</span>
                        <input type="text" name="q" class="form-control form-control-sm bg-custom-light" value="{{ request('q') }}" placeholder="Contrato, Empresa ou Obra...">
                    </div>
                    <div class="col-md-2">
                        <span class="label-filter">Status</span>
                        <select name="status" class="form-select form-select-sm bg-custom-light">
                            <option value="">Todos</option>
                            <option value="ativo" {{ request('status') == 'ativo' ? 'selected' : '' }}>Ativo</option>
                            <option value="suspenso" {{ request('status') == 'suspenso' ? 'selected' : '' }}>Suspenso</option>
                            <option value="encerrado" {{ request('status') == 'encerrado' ? 'selected' : '' }}>Encerrado</option>
                        </select>
                    </div>
                    <div class="col-md-6 d-flex gap-2 justify-content-end">
                        <button type="submit" onclick="document.getElementById('acao_input').value='visualizar'" class="btn btn-primary btn-sm px-4 shadow-sm" style="background-color: #1e40af; border:none;">Filtrar</button>
                        <button type="submit" onclick="document.getElementById('acao_input').value='excel'" class="btn btn-success btn-sm px-4 shadow-sm">Excel</button>
                        <button type="button" onclick="window.print()" class="btn btn-dark btn-sm px-4 shadow-sm">PDF</button>
                        <a href="{{ route('relatorios.contratos') }}" class="btn btn-link btn-sm text-muted text-decoration-none">Limpar</a>
                    </div>
                </div>

                <div class="mt-4">
                    <span class="label-filter d-block mb-2 text-muted">Exibir Colunas:</span>
                    <div class="d-flex flex-wrap gap-3">
                        @foreach($colunasDisponiveis as $key => $label)
                            <div class="form-check form-check-inline m-0">
                                <input class="form-check-input" type="checkbox" name="colunas[]" value="{{ $key }}"
                                       id="col_{{ $key }}" {{ in_array($key, $colunasSelecionadas) ? 'checked' : '' }}>
                                <label class="form-check-label" for="col_{{ $key }}">{{ $label }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </form>
        </div>

        <div id="print-area">
            <div class="document-wrapper">

                <div class="d-flex justify-content-between align-items-end mb-4 border-start border-5 border-primary ps-3">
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
                            {{-- ALTERAÇÃO AQUI: Busca o nome da sessão definido no Middleware --}}
                            <h5 class="mb-0 fw-bold text-primary" style="letter-spacing: -0.5px;">
                              {{ session('cliente_nome', $municipio->nome ?? 'Município') }}
                            </h5>
                            <span class="text-secondary fw-bold small">Relatório Geral de Contratos</span>
                        </div>
                    </div>
                    <div class="text-end" style="line-height: 1.2">
                        <span class="small fw-bold d-block text-uppercase text-primary">Relatório Oficial</span>
                        <span class="text-muted" style="font-size: 10px;">{{ now()->format('d/m/Y | H:i') }}</span>
                    </div>
                </div>

                <table class="table-clean">
                    <thead>
                    <tr>
                        <th class="no-print text-center" style="width: 45px;">Ficha</th>
                        @if(in_array('numero', $colunasSelecionadas)) <th style="width: 80px;" class="text-center">Contrato</th> @endif
                        @if(in_array('empresa', $colunasSelecionadas)) <th style="width: 150px;">Empresa</th> @endif
                        @if(in_array('objeto_obra', $colunasSelecionadas)) <th style="width: 150px;">Obra Principal</th> @endif
                        @if(in_array('vigencia', $colunasSelecionadas)) <th class="text-center" style="width: 90px;">Vigência</th> @endif
                        @if(in_array('prazo', $colunasSelecionadas)) <th class="text-center" style="width: 60px;">Dias</th> @endif
                        @if(in_array('valor_inicial', $colunasSelecionadas)) <th class="text-end">V. Inicial</th> @endif
                        @if(in_array('valor_aditivos', $colunasSelecionadas)) <th class="text-end">Aditivos</th> @endif
                        @if(in_array('valor_final', $colunasSelecionadas)) <th class="text-end">V. Atual</th> @endif
                        @if(in_array('valor_medido', $colunasSelecionadas)) <th class="text-end">V. Medido</th> @endif
                        @if(in_array('saldo', $colunasSelecionadas)) <th class="text-end">Saldo</th> @endif
                        @if(in_array('situacao', $colunasSelecionadas)) <th class="text-center" style="width: 70px;">Status</th> @endif
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($dadosFormatados as $d)
                        <tr>
                            {{-- BOTÃO DA FICHA INDIVIDUAL --}}
                            <td class="no-print text-center">
                                @if(isset($d->raw->id))
                                    <a href="{{ route('relatorios.contrato.individual', $d->raw->id) }}" class="btn-view-ficha" title="Ver Dossiê">
                                        {{-- Emoji de backup caso o ícone da fonte falhe --}}
                                        <span style="font-size: 14px;">👁️</span>
                                    </a>
                                @endif
                            </td>

                            @if(in_array('numero', $colunasSelecionadas))
                                <td class="text-center fw-bold">
                                    <a href="{{ route('relatorios.contrato.individual', $d->raw->id) }}" class="text-primary text-decoration-none">
                                        {{ $d->numero }}
                                    </a>
                                </td>
                            @endif

                            @if(in_array('empresa', $colunasSelecionadas)) <td style="font-size: 8px;">{{ $d->empresa }}</td> @endif
                            @if(in_array('objeto_obra', $colunasSelecionadas)) <td style="font-size: 8px;">{{ $d->objeto_obra }}</td> @endif
                            @if(in_array('vigencia', $colunasSelecionadas))
                                <td class="text-center">
                                    {{ $d->data_inicio ? \Carbon\Carbon::parse($d->data_inicio)->format('d/m/y') : '--' }} a {{ $d->data_fim ? \Carbon\Carbon::parse($d->data_fim)->format('d/m/y') : '--' }}
                                </td>
                            @endif
                            @if(in_array('prazo', $colunasSelecionadas))
                                <td class="text-center {{ $d->prazo < 0 ? 'text-danger fw-bold' : '' }}">
                                    {{ $d->prazo }} d
                                </td>
                            @endif
                            @if(in_array('valor_inicial', $colunasSelecionadas)) <td class="text-end">R$ {{ number_format($d->valor_inicial, 2, ',', '.') }}</td> @endif
                            @if(in_array('valor_aditivos', $colunasSelecionadas)) <td class="text-end text-success">+ R$ {{ number_format($d->valor_aditivos, 2, ',', '.') }}</td> @endif
                            @if(in_array('valor_final', $colunasSelecionadas)) <td class="text-end fw-bold">R$ {{ number_format($d->valor_final, 2, ',', '.') }}</td> @endif
                            @if(in_array('valor_medido', $colunasSelecionadas)) <td class="text-end val-medido">R$ {{ number_format($d->valor_medido, 2, ',', '.') }}</td> @endif
                            @if(in_array('saldo', $colunasSelecionadas)) <td class="text-end val-saldo">R$ {{ number_format($d->saldo, 2, ',', '.') }}</td> @endif
                            @if(in_array('situacao', $colunasSelecionadas))
                                <td class="text-center">
                                    <span class="fw-bold text-uppercase" style="font-size: 7.5px;">{{ $d->status }}</span>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot class="fw-bold" style="border-top: 3px solid #1e40af; background: #f8fafc;">
                    <tr>
                        <td class="no-print"></td>
                        <td colspan="{{ in_array('numero', $colunasSelecionadas) + in_array('empresa', $colunasSelecionadas) + in_array('objeto_obra', $colunasSelecionadas) }}" class="text-end text-primary" style="padding: 15px 4px;">TOTAIS CONSOLIDADOS:</td>
                        @if(in_array('valor_inicial', $colunasSelecionadas)) <td class="text-end">R$ {{ number_format($dadosFormatados->sum('valor_inicial'), 2, ',', '.') }}</td> @endif
                        @if(in_array('valor_aditivos', $colunasSelecionadas)) <td class="text-end">R$ {{ number_format($dadosFormatados->sum('valor_aditivos'), 2, ',', '.') }}</td> @endif
                        @if(in_array('valor_final', $colunasSelecionadas)) <td class="text-end">R$ {{ number_format($dadosFormatados->sum('valor_final'), 2, ',', '.') }}</td> @endif
                        @if(in_array('valor_medido', $colunasSelecionadas)) <td class="text-end text-info">R$ {{ number_format($dadosFormatados->sum('valor_medido'), 2, ',', '.') }}</td> @endif
                        @if(in_array('saldo', $colunasSelecionadas)) <td class="text-end text-danger">R$ {{ number_format($dadosFormatados->sum('saldo'), 2, ',', '.') }}</td> @endif
                        <td></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
