@extends('layouts.print')

@section('content')
    <style>
        @media print {
            .no-print, .sidebar, .navbar, .header, aside, nav, .breadcrumb-container { display: none !important; }
            body { background: #fff !important; padding: 0 !important; margin: 0 !important; font-family: "Arial", sans-serif; -webkit-print-color-adjust: exact; }
            .container-fluid { padding: 0 !important; max-width: 100% !important; }
            .document-wrapper { border: none !important; width: 100% !important; margin: 0 !important; padding: 0 !important; }
            @page { size: A4 landscape; margin: 0.8cm; }
            tfoot { display: table-row-group !important; }
        }

        .document-wrapper { background: #fff; padding: 10px; color: #333; width: 100%; max-width: 100%; }

        .table-clean { width: 100%; border-collapse: collapse; font-size: 8.5px; table-layout: fixed; margin-top: 10px; }
        .table-clean th {
            background: #f8fafc; color: #1e40af;
            font-weight: 800; text-transform: uppercase; padding: 12px 4px;
            border-bottom: 3px solid #1e40af;
            border-top: 1px solid #e2e8f0;
        }
        .table-clean td { padding: 10px 4px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; word-wrap: break-word; }

        .val-medido { color: #1e40af; font-weight: 700; }
        .val-pago { color: #16a34a; font-weight: 700; }
        .val-saldo { color: #dc2626; font-weight: 800; }

        .text-end { text-align: right !important; }
        .text-center { text-align: center !important; }
        .fw-bold { font-weight: 700 !important; }

        .filter-area { border-bottom: 2px solid #1e40af; padding-bottom: 20px; margin-bottom: 25px; }
        .label-filter { font-size: 10px; font-weight: 800; color: #1e40af; text-transform: uppercase; letter-spacing: 0.5px; }
        .bg-custom-light { background-color: #f1f5f9 !important; border: none !important; }

        .btn-view-ficha { color: #1e40af; text-decoration: none; transition: all 0.2s; }
        .btn-view-ficha:hover { color: #1d4ed8; transform: scale(1.2); }
    </style>

    <div class="container-fluid py-3">

        <div class="filter-area no-print">
            <form action="{{ route('relatorios.medicoes') }}" method="GET" id="formRelatorio">
                <input type="hidden" name="acao" id="acao_input" value="visualizar">

                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <span class="label-filter">Busca por Obra ou Nº</span>
                        <input type="text" name="q" class="form-control form-control-sm bg-custom-light" value="{{ request('q') }}" placeholder="Objeto da obra...">
                    </div>
                    <div class="col-md-2">
                        <span class="label-filter">Status</span>
                        <select name="f_status" class="form-select form-select-sm bg-custom-light">
                            <option value="">Todos</option>
                            <option value="Processada" {{ request('f_status') == 'Processada' ? 'selected' : '' }}>Processada</option>
                            <option value="Paga" {{ request('f_status') == 'Paga' ? 'selected' : '' }}>Paga</option>
                        </select>
                    </div>
                    <div class="col-md-6 d-flex gap-2 justify-content-end">
                        <button type="submit" onclick="document.getElementById('acao_input').value='visualizar'" class="btn btn-primary btn-sm px-4 shadow-sm" style="background-color: #1e40af; border:none;">Filtrar</button>
                        <button type="submit" onclick="document.getElementById('acao_input').value='excel'" class="btn btn-success btn-sm px-4 shadow-sm">Excel</button>
                        <button type="button" onclick="window.print()" class="btn btn-dark btn-sm px-4 shadow-sm">PDF</button>
                        <a href="{{ route('relatorios.medicoes') }}" class="btn btn-link btn-sm text-muted text-decoration-none">Limpar</a>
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
                            <span class="text-secondary fw-bold small">Relatório Geral de Medições</span>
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
                        @if(in_array('numero', $colunasSelecionadas)) <th style="width: 70px;" class="text-center">Nº</th> @endif
                        @if(in_array('obra', $colunasSelecionadas)) <th style="width: 250px;">Obra / Objeto</th> @endif
                        @if(in_array('competencia', $colunasSelecionadas)) <th style="width: 80px;" class="text-center">Comp.</th> @endif
                        @if(in_array('periodo', $colunasSelecionadas)) <th class="text-center" style="width: 130px;">Período</th> @endif
                        @if(in_array('valor_medicao', $colunasSelecionadas)) <th class="text-end">V. Medido</th> @endif
                        @if(in_array('valor_pago', $colunasSelecionadas)) <th class="text-end">V. Pago</th> @endif
                        @if(in_array('saldo_pagar', $colunasSelecionadas)) <th class="text-end">A Pagar</th> @endif
                        @if(in_array('status', $colunasSelecionadas)) <th class="text-center" style="width: 80px;">Status</th> @endif
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($dadosFormatados as $d)
                        <tr>
                            {{-- BOTÃO DA FICHA INDIVIDUAL --}}
                            <td class="no-print text-center">
                                <a href="{{ route('relatorios.medicao.individual', $d->raw->id) }}" class="btn-view-ficha" title="Ver Detalhes">
                                    <span style="font-size: 14px;">👁️</span>
                                </a>
                            </td>

                            @if(in_array('numero', $colunasSelecionadas)) <td class="text-center fw-bold text-primary">{{ $d->numero }}</td> @endif
                            @if(in_array('obra', $colunasSelecionadas)) <td style="font-size: 8px;">{{ $d->obra }} <br> <small class="text-muted">Contrato: {{ $d->contrato }}</small></td> @endif
                            @if(in_array('competencia', $colunasSelecionadas)) <td class="text-center">{{ $d->competencia }}</td> @endif
                            @if(in_array('periodo', $colunasSelecionadas)) <td class="text-center small">{{ $d->periodo }}</td> @endif
                            @if(in_array('valor_medicao', $colunasSelecionadas)) <td class="text-end val-medido">R$ {{ number_format($d->valor_medicao, 2, ',', '.') }}</td> @endif
                            @if(in_array('valor_pago', $colunasSelecionadas)) <td class="text-end val-pago">R$ {{ number_format($d->valor_pago, 2, ',', '.') }}</td> @endif
                            @if(in_array('saldo_pagar', $colunasSelecionadas)) <td class="text-end val-saldo">R$ {{ number_format($d->saldo_pagar, 2, ',', '.') }}</td> @endif
                            @if(in_array('status', $colunasSelecionadas))
                                <td class="text-center">
                                    <span class="fw-bold text-uppercase" style="color: #64748b; font-size: 7px; border: 1px solid #e2e8f0; padding: 2px 4px; border-radius: 3px;">
                                        {{ $d->status }}
                                    </span>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot class="fw-bold" style="border-top: 3px solid #1e40af; background: #f8fafc;">
                    <tr>
                        <td class="no-print"></td>
                        <td colspan="{{ in_array('numero', $colunasSelecionadas) + in_array('obra', $colunasSelecionadas) + in_array('competencia', $colunasSelecionadas) + in_array('periodo', $colunasSelecionadas) - 1}}" class="text-end text-primary" style="padding: 15px 4px;">TOTAL CONSOLIDADO:</td>
                        @if(in_array('valor_medicao', $colunasSelecionadas)) <td class="text-end">R$ {{ number_format($dadosFormatados->sum('valor_medicao'), 2, ',', '.') }}</td> @endif
                        @if(in_array('valor_pago', $colunasSelecionadas)) <td class="text-end">R$ {{ number_format($dadosFormatados->sum('valor_pago'), 2, ',', '.') }}</td> @endif
                        @if(in_array('saldo_pagar', $colunasSelecionadas)) <td class="text-end text-danger">R$ {{ number_format($dadosFormatados->sum('saldo_pagar'), 2, ',', '.') }}</td> @endif
                        <td colspan="1"></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
