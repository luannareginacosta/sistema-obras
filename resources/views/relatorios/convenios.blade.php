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
            background: #f8fafc; color: #0B6094;
            font-weight: 800; text-transform: uppercase; padding: 12px 4px;
            border-bottom: 3px solid #0B6094;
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
        .filter-area { border-bottom: 2px solid #0B6094; padding-bottom: 20px; margin-bottom: 25px; }
        .label-filter { font-size: 10px; font-weight: 800; color: #0B6094; text-transform: uppercase; letter-spacing: 0.5px; }
        .bg-custom-light { background-color: #f1f5f9 !important; border: none !important; }

        .btn-view-ficha { color: #0B6094; text-decoration: none; transition: all 0.2s; display: inline-block; }
        .btn-view-ficha:hover { color: #1d4ed8; transform: scale(1.2); }
    </style>

    <div class="container-fluid py-3">

        {{-- ÁREA DE FILTROS (NO-PRINT) --}}
        <div class="filter-area no-print">
            <form action="{{ route('relatorios.convenios') }}" method="GET" id="formRelatorio">
                <input type="hidden" name="acao" id="acao_input" value="visualizar">

                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <span class="label-filter">Busca</span>
                        <input type="text" name="q" class="form-control form-control-sm bg-custom-light" value="{{ request('q') }}" placeholder="Nº Convênio ou Objeto...">
                    </div>

                    <div class="col-md-2">
                        <span class="label-filter">Esfera</span>
                        <select name="esfera" class="form-select form-select-sm bg-custom-light">
                            <option value="">Todas</option>
                            <option value="estadual" {{ request('esfera') == 'estadual' ? 'selected' : '' }}>Estadual</option>
                            <option value="federal" {{ request('esfera') == 'federal' ? 'selected' : '' }}>Federal</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <span class="label-filter">Concedente</span>
                        <select name="concedente_id" class="form-select form-select-sm bg-custom-light">
                            <option value="">Todos</option>
                            @foreach($concedentes as $item)
                                <option value="{{ $item->id }}" {{ request('concedente_id') == $item->id ? 'selected' : '' }}>
                                    {{ $item->sigla }} - {{ $item->descricao }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <span class="label-filter">Situação</span>
                        <select name="situacao" class="form-select form-select-sm bg-custom-light">
                            <option value="">Todas</option>
                            <option value="em_execucao" {{ request('situacao') == 'em_execucao' ? 'selected' : '' }}>Em Execução</option>
                            <option value="concluido" {{ request('situacao') == 'concluido' ? 'selected' : '' }}>Concluído</option>
                            <option value="paralizado" {{ request('situacao') == 'paralizado' ? 'selected' : '' }}>Paralisado</option>
                            <option value="prestacao_contas" {{ request('situacao') == 'prestacao_contas' ? 'selected' : '' }}>Prestação de Contas</option>
                        </select>
                    </div>

                    <div class="col-md-3 d-flex gap-2 justify-content-end">
                        <button type="submit" onclick="document.getElementById('acao_input').value='visualizar'" class="btn btn-primary btn-sm px-3 shadow-sm" style="background-color: #0B6094; border:none;">Filtrar</button>
                        <button type="submit" onclick="document.getElementById('acao_input').value='excel'" class="btn btn-success btn-sm px-3 shadow-sm">Excel</button>
                        <button type="button" onclick="window.print()" class="btn btn-dark btn-sm px-3 shadow-sm">PDF</button>
                        <a href="{{ route('relatorios.convenios') }}" class="btn btn-link btn-sm text-muted text-decoration-none">Limpar</a>
                    </div>
                </div>

                <div class="mt-4">
                    <span class="label-filter d-block mb-2 text-muted">Exibir Colunas:</span>
                    <div class="d-flex flex-wrap gap-3">
                        @foreach($colunasDisponiveis as $key => $label)
                            <div class="form-check form-check-inline m-0">
                                <input class="form-check-input" type="checkbox" name="colunas[]" value="{{ $key }}"
                                       id="col_{{ $key }}" {{ in_array($key, $colunasSelecionadas) ? 'checked' : '' }}>
                                <label class="form-check-label small" for="col_{{ $key }}">{{ $label }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </form>
        </div>

        <div id="print-area">
            <div class="document-wrapper">

                {{-- CABEÇALHO DO RELATÓRIO --}}
                <div class="d-flex justify-content-between align-items-end mb-4 border-start border-5 border-primary ps-3">
                    <div class="d-flex align-items-center">
                        @php
                            $clienteIdAtivo = session('cliente_id');
                            $baseDoc = \App\Models\Cliente::find($clienteIdAtivo) ?? \App\Models\Cliente::first();
                        @endphp

                        @if($baseDoc && $baseDoc->logo && \Illuminate\Support\Facades\Storage::disk('public')->exists($baseDoc->logo))
                            <img src="{{ asset('storage/' . $baseDoc->logo) }}"
                                 alt="Logotipo {{ $baseDoc->nome }}"
                                 style="max-height: 60px; width: auto; object-fit: contain;"
                                 class="me-3">
                        @else
                            <div class="me-3 text-primary">
                                <i class="fas fa-city fa-2x"></i>
                            </div>
                        @endif
                        <div>
                            <h5 class="mb-0 fw-bold text-primary" style="letter-spacing: -0.5px;">
                                {{ session('cliente_nome', $municipio->nome ?? 'Município') }}
                            </h5>
                            <span class="text-secondary fw-bold small">Relatório Geral de Convênios</span>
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
                        @if(in_array('numero', $colunasSelecionadas)) <th style="width: 80px;" class="text-center">Nº Convênio</th> @endif
                        @if(in_array('numero_complementar', $colunasSelecionadas)) <th style="width: 80px;">Nº Compl.</th> @endif
                        @if(in_array('objeto_convenio', $colunasSelecionadas)) <th style="width: 150px;">Objeto</th> @endif
                        @if(in_array('obra_vinculada', $colunasSelecionadas)) <th style="width: 150px;">Obra Vinculada</th> @endif
                        @if(in_array('numero_contrato', $colunasSelecionadas)) <th style="width: 70px;" class="text-center">Contrato</th> @endif
                        @if(in_array('vigencia_contrato', $colunasSelecionadas)) <th class="text-center" style="width: 90px;">Vigência</th> @endif
                        @if(in_array('entradas_financeiro', $colunasSelecionadas)) <th class="text-end">Entradas</th> @endif
                        @if(in_array('valor_pago_financeiro', $colunasSelecionadas)) <th class="text-end">V. Pago</th> @endif
                        @if(in_array('saldo_em_conta', $colunasSelecionadas)) <th class="text-end">Saldo Conta</th> @endif
                        @if(in_array('valor_medido', $colunasSelecionadas)) <th class="text-end">V. Medido</th> @endif
                        @if(in_array('saldo_convenio', $colunasSelecionadas)) <th class="text-end">Saldo Conv.</th> @endif
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($dadosFormatados as $d)
                        <tr>
                            <td class="no-print text-center">
                                <a href="{{ route('relatorios.convenio.individual', $d->raw->id) }}" class="btn-view-ficha">
                                    <span style="font-size: 14px;">👁️</span>
                                </a>
                            </td>
                            @if(in_array('numero', $colunasSelecionadas)) <td class="text-center fw-bold" style="color: #0B6094;">{{ $d->numero }}</td> @endif
                            @if(in_array('numero_complementar', $colunasSelecionadas)) <td>{{ $d->numero_complementar }}</td> @endif
                            @if(in_array('objeto_convenio', $colunasSelecionadas)) <td style="font-size: 8px;">{{ $d->objeto }}</td> @endif
                            @if(in_array('obra_vinculada', $colunasSelecionadas)) <td style="font-size: 8px;" class="text-muted">{{ $d->obra_vinculada }}</td> @endif
                            @if(in_array('numero_contrato', $colunasSelecionadas)) <td class="text-center">{{ $d->numero_contrato }}</td> @endif
                            @if(in_array('vigencia_contrato', $colunasSelecionadas))
                                <td class="text-center">
                                    {{ $d->vigencia_contrato_data }}<br>
                                    <small class="fw-bold {{ $d->vigencia_contrato_dias < 0 ? 'text-danger' : 'text-muted' }}">{{ $d->vigencia_contrato_dias }}d</small>
                                </td>
                            @endif
                            @if(in_array('entradas_financeiro', $colunasSelecionadas)) <td class="text-end">R$ {{ number_format($d->entradas, 2, ',', '.') }}</td> @endif
                            @if(in_array('valor_pago_financeiro', $colunasSelecionadas)) <td class="text-end">R$ {{ number_format($d->valor_pago, 2, ',', '.') }}</td> @endif
                            @if(in_array('saldo_em_conta', $colunasSelecionadas)) <td class="text-end fw-bold text-success">R$ {{ number_format($d->saldo_conta, 2, ',', '.') }}</td> @endif
                            @if(in_array('valor_medido', $colunasSelecionadas)) <td class="text-end val-medido">R$ {{ number_format($d->valor_medido, 2, ',', '.') }}</td> @endif
                            @if(in_array('saldo_convenio', $colunasSelecionadas)) <td class="text-end val-saldo">R$ {{ number_format($d->saldo_convenio, 2, ',', '.') }}</td> @endif
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot class="fw-bold" style="border-top: 3px solid #0B6094; background: #f8fafc;">
                    <tr>
                        <td class="no-print"></td>
                        @php
                            // Cálculo dinâmico de colspan para alinhar os totais
                            $colsTexto = ['numero', 'numero_complementar', 'objeto_convenio', 'obra_vinculada'];
                            $colspan = 0;
                            foreach($colsTexto as $ct) { if(in_array($ct, $colunasSelecionadas)) $colspan++; }
                        @endphp
                        <td colspan="{{ $colspan }}" class="text-end" style="color: #0B6094; padding: 12px;">TOTAIS CONSOLIDADOS:</td>

                        @if(in_array('numero_contrato', $colunasSelecionadas)) <td></td> @endif
                        @if(in_array('vigencia_contrato', $colunasSelecionadas)) <td></td> @endif
                        @if(in_array('entradas_financeiro', $colunasSelecionadas)) <td class="text-end">R$ {{ number_format($dadosFormatados->sum('entradas'), 2, ',', '.') }}</td> @endif
                        @if(in_array('valor_pago_financeiro', $colunasSelecionadas)) <td class="text-end">R$ {{ number_format($dadosFormatados->sum('valor_pago'), 2, ',', '.') }}</td> @endif
                        @if(in_array('saldo_em_conta', $colunasSelecionadas)) <td class="text-end">R$ {{ number_format($dadosFormatados->sum('saldo_conta'), 2, ',', '.') }}</td> @endif
                        @if(in_array('valor_medido', $colunasSelecionadas)) <td class="text-end text-info">R$ {{ number_format($dadosFormatados->sum('valor_medido'), 2, ',', '.') }}</td> @endif
                        @if(in_array('saldo_convenio', $colunasSelecionadas)) <td class="text-end text-danger">R$ {{ number_format($dadosFormatados->sum('saldo_convenio'), 2, ',', '.') }}</td> @endif
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
