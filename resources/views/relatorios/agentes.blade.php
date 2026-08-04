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

        /* DECORAÇÃO DE TIPOS */
        .badge-pj { background-color: #eef2ff; color: #1e40af; padding: 2px 5px; border-radius: 4px; font-weight: 800; font-size: 7px; }
        .badge-pf { background-color: #f8fafc; color: #64748b; padding: 2px 5px; border-radius: 4px; font-weight: 800; font-size: 7px; }

        /* FILTROS CLEAN */
        .filter-area { border-bottom: 2px solid #1e40af; padding-bottom: 20px; margin-bottom: 25px; }
        .label-filter { font-size: 10px; font-weight: 800; color: #1e40af; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-check-label { font-size: 11px; color: #475569; font-weight: 600; cursor: pointer; }
        .bg-custom-light { background-color: #f1f5f9 !important; border: none !important; }
    </style>

    <div class="container-fluid py-3">

        {{-- ÁREA DE FILTROS (NO-PRINT) --}}
        <div class="filter-area no-print">
            <form action="{{ route('relatorios.agentes') }}" method="GET" id="formRelatorio">
                <input type="hidden" name="acao" id="acao_input" value="visualizar">

                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <span class="label-filter">Busca</span>
                        <input type="text" name="q" class="form-control form-control-sm bg-custom-light" value="{{ request('q') }}" placeholder="Nome, CPF ou CNPJ...">
                    </div>
                    <div class="col-md-2">
                        <span class="label-filter">Tipo</span>
                        <select name="f_tipo" class="form-select form-select-sm bg-custom-light">
                            <option value="">Todos</option>
                            <option value="pj" {{ request('f_tipo') == 'pj' ? 'selected' : '' }}>PJ (Empresa)</option>
                            <option value="pf" {{ request('f_tipo') == 'pf' ? 'selected' : '' }}>PF (Servidor/Fiscal)</option>
                        </select>
                    </div>
                    <div class="col-md-7 d-flex gap-2 justify-content-end">
                        <button type="submit" onclick="document.getElementById('acao_input').value='visualizar'" class="btn btn-primary btn-sm px-4 shadow-sm" style="background-color: #1e40af; border:none;">Filtrar</button>
                        <button type="submit" onclick="document.getElementById('acao_input').value='excel'" class="btn btn-success btn-sm px-4 shadow-sm">Excel</button>
                        <button type="submit" onclick="document.getElementById('acao_input').value='pdf'" class="btn btn-dark btn-sm px-4 shadow-sm">Baixar PDF</button>
                        <a href="{{ route('relatorios.agentes') }}" class="btn btn-link btn-sm text-muted text-decoration-none">Limpar</a>
                    </div>
                </div>

                <div class="mt-4">
                    <span class="label-filter d-block mb-2 text-muted">Exibir Colunas:</span>
                    <div class="d-flex flex-wrap gap-3">
                        @foreach($colunasDisponiveis as $key => $label)
                            <div class="form-check form-check-inline m-0">
                                <input class="form-check-input" type="checkbox" name="colunas[]" value="{{ $key }}" id="col_{{ $key }}" {{ in_array($key, $colunasSelecionadas) ? 'checked' : '' }}>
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
                        @if($municipio && $municipio->foto)
                            <img src="{{ asset('storage/'.$municipio->foto) }}" style="max-height: 50px;" class="me-3">
                        @endif
                        <div>
                            {{-- ALTERAÇÃO AQUI: Busca o nome da sessão definido no Middleware --}}
                            <h5 class="mb-0 fw-bold text-primary" style="letter-spacing: -0.5px;">
                         {{ session('cliente_nome', $municipio->nome ?? 'Município') }}
                            </h5>
                            <span class="text-secondary fw-bold small">Relatório Geral de Agentes</span>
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
                        @if(in_array('tipo', $colunasSelecionadas)) <th style="width: 50px;" class="text-center">Tipo</th> @endif
                        @if(in_array('nome', $colunasSelecionadas)) <th style="width: 250px;">Nome / Razão Social</th> @endif
                        @if(in_array('documento', $colunasSelecionadas)) <th style="width: 120px;">Documento</th> @endif
                        @if(in_array('categoria', $colunasSelecionadas)) <th style="width: 120px;">Categoria</th> @endif
                        @if(in_array('contato', $colunasSelecionadas)) <th style="width: 180px;">Contato</th> @endif
                        @if(in_array('data_inicio', $colunasSelecionadas)) <th class="text-center" style="width: 80px;">Início</th> @endif
                        @if(in_array('status', $colunasSelecionadas)) <th class="text-center" style="width: 70px;">Status</th> @endif
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($dadosFormatados as $d)
                        <tr>
                            <td class="no-print text-center"><a href="{{ route('relatorios.agente.individual', $d->raw->id) }}" class="btn btn-sm btn-outline-primary">Ver</a></td>
                            @if(in_array('tipo', $colunasSelecionadas))
                                <td class="text-center">
                                    <span class="{{ $d->tipo == 'PJ' ? 'badge-pj' : 'badge-pf' }}">{{ $d->tipo }}</span>
                                </td>
                            @endif
                            @if(in_array('nome', $colunasSelecionadas)) <td class="fw-bold text-dark">{{ $d->nome }}</td> @endif
                            @if(in_array('documento', $colunasSelecionadas)) <td>{{ $d->documento }}</td> @endif
                            @if(in_array('categoria', $colunasSelecionadas)) <td>{{ $d->categoria }}</td> @endif
                            @if(in_array('contato', $colunasSelecionadas)) <td class="small">{{ $d->contato }}</td> @endif

                            {{-- CORREÇÃO DA DATA AQUI --}}
                            @if(in_array('data_inicio', $colunasSelecionadas))
                                <td class="text-center">
                                    {{ $d->raw->data_inicio ? \Carbon\Carbon::parse($d->raw->data_inicio)->format('d/m/Y') : '—' }}
                                </td>
                            @endif

                            @if(in_array('status', $colunasSelecionadas))
                                <td class="text-center">
                                    <span class="fw-bold text-uppercase" style="color: #64748b; font-size: 7.5px; border: 1px solid #e2e8f0; padding: 2px 4px; border-radius: 3px;">
                                        {{ $d->status }}
                                    </span>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>

                <div class="mt-3 text-end">
                    <p class="small text-muted">Total de registros: {{ count($dadosFormatados) }}</p>
                </div>
            </div>
        </div>
    </div>
@endsection
