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
        .table-clean td { padding: 10px 4px; border-bottom: 1px solid #f1f5f9; vertical-align: middle !important; text-align: center !important; word-wrap: break-word; }
        .table-clean th { vertical-align: middle !important; text-align: center !important; }

        /* DESTAQUES FINANCEIROS */
        .val-medido { color: #0284c7; font-weight: 700; }
        .val-saldo { color: #dc2626; font-weight: 800; }

        .text-end { text-align: right !important; }
        .text-center { text-align: center !important; }
        .fw-bold { font-weight: 700 !important; }

        /* FILTROS CLEAN */
        .filter-area { border-bottom: 2px solid #0B6094; padding-bottom: 20px; margin-bottom: 25px; }
        .filter-panel { padding: 20px; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 8px 24px rgba(15, 23, 42, .05); }
        .filter-section-title { margin-bottom: 14px; color: #334155; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; }
        .column-panel { padding: 16px 18px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; }
        .filter-actions { padding-top: 18px; border-top: 1px solid #e2e8f0; }
        .label-filter { font-size: 10px; font-weight: 800; color: #0B6094; text-transform: uppercase; letter-spacing: 0.5px; }
        .bg-custom-light { background-color: #f1f5f9 !important; border: none !important; }

        .btn-view-ficha { display: inline-flex; align-items: center; gap: 4px; padding: 4px 8px; color: #0B6094; font-size: 10px; font-weight: 700; text-decoration: none; background: #eaf5fb; border: 1px solid #c9e3f0; border-radius: 7px; transition: all 0.2s; }
        .btn-view-ficha:hover { color: #fff; background: #0B6094; border-color: #0B6094; }
    </style>

    <div class="container-fluid py-3">

        {{-- ÁREA DE FILTROS (NO-PRINT) --}}
        <div class="filter-area no-print">
            <form action="{{ route('relatorios.convenios') }}" method="GET" id="formRelatorio">
                <input type="hidden" name="acao" id="acao_input" value="visualizar">
                <input type="hidden" name="colunas_enviadas" value="1">

                <div class="filter-panel">
                    <div class="filter-section-title">Filtros do relatório</div>
                    <div class="row g-3 align-items-end">
                    <div class="col-lg-4 col-md-6">
                        <span class="label-filter">Busca</span>
                        <input type="text" name="q" class="form-control form-control-sm bg-custom-light" value="{{ request('q') }}" placeholder="Nº Convênio ou Objeto...">
                    </div>

                    <div class="col-lg-2 col-md-6">
                        <span class="label-filter">Esfera</span>
                        <select name="esfera" class="form-select form-select-sm bg-custom-light">
                            <option value="">Todas</option>
                            <option value="estadual" {{ request('esfera') == 'estadual' ? 'selected' : '' }}>Estadual</option>
                            <option value="federal" {{ request('esfera') == 'federal' ? 'selected' : '' }}>Federal</option>
                        </select>
                    </div>

                    <div class="col-lg-3 col-md-6">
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

                    <div class="col-lg-3 col-md-6">
                        <span class="label-filter">Situação</span>
                        <select name="situacao" class="form-select form-select-sm bg-custom-light">
                            <option value="">Todas</option>
                            @foreach($situacoesConvenio as $valor => $rotulo)
                                <option value="{{ $valor }}" {{ request('situacao') === $valor ? 'selected' : '' }}>{{ $rotulo }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <span class="label-filter">Vigência do Convênio</span>
                        <select name="vigencia" class="form-select form-select-sm bg-custom-light">
                            <option value="">Todas</option>
                            <option value="vigentes" {{ request('vigencia') === 'vigentes' ? 'selected' : '' }}>Vigentes</option>
                            <option value="vencidos" {{ request('vigencia') === 'vencidos' ? 'selected' : '' }}>Vencidos</option>
                            <option value="vence_30" {{ request('vigencia') === 'vence_30' ? 'selected' : '' }}>Vence em até 30 dias</option>
                            <option value="vence_60" {{ request('vigencia') === 'vence_60' ? 'selected' : '' }}>Vence em até 60 dias</option>
                            <option value="vence_90" {{ request('vigencia') === 'vence_90' ? 'selected' : '' }}>Vence em até 90 dias</option>
                            <option value="sem_vigencia" {{ request('vigencia') === 'sem_vigencia' ? 'selected' : '' }}>Sem vigência informada</option>
                        </select>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <label class="label-filter" for="vigencia_inicio">Data inicial</label>
                        <input type="date"
                               id="vigencia_inicio"
                               name="vigencia_inicio"
                               value="{{ request('vigencia_inicio') }}"
                               class="form-control form-control-sm bg-custom-light">
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <label class="label-filter" for="vigencia_fim">Data final</label>
                        <input type="date"
                               id="vigencia_fim"
                               name="vigencia_fim"
                               value="{{ request('vigencia_fim') }}"
                               class="form-control form-control-sm bg-custom-light">
                    </div>

                    <div class="col-12 d-flex gap-2 justify-content-end filter-actions">
                        <button type="submit" onclick="document.getElementById('acao_input').value='visualizar'" class="btn btn-primary btn-sm px-3 shadow-sm" style="background-color: #0B6094; border:none;">Filtrar</button>
                        <button type="submit" onclick="document.getElementById('acao_input').value='excel'" class="btn btn-success btn-sm px-3 shadow-sm">Excel</button>
                        <a href="{{ route('relatorios.convenios.pdf', request()->except('acao')) }}" class="btn btn-dark btn-sm px-3 shadow-sm">Baixar PDF</a>
                        <a href="{{ route('relatorios.convenios') }}" class="btn btn-link btn-sm text-muted text-decoration-none">Limpar</a>
                    </div>
                    </div>

                <div class="column-panel mt-4">
                    <span class="filter-section-title d-block mb-3">Colunas exibidas no grid</span>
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

                <div class="table-responsive">
                <table class="table-clean" style="min-width: {{ max(1000, count($colunasSelecionadas) * 115) }}px;">
                    <thead>
                    <tr>
                        <th class="no-print text-center" style="width: 78px;">Detalhes</th>
                        @foreach($colunasSelecionadas as $coluna)
                            <th class="{{ in_array($coluna, ['valor_repasse', 'contrapartida', 'valor_global', 'entradas_financeiro', 'valor_pago_financeiro', 'saldo_em_conta', 'valor_medido', 'saldo_convenio']) ? 'text-end' : '' }}">
                                {{ $colunasDisponiveis[$coluna] }}
                            </th>
                        @endforeach
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($dadosFormatados as $d)
                        <tr>
                            <td class="no-print text-center">
                                <a href="{{ route('relatorios.convenio.individual', $d->raw->id) }}" class="btn-view-ficha">
                                    Detalhes <span aria-hidden="true">→</span>
                                </a>
                            </td>
                            @foreach($colunasSelecionadas as $coluna)
                                @switch($coluna)
                                    @case('numero') <td class="fw-bold" style="color: #0B6094;">{{ $d->numero }}</td> @break
                                    @case('numero_complementar') <td>{{ $d->numero_complementar }}</td> @break
                                    @case('objeto_convenio') <td>{{ $d->objeto }}</td> @break
                                    @case('obra_vinculada') <td>{{ $d->obra_vinculada }}</td> @break
                                    @case('numero_contrato') <td>{{ $d->numero_contrato }}</td> @break
                                    @case('vigencia_contrato')
                                        <td class="text-center">{{ $d->vigencia_contrato_data }}<br><small class="{{ $d->vigencia_contrato_dias < 0 ? 'text-danger' : 'text-muted' }}">{{ $d->vigencia_contrato_dias }}d</small></td>
                                        @break
                                    @case('concedente') <td>{{ $d->concedente_sigla }}</td> @break
                                    @case('valor_repasse') <td class="text-end">R$ {{ number_format($d->valor_repasse, 2, ',', '.') }}</td> @break
                                    @case('contrapartida') <td class="text-end">R$ {{ number_format($d->contrapartida, 2, ',', '.') }}</td> @break
                                    @case('valor_global') <td class="text-end fw-bold">R$ {{ number_format($d->valor_global, 2, ',', '.') }}</td> @break
                                    @case('entradas_financeiro') <td class="text-end">R$ {{ number_format($d->entradas, 2, ',', '.') }}</td> @break
                                    @case('valor_pago_financeiro') <td class="text-end">R$ {{ number_format($d->valor_pago, 2, ',', '.') }}</td> @break
                                    @case('saldo_em_conta') <td class="text-end fw-bold text-success">R$ {{ number_format($d->saldo_conta, 2, ',', '.') }}</td> @break
                                    @case('valor_medido') <td class="text-end val-medido">R$ {{ number_format($d->valor_medido, 2, ',', '.') }}</td> @break
                                    @case('saldo_convenio') <td class="text-end val-saldo">R$ {{ number_format($d->saldo_convenio, 2, ',', '.') }}</td> @break
                                    @case('vigencia')
                                        <td class="text-center">{{ $d->vigencia_conv_data }}<br>@if($d->vigencia_conv_data !== '—')<small class="{{ $d->vigencia_conv < 0 ? 'text-danger' : 'text-muted' }}">{{ $d->vigencia_conv }}d</small>@endif</td>
                                        @break
                                    @case('situacao')
                                        <td><span class="badge bg-light text-dark border">{{ $d->situacao_label }}</span></td>
                                        @break
                                @endswitch
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($colunasSelecionadas) + 1 }}" class="text-center text-muted py-4">Nenhum convênio encontrado para os filtros informados.</td></tr>
                    @endforelse
                    </tbody>
                    <tfoot class="fw-bold" style="border-top: 3px solid #0B6094; background: #f8fafc;">
                    <tr>
                        <td class="no-print text-center" style="color: #0B6094;">Totais</td>
                        @foreach($colunasSelecionadas as $coluna)
                            @php
                                $totalCampo = [
                                    'valor_repasse' => 'valor_repasse',
                                    'contrapartida' => 'contrapartida',
                                    'valor_global' => 'valor_global',
                                    'entradas_financeiro' => 'entradas',
                                    'valor_pago_financeiro' => 'valor_pago',
                                    'saldo_em_conta' => 'saldo_conta',
                                    'valor_medido' => 'valor_medido',
                                    'saldo_convenio' => 'saldo_convenio',
                                ][$coluna] ?? null;
                            @endphp
                            <td class="{{ $totalCampo ? 'text-end' : '' }}">
                                @if($totalCampo)
                                    R$ {{ number_format($dadosFormatados->sum($totalCampo), 2, ',', '.') }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    </tfoot>
                </table>
                </div>
            </div>
        </div>
    </div>
@endsection
