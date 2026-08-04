@extends('layouts.print')

@section('content')
    <style>
        /* CSS DE IMPRESSÃO */
        @media print {
            .no-print, .sidebar, .navbar, .header, aside, nav, .breadcrumb-container { display: none !important; }
            body { background: #fff !important; padding: 0 !important; margin: 0 !important; font-family: "Arial", sans-serif; -webkit-print-color-adjust: exact; }
            .container-fluid { padding: 0 !important; max-width: 100% !important; }
            .document-wrapper { border: none !important; width: 100% !important; margin: 0 !important; padding: 0 !important; }
            @page { size: A4 landscape; margin: 0.8cm; }
            tfoot { display: table-row-group !important; }
        }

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

        /* PROGRESSO E CORES */
        .progress-bar-container { background: #e2e8f0; border-radius: 4px; height: 8px; width: 100%; position: relative; margin-top: 2px; }
        .progress-bar-fill { background: #1e40af; height: 100%; border-radius: 4px; }

        .text-end { text-align: right !important; }
        .text-center { text-align: center !important; }
        .fw-bold { font-weight: 700 !important; }

        /* FILTROS CLEAN */
        .filter-area { border-bottom: 2px solid #1e40af; padding-bottom: 20px; margin-bottom: 25px; }
        .label-filter { font-size: 10px; font-weight: 800; color: #1e40af; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-check-label { font-size: 11px; color: #475569; font-weight: 600; cursor: pointer; }
        .bg-custom-light { background-color: #f1f5f9 !important; border: none !important; }
    </style>

    <div class="container-fluid py-3">

        {{-- ÁREA DE FILTROS (NO-PRINT) --}}
        <div class="filter-area no-print">
            <form action="{{ route('relatorios.demandas') }}" method="GET" id="formRelatorio">
                <input type="hidden" name="acao" id="acao_input" value="visualizar">

                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <span class="label-filter">Busca</span>
                        <input type="text" name="q" class="form-control form-control-sm bg-custom-light" value="{{ request('q') }}" placeholder="Assunto da demanda...">
                    </div>
                    <div class="col-md-2">
                        <span class="label-filter">Responsável</span>
                        <select name="f_responsavel_id" class="form-select form-select-sm bg-custom-light">
                            <option value="">Todos</option>
                            @foreach($responsaveis as $resp)
                                <option value="{{ $resp->id }}" {{ request('f_responsavel_id') == $resp->id ? 'selected' : '' }}>{{ $resp->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <span class="label-filter">Status</span>
                        <select name="f_status" class="form-select form-select-sm bg-custom-light">
                            <option value="">Todos</option>
                            <option value="cadastrado" {{ request('f_status') == 'cadastrado' ? 'selected' : '' }}>Cadastrado</option>
                            <option value="em_andamento" {{ request('f_status') == 'em_andamento' ? 'selected' : '' }}>Em Andamento</option>
                            <option value="pausado" {{ request('f_status') == 'pausado' ? 'selected' : '' }}>Pausado</option>
                            <option value="concluido" {{ request('f_status') == 'concluido' ? 'selected' : '' }}>Concluído</option>
                        </select>
                    </div>
                    <div class="col-md-5 d-flex gap-2 justify-content-end">
                        <button type="submit" onclick="document.getElementById('acao_input').value='visualizar'" class="btn btn-primary btn-sm px-4 shadow-sm" style="background-color: #1e40af; border:none;">Filtrar</button>
                        <button type="submit" onclick="document.getElementById('acao_input').value='excel'" class="btn btn-success btn-sm px-4 shadow-sm">Excel</button>
                        <button type="submit" onclick="document.getElementById('acao_input').value='pdf'" class="btn btn-dark btn-sm px-4 shadow-sm">Baixar PDF</button>
                        <a href="{{ route('relatorios.demandas') }}" class="btn btn-link btn-sm text-muted text-decoration-none">Limpar</a>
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
                            <span class="text-secondary fw-bold small">Relatório Geral de Demandas</span>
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
                        <th class="no-print text-center" style="width:70px;">Detalhes</th>
                        @if(in_array('objeto', $colunasSelecionadas)) <th style="width: 25%;">Demanda / Tarefa</th> @endif
                        @if(in_array('responsavel', $colunasSelecionadas)) <th style="width: 15%;">Responsável</th> @endif
                        @if(in_array('vinculo_objeto', $colunasSelecionadas)) <th style="width: 20%;">Vínculo (Objeto)</th> @endif
                        @if(in_array('datas', $colunasSelecionadas)) <th class="text-center" style="width: 12%;">Período</th> @endif
                        @if(in_array('progresso', $colunasSelecionadas)) <th style="width: 10%;">Progresso</th> @endif
                        @if(in_array('dias_em_aberto', $colunasSelecionadas)) <th class="text-center" style="width: 8%;">Dias</th> @endif
                        @if(in_array('situacao', $colunasSelecionadas)) <th class="text-center" style="width: 10%;">Status</th> @endif
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($dadosFormatados as $d)
                        <tr>
                            <td class="no-print text-center"><a href="{{ route('relatorios.demanda.individual', $d->raw->id) }}" class="btn btn-sm btn-outline-primary">Ver</a></td>
                            @if(in_array('objeto', $colunasSelecionadas)) <td class="fw-bold text-dark">{{ $d->objeto }}</td> @endif
                            @if(in_array('responsavel', $colunasSelecionadas)) <td>{{ $d->responsavel }}</td> @endif
                            @if(in_array('vinculo_objeto', $colunasSelecionadas)) <td style="font-size: 8px;" class="text-muted">{{ $d->vinculo_objeto }}</td> @endif
                            @if(in_array('datas', $colunasSelecionadas)) <td class="text-center small">{{ $d->datas }}</td> @endif
                            @if(in_array('progresso', $colunasSelecionadas))
                                <td>
                                    <div class="progress-bar-container">
                                        <div class="progress-bar-fill" style="width: {{ $d->progresso }}%"></div>
                                    </div>
                                    <span style="font-size: 7px;" class="fw-bold">{{ $d->progresso }}% concluído</span>
                                </td>
                            @endif
                            @if(in_array('dias_em_aberto', $colunasSelecionadas)) <td class="text-center fw-bold">{{ $d->dias_em_aberto }} d</td> @endif
                            @if(in_array('situacao', $colunasSelecionadas))
                                <td class="text-center">
                                    <span class="fw-bold text-uppercase" style="color: #64748b; font-size: 8px; border: 1px solid #e2e8f0; padding: 2px 4px; border-radius: 3px;">
                                        {{ $d->situacao }}
                                    </span>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>

                <div class="mt-3 text-end">
                    <p class="small text-muted">Total de registros: {{ count($dadosFormatados) }} demandas listadas.</p>
                </div>
            </div>
        </div>
    </div>
@endsection
