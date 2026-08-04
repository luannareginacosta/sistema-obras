@extends('layouts.template')

@section('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
@endsection

@section('content')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">

    @php
        use Illuminate\Support\Carbon;
        use Illuminate\Support\Str;
        Carbon::setLocale('pt_BR');

        $fmtDate     = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';
        $fmtMoney    = fn($v) => !is_null($v) ? ('R$ '.number_format((float)$v, 2, ',', '.')) : '—';

        // Lógica de Situação
        $situacao = $convenio->situacao;
        $corStatus = match($situacao) {
            'assinado', 'em_execucao' => 'bg-success',
            'proposta' => 'bg-warning text-dark',
            'concluido', 'encerrado' => 'bg-primary',
            'cancelado' => 'bg-danger',
            default => 'bg-secondary',
        };

        // Lógica de Monitoramento de Prazo (Vigência)
        $hoje = Carbon::today();
        $dataFim = $convenio->vigencia_fim ? Carbon::parse($convenio->vigencia_fim) : null;
        $diasRestantes = $dataFim ? $hoje->diffInDays($dataFim, false) : null;

        $prazoStatus = 'normal';
        $prazoCor = 'text-success';
        $prazoBg = 'bg-success';

        if ($diasRestantes !== null) {
            if ($diasRestantes < 0) {
                $prazoStatus = 'vencido';
                $prazoCor = 'text-danger';
                $prazoBg = 'bg-danger text-white';
            } elseif ($diasRestantes <= 60) {
                $prazoStatus = 'critico';
                $prazoCor = 'text-warning';
                $prazoBg = 'bg-warning text-dark';
            } else {
                $prazoBg = 'bg-success text-white';
            }
        }
    @endphp

    <style>
        .card-header-custom { background: #f8f9fa; border-bottom: 1px solid #eee; padding: 15px 20px; font-weight: 700; color: #333; display: flex; align-items: center; gap: 10px; border-radius: 12px 12px 0 0 !important; }
        .info-label { font-size: 11px; text-transform: uppercase; color: #6c757d; font-weight: 700; margin-bottom: 2px; }
        .info-value { font-size: 14px; color: #2d3748; font-weight: 600; }
        .section-card { border: 1px solid #eef0f2; border-radius: 12px; background: #fff; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,.02); }
        .icon-circle { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: #f0f4f8; color: #555; }
        .icon-blue { color: #0d6efd !important; background: rgba(13, 110, 253, 0.1) !important; }
        .icon-green { color: #198754 !important; background: rgba(25, 135, 84, 0.1) !important; }
        .icon-yellow { color: #f59e0b !important; background: rgba(245, 158, 11, 0.1) !important; }
        .icon-purple { color: #6f42c1 !important; background: rgba(111, 66, 193, 0.1) !important; }
        .border-left-primary { border-left: 4px solid #0d6efd !important; }
        .border-left-success { border-left: 4px solid #198754 !important; }

        .avatar-obra { width: 42px; height: 42px; border-radius: 50%; object-fit: cover; border: 2px solid #fff; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .avatar-placeholder { width: 42px; height: 42px; border-radius: 50%; background: #f8f9fa; display: flex; align-items: center; justify-content: center; color: #adb5bd; border: 1px solid #dee2e6; }
    </style>

    <div class="main-content-container p-4">

        {{-- TOPO COM MONITOR DE PRAZO --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-0 fw-bold">Convênio № {{ $convenio->numero }}</h2>
                <div class="mt-2 d-flex gap-2 flex-wrap">
                    <span class="badge {{ $corStatus }} px-3 py-2 text-uppercase shadow-sm">
                        <i class="ti ti-activity me-1"></i> {{ str_replace('_', ' ', $situacao) }}
                    </span>

                    @if($diasRestantes !== null)
                        <span class="badge {{ $prazoBg }} px-3 py-2 shadow-sm border">
                            <i class="ti ti-clock-hour-4 me-1"></i>
                            @if($diasRestantes < 0)
                                VENCIDO HÁ {{ abs($diasRestantes) }} DIAS
                            @elseif($diasRestantes == 0)
                                VENCE HOJE!
                            @else
                                VENCE EM {{ $diasRestantes }} DIAS
                            @endif
                        </span>
                    @endif

                    <span class="badge bg-white text-dark border px-3 py-2 shadow-sm">
                        <i class="ti ti-building-bank me-1"></i> {{ $convenio->concedente?->sigla }}
                    </span>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('relatorios.convenio.individual', $convenio->id) }}" class="btn btn-outline-secondary shadow-sm"><i class="ti ti-file-report me-1"></i> Relatório</a>
                <a href="{{ route('convenios.edit', $convenio) }}" class="btn btn-outline-primary shadow-sm"><i class="ti ti-edit me-1"></i> Editar</a>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">

                {{-- DADOS DO CONVÊNIO --}}
                <div class="section-card border-left-primary shadow-sm">
                    <div class="card-header-custom">
                        <div class="icon-circle icon-blue"><i class="ti ti-file-certificate fs-4"></i></div>
                        DADOS DO CONVÊNIO E TEMPO
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-4">
                            <div class="col-md-12">
                                <div class="info-label">Objeto Licitado/Conveniado</div>
                                <div class="info-value fs-5 text-dark">{{ $convenio->objeto_resumido }}</div>
                            </div>
                            <div class="col-md-6 border-end">
                                <div class="info-label">Concedente</div>
                                <div class="info-value">{{ $convenio->concedente?->descricao }}</div>
                            </div>
                            <div class="col-md-3 border-end">
                                <div class="info-label">Vigência Inicial</div>
                                <div class="info-value">{{ $fmtDate($convenio->vigencia_inicio) }}</div>
                            </div>
                            <div class="col-md-3">
                                <div class="info-label">Vigência Final</div>
                                <div class="info-value {{ $prazoCor }}">{{ $fmtDate($convenio->vigencia_fim) }}</div>

                                {{-- Barra de consumo de tempo --}}
                                @if($diasRestantes !== null && $diasRestantes > 0)
                                    @php
                                        $totalDias = Carbon::parse($convenio->vigencia_inicio)->diffInDays($dataFim);
                                        $decorridos = Carbon::parse($convenio->vigencia_inicio)->diffInDays($hoje);
                                        $percTempo = $totalDias > 0 ? min(100, round(($decorridos / $totalDias) * 100)) : 0;
                                    @endphp
                                    <div class="progress mt-1" style="height: 6px;">
                                        <div class="progress-bar {{ $percTempo > 85 ? 'bg-danger' : 'bg-primary' }}" style="width: {{ $percTempo }}%"></div>
                                    </div>
                                    <div class="text-muted" style="font-size: 9px; margin-top: 2px;">{{ $percTempo }}% do prazo decorrido</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- FINANCEIRO --}}
                {{-- SEÇÃO FINANCEIRA GLOBAL --}}
                <div class="section-card border-left-success shadow-sm">
                    <div class="card-header-custom p-3">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle icon-green"><i class="ti ti-report-money fs-4"></i></div>
                            <h6 class="mb-0 fw-bold text-dark text-uppercase fs-14">Gestão Financeira do Convênio</h6>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        {{-- KPIs SUPERIORES --}}
                        <div class="row g-3 mb-4 text-center">
                            <div class="col-md-4">
                                <div class="p-3 border rounded bg-light shadow-xs">
                                    <div class="info-label">Valor Repasse</div>
                                    <div class="info-value fs-5 text-success">{{ $fmtMoney($convenio->valor_repasse) }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 border rounded bg-light shadow-xs">
                                    <div class="info-label">Contrapartida</div>
                                    <div class="info-value fs-5 text-dark">{{ $fmtMoney($convenio->contrapartida) }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 border border-success rounded bg-success bg-opacity-10 shadow-xs">
                                    <div class="info-label text-success font-weight-bold">Global Efetivo</div>
                                    <div class="info-value fs-5 text-success">{{ $fmtMoney($convenio->valor_global) }}</div>
                                </div>
                            </div>
                        </div>

                        {{-- GRID DE SUB-CARDS --}}
                        <div class="row g-4">
                            {{-- SUB-CARD: FLUXO DE CAIXA --}}
                            <div class="col-12">
                                <div class="border rounded-12 overflow-hidden shadow-xs bg-white">
                                    <div class="p-3 border-bottom d-flex align-items-center justify-content-between bg-light bg-opacity-50">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="ti ti-receipt-2 text-success fs-4"></i>
                                            <span class="fw-bold text-dark fs-13 text-uppercase">Execução Financeira (Fluxo)</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="d-none d-md-flex gap-2">
                                                @php
                                                    $totalEntradas = $convenio->financeiros->where('tipo', 'ENTRADA')->sum('valor');
                                                    $totalSaidas   = $convenio->financeiros->where('tipo', 'SAIDA')->sum('valor');
                                                    $saldo = $totalEntradas - $totalSaidas;
                                                @endphp

                                                <span class="badge bg-success bg-opacity-10 text-success border border-success px-2 py-1 fs-10">
            ENTRADAS: {{ $fmtMoney($totalEntradas) }}
        </span>

                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger px-2 py-1 fs-10">
            SAÍDAS: {{ $fmtMoney($totalSaidas) }}
        </span>

                                                <span class="badge {{ $saldo >= 0 ? 'bg-primary bg-opacity-10 text-primary border-primary' : 'bg-danger bg-opacity-10 text-danger border-danger' }} px-2 py-1 fs-10">
            SALDO: {{ $fmtMoney($saldo) }}
        </span>
                                            </div>

                                            {{-- Botão Gerenciar com o padrão Azul que definimos --}}
                                            <a href="{{ route('convenios.financeiro.index', $convenio->id) }}"
                                               class="btn btn-xs text-white fw-bold px-3 shadow-sm fs-11"
                                               style="background: #0d6efd;">
                                                <i class="ti ti-settings me-1"></i> GERENCIAR
                                            </a>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="bg-light small">
                                            <tr>
                                                <th class="ps-4">DATA / TIPO</th>
                                                <th>DESCRIÇÃO / ORIGEM</th>
                                                <th>FONTE / CONTA</th>
                                                <th class="text-end">VALOR</th>
                                                <th class="text-center pe-4">AÇÃO</th>
                                            </tr>
                                            </thead>
                                            <tbody class="small">
                                            @forelse($convenio->financeiros->sortByDesc('data')->take(5) as $fin)
                                                <tr>
                                                    <td class="ps-4">
                                                        <div class="fw-bold text-dark fs-11">{{ $fin->data->format('d/m/Y') }}</div>
                                                        <span class="badge {{ $fin->tipo == 'ENTRADA' ? 'bg-success' : 'bg-danger' }} px-2 py-0 fs-8">{{ $fin->tipo }}</span>
                                                    </td>
                                                    <td>
                                                        {{-- Mostra a observação e se é automático --}}
                                                        <div class="fw-bold text-dark fs-11 text-uppercase">{{ Str::limit($fin->observacao, 40) }}</div>
                                                        @if($fin->fonte == 'MEDIÇÃO')
                                                            <span class="badge bg-info bg-opacity-10 text-info fs-8 border border-info">AUTO: MEDIÇÃO</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="fw-bold text-dark fs-10">{{ $fin->fonte_recurso }}</div>
                                                        <div class="text-muted fs-10">{{ $fin->conta->nome ?? 'S/ Conta' }}</div>
                                                    </td>
                                                    <td class="text-end fw-bold {{ $fin->tipo == 'ENTRADA' ? 'text-success' : 'text-danger' }}">
                                                        {{ $fin->tipo == 'SAIDA' ? '-' : '' }}{{ $fmtMoney($fin->valor) }}
                                                    </td>
                                                    <td class="text-center pe-4">
                                                        <div class="d-flex justify-content-center gap-1">
                                                            {{-- Link para a Medição (Botão de Olho) --}}
                                                            @if($fin->fonte == 'MEDIÇÃO' && str_contains($fin->documento, 'PAG-MED'))
                                                                @php
                                                                    // Extração segura do ID da medição
                                                                    $partes = explode('-', $fin->documento);
                                                                    $idBruto = $partes[2] ?? null;
                                                                    $medId = $idBruto ? explode(' ', trim($idBruto))[0] : null;
                                                                @endphp
                                                                @if($medId && is_numeric($medId))
                                                                    <a href="{{ route('medicoes.show', ['medicao' => $medId]) }}"
                                                                       class="btn btn-sm btn-light border p-1" title="Ver Medição">
                                                                        <i class="ti ti-eye text-warning fs-14"></i>
                                                                    </a>
                                                                @endif
                                                            @endif

                                                            {{-- Botão do Comprovante --}}
                                                            @if($fin->comprovante_pdf)
                                                                <a href="{{ \Storage::url($fin->comprovante_pdf) }}" target="_blank"
                                                                   class="btn btn-sm btn-light border p-1" title="Ver PDF">
                                                                    <i class="ti ti-file-download text-primary fs-14"></i>
                                                                </a>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="5" class="text-center py-4 text-muted small">Nenhum lançamento financeiro.</td></tr>
                                            @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="p-2 px-4 border-top bg-light bg-opacity-25 d-flex justify-content-between align-items-center">
                                        <span class="fs-10 fw-bold text-muted text-uppercase">Lançamentos: {{ $convenio->financeiros->count() }}</span>
                                        <a href="{{ route('convenios.financeiro.index', $convenio->id) }}" class="btn btn-link btn-sm text-success fw-bold p-0 fs-11 text-decoration-none">VER EXTRATO <i class="ti ti-arrow-right"></i></a>
                                    </div>
                                </div>
                            </div>
                            {{-- SUB-CARD: CRONOGRAMA --}}
                            <div class="col-12">
                                <div class="border rounded-12 overflow-hidden shadow-xs bg-white">
                                    <div class="p-3 border-bottom d-flex align-items-center justify-content-between bg-light bg-opacity-50">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="ti ti-calendar-stats text-warning fs-4"></i>
                                            <span class="fw-bold text-dark fs-13 text-uppercase">Cronograma de Desembolso</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-3">
                                            @php
                                                $totalPrev = $convenio->cronogramas->sum('valor_previsto');
                                                $totalExec = $convenio->cronogramas->sum('valor_executado');
                                                $percent   = $totalPrev > 0 ? round(($totalExec / $totalPrev) * 100) : 0;
                                            @endphp
                                            <span class="badge bg-warning bg-opacity-10 text-dark border border-warning px-3 py-1 fs-11 fw-bold">{{ $percent }}% LIBERADO</span>
                                            <a href="{{ route('convenios.cronograma.index', $convenio->id) }}" class="btn btn-xs btn-outline-warning text-dark fw-bold px-3 fs-11">
                                                <i class="ti ti-settings me-1"></i> GERENCIAR
                                            </a>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="bg-light small">
                                            <tr>
                                                <th class="ps-4">PARCELA</th>
                                                <th>DATA PREVISTA</th>
                                                <th class="text-end">PREVISTO</th>
                                                <th class="text-end">EXECUTADO</th>
                                                <th class="text-center pe-4">STATUS</th>
                                            </tr>
                                            </thead>
                                            <tbody class="small">
                                            @forelse($convenio->cronogramas->sortBy('parcela')->take(5) as $cron)
                                                <tr>
                                                    <td class="ps-4 fw-bold">#{{ $cron->parcela }} <small class="text-muted">({{ $cron->competencia }})</small></td>
                                                    <td>{{ $cron->data_prevista->format('d/m/Y') }}</td>
                                                    <td class="text-end fw-bold">{{ $fmtMoney($cron->valor_previsto) }}</td>
                                                    <td class="text-end fw-bold text-success">{{ $fmtMoney($cron->valor_executado) }}</td>
                                                    <td class="text-center pe-4">
                                                        @php
                                                            $stCls = match($cron->status) {
                                                                'EXECUTADO' => 'bg-success text-white',
                                                                'ATRASADO'  => 'bg-danger text-white',
                                                                'PREVISTO'  => 'bg-warning text-dark border-warning',
                                                                default     => 'bg-light text-muted'
                                                            };
                                                        @endphp
                                                        <span class="badge {{ $stCls }} px-2 py-1 fs-9">{{ $cron->status }}</span>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="5" class="text-center py-4 text-muted small">Nenhum cronograma cadastrado.</td></tr>
                                            @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="p-2 px-4 border-top bg-light bg-opacity-25 d-flex justify-content-between align-items-center">
                                        <span class="fs-10 fw-bold text-muted text-uppercase">Parcelas: {{ $convenio->cronogramas->count() }}</span>
                                        <a href="{{ route('convenios.cronograma.index', $convenio->id) }}" class="btn btn-link btn-sm text-warning fw-bold p-0 fs-11 text-decoration-none">VER TUDO <i class="ti ti-arrow-right"></i></a>
                                    </div>
                                </div>
                            </div>

                            {{-- SUB-CARD: ADITIVOS --}}
                            <div class="col-12">
                                <div class="border rounded-12 overflow-hidden shadow-xs bg-white">
                                    <div class="p-3 border-bottom d-flex align-items-center justify-content-between bg-light bg-opacity-50">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="ti ti-plus text-primary fs-4"></i>
                                            <span class="fw-bold text-dark fs-13 text-uppercase">Aditivos de Valor e Prazo</span>
                                        </div>
                                        <a href="{{ route('convenios.aditivos.index', $convenio->id) }}" class="btn btn-xs btn-outline-primary fw-bold px-3 fs-11">
                                            <i class="ti ti-list me-1"></i> GERENCIAR
                                        </a>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="bg-light small">
                                            <tr>
                                                <th class="ps-4">№ ADITIVO</th>
                                                <th>DATA</th>
                                                <th>TIPO</th>
                                                <th class="text-end">ACRÉSCIMO</th>
                                                <th class="text-center pe-4">STATUS</th>
                                            </tr>
                                            </thead>
                                            <tbody class="small">
                                            @forelse($convenio->aditivos as $ad)
                                                <tr>
                                                    <td class="ps-4 fw-bold">{{ $ad->numero }}</td>
                                                    <td>{{ $fmtDate($ad->data_assinatura) }}</td>
                                                    <td><span class="text-muted">{{ $ad->tipo }}</span></td>
                                                    <td class="text-end fw-bold text-success">{{ $fmtMoney($ad->acrescimo_global) }}</td>
                                                    <td class="text-center pe-4"><span class="badge bg-primary bg-opacity-10 text-primary border border-primary px-2 py-1 fs-9">{{ $ad->status }}</span></td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="5" class="text-center py-4 text-muted small">Sem aditivos registrados.</td></tr>
                                            @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <style>
                    .rounded-12 { border-radius: 12px !important; }
                    .shadow-xs { box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
                    .fs-9 { font-size: 9px !important; }
                    .fs-10 { font-size: 10px !important; }
                </style>
                {{-- OBRAS --}}

                {{-- SEÇÃO DE OBRAS VINCULADAS - PADRÃO "OBRAS ATENDIDAS" --}}
                <div class="section-card shadow-sm border-left-primary bg-white rounded-16 overflow-hidden mb-4" style="border-left: 5px solid #0d6efd !important;">
                    <div class="card-header-custom p-3 border-bottom d-flex align-items-center justify-content-between bg-white">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle icon-blue"><i class="ti ti-building-bridge fs-4"></i></div>
                            <h6 class="fw-bold mb-0 text-dark fs-13 text-uppercase">OBRAS VINCULADAS ({{ $obrasVinculadas->count() }})</h6>
                        </div>
                        {{-- Badge de Contagem no topo --}}
                        <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-1 fs-11 fw-bold">
            {{ $obrasVinculadas->count() }} Total
        </span>
                    </div>

                    <div class="card-body p-3">
                        <div class="row g-3">
                            @forelse($obrasVinculadas as $obra)
                                @php
                                    // Busca a capa ou a primeira imagem
                                    $capa = $obra->arquivos->where('vcapa', 'S')->first() ?? $obra->arquivos->first();
                                    $capaUrl = $capa ? \Storage::url($capa->caminho) : asset('assets/images/placeholder-obra.webp');

                                    // Lógica de Cores por Status
                                    $isExecucao = str_contains(strtolower($obra->situacao), 'execucao');
                                    $statusClass = $isExecucao ? 'success' : 'primary';
                                    $borderColorInner = $isExecucao ? '#198754' : '#0d6efd';
                                @endphp

                                <div class="col-12">
                                    {{-- Card interno com clique total e borda lateral dinâmica --}}
                                    <div class="obra-item-card p-3 rounded-12 shadow-xs transition-all bg-white border"
                                         onclick="window.location='{{ route('obras.show', $obra->id) }}'"
                                         style="cursor: pointer; border-left: 5px solid {{ $borderColorInner }} !important; border-color: #f1f1f1 !important;">

                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="d-flex align-items-center flex-grow-1 min-w-0">
                                                {{-- Miniatura da Obra --}}
                                                <div class="me-3 flex-shrink-0">
                                                    <div class="position-relative" style="width: 65px; height: 65px;">
                                                        <img src="{{ $capaUrl }}"
                                                             class="rounded-12 object-fit-cover w-100 h-100 border shadow-xs"
                                                             alt="Capa"
                                                             onerror="this.src='https://placehold.co/65x65?text=Obra'">
                                                        <span class="status-dot-floating bg-{{ $statusClass }} border border-2 border-white rounded-circle shadow-sm" style="width: 12px; height: 12px; position: absolute; bottom: 2px; right: 2px;"></span>
                                                    </div>
                                                </div>

                                                {{-- Detalhes com Quebra de Linha (Não passa pro lado) --}}
                                                <div class="flex-grow-1 min-w-0">
                                                    <div class="fw-bold text-dark fs-14 mb-1 line-clamp-2" title="{{ $obra->objeto }}" style="line-height: 1.4;">
                                                        {{ $obra->objeto }}
                                                    </div>

                                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        <span class="badge bg-{{ $statusClass }} bg-opacity-10 text-{{ $statusClass }} fw-bold text-uppercase" style="font-size: 8px; padding: 3px 7px; border-radius: 4px;">
                                            {{ $obra->situacao }}
                                        </span>
                                                        <span class="text-muted fw-bold" style="font-size: 11px;">
                                            {{ $fmtMoney($obra->valor_estimado) }}
                                        </span>
                                                        <span class="text-muted fs-10 opacity-50">• ID: #{{ $obra->id }}</span>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Indicador de clique --}}
                                            <div class="ms-3 flex-shrink-0">
                                                <i class="ti ti-chevron-right text-muted opacity-40 fs-4"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="col-12 text-center py-5">
                                    <div class="empty-state-icon bg-light rounded-circle d-inline-flex p-4 mb-3">
                                        <i class="ti ti-building-off fs-1 text-muted opacity-50"></i>
                                    </div>
                                    <p class="text-muted fw-medium mb-0">Nenhuma obra vinculada encontrada.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <style>
                    /* Estilos para garantir o padrão visual */
                    .rounded-16 { border-radius: 16px !important; }
                    .rounded-12 { border-radius: 12px !important; }
                    .shadow-xs { box-shadow: 0 1px 3px rgba(0,0,0,0.05); }

                    /* Quebra de linha inteligente: evita que o texto empurre o card pro lado */
                    .line-clamp-2 {
                        display: -webkit-box;
                        -webkit-line-clamp: 2;
                        -webkit-box-orient: vertical;
                        overflow: hidden;
                    }

                    /* Efeito de hover suave */
                    .obra-item-card {
                        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
                    }

                    .obra-item-card:hover {
                        background-color: #fcfcfd !important;
                        transform: translateY(-2px);
                        box-shadow: 0 5px 15px rgba(0,0,0,0.08) !important;
                        border-color: #e0e0e0 !important;
                    }

                    .transition-all { transition: all 0.2s ease-in-out; }
                </style>            </div>

            <div class="col-lg-4">
                {{-- DEMANDAS E ATIVIDADES DO CONVÊNIO --}}
                <div class="section-card border-left-purple shadow-sm">
                    <div class="card-header-custom justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle icon-purple"><i class="ti ti-list-check fs-4"></i></div>
                            <span class="text-uppercase">Demandas do Convênio</span>
                        </div>
                        <a href="{{ route('demandas.create', ['vinculo_tipo' => 'convenio', 'vinculo_id' => $convenio->id]) }}"
                           class="btn btn-xs btn-purple text-white fw-bold px-3 shadow-sm fs-11"
                           style="background: #6f42c1;">
                            <i class="ti ti-plus me-1"></i> NOVA DEMANDA
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light small">
                                <tr>
                                    <th class="ps-4">OBJETO / ATIVIDADE</th>
                                    <th>RESPONSÁVEL</th>
                                    <th>PRAZO</th>
                                    <th class="text-center">STATUS</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($demandas as $demanda)
                                    <tr onclick="window.location='{{ route('demandas.show', $demanda) }}'" style="cursor: pointer;">
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark">{{ $demanda->objeto }}</div>
                                            <div class="small text-muted">{{ Str::limit($demanda->comentario, 50) }}</div>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="avatar-circle-sm bg-light text-purple fw-bold border shadow-sm"
                                                     style="width: 24px; height: 24px; font-size: 10px; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
                                                    {{ strtoupper(substr($demanda->responsavel->nome ?? '?', 0, 2)) }}
                                                </div>
                                                <span class="small fw-semibold">{{ $demanda->responsavel->nome ?? 'N/A' }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="small">
                                                <i class="ti ti-calendar-event me-1"></i> {{ $demanda->data_inicio?->format('d/m/y') ?? '—' }}
                                                <span class="text-muted mx-1">até</span>
                                                <span class="{{ $demanda->data_fim && $demanda->data_fim->isPast() && $demanda->status != 'concluido' ? 'text-danger fw-bold' : '' }}">
                                    {{ $demanda->data_fim?->format('d/m/y') ?? '—' }}
                                </span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            @php
                                                $color = match($demanda->status) {
                                                    'concluido' => 'success',
                                                    'em_andamento' => 'primary',
                                                    'pausado' => 'warning',
                                                    'cadastrado' => 'secondary',
                                                    default => 'secondary'
                                                };
                                            @endphp
                                            <span class="badge bg-{{ $color }} bg-opacity-10 text-{{ $color }} border border-{{ $color }} px-2 py-1" style="font-size: 10px;">
                                {{ strtoupper(str_replace('_', ' ', $demanda->status)) }}
                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">
                                            <i class="ti ti-clipboard-list fs-1 opacity-25 d-block mb-2 text-purple"></i>
                                            <p class="small mb-0">Nenhuma demanda registrada para este convênio.</p>
                                        </td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    {{-- RODAPÉ DO CARD --}}
                    <div class="card-footer bg-light bg-opacity-50 py-2 px-4 border-top">
                        <div class="d-flex justify-content-between align-items-center">
            <span class="small text-muted fw-bold text-uppercase" style="font-size: 10px;">
                Total: {{ $demandas->count() }} {{ Str::plural('demanda', $demandas->count()) }}
            </span>
                            <a href="{{ route('demandas.index', ['vinculo_tipo' => 'convenio', 'vinculo_id' => $convenio->id]) }}" class="btn btn-link btn-sm text-purple fw-bold p-0 text-decoration-none small" style="font-size: 11px;">
                                VER TODAS <i class="ti ti-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                {{-- MAPA DINÂMICO --}}
                <div class="section-card shadow-sm">
                    <div class="card-header-custom">
                        <div class="icon-circle icon-blue"><i class="ti ti-map-2 fs-4"></i></div>
                        MAPA DAS INTERVENÇÕES
                    </div>
                    <div class="card-body p-3">
                        <div id="map" class="rounded-3 border mb-2" style="height: 250px; background: #eee;"></div>
                        <div class="text-center small text-muted">
                            <i class="ti ti-info-circle"></i> Localização das obras atendidas.
                        </div>
                    </div>
                </div>

                {{-- DADOS COMPLEMENTARES --}}
                <div class="section-card shadow-sm">
                    <div class="card-header-custom">
                        <div class="icon-circle icon-purple"><i class="ti ti-list-numbers fs-4"></i></div>
                        NÚMEROS E LINKS
                    </div>
                    <div class="card-body p-3">
                        @foreach($convenio->numeracoes as $num)
                            <div class="mb-2 p-2 bg-light border rounded">
                                <div class="info-label">{{ $num->descricao ?? 'Número' }}</div>
                                <div class="info-value small text-primary">{{ $num->numero }}</div>
                            </div>
                        @endforeach

                        <div class="mt-3">
                            <div class="info-label mb-2">Acessos Rápidos</div>
                            @foreach($convenio->links as $link)
                                <a href="{{ $link->url }}" target="_blank" class="btn btn-sm btn-white w-100 border mb-1 text-start overflow-hidden">
                                    <i class="ti ti-external-link text-primary me-1"></i> {{ $link->descricao }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- SEÇÃO DE ARQUIVOS DO CONVÊNIO - PADRÃO MULTI-UPLOAD (CLEAN) --}}
                <div class="section-card shadow-sm border-left-purple bg-white rounded-10 overflow-hidden mb-4">
                    <div class="card-header-custom p-3 border-bottom d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle icon-purple"><i class="ti ti-file-analytics fs-4"></i></div>
                            <h6 class="fw-bold mb-0 text-dark fs-13 text-uppercase">Arquivos e Documentos ({{ $arquivosConvenio->count() }})</h6>
                        </div>
                    </div>

                    {{-- FORMULÁRIO DE UPLOAD RÁPIDO --}}
                    <div class="p-3 border-bottom bg-light bg-opacity-50">
                        <form action="{{ route('convenios.upload_arquivo') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="convenio_id" value="{{ $convenio->id }}">
                            <input type="hidden" name="tag" value="Convenio">

                            <div class="row g-2 align-items-center">
                                <div class="col">
                                    <div class="input-group shadow-sm">
                                        {{-- Multi-upload ativado --}}
                                        <input type="file" name="arquivos[]" class="form-control form-control-sm border-white shadow-none" multiple required>
                                        <button type="submit" class="btn btn-purple btn-sm px-3 shadow-none text-white" style="background: #6f42c1;" title="Fazer upload de todos">
                                            <i class="ti ti-upload me-1"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="col-auto">
                                    <div class="form-check form-switch mb-0 flex-shrink-0 bg-white px-2 py-1 rounded border shadow-xs" style="min-height: 31px; display: flex; align-items: center; gap: 5px;">
                                        <input class="form-check-input ms-0" type="checkbox" name="vcapa" value="S" id="checkCapaConvenio">
                                        <label class="form-check-label small fw-bold text-muted" for="checkCapaConvenio" style="font-size: 9px; margin-top: 2px;">CAPA</label>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-1">
                                <small class="text-muted" style="font-size: 10px;">* Selecione múltiplos arquivos segurando Ctrl ou Shift.</small>
                            </div>
                        </form>
                    </div>

                    {{-- LISTA DE ARQUIVOS COM SCROLL INTERNO --}}
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush list-scroll" style="max-height: 350px; overflow-y: auto;">
                            @forelse($arquivosConvenio as $arq)
                                <div class="list-group-item list-group-item-action py-3 border-0 border-bottom">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <a href="{{ \Storage::url($arq->caminho) }}" target="_blank" class="d-flex align-items-center overflow-hidden text-decoration-none text-dark flex-grow-1 pe-2">
                                            <div class="me-3 position-relative">
                                                @php
                                                    $ext = pathinfo($arq->caminho, PATHINFO_EXTENSION);
                                                    $icon = match(true) {
                                                        in_array($ext, ['jpg', 'jpeg', 'png', 'webp']) => ['ti-photo', 'text-primary'],
                                                        $ext === 'pdf' => ['ti-file-type-pdf', 'text-danger'],
                                                        in_array($ext, ['xls', 'xlsx', 'csv']) => ['ti-file-spreadsheet', 'text-success'],
                                                        default => ['ti-file-text', 'text-secondary'],
                                                    };
                                                @endphp
                                                <i class="ti {{ $icon[0] }} fs-2 {{ $icon[1] }}"></i>
                                                @if($arq->vcapa == 'S')
                                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-circle bg-warning p-1 border border-2 border-white">
                                        <i class="ti ti-star-filled text-white" style="font-size: 6px;"></i>
                                    </span>
                                                @endif
                                            </div>
                                            <div class="text-truncate">
                                                <div class="fw-bold small text-dark">
                                                    {{ Str::limit($arq->nome, 40) }}
                                                    @if($arq->vcapa == 'S')
                                                        <span class="badge bg-warning text-white ms-1" style="font-size: 8px;">CAPA</span>
                                                    @endif
                                                </div>
                                                <div class="text-muted" style="font-size: 10px;">
                                                    {{ strtoupper($ext) }} • Postado em {{ $arq->created_at->format('d/m/y') }}
                                                </div>
                                            </div>
                                        </a>

                                        <div class="d-flex align-items-center gap-2">
                                            <a href="{{ \Storage::url($arq->caminho) }}" download class="btn btn-sm btn-light border p-1" title="Baixar">
                                                <i class="ti ti-download text-muted"></i>
                                            </a>
                                            <form action="{{ route('convenios.delete_arquivo', $arq->id) }}" method="POST" onsubmit="return confirm('Excluir este anexo?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-light border p-1 text-danger">
                                                    <i class="ti ti-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="p-5 text-center text-muted small">
                                    <i class="ti ti-cloud-off fs-1 opacity-25 d-block mb-2"></i>
                                    Nenhum documento anexado ao convênio.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- RODAPÉ --}}
                    <div class="card-footer bg-light bg-opacity-50 py-2 px-3 border-top">
                        <div class="d-flex justify-content-between align-items-center">
            <span class="small text-muted fw-bold text-uppercase" style="font-size: 9px;">
                Total: {{ $arquivosConvenio->count() }} {{ Str::plural('Arquivo', $arquivosConvenio->count()) }}
            </span>
                            <a href="{{ route('arquivos.index', ['vinculo_id' => $convenio->id, 'tag' => 'Convenio']) }}"
                               class="btn btn-link btn-sm text-purple fw-bold p-0 text-decoration-none small"
                               style="font-size: 11px; color: #6f42c1;">
                                VER TODOS <i class="ti ti-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <style>
                    .list-scroll::-webkit-scrollbar { width: 4px; }
                    .list-scroll::-webkit-scrollbar-track { background: #f1f1f1; }
                    .list-scroll::-webkit-scrollbar-thumb { background: #ddd; border-radius: 10px; }

                    .border-left-purple { border-left: 4px solid #6f42c1 !important; }
                    .icon-purple { background: rgba(111, 66, 193, 0.1); color: #6f42c1; display: flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 8px; }
                    .rounded-10 { border-radius: 10px; }
                    .shadow-xs { box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
                </style>
                </div>
            </div>
        </div>
    </div>

    <script>
        function initMap() {
            const pontos = @json($pontosMapa);
            if (!pontos.length) {
                document.getElementById('map').innerHTML = '<div class="h-100 d-flex align-items-center justify-content-center text-muted small">Sem coordenadas.</div>';
                return;
            }

            const map = new google.maps.Map(document.getElementById("map"), {
                mapTypeId: "satellite",
                disableDefaultUI: false,
                zoomControl: true,
                // O mapId é obrigatório para Advanced Markers (pode ser qualquer string no modo dev)
                mapId: 'MAPA_CONVENIO_OBRAS'
            });

            const bounds = new google.maps.LatLngBounds();
            const infoWindow = new google.maps.InfoWindow();

            pontos.forEach(p => {
                const position = { lat: p.lat, lng: p.lng };

                // Criando o elemento do ícone redondo
                const pinElement = document.createElement('div');
                // Estilo do círculo: Se não tiver foto, damos um fundo cinza claro para o capacete
                const bgMarker = p.temFoto ? 'white' : '#f1f5f9';
                const paddingMarker = p.temFoto ? '0' : '5px';

                pinElement.innerHTML = `
                <div style="width: 42px; height: 42px; border: 3px solid white; border-radius: 50%; overflow: hidden; box-shadow: 0 2px 6px rgba(0,0,0,0.4); background: ${bgMarker}; display: flex; align-items: center; justify-content: center;">
                    <img src="${p.foto}" style="width: 100%; height: 100%; object-fit: ${p.temFoto ? 'cover' : 'contain'}; padding: ${paddingMarker};">
                </div>
            `;

                const marker = new google.maps.marker.AdvancedMarkerElement({
                    position: position,
                    map: map,
                    title: p.titulo,
                    content: pinElement
                });

                // Layout do balão (InfoWindow)
                const contentString = `
                <div style="padding: 5px; min-width: 180px; font-family: sans-serif;">
                    <div style="width: 100%; height: 100px; background: #f8f9fa; border-radius: 6px; overflow: hidden; margin-bottom: 8px; display: flex; align-items: center; justify-content: center; border: 1px solid #eee;">
                        <img src="${p.foto}" style="width: 100%; height: 100%; object-fit: ${p.temFoto ? 'cover' : 'contain'}; padding: ${p.temFoto ? '0' : '15px'};">
                    </div>
                    <div style="font-weight: 800; font-size: 13px; color: #1e293b; margin-bottom: 5px; line-height: 1.2;">${p.titulo}</div>
                    <a href="${p.link}" style="display: block; background: #0d6efd; color: white; text-align: center; padding: 6px; border-radius: 4px; text-decoration: none; font-size: 11px; font-weight: bold; margin-top: 5px;">
                        <i class="ti ti-eye"></i> VISUALIZAR OBRA
                    </a>
                </div>
            `;

                marker.addListener("click", () => {
                    infoWindow.setContent(contentString);
                    infoWindow.open(map, marker);
                });

                bounds.extend(position);
            });

            map.fitBounds(bounds);

            if (pontos.length === 1) {
                google.maps.event.addListenerOnce(map, "idle", () => map.setZoom(16));
            }
        }
    </script>

    <script async src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.key') }}&libraries=marker&callback=initMap"></script>
    {{-- Importante: Para usar AdvancedMarkerElement, adicione o parâmetro v=beta ou use a lib de markers --}}
    <script async src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.key') }}&libraries=marker&callback=initMap"></script>
@endsection
