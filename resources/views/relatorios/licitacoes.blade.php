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
            tfoot tr { page-break-inside: avoid; }
        }

        /* LAYOUT GERAL SÓBRIO */
        .document-wrapper { background: #fff; padding: 10px; color: #333; width: 100%; max-width: 100%; }

        /* TABELA COM IDENTIDADE VISUAL */
        .table-clean { width: 100%; border-collapse: collapse; font-size: 8.5px; table-layout: fixed; margin-top: 10px; }
        .table-clean th {
            background: #f8fafc; color: #1e40af;
            font-weight: 800; text-transform: uppercase; padding: 12px 4px;
            border-bottom: 3px solid #1e40af;
            border-top: 1px solid #e2e8f0;
        }
        .table-clean td { padding: 10px 4px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; word-wrap: break-word; }

        /* CORES DE DESTAQUE */
        .val-homologado { color: #1e40af; font-weight: 700; }
        .val-economia { color: #16a34a; font-weight: 800; } /* Verde - Economia gerada */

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

        {{-- ÁREA DE FILTROS MINIMALISTA (NO-PRINT) --}}
        <div class="filter-area no-print">
            <form action="{{ route('relatorios.licitacoes') }}" method="GET" id="formRelatorio">
                <input type="hidden" name="acao" id="acao_input" value="visualizar">

                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <span class="label-filter">Busca</span>
                        <input type="text" name="q" class="form-control form-control-sm bg-custom-light" value="{{ request('q') }}" placeholder="Nº Licitação ou Objeto...">
                    </div>
                    <div class="col-md-3">
                        <span class="label-filter">Secretaria</span>
                        <select name="secretaria_id" class="form-select form-select-sm bg-custom-light">
                            <option value="">Todas</option>
                            @foreach($secretarias as $sec)
                                <option value="{{ $sec->id }}" {{ request('secretaria_id') == $sec->id ? 'selected' : '' }}>{{ $sec->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5 d-flex gap-2 justify-content-end">
                        <button type="submit" onclick="document.getElementById('acao_input').value='visualizar'" class="btn btn-primary btn-sm px-4 shadow-sm" style="background-color: #1e40af; border:none;">Filtrar</button>
                        <button type="submit" onclick="document.getElementById('acao_input').value='excel'" class="btn btn-success btn-sm px-4 shadow-sm">Excel</button>
                        <button type="submit" onclick="document.getElementById('acao_input').value='pdf'" class="btn btn-dark btn-sm px-4 shadow-sm">Baixar PDF</button>
                        <a href="{{ route('relatorios.licitacoes') }}" class="btn btn-link btn-sm text-muted text-decoration-none">Limpar</a>
                    </div>
                </div>

                {{-- ESCOLHA DE COLUNAS --}}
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
                            <span class="text-secondary fw-bold small">Relatório Geral de Licitação</span>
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
                        <th class="no-print text-center" style="width: 70px;">Detalhes</th>
                        @if(in_array('numero', $colunasSelecionadas)) <th style="width: 80px;" class="text-center">Nº Licitação</th> @endif
                        @if(in_array('objeto', $colunasSelecionadas)) <th style="width: 200px;">Objeto</th> @endif
                        @if(in_array('modalidade', $colunasSelecionadas)) <th style="width: 100px;">Modalidade</th> @endif
                        @if(in_array('data_abertura', $colunasSelecionadas)) <th class="text-center" style="width: 80px;">Abertura</th> @endif
                        @if(in_array('valor_estimado', $colunasSelecionadas)) <th class="text-end">V. Estimado</th> @endif
                        @if(in_array('valor_homologado', $colunasSelecionadas)) <th class="text-end">V. Homologado</th> @endif
                        @if(in_array('economia', $colunasSelecionadas)) <th class="text-end">Economia (R$)</th> @endif
                        @if(in_array('situacao', $colunasSelecionadas)) <th class="text-center" style="width: 90px;">Situação</th> @endif
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($dadosFormatados as $d)
                        <tr>
                            <td class="no-print text-center"><a href="{{ route('relatorios.licitacao.individual', $d->raw->id) }}" class="btn btn-sm btn-outline-primary">Ver</a></td>
                            @if(in_array('numero', $colunasSelecionadas)) <td class="text-center fw-bold text-primary">{{ $d->numero }}</td> @endif
                            @if(in_array('objeto', $colunasSelecionadas)) <td style="font-size: 8px;">{{ $d->objeto }}</td> @endif
                            @if(in_array('modalidade', $colunasSelecionadas)) <td>{{ $d->modalidade }}</td> @endif
                            @if(in_array('data_abertura', $colunasSelecionadas)) <td class="text-center">{{ $d->data_abertura ? \Carbon\Carbon::parse($d->data_abertura)->format('d/m/Y') : '—' }}</td> @endif
                            @if(in_array('valor_estimado', $colunasSelecionadas)) <td class="text-end">R$ {{ number_format($d->valor_estimado, 2, ',', '.') }}</td> @endif
                            @if(in_array('valor_homologado', $colunasSelecionadas)) <td class="text-end val-homologado">R$ {{ number_format($d->valor_homologado, 2, ',', '.') }}</td> @endif
                            @if(in_array('economia', $colunasSelecionadas)) <td class="text-end val-economia">R$ {{ number_format($d->economia, 2, ',', '.') }}</td> @endif
                            @if(in_array('situacao', $colunasSelecionadas))
                                <td class="text-center">
                                    <span class="fw-bold text-uppercase" style="color: #475569; font-size: 8px; border: 1px solid #cbd5e1; padding: 2px 4px; border-radius: 3px;">
                                        {{ $d->situacao_lic }}
                                    </span>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot class="fw-bold" style="border-top: 3px solid #1e40af; background: #f8fafc;">
                    <tr>
                        <td class="no-print"></td>
                        <td colspan="{{ in_array('numero', $colunasSelecionadas) + in_array('objeto', $colunasSelecionadas) + in_array('modalidade', $colunasSelecionadas) + in_array('data_abertura', $colunasSelecionadas) }}" class="text-end text-primary" style="padding: 15px 4px;">TOTAIS CONSOLIDADOS:</td>
                        @if(in_array('valor_estimado', $colunasSelecionadas)) <td class="text-end">R$ {{ number_format($dadosFormatados->sum('valor_estimado'), 2, ',', '.') }}</td> @endif
                        @if(in_array('valor_homologado', $colunasSelecionadas)) <td class="text-end">R$ {{ number_format($dadosFormatados->sum('valor_homologado'), 2, ',', '.') }}</td> @endif
                        @if(in_array('economia', $colunasSelecionadas)) <td class="text-end text-success">R$ {{ number_format($dadosFormatados->sum('economia'), 2, ',', '.') }}</td> @endif
                        @if(in_array('situacao', $colunasSelecionadas)) <td></td> @endif
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
