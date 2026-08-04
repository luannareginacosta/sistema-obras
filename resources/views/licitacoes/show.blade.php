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
        $situacao = $licitacao->situacao;
        $corStatus = match($situacao) {
            'homologada' => 'bg-success',
            'em_andamento' => 'bg-warning text-dark',
            'fracassada', 'cancelada' => 'bg-danger',
            'suspensa' => 'bg-info text-white',
            default => 'bg-secondary',
        };

        // Monitor de Prazo
        $hoje = Carbon::today();
        $dataAbertura = $licitacao->data_abertura ? Carbon::parse($licitacao->data_abertura) : null;
        $diasParaCertame = $dataAbertura ? $hoje->diffInDays($dataAbertura, false) : null;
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
        .border-left-purple { border-left: 4px solid #6f42c1 !important; }
    </style>

    <div class="main-content-container p-4">

        {{-- TOPO COM MONITOR DE STATUS --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-0 fw-bold">Licitação № {{ $licitacao->numero_processo }}</h2>
                <div class="mt-2 d-flex gap-2 flex-wrap">
                    <span class="badge {{ $corStatus }} px-3 py-2 text-uppercase shadow-sm">
                        <i class="ti ti-activity me-1"></i> {{ str_replace('_', ' ', $situacao) }}
                    </span>

                    @if($diasParaCertame !== null)
                        <span class="badge bg-white text-dark border px-3 py-2 shadow-sm">
                            <i class="ti ti-calendar-event me-1"></i>
                            @if($diasParaCertame < 0)
                                CERTAME REALIZADO HÁ {{ abs($diasParaCertame) }} DIAS
                            @elseif($diasParaCertame == 0)
                                CERTAME É HOJE!
                            @else
                                ABERTURA EM {{ $diasParaCertame }} DIAS
                            @endif
                        </span>
                    @endif

                    <span class="badge bg-white text-dark border px-3 py-2 shadow-sm">
                        <i class="ti ti-gavel me-1"></i> {{ $licitacao->modalidade }}
                    </span>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('licitacoes.index') }}" class="btn btn-white border shadow-sm"><i class="ti ti-arrow-left me-1"></i> Voltar</a>
                <a href="{{ route('relatorios.licitacao.individual', $licitacao->id) }}" class="btn btn-outline-secondary shadow-sm"><i class="ti ti-file-report me-1"></i> Relatório</a>

                {{-- ATALHO PARA LANCES NO TOPO --}}
                <a href="{{ route('licitacoes.lances', $licitacao->id) }}" class=" text-white btn btn-primary shadow-sm">
                    <i class="ti ti-gavel me-1"></i> Proposta das Empresas
                </a>

                <a href="{{ route('licitacoes.edit', $licitacao) }}" class="btn btn-outline-primary shadow-sm"><i class="ti ti-edit me-1"></i> Editar</a>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">

                {{-- DADOS DA LICITAÇÃO --}}
                <div class="section-card border-left-primary shadow-sm">
                    <div class="card-header-custom">
                        <div class="icon-circle icon-blue"><i class="ti ti-file-description fs-4"></i></div>
                        DADOS E DETALHES DO PROCESSO LICITATÓRIO
                    </div>
                    <div class="card-body p-4">
                        {{-- Linha Principal: Objeto --}}
                        <div class="row g-4 mb-4">
                            <div class="col-md-12">
                                <div class="info-label">Objeto da Licitação</div>
                                <div class="info-value fs-5 text-dark lh-base">{{ $licitacao->objeto }}</div>
                            </div>
                        </div>

                        {{-- Linha de Informações de Gestão --}}
                        <div class="row g-4 mb-4">
                            <div class="col-md-6 border-end">
                                <div class="info-label">Secretaria Demandante</div>
                                <div class="info-value">{{ $licitacao->secretaria->nome ?? 'Não informada' }}</div>
                            </div>
                            <div class="col-md-3 border-end">
                                <div class="info-label">Data de Abertura</div>
                                <div class="info-value">{{ $fmtDate($licitacao->data_abertura) }}</div>
                            </div>
                            <div class="col-md-3">
                                <div class="info-label">Data de Homologação</div>
                                <div class="info-value text-success">{{ $fmtDate($licitacao->data_homologacao) }}</div>
                            </div>
                        </div>

                        {{-- Seção de Detalhes Técnicos (Unificada) --}}
                        <div class="row g-3 pt-3 border-top bg-light bg-opacity-10" style="margin-left: -24px; margin-right: -24px; padding-left: 24px; padding-right: 24px;">
                            <div class="col-md-4">
                                <div class="p-2 border rounded bg-white shadow-sm">
                                    <div class="info-label text-muted" style="font-size: 10px;">Tipo de Licitação</div>
                                    <div class="info-value" style="font-size: 13px;">{{ $licitacao->tipo_licitacao }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-2 border rounded bg-white shadow-sm">
                                    <div class="info-label text-muted" style="font-size: 10px;">Forma de Execução</div>
                                    <div class="info-value" style="font-size: 13px;">{{ $licitacao->forma_execucao }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-2 border rounded bg-white shadow-sm">
                                    <div class="info-label text-muted" style="font-size: 10px;">Responsável Técnico/Comissão</div>
                                    <div class="info-value" style="font-size: 13px;">{{ $licitacao->responsavel ?? 'Não informado' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                {{-- FINANCEIRO E PARTICIPANTES --}}
                <div class="section-card border-left-success shadow-sm">
                    <div class="card-header-custom">
                        <div class="icon-circle icon-green"><i class="ti ti-users fs-4"></i></div>
                        VALORES E PARTICIPANTES VENCEDORES
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3 mb-4 text-center">
                            <div class="col-md-6">
                                <div class="p-3 border rounded bg-light">
                                    <div class="info-label">Valor Estimado</div>
                                    <div class="info-value fs-5 text-primary">{{ $fmtMoney($licitacao->valor_estimado) }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 border border-success rounded bg-success bg-opacity-10">
                                    <div class="info-label text-success font-weight-bold">Valor Homologado</div>
                                    <div class="info-value fs-5 text-success">{{ $fmtMoney($licitacao->valor_homologado)}}</div>
                                </div>
                            </div>
                        </div>

                        {{-- RANKING DE PARTICIPANTES - ESTILO LEADERBOARD --}}
                        <div class="card bg-white rounded-10 border border-white shadow-sm overflow-hidden">
                            <div class="card-header bg-white border-bottom p-3 d-flex justify-content-between align-items-center">
                                <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                                    <span class="material-symbols-outlined text-warning fs-20">workspace_premium</span>
                                    CLASSIFICAÇÃO GERAL
                                </h6>
                                <a href="{{ route('licitacoes.lances', $licitacao->id) }}" class="btn btn-sm btn-light border text-primary fw-bold fs-11 px-3">
                                   Ver detalhes das propostas
                                </a>
                            </div>

                            <div class="card-body p-0">
                                <div class="list-group list-group-flush">
                                    @forelse($ranking as $part)
                                        <div class="list-group-item border-0 p-3 {{ $loop->first ? 'bg-primary bg-opacity-10' : '' }}">
                                            <div class="d-flex align-items-center justify-content-between">
                                                <div class="d-flex align-items-center gap-3">
                                                    {{-- Badge de Posição --}}
                                                    <div class="d-flex flex-column align-items-center justify-content-center rounded-circle border {{ $loop->first ? 'bg-warning border-warning text-white' : 'bg-white text-secondary' }}" style="width: 42px; height: 42px; flex-shrink: 0;">
                                                        <span class="fs-14 fw-bold">{{ $part->classificacao }}º</span>
                                                    </div>

                                                    {{-- Info Empresa --}}
                                                    <div>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <h6 class="mb-0 fw-bold text-dark fs-14">{{ Str::limit($part->nome, 35) }}</h6>
                                                            @if($part->vencedora)
                                                                <span class="badge bg-success bg-opacity-10 text-success border border-success fs-10 px-2">VENCEDORA</span>
                                                            @endif
                                                        </div>
                                                        <small class="text-muted d-block fs-11 mt-1">
                                                            <i class="ri-fingerprint-line me-1"></i>{{ $part->cnpj }}
                                                            @if($part->qtd_obras > 0)
                                                                <span class="ms-2 text-primary fw-bold">• {{ $part->qtd_obras }} obra(s) vencida(s)</span>
                                                            @endif
                                                        </small>
                                                    </div>
                                                </div>

                                                <div class="text-end">
                                                    <div class="text-secondary fs-11 text-uppercase fw-bold mb-1">Proposta Total</div>
                                                    <div class="fs-15 fw-bold {{ $loop->first ? 'text-primary' : 'text-dark' }}">
                                                        R$ {{ number_format($part->total_proposta, 2, ',', '.') }}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="p-5 text-center">
                                            <span class="material-symbols-outlined fs-40 text-muted opacity-25">groups</span>
                                            <p class="text-muted mt-2">Nenhum participante classificado ainda.</p>
                                        </div>
                                    @endforelse
                                </div>
                            </div>

                            @if($ranking->count() > 0)
                                <div class="card-footer bg-light bg-opacity-50 border-0 p-2 text-center">
                                    <span class="fs-11 text-muted text-uppercase fw-bold">Resultados baseados nos lances homologados</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- OBRAS ATENDIDAS --}}
                {{-- OBRAS ATENDIDAS - DESIGN ESTRATÉGICO MODERNO --}}
                {{-- OBRAS ATENDIDAS - DESIGN ESTRATÉGICO MODERNO --}}
                {{-- DADOS COMPLEMENTARES - NÚMEROS E LINKS --}}
                <div class="section-card shadow-sm border-left-primary">
                    <div class="card-header-custom">
                        <div class="icon-circle icon-blue"><i class="ti ti-link fs-4"></i></div>
                     LINKS DE ACESSO
                    </div>
                    <div class="card-body p-3">
                        {{-- Aqui você pode listar numerações extras se a licitação tiver (ex: ID da Plataforma) --}}
                        @if(isset($licitacao->id_plataforma))
                            <div class="mb-2 p-2 bg-light border rounded shadow-xs">
                                <div class="info-label">ID na Plataforma</div>
                                <div class="info-value small text-primary">{{ $licitacao->id_plataforma }}</div>
                            </div>
                        @endif

                        <div class="mt-2">
                            <div class="info-label mb-2 fw-bold text-uppercase" style="font-size: 10px;">Acessos Rápidos / Externos</div>

                            @forelse($licitacao->links->sortBy('ordem') as $link)
                                <a href="{{ $link->url }}" target="_blank"
                                   class="btn btn-sm btn-white w-100 border mb-2 text-start overflow-hidden d-flex align-items-center shadow-xs p-2"
                                   style="border-radius: 8px; transition: all 0.2s;">
                                    <div class="bg-primary bg-opacity-10 p-1 rounded me-2">
                                        <i class="ti ti-external-link text-primary fs-5"></i>
                                    </div>
                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="fw-bold text-dark fs-12 mb-0">{{ $link->descricao ?: 'Link de Acesso' }}</div>
                                        <div class="text-muted text-truncate fs-10">{{ str_replace(['https://', 'http://'], '', $link->url) }}</div>
                                    </div>
                                    <i class="ti ti-chevron-right text-muted opacity-50 ms-auto"></i>
                                </a>
                            @empty
                                <div class="text-center py-3 border rounded bg-light bg-opacity-50">
                                    <i class="ti ti-link-off fs-3 text-muted opacity-25"></i>
                                    <p class="small text-muted mb-0 mt-1">Nenhum link cadastrado.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Estilo extra para combinar com o "shadow-xs" que você usou nos outros cards --}}
                <style>
                    .shadow-xs { box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
                    .btn-white:hover { background-color: #f8f9fa; border-color: #0d6efd !important; }
                </style>

                <div class="card bg-white rounded-16 border-0 shadow-sm overflow-hidden mb-4" style="border-left: 5px solid #0d6efd !important;">


                    <div class="card-header bg-white border-0 p-4 pb-0 d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                                <span class="material-symbols-outlined text-primary fs-20">apartment</span>
                                Obras Atendidas
                            </h5>
                            <p class="text-muted fs-12 mb-0">Processo vinculado a {{ $licitacao->obras->count() }} frentes de trabalho</p>
                        </div>
                        <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2 fs-12 fw-bold">
            {{ $licitacao->obras->count() }} Total
        </span>
                    </div>

                    <div class="card-body p-4">
                        <div class="row g-3">
                            @forelse($licitacao->obras as $obra)
                                @php
                                    $capa = $obra->arquivos->where('vcapa', 'S')->first() ?? $obra->arquivos->first();
                                    $capaUrl = $capa ? \Storage::url($capa->caminho) : asset('assets/images/placeholder-obra.webp');
                                    $isExecucao = str_contains(strtolower($obra->situacao), 'execucao');
                                    $statusClass = $isExecucao ? 'success' : 'primary';
                                    $borderColorInner = $isExecucao ? '#198754' : '#0d6efd';
                                @endphp

                                <div class="col-12 col-xl-6">
                                    {{-- Card Interno: fundo branco e borda lateral --}}
                                    <div class="obra-item-card p-3 rounded-12 shadow-sm transition-all h-100 bg-white"
                                         onclick="window.location='{{ route('obras.show', $obra->id) }}'"
                                         style="cursor: pointer; border: 1px solid #f1f1f1; border-left: 5px solid {{ $borderColorInner }} !important;">

                                        <div class="d-flex align-items-center gap-3">
                                            {{-- Foto da Obra --}}
                                            <div class="flex-shrink-0">
                                                <div class="position-relative">
                                                    <img src="{{ $capaUrl }}"
                                                         alt="Foto da Obra"
                                                         class="rounded-12 object-fit-cover shadow-sm border border-white"
                                                         style="width: 70px; height: 70px;"
                                                         onerror="this.src='https://placehold.co/70x70?text=Obra'">
                                                    <span class="status-dot-floating bg-{{ $statusClass }} border border-2 border-white rounded-circle shadow-sm"></span>
                                                </div>
                                            </div>

                                            {{-- Detalhes da Obra --}}
                                            <div class="flex-grow-1 min-w-0">
                                                <div class="d-flex justify-content-between align-items-start mb-1">
                                                    {{-- Título que quebra em até 2 linhas dentro do card --}}
                                                    <h6 class="fw-bold text-dark fs-13 mb-0 line-clamp-2" title="{{ $obra->objeto }}" style="line-height: 1.3;">
                                                        {{ $obra->objeto }}
                                                    </h6>
                                                    <span class="material-symbols-outlined fs-16 text-muted opacity-50 flex-shrink-0 ms-2">arrow_forward_ios</span>
                                                </div>

                                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="text-muted fs-11 text-truncate">
                                        <i class="ri-map-pin-2-line text-danger opacity-75"></i>
                                        {{ $obra->cidade ?? 'Não informada' }}/{{ $obra->uf }}
                                    </span>
                                                </div>

                                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="badge bg-{{ $statusClass }} bg-opacity-10 text-{{ $statusClass }} fw-bold text-uppercase" style="font-size: 8px; padding: 3px 7px; border-radius: 4px;">
                                        {{ $obra->situacao }}
                                    </span>
                                                    <span class="fs-10 text-muted fw-bold ls-1">#{{ $obra->id }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="col-12 text-center py-5">
                                    <p class="text-muted fw-medium mb-0">Nenhuma obra vinculada.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Adicione esta classe ao seu bloco de <style> --}}
                <style>
                    /* Faz o texto quebrar em no máximo 2 linhas antes de colocar o ... */
                    .line-clamp-2 {
                        display: -webkit-box;
                        -webkit-line-clamp: 2;
                        -webkit-box-orient: vertical;
                        overflow: hidden;
                    }
                </style>
                {{-- Estilos Inline para garantir o visual moderno --}}
                @push('styles')
                    <style>
                        .rounded-16 { border-radius: 16px !important; }
                        .rounded-12 { border-radius: 12px !important; }
                        .ls-1 { letter-spacing: 0.5px; }

                        .obra-item-card {
                            background-color: #fcfcfd;
                            cursor: default;
                        }

                        .obra-item-card:hover {
                            background-color: #fff;
                            border-color: var(--bs-primary) !important;
                            box-shadow: 0 10px 20px rgba(0,0,0,0.05);
                            transform: translateY(-3px);
                        }

                        .transition-all { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }

                        .status-dot-floating {
                            position: absolute;
                            bottom: 2px;
                            right: 2px;
                            width: 14px;
                            height: 14px;
                        }

                        .hover-scale { transition: transform 0.2s; display: inline-block; }
                        .hover-scale:hover { transform: scale(1.1); color: var(--bs-primary) !important; }

                        /* Badge Personalizada */
                        .badge-status-pill {
                            font-size: 10px;
                            font-weight: 800;
                            padding: 4px 10px;
                            border-radius: 6px;
                            letter-spacing: 0.5px;
                            text-transform: uppercase;
                        }
                        .status-green { background: #e6f7ed; color: #198754; }
                        .status-blue { background: #e7efff; color: #0d6efd; }
                    </style>
                @endpush
            </div>

            <div class="col-lg-4">
                {{-- DADOS COMPLEMENTARES --}}

                {{-- ATIVIDADES E DEMANDAS DO PROCESSO --}}
                <div class="section-card border-left-purple shadow-sm">
                    <div class="card-header-custom justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle icon-purple"><i class="ti ti-list-check fs-4"></i></div>
                            <span class="text-uppercase">Demandas</span>
                        </div>
                        <a href="{{ route('demandas.create', ['vinculo_tipo' => 'licitacao', 'vinculo_id' => $licitacao->id]) }}"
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
                                                <div class="avatar-circle-sm bg-light text-purple fw-bold border"
                                                     style="width: 24px; height: 24px; font-size: 10px; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
                                                    {{ strtoupper(substr($demanda->responsavel->nome ?? '?', 0, 2)) }}
                                                </div>
                                                <span class="small fw-semibold">{{ $demanda->responsavel->nome ?? 'Não atribuído' }}</span>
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
                                            <i class="ti ti-clipboard-list fs-1 opacity-25 d-block mb-2"></i>
                                            <p class="small mb-0">Nenhuma atividade registrada para este processo.</p>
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
                            <a href="{{ route('demandas.index', ['vinculo_tipo' => 'licitacao', 'vinculo_id' => $licitacao->id]) }}" class="btn btn-link btn-sm text-purple fw-bold p-0 text-decoration-none small" style="font-size: 11px;">
                                VER TODAS <i class="ti ti-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>                {{-- CONTRATOS --}}
                <div class="section-card shadow-sm border-left-success">
                    <div class="card-header-custom justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle icon-green"><i class="ti ti-briefcase fs-4"></i></div>
                            <span class="text-uppercase">Contratos Derivados</span>
                        </div>
                        {{-- BOTÃO PARA LISTAGEM DE CONTRATOS --}}
                        <a href="{{ route('contratos.index', ['f_licitacao' => $licitacao->id]) }}" class="btn btn-xs btn-light border shadow-sm px-2 py-1" title="Ver todos os contratos">
                            <i class="ti ti-list-details me-1"></i> Ver Todos
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            @forelse($licitacao->contratos as $contrato)
                                <div class="list-group-item p-3 border-0 border-bottom">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="bg-success bg-opacity-10 text-success rounded p-1">
                                                <i class="ti ti-file-certificate fs-5"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark small">№ {{ $contrato->numero_contrato }}</div>
                                                <div class="text-muted fw-semibold" style="font-size: 11px;">{{ $fmtMoney($contrato->valor_inicial) }}</div>
                                            </div>
                                        </div>
                                        <a href="{{ route('contratos.show', $contrato->id) }}" class="btn btn-sm btn-outline-success border-0 p-1" title="Abrir Contrato">
                                            <i class="ti ti-arrow-right fs-5"></i>
                                        </a>
                                    </div>
                                </div>
                            @empty
                                <div class="p-4 text-center">
                                    <i class="ti ti-file-off fs-2 text-muted opacity-25 d-block mb-1"></i>
                                    <div class="text-muted small">Nenhum contrato gerado.</div>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- RODAPÉ DO CARD --}}
                    <div class="card-footer bg-light bg-opacity-50 py-2 px-3 border-top">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                <span class="small text-muted fw-bold text-uppercase" style="font-size: 10px;">
                    Total: {{ $licitacao->contratos->count() }} {{ Str::plural('Contrato', $licitacao->contratos->count()) }}
                </span>
                            </div>
                            <a href="{{ route('contratos.index', ['f_licitacao' => $licitacao->id]) }}" class="btn btn-link btn-sm text-success fw-bold p-0 text-decoration-none small" style="font-size: 11px;">
                                GERENCIAR <i class="ti ti-settings-automation ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
                {{-- SEÇÃO DE ARQUIVOS DA LICITAÇÃO - PADRÃO MULTI-UPLOAD --}}
                <div class="section-card shadow-sm border-left-purple bg-white rounded-10 overflow-hidden mb-4">
                    <div class="card-header-custom p-3 border-bottom d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle icon-purple"><i class="ti ti-file-analytics fs-4"></i></div>
                            <h6 class="fw-bold mb-0 text-dark fs-13 text-uppercase">Arquivos da Licitação ({{ $licitacao->arquivos->count() }})</h6>
                        </div>
                    </div>

                    {{-- FORMULÁRIO DE UPLOAD MULTIPLO --}}
                    <div class="p-3 border-bottom bg-light bg-opacity-50">
                        {{-- Localize esta linha no seu HTML de Licitação e altere o action --}}
                        <form action="{{ route('licitacoes.upload') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="vinculo_id" value="{{ $licitacao->id }}">                            @csrf
                            <input type="hidden" name="tag" value="Licitacao">

                            <div class="row g-2 align-items-center">
                                <div class="col">
                                    <div class="input-group shadow-sm">
                                        {{-- ATENÇÃO: name="arquivos[]" e atributo multiple --}}
                                        <input type="file" name="arquivos[]" class="form-control form-control-sm border-white" multiple required>
                                        <button type="submit" class="btn btn-purple btn-sm px-3 shadow-none text-white" style="background: #6f42c1;" title="Fazer upload de todos">
                                            <i class="ti ti-upload me-1"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="col-auto">
                                    <div class="form-check form-switch mb-0 flex-shrink-0 bg-white px-2 py-1 rounded border shadow-xs" style="min-height: 31px; display: flex; align-items: center; gap: 5px;">
                                        <input class="form-check-input ms-0" type="checkbox" name="vcapa" value="S" id="checkCapaLicitacao">
                                        <label class="form-check-label small fw-bold text-muted" for="checkCapaLicitacao" style="font-size: 9px; margin-top: 2px;">CAPA</label>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-2">
                                <small class="text-muted" style="font-size: 10px;">* Você pode selecionar vários arquivos segurando Ctrl ou Shift.</small>
                            </div>
                        </form>
                    </div>

                    {{-- LISTA DE ARQUIVOS COM SCROLL INTERNO --}}
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush" style="max-height: 350px; overflow-y: auto;">
                            @forelse($licitacao->arquivos as $arq)
                                <div class="list-group-item list-group-item-action py-3 border-0 border-bottom">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <a href="{{ \Storage::url($arq->caminho) }}" target="_blank" class="d-flex align-items-center overflow-hidden text-decoration-none text-dark flex-grow-1">
                                            <div class="me-3">
                                                @php
                                                    $extensao = pathinfo($arq->caminho, PATHINFO_EXTENSION);
                                                    $icon = match(true) {
                                                        in_array($extensao, ['jpg', 'jpeg', 'png', 'webp']) => ['ti-photo', 'text-primary'],
                                                        $extensao === 'pdf' => ['ti-file-type-pdf', 'text-danger'],
                                                        in_array($extensao, ['xls', 'xlsx', 'csv']) => ['ti-file-spreadsheet', 'text-success'],
                                                        in_array($extensao, ['doc', 'docx']) => ['ti-file-description', 'text-info'],
                                                        default => ['ti-file-text', 'text-secondary'],
                                                    };
                                                @endphp
                                                <i class="ti {{ $icon[0] }} fs-2 {{ $icon[1] }}"></i>
                                            </div>
                                            <div class="text-truncate">
                                                <div class="fw-bold small text-dark">
                                                    {{ Str::limit($arq->titulo ?? $arq->nome, 35) }}
                                                    @if($arq->vcapa == 'S')
                                                        <span class="badge bg-warning text-white ms-1" style="font-size: 8px;">CAPA</span>
                                                    @endif
                                                </div>
                                                <div class="text-muted" style="font-size: 11px">
                                                    Postado em {{ $arq->created_at->format('d/m/Y') }}
                                                </div>
                                            </div>
                                        </a>

                                        <div class="d-flex align-items-center gap-2 ms-2">
                                            <a href="{{ \Storage::url($arq->caminho) }}" download class="btn btn-sm btn-light border p-1" title="Baixar">
                                                <i class="ti ti-download text-muted"></i>
                                            </a>
                                            {{-- Rota de delete ajustada para o padrão da sua aplicação --}}
                                            <form action="{{ route('obras.delete_arquivo', $arq->id) }}" method="POST" onsubmit="return confirm('Excluir arquivo desta licitação?')">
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
                                    Nenhum arquivo anexado à licitação.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- RODAPÉ --}}
                    <div class="card-footer bg-light bg-opacity-50 py-2 px-3 border-top">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center">
                <span class="small text-muted fw-bold text-uppercase" style="font-size: 9px;">
                    Total: {{ $licitacao->arquivos->count() }} {{ Str::plural('Arquivo', $licitacao->arquivos->count()) }}
                </span>
                            </div>

                            <a href="{{ route('arquivos.index', ['vinculo_id' => $licitacao->id, 'tag' => 'Licitacao']) }}"
                               class="btn btn-link btn-sm text-purple fw-bold p-0 text-decoration-none small"
                               style="font-size: 11px; color: #6f42c1;">
                                VER TODOS <i class="ti ti-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <style>
                    .list-group::-webkit-scrollbar { width: 4px; }
                    .list-group::-webkit-scrollbar-track { background: #f1f1f1; }
                    .list-group::-webkit-scrollbar-thumb { background: #ddd; border-radius: 10px; }

                    .border-left-purple { border-left: 4px solid #6f42c1 !important; }
                    .icon-purple { background: rgba(111, 66, 193, 0.1); color: #6f42c1; }
                    .rounded-10 { border-radius: 10px; }
                    .fs-13 { font-size: 13px; }
                    .shadow-xs { box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
                </style>
                    {{-- RODAPÉ PADRÃO --}}
                    <div class="card-footer bg-light bg-opacity-50 py-2 px-3 border-top">
                        <div class="d-flex justify-content-between align-items-center">
                            {{-- Esquerda: Paginação ou Contagem --}}
                            <div class="d-flex align-items-center">
                                @if($licitacao->arquivos instanceof \Illuminate\Pagination\LengthAwarePaginator && $licitacao->arquivos->hasPages())
                                    <div class="pagination-compact">
                                        {{ $licitacao->arquivos->links('pagination::simple-bootstrap-4') }}
                                    </div>
                                @else
                                    <span class="small text-muted fw-bold text-uppercase" style="font-size: 9px;">
                        Total: {{ $licitacao->arquivos->count() }} {{ Str::plural('Arquivo', $licitacao->arquivos->count()) }}
                    </span>
                                @endif
                            </div>


                        </div>
                    </div>
                </div>

                <style>
                    /* Estilização da barra de rolagem interna */
                    .list-group::-webkit-scrollbar { width: 4px; }
                    .list-group::-webkit-scrollbar-track { background: #f1f1f1; }
                    .list-group::-webkit-scrollbar-thumb { background: #ddd; border-radius: 10px; }

                    /* Ajuste para paginação no rodapé */
                    .pagination-compact .pagination { margin-bottom: 0; }
                    .pagination-compact .page-link { padding: 2px 8px; font-size: 10px; border-radius: 4px; color: #6f42c1; }
                    .pagination-compact .page-item.active .page-link { background-color: #6f42c1; border-color: #6f42c1; color: white; }
                </style>
        </div>
    </div>
@endsection
