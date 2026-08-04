@extends('layouts.template')

@section('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
@endsection

@section('content')
    {{-- Import temporário para ícones --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">

    @php
        use Illuminate\Support\Carbon;
        use Illuminate\Support\Str;
        Carbon::setLocale('pt_BR');

        $fmtDate     = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';
        $fmtMoney    = fn($v) => !is_null($v) ? ('R$ '.number_format((float)$v, 2, ',', '.')) : '—';

        $status = $contrato->status ?? 'ativo';
        $statusBadgeClass = match($status) {
            'ativo'      => 'bg-success',
            'suspenso'   => 'bg-warning text-dark',
            'encerrado'  => 'bg-secondary',
            'distratado' => 'bg-danger',
            default      => 'bg-secondary',
        };

        // Cálculos Financeiros
        $valorInicial = (float) $contrato->valor_inicial;
        $totalAditivado = (float) ($aditivosTotal ?? 0); // Vem do Controller
        $valorAtualizado = (float) $contrato->valor_final;
        $medidoTotal = (float) ($medicoesTotal ?? 0);

        $percentualExecutado = ($valorAtualizado > 0) ? ($medidoTotal / $valorAtualizado) * 100 : 0;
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
        .border-left-warning { border-left: 4px solid #f59e0b !important; }
        .border-left-purple { border-left: 4px solid #6f42c1 !important; }
    </style>

    <div class="main-content-container p-4">

        {{-- TOPO --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <div class="small text-muted text-uppercase fw-bold mb-1">Instrumento Contratual</div>
                <h2 class="mb-0 fw-bold">Contrato № {{ $contrato->numero }}</h2>
                <div class="mt-2 d-flex gap-2">
                    <span class="badge {{ $statusBadgeClass }} px-3 py-2 text-uppercase shadow-sm">
                        <i class="ti ti-file-certificate me-1"></i> {{ strtoupper($status) }}
                    </span>
                    @if($contrato->vcontinuado == 1 || $contrato->vcontinuado == 'S')
                        <span class="badge bg-white text-purple border border-purple px-3 py-2 shadow-sm" style="color: #6f42c1">
                            <i class="ti ti-refresh me-1"></i> SERVIÇO CONTINUADO
                        </span>
                    @endif
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('contratos.index') }}" class="btn btn-white border shadow-sm"><i class="ti ti-arrow-left me-1"></i> Voltar</a>
                <a href="{{ route('relatorios.contrato.individual', $contrato->id) }}" class="btn btn-outline-secondary shadow-sm"><i class="ti ti-file-report me-1"></i> Relatório</a>
                <a href="{{ route('contratos.edit', $contrato) }}" class="btn btn-outline-primary shadow-sm"><i class="ti ti-edit me-1"></i> Editar</a>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">

                {{-- DADOS GERAIS --}}
                <div class="section-card border-left-primary shadow-sm">
                    <div class="card-header-custom">
                        <div class="icon-circle icon-blue"><i class="ti ti-info-circle fs-4"></i></div>
                        INFORMAÇÕES E VIGÊNCIA
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-4">
                            <div class="col-md-6 border-end">
                                <div class="info-label">Contratada</div>
                                <div class="info-value text-primary fs-6">{{ $contrato->empresaParticipante?->agente?->razao_social ?? $contrato->empresa?->nome ?? '—' }}</div>
                                <div class="small text-muted">{{ $contrato->empresaParticipante?->agente?->cnpj ?? '' }}</div>
                            </div>
                            <div class="col-md-3 border-end">
                                <div class="info-label">Início</div>
                                <div class="info-value">{{ $fmtDate($contrato->data_inicio) }}</div>
                            </div>
                            <div class="col-md-3">
                                <div class="info-label">Fim (Vigência)</div>
                                <div class="info-value">{{ $fmtDate($contrato->data_fim) }}</div>
                            </div>
                            <div class="col-md-12 border-top pt-3">
                                <div class="info-label">Licitação Vinculada</div>
                                <div class="info-value">
                                    <a href="{{ route('licitacoes.show', $contrato->licitacao_id) }}" class="text-decoration-none">
                                        Processo: {{ $contrato->licitacao->numero_processo }} | {{ $contrato->licitacao->modalidade }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- DISTRIBUIÇÃO POR OBRA --}}
                {{-- OBRAS ATENDIDAS NO LANCE - GRID DE CARDS LADO A LADO --}}
                <div class="section-card shadow-sm border-left-warning bg-white rounded-16 overflow-hidden mb-4" style="border-left: 5px solid #f59e0b !important;">
                    <div class="card-header-custom p-3 border-bottom d-flex align-items-center justify-content-between bg-white">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle icon-yellow"><i class="ti ti-building-community fs-4"></i></div>
                            <h6 class="fw-bold mb-0 text-dark fs-13 text-uppercase">OBRAS ATENDIDAS NO LANCE ({{ $obrasContempladas->count() }})</h6>
                        </div>
                        <span class="badge bg-warning bg-opacity-10 text-warning rounded-pill px-3 py-1 fs-11 fw-bold">
            {{ $obrasContempladas->count() }} Total
        </span>
                    </div>

                    <div class="card-body p-4">
                        {{-- Row para colocar os itens um ao lado do outro --}}
                        <div class="row g-3">
                            @forelse($obrasContempladas as $item)
                                @php
                                    $obra = $item->obra;
                                    $capa = $obra->arquivos->where('vcapa', 'S')->first() ?? $obra->arquivos->first();
                                    $capaUrl = $capa ? \Storage::url($capa->caminho) : asset('assets/images/placeholder-obra.webp');

                                    $isExecucao = str_contains(strtolower($obra->situacao), 'execucao');
                                    $statusClass = $isExecucao ? 'success' : 'primary';
                                    $borderColorInner = $isExecucao ? '#198754' : '#0d6efd';
                                @endphp

                                {{-- col-md-6 faz com que fiquem 2 por linha em telas médias/grandes --}}
                                <div class="col-12 col-md-6">
                                    <div class="obra-item-card p-3 rounded-12 shadow-xs transition-all bg-white border h-100"
                                         onclick="window.location='{{ route('obras.show', $obra->id) }}'"
                                         style="cursor: pointer; border-left: 5px solid {{ $borderColorInner }} !important; border-color: #f1f1f1 !important;">

                                        <div class="d-flex align-items-center gap-3">
                                            {{-- Miniatura --}}
                                            <div class="flex-shrink-0">
                                                <div class="position-relative" style="width: 65px; height: 65px;">
                                                    <img src="{{ $capaUrl }}"
                                                         class="rounded-12 object-fit-cover w-100 h-100 border shadow-xs"
                                                         alt="Capa"
                                                         onerror="this.src='https://placehold.co/65x65?text=Obra'">
                                                    <span class="status-dot-floating bg-{{ $statusClass }} border border-2 border-white rounded-circle shadow-sm" style="width: 12px; height: 12px; position: absolute; bottom: 1px; right: 1px;"></span>
                                                </div>
                                            </div>

                                            {{-- Info e Objeto com Quebra de Linha --}}
                                            <div class="flex-grow-1 min-w-0">
                                                <h6 class="fw-bold text-dark fs-13 mb-1 line-clamp-2" title="{{ $obra->objeto }}" style="line-height: 1.3; min-height: 34px;">
                                                    {{ $obra->objeto }}
                                                </h6>

                                                <div class="d-flex align-items-center justify-content-between mt-2">
                                                    <div class="d-flex align-items-center gap-1">
                                        <span class="badge bg-{{ $statusClass }} bg-opacity-10 text-{{ $statusClass }} fw-bold text-uppercase" style="font-size: 8px; padding: 2px 6px; border-radius: 4px;">
                                            {{ $obra->situacao }}
                                        </span>
                                                    </div>
                                                    <div class="text-end">
                                                        <span class="text-muted d-block" style="font-size: 9px; text-transform: uppercase;">Valor no Lance</span>
                                                        <span class="fw-bold text-primary fs-13">{{ $fmtMoney($item->valor_proposto) }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="col-12 text-center py-5">
                                    <p class="text-muted fw-medium mb-0">Sem detalhes de rateio registrados.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <style>
                    /* Estilos de padrão e quebra de linha */
                    .rounded-16 { border-radius: 16px !important; }
                    .rounded-12 { border-radius: 12px !important; }

                    .line-clamp-2 {
                        display: -webkit-box;
                        -webkit-line-clamp: 2;
                        -webkit-box-orient: vertical;
                        overflow: hidden;
                    }

                    .obra-item-card {
                        transition: all 0.2s ease-in-out;
                    }

                    .obra-item-card:hover {
                        background-color: #fcfcfd !important;
                        transform: translateY(-2px);
                        box-shadow: 0 5px 12px rgba(0,0,0,0.06) !important;
                        border-color: #e0e0e0 !important;
                    }
                </style>
                {{-- FINANCEIRO E ADITIVOS --}}
                <div class="section-card border-left-success shadow-sm">
                    <div class="card-header-custom">
                        <div class="icon-circle icon-green"><i class="ti ti-coin fs-4"></i></div>
                        RESUMO FINANCEIRO CONSOLIDADO
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3 text-center mb-4">
                            <div class="col-md-4">
                                <div class="p-2 border rounded bg-light">
                                    <div class="info-label">Valor Inicial</div>
                                    <div class="info-value">{{ $fmtMoney($valorInicial) }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-2 border border-purple rounded bg-purple bg-opacity-10">
                                    <div class="info-label text-purple">Total Aditivado</div>
                                    <div class="info-value text-purple">{{ $fmtMoney($totalAditivado) }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-2 border border-primary rounded bg-primary bg-opacity-10">
                                    <div class="info-label text-primary">Valor Vigente</div>
                                    <div class="info-value text-primary fs-5">{{ $fmtMoney($valorAtualizado) }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between mb-1">
                            <span class="info-label">Execução Financeira (Medições)</span>
                            <span class="small fw-bold">{{ $fmtMoney($medidoTotal) }} / {{ number_format($percentualExecutado, 2, ',', '.') }}%</span>
                        </div>
                        <div class="progress" style="height: 12px; border-radius: 10px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: {{ $percentualExecutado }}%"></div>
                        </div>
                    </div>
                </div>

                {{-- LISTAGEM DE ADITIVOS --}}
                {{-- LISTAGEM DE ADITIVOS --}}
                <div class="section-card shadow-sm bg-white rounded-10 border border-white">
                    <div class="card-header-custom d-flex justify-content-between align-items-center p-3 border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle icon-purple" style="background-color: rgba(139, 92, 246, 0.1); color: #8b5cf6; width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
                                <i class="ti ti-file-plus fs-4"></i>
                            </div>
                            <span class="fw-bold text-dark text-uppercase fs-13">ADITIVOS DO CONTRATO</span>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('contratos.aditivos.index', $contrato->id) }}" class="btn btn-xs btn-light border fw-bold fs-11">Ver Todos</a>
                            <a href="{{ route('contratos.aditivos.create', $contrato->id) }}" class="btn btn-xs btn-primary text-white fw-bold fs-11 shadow-sm">
                                <i class="ti ti-plus"></i> Novo
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0 table-hover">
                                <thead class="bg-light bg-opacity-50">
                                <tr>
                                    <th class="ps-3 fs-11 text-uppercase text-secondary fw-bold" style="letter-spacing: 0.5px;">№ / Tipo</th>
                                    <th class="fs-11 text-uppercase text-secondary fw-bold" style="letter-spacing: 0.5px;">Assinatura</th>
                                    <th class="text-end pe-3 fs-11 text-uppercase text-secondary fw-bold" style="letter-spacing: 0.5px;">Valor</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($aditivos ?? [] as $aditivo)
                                    <tr>
                                        <td class="ps-3">
                                            <div class="fw-bold text-dark fs-13">Aditivo #{{ $aditivo->numero }}</div>
                                            <div class="fs-11 text-muted text-uppercase fw-bold">{{ $aditivo->tipo }}</div>
                                        </td>
                                        <td>
                                            <div class="fs-12 text-dark fw-medium">
                                                <i class="ri-calendar-check-line text-muted me-1"></i>
                                                {{ $fmtDate($aditivo->data_assinatura) }}
                                            </div>
                                        </td>
                                        <td class="text-end pe-3">
                                            @php $valExibicao = (float)$aditivo->valor_exibicao; @endphp
                                            <div class="fw-bold fs-13 {{ $valExibicao < 0 ? 'text-danger' : 'text-success' }}">
                                                {{ $valExibicao > 0 ? '+' : '' }}{{ $fmtMoney($valExibicao) }}
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center py-5">
                                            <div class="opacity-25">
                                                <i class="ti ti-file-description fs-1 text-muted"></i>
                                            </div>
                                            <p class="small text-muted mb-0 mt-2">Nenhum aditivo registrado.</p>
                                        </td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Footer com Resumo Financeiro de Aditivos --}}
                    @if(count($aditivos) > 0)
                        <div class="card-footer bg-light bg-opacity-25 border-top p-2 px-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fs-11 fw-bold text-secondary text-uppercase">Saldo Aditivado:</span>
                                <span class="fs-13 fw-bold {{ $aditivosTotal < 0 ? 'text-danger' : 'text-purple' }}" style="{{ $aditivosTotal >= 0 ? 'color: #8b5cf6;' : '' }}">
                    {{ $fmtMoney($aditivosTotal) }}
                </span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-lg-4">
                {{-- ATIVIDADES E DEMANDAS DO CONTRATO - PADRÃO TABELA DETALHADA --}}
                <div class="section-card border-left-purple shadow-sm bg-white rounded-10 overflow-hidden mb-4">
                    <div class="card-header-custom justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle icon-purple"><i class="ti ti-list-check fs-4"></i></div>
                            <span class="text-uppercase fw-bold text-dark fs-13">Demandas do Contrato</span>
                        </div>
                        <a href="{{ route('demandas.create', ['vinculo_tipo' => 'contrato', 'vinculo_id' => $contrato->id]) }}"
                           class="btn btn-xs btn-purple text-white fw-bold px-3 shadow-sm fs-11"
                           style="background: #6f42c1;">
                            <i class="ti ti-plus me-1"></i> NOVA DEMANDA
                        </a>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light bg-opacity-50 small">
                                <tr>
                                    <th class="ps-4 py-2 text-secondary fw-bold" style="font-size: 11px;">OBJETO / ATIVIDADE</th>
                                    <th class="py-2 text-secondary fw-bold" style="font-size: 11px;">RESPONSÁVEL</th>
                                    <th class="py-2 text-secondary fw-bold" style="font-size: 11px;">PRAZO</th>
                                    <th class="py-2 text-center text-secondary fw-bold" style="font-size: 11px;">STATUS</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($demandas as $demanda)
                                    <tr onclick="window.location='{{ route('demandas.show', $demanda) }}'" style="cursor: pointer;">
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark fs-13">{{ $demanda->objeto ?? $demanda->titulo }}</div>
                                            <div class="small text-muted text-truncate" style="max-width: 250px;">
                                                {{ Str::limit($demanda->comentario ?? $demanda->descricao, 50) }}
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="avatar-circle-sm bg-light text-purple fw-bold border"
                                                     style="width: 26px; height: 26px; font-size: 10px; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
                                                    {{ strtoupper(substr($demanda->responsavel->nome ?? $demanda->responsavel->name ?? '?', 0, 2)) }}
                                                </div>
                                                <span class="small fw-semibold text-dark">{{ $demanda->responsavel->nome ?? $demanda->responsavel->name ?? 'Não atribuído' }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="small text-dark">
                                                <i class="ti ti-calendar-event me-1 text-primary"></i>
                                                {{ $demanda->data_inicio ? \Carbon\Carbon::parse($demanda->data_inicio)->format('d/m/y') : '—' }}
                                                <span class="text-muted mx-1">até</span>
                                                <span class="{{ $demanda->data_fim && \Carbon\Carbon::parse($demanda->data_fim)->isPast() && $demanda->status != 'concluido' ? 'text-danger fw-bold' : '' }}">
                                    {{ $demanda->data_fim ? \Carbon\Carbon::parse($demanda->data_fim)->format('d/m/y') : '—' }}
                                </span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            @php
                                                $st = strtolower($demanda->status);
                                                $color = match($st) {
                                                    'concluido', 'concluída' => 'success',
                                                    'em_andamento', 'execução' => 'primary',
                                                    'pausado', 'pendente' => 'warning',
                                                    'cadastrado', 'atrasada' => 'danger',
                                                    default => 'secondary'
                                                };
                                            @endphp
                                            <span class="badge bg-{{ $color }} bg-opacity-10 text-{{ $color }} border border-{{ $color }} border-opacity-25 px-2 py-1" style="font-size: 10px; border-radius: 4px;">
                                {{ strtoupper(str_replace('_', ' ', $demanda->status)) }}
                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">
                                            <i class="ti ti-clipboard-list fs-1 opacity-25 d-block mb-2"></i>
                                            <p class="small mb-0">Nenhuma demanda registrada para este contrato.</p>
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
                            <a href="{{ route('demandas.index', ['vinculo_tipo' => 'contrato', 'vinculo_id' => $contrato->id]) }}"
                               class="btn btn-link btn-sm text-purple fw-bold p-0 text-decoration-none small"
                               style="font-size: 11px;">
                                VER TODAS <i class="ti ti-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
                {{-- SEÇÃO DE ARQUIVOS DO CONTRATO - PADRÃO MULTI-UPLOAD (CLEAN) --}}
                <div class="section-card shadow-sm border-left-purple bg-white rounded-10 overflow-hidden mb-4">
                    <div class="card-header-custom p-3 border-bottom d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle icon-purple"><i class="ti ti-file-analytics fs-4"></i></div>
                            <h6 class="fw-bold mb-0 text-dark fs-13 text-uppercase">Arquivos do Contrato ({{ $arquivosContrato->count() }})</h6>
                        </div>
                    </div>

                    {{-- FORMULÁRIO DE UPLOAD RÁPIDO --}}
                    <div class="p-3 border-bottom bg-light bg-opacity-50">
                        <form action="{{ route('contratos.upload_arquivo') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="contrato_id" value="{{ $contrato->id }}">
                            <input type="hidden" name="tag" value="Contrato">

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
                                        <input class="form-check-input ms-0" type="checkbox" name="vcapa" value="S" id="checkCapaContrato">
                                        <label class="form-check-label small fw-bold text-muted" for="checkCapaContrato" style="font-size: 9px; margin-top: 2px;">CAPA</label>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-1">
                                <small class="text-muted" style="font-size: 10px;">* Segure Ctrl ou Shift para selecionar múltiplos documentos.</small>
                            </div>
                        </form>
                    </div>

                    {{-- LISTA DE ARQUIVOS --}}
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush list-scroll" style="max-height: 350px; overflow-y: auto;">
                            @forelse($arquivosContrato as $arq)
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
                                            <form action="{{ route('contratos.delete_arquivo', $arq->id) }}" method="POST" onsubmit="return confirm('Excluir arquivo do contrato?')">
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
                                    Nenhum documento anexado ao contrato.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- RODAPÉ --}}
                    <div class="card-footer bg-light bg-opacity-50 py-2 px-3 border-top">
                        <div class="d-flex justify-content-between align-items-center">
            <span class="small text-muted fw-bold text-uppercase" style="font-size: 9px;">
                Total: {{ $arquivosContrato->count() }} {{ Str::plural('Arquivo', $arquivosContrato->count()) }}
            </span>
                            <a href="{{ route('arquivos.index', ['vinculo_id' => $contrato->id, 'tag' => 'Contrato']) }}"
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
                    .btn-purple:hover { background: #5a32a3 !important; }
                </style>

                {{-- MEDIÇÕES --}}
                <div class="section-card shadow-sm bg-white rounded-10 border border-white">
                    <div class="card-header-custom d-flex justify-content-between align-items-center p-3 border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle icon-green" style="background-color: rgba(25, 135, 84, 0.1); color: #198754; width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
                                <i class="ti ti-checklist fs-4"></i>
                            </div>
                            <span class="fw-bold text-dark text-uppercase fs-13">ÚLTIMAS MEDIÇÕES</span>
                        </div>
                        <a href="{{ route('medicoes.index', ['contrato_id' => $contrato->id]) }}" class="btn btn-xs btn-light border fw-bold fs-11">Ver Lista</a>
                    </div>

                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0 table-hover">
                                <thead class="bg-light bg-opacity-50">
                                <tr>
                                    <th class="ps-3 fs-11 text-uppercase text-secondary fw-bold" style="letter-spacing: 0.5px;">№ / Status</th>
                                    <th class="fs-11 text-uppercase text-secondary fw-bold" style="letter-spacing: 0.5px;">Período</th>
                                    <th class="text-end pe-3 fs-11 text-uppercase text-secondary fw-bold" style="letter-spacing: 0.5px;">Valor</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($ultimasMedicoes as $med)
                                    <tr>
                                        <td class="ps-3">
                                            <div class="fw-bold text-dark fs-13">Medição #{{ $med->numero }}</div>
                                            @php
                                                $statusColor = match(strtolower($med->status_medicao)) {
                                                    'paga' => 'text-success',
                                                    'aprovada' => 'text-primary',
                                                    'rascunho' => 'text-warning',
                                                    default => 'text-secondary'
                                                };
                                            @endphp
                                            <div class="fs-11 {{ $statusColor }} fw-bold text-uppercase">{{ $med->status_medicao }}</div>
                                        </td>
                                        <td>
                                            <div class="fs-12 text-dark fw-medium">
                                                <i class="ri-calendar-event-line text-muted me-1"></i>
                                                {{ $med->data_inicio?->format('d/m/Y') }}
                                            </div>
                                            <div class="fs-11 text-muted ms-3">até {{ $med->data_fim?->format('d/m/Y') }}</div>
                                        </td>
                                        <td class="text-end pe-3">
                                            <div class="fw-bold text-dark fs-13">R$ {{ number_format($med->valor_medicao, 2, ',', '.') }}</div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center py-5">
                                            <div class="opacity-25">
                                                <i class="ti ti-database-off fs-1 text-muted"></i>
                                            </div>
                                            <p class="small text-muted mb-0 mt-2">Nenhuma medição registrada para este contrato.</p>
                                        </td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Footer com Resumo Rápido --}}
                    @if($medicoesCount > 0)
                        <div class="card-footer bg-light bg-opacity-25 border-top p-2 px-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fs-11 fw-bold text-secondary text-uppercase">Total Acumulado:</span>
                                <span class="fs-13 fw-bold text-primary">R$ {{ number_format($medicoesTotal, 2, ',', '.') }}</span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
