@extends('layouts.template')

@section('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
@endsection

@section('content')
    @php
        use Illuminate\Support\Carbon;
        use Illuminate\Support\Str;
        Carbon::setLocale('pt_BR');

        $fmtDate     = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';

        // Lógica de Cores para o Monitor de Status no Topo
        $corStatus = match($demanda->status) {
            'concluido'    => 'bg-success',
            'em_andamento' => 'bg-primary',
            'pausado'      => 'bg-warning text-dark',
            'cadastrado'   => 'bg-secondary',
            default        => 'bg-secondary',
        };
    @endphp

    <style>
        .card-header-custom { background: #f8f9fa; border-bottom: 1px solid #eee; padding: 15px 20px; font-weight: 700; color: #333; display: flex; align-items: center; gap: 10px; border-radius: 12px 12px 0 0 !important; }
        .info-label { font-size: 11px; text-transform: uppercase; color: #6c757d; font-weight: 700; margin-bottom: 2px; }
        .info-value { font-size: 14px; color: #2d3748; font-weight: 600; }
        .section-card { border: 1px solid #eef0f2; border-radius: 12px; background: #fff; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,.02); overflow: hidden; }
        .icon-circle { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: #f0f4f8; color: #555; }

        .icon-blue { color: #0d6efd !important; background: rgba(13, 110, 253, 0.1) !important; }
        .icon-green { color: #198754 !important; background: rgba(25, 135, 84, 0.1) !important; }
        .icon-purple { color: #6f42c1 !important; background: rgba(111, 66, 193, 0.1) !important; }

        .border-left-primary { border-left: 4px solid #0d6efd !important; }
        .border-left-success { border-left: 4px solid #198754 !important; }
        .border-left-purple { border-left: 4px solid #6f42c1 !important; }

        /* Scrollbar padronizada */
        .list-scroll::-webkit-scrollbar { width: 4px; }
        .list-scroll::-webkit-scrollbar-track { background: #f1f1f1; }
        .list-scroll::-webkit-scrollbar-thumb { background: #ddd; border-radius: 10px; }
    </style>

    <div class="main-content-container p-4">

        {{-- TOPO COM MONITOR DE STATUS (PADRÃO ESTRATÉGICO) --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-0 fw-bold">Demanda № {{ $demanda->id }}</h2>
                <div class="mt-2 d-flex gap-2 flex-wrap">
                    <span class="badge {{ $corStatus }} px-3 py-2 text-uppercase shadow-sm">
                        <i class="ti ti-activity me-1"></i> {{ str_replace('_', ' ', $demanda->status) }}
                    </span>
                    <span class="badge bg-white text-dark border px-3 py-2 shadow-sm">
                        <i class="ti ti-calendar me-1"></i> CRIADA EM {{ $fmtDate($demanda->data_cadastro) }}
                    </span>
                    <span class="badge bg-white text-primary border border-primary px-3 py-2 shadow-sm">
                        <i class="ti ti-link me-1"></i> VÍNCULO: {{ strtoupper($demanda->vinculo_tipo) }} #{{ $demanda->vinculo_id }}
                    </span>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('demandas.index', ['vinculo_id' => $demanda->vinculo_id, 'vinculo_tipo' => $demanda->vinculo_tipo]) }}" class="btn btn-white border shadow-sm">
                    <i class="ti ti-arrow-left me-1"></i> Voltar
                </a>
                <a href="{{ route('relatorios.demanda.individual', $demanda->id) }}" class="btn btn-outline-secondary shadow-sm"><i class="ti ti-file-report me-1"></i> Relatório</a>
                <a href="{{ route('demandas.edit', $demanda) }}" class="btn btn-outline-primary shadow-sm">
                    <i class="ti ti-edit me-1"></i> Editar
                </a>
            </div>
        </div>

        <div class="row">
            {{-- COLUNA PRINCIPAL: DADOS E EXECUÇÃO --}}
            <div class="col-lg-8">

                {{-- DETALHES DA ATIVIDADE --}}
                <div class="section-card border-left-primary shadow-sm">
                    <div class="card-header-custom">
                        <div class="icon-circle icon-blue"><i class="ti ti-file-description fs-4"></i></div>
                        DESCRIÇÃO E OBJETO DA DEMANDA
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-4 mb-4">
                            <div class="col-md-12">
                                <div class="info-label">Objeto / Atividade</div>
                                <div class="info-value fs-5 text-dark lh-base">{{ $demanda->objeto }}</div>
                            </div>
                        </div>

                        <div class="row g-4 mb-4">
                            <div class="col-md-6 border-end">
                                <div class="info-label">Responsável pela Execução</div>
                                <div class="d-flex align-items-center gap-2 mt-1">
                                    <div class="avatar-circle-sm bg-light text-primary fw-bold border"
                                         style="width: 32px; height: 32px; font-size: 12px; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
                                        {{ strtoupper(substr($demanda->responsavel->nome ?? '?', 0, 2)) }}
                                    </div>
                                    <div class="info-value">{{ $demanda->responsavel->nome ?? 'Não atribuído' }}</div>
                                </div>
                            </div>
                            <div class="col-md-3 border-end">
                                <div class="info-label">Início</div>
                                <div class="info-value">{{ $fmtDate($demanda->data_inicio) }}</div>
                            </div>
                            <div class="col-md-3">
                                <div class="info-label">Prazo Final</div>
                                <div class="info-value {{ $demanda->data_fim && Carbon::parse($demanda->data_fim)->isPast() && $demanda->status != 'concluido' ? 'text-danger fw-bold' : '' }}">
                                    {{ $fmtDate($demanda->data_fim) }}
                                </div>
                            </div>
                        </div>

                        @if($demanda->comentario)
                            <div class="p-3 bg-light rounded border-dashed mt-2">
                                <div class="info-label mb-1">Observações Internas</div>
                                <div class="text-secondary small">{!! nl2br(e($demanda->comentario)) !!}</div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- PROGRESSO E CHECKLIST --}}
                <div class="section-card border-left-success shadow-sm">
                    <div class="card-header-custom">
                        <div class="icon-circle icon-green"><i class="ti ti-list-check fs-4"></i></div>
                        CHECKLIST DE ETAPAS E PROGRESSO
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold text-dark fs-14">Conclusão das Etapas</span>
                            <span class="badge bg-success-subtle text-success fw-bold">{{ $pct }}%</span>
                        </div>
                        <div class="progress mb-4" style="height: 10px; border-radius: 10px;">
                            <div class="progress-bar bg-success" style="width: {{ $pct }}%"></div>
                        </div>

                        <div class="list-group list-group-flush border rounded">
                            @forelse($demanda->checklists->flatMap->itens as $item)
                                <div class="list-group-item d-flex align-items-center justify-content-between py-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="ti ti-{{ $item->feito ? 'checkbox text-success' : 'square text-muted' }} fs-3"></i>
                                        <span class="{{ $item->feito ? 'text-decoration-line-through text-muted' : 'fw-bold text-dark' }}">
                                            {{ $item->titulo }}
                                        </span>
                                    </div>
                                    @if($item->feito)
                                        <span class="badge bg-light text-muted border px-2 py-1" style="font-size: 10px;">CONCLUÍDO</span>
                                    @endif
                                </div>
                            @empty
                                <div class="p-4 text-center text-muted small">Nenhum item de checklist cadastrado para esta demanda.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- COLUNA LATERAL: VÍNCULO E ARQUIVOS --}}
            <div class="col-lg-4">

                {{-- CARD DE VÍNCULO AO PAI - CLEAN & UPDATED --}}
                <div class="section-card border-0 shadow-sm bg-white" style="border-radius: 16px; border: 1px solid #f1f3f9 !important;">
                    <div class="card-header-custom bg-white border-0 py-3 px-4">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle bg-light text-primary" style="width: 38px; height: 38px; border-radius: 10px;">
                                <i class="ti ti-git-merge fs-4"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0 text-dark fs-14">Processo Origem</h6>
                                <p class="text-muted small mb-0" style="font-size: 11px;">Rastreabilidade do vínculo</p>
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-4 pt-0 text-center">
                        <div class="p-3 mb-4" style="background-color: #f8fafc; border-radius: 12px; border: 1px dashed #e2e8f0;">
                            <div class="text-uppercase text-muted fw-bold mb-1" style="font-size: 9px; letter-spacing: 1px;">
                                {{ $demanda->vinculo_tipo == 'licitacao' ? 'Licitação' : ucfirst($demanda->vinculo_tipo) }}
                            </div>
                            <div class="fw-bold text-primary fs-4">#{{ $demanda->vinculo_id }}</div>
                        </div>

                        @php
                            $routePai = match($demanda->vinculo_tipo) {
                                'convenio'  => route('convenios.show', $demanda->vinculo_id),
                                'licitacao' => route('licitacoes.show', $demanda->vinculo_id),
                                'contrato'  => route('contratos.show', $demanda->vinculo_id),
                                'obra'      => route('obras.show', $demanda->vinculo_id),
                                'medicao'   => route('medicoes.show', $demanda->vinculo_id),
                                default     => '#'
                            };

                            $labelBotao = match($demanda->vinculo_tipo) {
                                'licitacao' => 'VER LICITAÇÃO',
                                'convenio'  => 'VER CONVÊNIO',
                                default     => 'VER ' . strtoupper($demanda->vinculo_tipo)
                            };
                        @endphp

                        <a href="{{ $routePai }}" class="btn btn-sm btn-outline-primary w-100 fw-bold py-2 shadow-none"
                           style="border-radius: 8px; font-size: 11px; letter-spacing: 0.5px;">
                            <i class="ti ti-arrow-up-right me-1"></i> {{ $labelBotao }}
                        </a>
                    </div>
                </div>

                {{-- SEÇÃO DE ARQUIVOS (PADRÃO ESTRATÉGICO) --}}
                <div class="section-card border-left-purple shadow-sm">
                    <div class="card-header-custom">
                        <div class="icon-circle icon-purple"><i class="ti ti-file-analytics fs-4"></i></div>
                        ANEXOS DA DEMANDA
                    </div>

                    {{-- UPLOAD RÁPIDO --}}
                    <div class="p-3 border-bottom bg-light bg-opacity-50">
                        <form action="{{ route('demandas.upload_arquivo') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="vinculo_id" value="{{ $demanda->id }}">
                            <div class="input-group">
                                <input type="file" name="arquivo" class="form-control form-control-sm" required>
                                <button type="submit" class="btn btn-purple btn-sm text-white" style="background: #6f42c1;">
                                    <i class="ti ti-upload"></i>
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="card-body p-0">
                        <div class="list-group list-group-flush list-scroll" style="max-height: 350px; overflow-y: auto;">
                            @forelse($arquivos as $arq)
                                <div class="list-group-item list-group-item-action py-3 border-0 border-bottom">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <a href="{{ \Storage::url($arq->caminho) }}" target="_blank" class="d-flex align-items-center overflow-hidden text-decoration-none text-dark flex-grow-1 pe-2">
                                            <div class="me-3">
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
                                            </div>
                                            <div class="text-truncate">
                                                <div class="fw-bold small text-dark">{{ Str::limit($arq->titulo ?? $arq->nome, 30) }}</div>
                                                <div class="text-muted" style="font-size: 10px;">{{ $fmtDate($arq->created_at) }}</div>
                                            </div>
                                        </a>
                                        <a href="{{ \Storage::url($arq->caminho) }}" download class="btn btn-sm btn-light border p-1">
                                            <i class="ti ti-download text-muted"></i>
                                        </a>
                                    </div>
                                </div>
                            @empty
                                <div class="p-5 text-center text-muted small">
                                    <i class="ti ti-cloud-off fs-1 opacity-25 d-block mb-2"></i>
                                    Nenhum documento anexado.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="card-footer bg-light bg-opacity-50 py-2 px-3 border-top text-center">
                        <span class="small text-muted fw-bold text-uppercase" style="font-size: 9px;">
                            Total: {{ $arquivos->count() }} {{ Str::plural('Arquivo', $arquivos->count()) }}
                        </span>
                    </div>
                </div>

                {{-- TEMPORALIDADE DA ATIVIDADE - CLEAN & MINIMALIST --}}
                <div class="section-card border-0 shadow-sm bg-white p-4" style="border-radius: 16px; border: 1px solid #f1f3f9 !important;">

                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle bg-light text-secondary" style="width: 38px; height: 38px; border-radius: 10px;">
                                <i class="ti ti-calendar-time fs-4"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0 text-dark fs-14">Temporalidade</h6>
                                <p class="text-muted small mb-0" style="font-size: 11px;">Controle de vigência</p>
                            </div>
                        </div>

                        {{-- Status Discreto --}}
                        @php
                            $atrasado = $demanda->data_fim && \Carbon\Carbon::parse($demanda->data_fim)->isPast() && $demanda->status != 'concluido';
                        @endphp
                        <span class="badge {{ $atrasado ? 'text-danger bg-danger' : 'text-success bg-success' }} bg-opacity-10 fw-bold px-3 py-2" style="font-size: 10px; letter-spacing: 0.5px; border-radius: 8px;">
            <i class="ti ti-point-filled me-1"></i>
            {{ $atrasado ? 'ATRASADO' : 'NO PRAZO' }}
        </span>
                    </div>

                    <div class="row g-0 align-items-center">
                        {{-- Ciclo de Dias --}}
                        <div class="col-6 text-center border-end border-light">
                            <div class="text-uppercase text-muted fw-bold mb-1" style="font-size: 9px; letter-spacing: 1px;">Ciclo de Dias</div>
                            <div class="d-flex align-items-baseline justify-content-center gap-1">
                                <span class="fs-3 fw-bold text-dark">{{ $demanda->sistematico ?? 0 }}</span>
                                <span class="text-muted small">dias</span>
                            </div>
                        </div>

                        {{-- Ano Base --}}
                        <div class="col-6 text-center">
                            <div class="text-uppercase text-muted fw-bold mb-1" style="font-size: 9px; letter-spacing: 1px;">Ano Base</div>
                            <div class="fs-3 fw-bold text-dark">{{ \Carbon\Carbon::parse($demanda->data_cadastro)->year }}</div>
                        </div>
                    </div>

                    {{-- Footer Info --}}
                    <div class="mt-4 pt-3 border-top border-light d-flex justify-content-between align-items-center">
                        <div class="text-muted" style="font-size: 11px;">
                            <i class="ti ti-plus opacity-50 me-1"></i> Cadastro: <span class="fw-bold">{{ \Carbon\Carbon::parse($demanda->data_cadastro)->format('d/m/Y') }}</span>
                        </div>
                        <div class="text-muted" style="font-size: 11px;">
                            ID #{{ $demanda->id }}
                        </div>
                    </div>
                </div>

                <style>
                    /* Ajustes finos para o estilo Clean */
                    .section-card .fs-3 { line-height: 1; }
                    .section-card .icon-circle { background-color: #f8fafc !important; }
                    .bg-danger.bg-opacity-10 { color: #dc3545 !important; }
                    .bg-success.bg-opacity-10 { color: #198754 !important; }
                </style>
            </div>
        </div>
        @endsection


        ajeite aqui pra pegar o responsavel certo e traga todos os dados dessa demanda questao de prazo e tals .. e eu criar uma especie de char dentro da demanda .. com outros agentes
