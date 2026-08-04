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



        .document-wrapper { background: #fff; padding: 10px; color: #333; width: 100%; max-width: 100%; }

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
        .val-pago { color: #16a34a; font-weight: 700; }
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

        /* Estilo do Botão Individual */
        .btn-view-ficha { display: inline-flex; align-items: center; gap: 4px; padding: 4px 8px; color: #0B6094; font-size: 10px; font-weight: 700; text-decoration: none; background: #eaf5fb; border: 1px solid #c9e3f0; border-radius: 7px; transition: all 0.2s; }
        .btn-view-ficha:hover { color: #fff; background: #0B6094; border-color: #0B6094; }
    </style>

    <div class="container-fluid py-3">

        {{-- ÁREA DE FILTROS (NO-PRINT) --}}
        <div class="filter-area no-print">
            <form action="{{ route('relatorios.geral') }}" method="GET" id="formRelatorio">
                <input type="hidden" name="acao" id="acao_input" value="visualizar">
                <input type="hidden" name="colunas_enviadas" value="1">

                <div class="filter-panel">
                    <div class="filter-section-title">Filtros do relatório</div>
                    <div class="row g-3 align-items-end">
                    <div class="col-lg-4 col-md-6">
                        <span class="label-filter">Busca</span>
                        <input type="text" name="q" class="form-control form-control-sm bg-custom-light" value="{{ request('q') }}" placeholder="Objeto ou Secretaria...">
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <span class="label-filter">Tipo</span>
                        <select name="v_projeto" class="form-select form-select-sm bg-custom-light">
                            <option value="">Todos</option>
                            <option value="S" {{ request('v_projeto') == 'S' ? 'selected' : '' }}>Projeto</option>
                            <option value="N" {{ request('v_projeto') == 'N' ? 'selected' : '' }}>Obra</option>
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <span class="label-filter">Secretaria</span>
                        <select name="secretaria_id" class="form-select form-select-sm bg-custom-light">
                            <option value="">Todas</option>
                            @foreach($secretarias as $sec)
                                <option value="{{ $sec->id }}" {{ request('secretaria_id') == $sec->id ? 'selected' : '' }}>{{ $sec->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 d-flex gap-2 justify-content-end filter-actions">
                        <button type="submit" onclick="document.getElementById('acao_input').value='visualizar'" class="btn btn-primary btn-sm px-3 shadow-sm" style="background-color: #0B6094; border:none;">Filtrar</button>
                        <button type="submit" onclick="document.getElementById('acao_input').value='excel'" class="btn btn-success btn-sm px-3 shadow-sm">Excel</button>
                        <a href="{{ route('relatorios.geral.pdf', request()->except('acao')) }}" class="btn btn-dark btn-sm px-3 shadow-sm">Baixar PDF</a>
                        <a href="{{ route('relatorios.geral') }}" class="btn btn-link btn-sm text-muted text-decoration-none">Limpar</a>
                    </div>
                    </div>

                <div class="column-panel mt-4">
                    <span class="filter-section-title d-block mb-3">Colunas exibidas no grid</span>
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
                </div>
            </form>
        </div>

        <div id="print-area">
            <div class="document-wrapper">

                {{-- CABEÇALHO INSTITUCIONAL --}}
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
                            <span class="text-secondary fw-bold small">Relatório Geral de Obras e Investimentos</span>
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
                            <th class="{{ in_array($coluna, ['valor_contrato', 'valor_medido', 'valor_pago', 'saldo']) ? 'text-end' : '' }}">
                                {{ $colunasDisponiveis[$coluna] }}
                            </th>
                        @endforeach
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($dadosFormatados as $d)
                        <tr>
                            <td class="no-print text-center">
                                <a href="{{ route('relatorios.obra.individual', $d->raw->id) }}" class="btn-view-ficha">
                                    Detalhes <span aria-hidden="true">→</span>
                                </a>
                            </td>
                            @foreach($colunasSelecionadas as $coluna)
                                @switch($coluna)
                                    @case('objeto') <td class="fw-bold" style="color: #0B6094;">{{ Str::limit($d->raw->objeto, 80) }}</td> @break
                                    @case('secretaria') <td>{{ $d->raw->secretaria->nome ?? '—' }}</td> @break
                                    @case('vprojeto') <td>{{ $d->tipo_label }}</td> @break
                                    @case('empresa') <td>{{ $d->empresa }}</td> @break
                                    @case('vencimento') <td>{{ $d->data_final ? \Carbon\Carbon::parse($d->data_final)->format('d/m/Y') : '—' }}</td> @break
                                    @case('vigencia') <td class="{{ $d->vigencia < 0 ? 'text-danger fw-bold' : '' }}">{{ (int) $d->vigencia }}d</td> @break
                                    @case('valor_contrato') <td class="text-end">R$ {{ number_format($d->raw->valor_contrato, 2, ',', '.') }}</td> @break
                                    @case('valor_medido') <td class="text-end val-medido">R$ {{ number_format($d->valor_medido, 2, ',', '.') }}</td> @break
                                    @case('valor_pago') <td class="text-end val-pago">R$ {{ number_format($d->valor_pago, 2, ',', '.') }}</td> @break
                                    @case('saldo') <td class="text-end val-saldo">R$ {{ number_format($d->valor_a_pagar, 2, ',', '.') }}</td> @break
                                    @case('situacao') <td><span class="badge bg-light text-dark border">{{ $d->raw->situacao }}</span></td> @break
                                @endswitch
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($colunasSelecionadas) + 1 }}" class="text-center text-muted py-4">Nenhuma obra encontrada para os filtros informados.</td></tr>
                    @endforelse
                    </tbody>
                    <tfoot class="fw-bold" style="border-top: 3px solid #0B6094; background: #f8fafc;">
                    <tr>
                        <td class="no-print text-center" style="color: #0B6094;">Totais</td>
                        @foreach($colunasSelecionadas as $coluna)
                            @php
                                $total = match ($coluna) {
                                    'valor_contrato' => $dadosFormatados->sum(fn ($d) => $d->raw->valor_contrato),
                                    'valor_medido' => $dadosFormatados->sum('valor_medido'),
                                    'valor_pago' => $dadosFormatados->sum('valor_pago'),
                                    'saldo' => $dadosFormatados->sum('valor_a_pagar'),
                                    default => null,
                                };
                            @endphp
                            <td class="{{ $total !== null ? 'text-end' : 'text-center' }}">
                                {{ $total !== null ? 'R$ '.number_format($total, 2, ',', '.') : '—' }}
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
