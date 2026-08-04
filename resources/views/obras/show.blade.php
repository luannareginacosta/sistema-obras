@extends('layouts.template')

@section('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
@endsection

@section('content')
    {{-- Import temporário caso não tenha a section styles --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    @php
        use Illuminate\Support\Carbon;
        use Illuminate\Support\Str;
        Carbon::setLocale('pt_BR');

        $fmtDate     = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';
        $fmtMoney    = fn($v) => !is_null($v) ? ('R$ ' . number_format((float)$v, 2, ',', '.')) : 'R$ 0,00';

        // --- CÁLCULOS FINANCEIROS AJUSTADOS ---

        // 1. Valor Contratado (Base do contrato da empresa)
        $valorContratadoObra = (float)($obra->valor_contrato ?? 0);

        // 2. Saldo do Contrato (O que falta medir/executar para terminar a obra)
        $saldoContrato = max(0, $valorContratadoObra - $valorTotalMedido);

        // 3. Saldo a Pagar (Diferença entre o que foi medido e o que já foi pago)
        // Representa a dívida atual com a empresa.
        $saldoAPagar = max(0, $valorTotalMedido - $valorTotalPago);

        // 4. Percentual Físico (Medido / Contratado)
        $percentualFisico = $valorContratadoObra > 0 ? ($valorTotalMedido / $valorContratadoObra) * 100 : 0;

        // 5. Percentual Financeiro (Pago / Contratado)
        // Agora calculado sobre o CONTRATADO para alinhar as barras na mesma escala
        $percentualFinanceiro = $valorContratadoObra > 0 ? ($valorTotalPago / $valorContratadoObra) * 100 : 0;

        // ------------------------------------------------

        $situacao = $obra->situacao ?? 'Planejamento';
        $isProjeto = ($obra->VProjeto == 'S');

        $situacaoBadgeClass = match($situacao) {
            'Planejamento' => 'bg-info',
            'Licitando'    => 'bg-warning text-dark',
            'Em Execução'  => 'bg-primary',
            'Concluída'    => 'bg-success',
            'Paralisada'   => 'bg-danger',
            default        => 'bg-secondary',
        };
    @endphp
    <style>
        .card-header-custom { background: #f8f9fa; border-bottom: 1px solid #eee; padding: 15px 20px; font-weight: 700; color: #333; display: flex; align-items: center; gap: 10px; border-radius: 12px 12px 0 0 !important; }
        .info-label { font-size: 11px; text-transform: uppercase; color: #6c757d; font-weight: 700; margin-bottom: 2px; }
        .info-value { font-size: 14px; color: #2d3748; font-weight: 600; }
        .section-card { border: 1px solid #eef0f2; border-radius: 12px; background: #fff; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,.02); }
        .icon-circle { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: #f0f4f8; color: #555; }
        .icon-purple { color: #6f42c1 !important; background: rgba(111, 66, 193, 0.1) !important; }
        .border-left-purple { border-left: 4px solid #6f42c1 !important; }
        .bg-purple { background-color: #6f42c1 !important; }
        .btn-xs { padding: 4px 8px; font-size: 11px; }
    </style>

    <div class="main-content-container p-4">

        {{-- TOPO DINÂMICO --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="mb-0 fw-bold">{{ $obra->objeto }}</h2>
                <div class="mt-2 d-flex gap-2">
                    <span class="badge {{ $situacaoBadgeClass }} px-3 py-2 text-uppercase shadow-sm">
                        <i class="ti ti-activity me-1"></i> {{ $situacao }}
                    </span>
                    @if($isProjeto)
                        <span class="badge bg-white text-primary border border-primary px-3 py-2 shadow-sm">
                            <i class="ti ti-drafting-compass me-1"></i> APENAS PROJETO
                        </span>
                    @else
                        <span class="badge bg-white text-orange border border-warning px-3 py-2 shadow-sm" style="color: #d97706">
                            <i class="ti ti-building-community me-1"></i> EXECUÇÃO FÍSICA
                        </span>
                    @endif
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('relatorios.obra.individual', $obra->id) }}" class="btn btn-outline-secondary shadow-sm"><i class="ti ti-file-report me-1"></i> Relatório</a>
                <a href="{{ route('obras.edit', $obra) }}" class="btn btn-outline-primary shadow-sm">
                    <i class="ti ti-edit me-1"></i> Editar Obra
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">

                {{-- DADOS BÁSICOS --}}
                <div class="section-card border-left-primary shadow-sm">
                    <div class="card-header-custom">
                        <div class="icon-circle icon-blue"><i class="ti ti-info-circle fs-4"></i></div>
                        DADOS DA OBRA E SITUAÇÃO
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-4">
                            <div class="col-md-4 border-end">
                                <div class="info-label">Secretaria Responsável</div>
                                <div class="info-value">{{ $obra->secretaria?->nome ?? '—' }}</div>
                            </div>
                            <div class="col-md-4 border-end">
                                <div class="info-label">Tipo de Obra</div>
                                <div class="info-value">{{ $obra->tipoObra?->nome ?? '—' }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Valor Estimado</div>
                                <div class="info-value text-primary fs-5">{{ $fmtMoney($obra->valor_estimado) }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Data de Cadastro</div>
                                <div class="info-value">{{ $fmtDate($obra->created_at) }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Início / Fim Previsto</div>
                                <div class="info-value">{{ $fmtDate($obra->data_inicio) }} — {{ $fmtDate($obra->data_fim) }}</div>
                            </div>

                            <div class="col-md-4">
                                <div class="info-label">Valor Homologado</div>
                                <div class="info-value text-primary fs-5">{{ $fmtMoney($obra->valor_contrato) }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- FINANCEIRO --}}
                {{-- RESUMO DE EXECUÇÃO E MEDIÇÕES (FUNIL FINANCEIRO) --}}
                {{-- CARD DE EXECUÇÃO FINANCEIRA --}}
                {{-- CARD DE EXECUÇÃO FINANCEIRA AJUSTADO --}}
                <div class="section-card border-left-purple shadow-sm">
                    <div class="card-header-custom justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle icon-purple"><i class="ti ti-chart-dots fs-4"></i></div>
                            <span class="text-uppercase fw-bold">Acompanhamento de Execução Financeira</span>
                        </div>
                        <a href="{{ route('medicoes.index', ['f_obra_id' => $obra->id, 'contrato_id' => $contratoObra->id ?? '']) }}"
                           class="btn btn-xs text-white fw-bold px-3 shadow-sm fs-11"
                           style="background: #0d6efd;">
                            <i class="ti ti-history me-1"></i> GERENCIAR MEDIÇÕES
                        </a>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-4">
                            {{-- 1. VALOR CONTRATADO --}}
                            <div class="col-md-4 border-end">
                                <div class="info-label">1. Valor Contratado</div>
                                <div class="info-value text-dark fs-5">{{ $fmtMoney($valorContratadoObra) }}</div>
                                <div class="small text-muted mt-1">Total fixado em contrato</div>
                            </div>

                            {{-- 2. VALOR MEDIDO (FÍSICO) --}}
                            <div class="col-md-4 border-end ps-md-4">
                                <div class="info-label text-primary">2. Valor Medido (Físico)</div>
                                <div class="info-value text-primary fs-5">{{ $fmtMoney($valorTotalMedido) }}</div>
                                <div class="progress mt-2" style="height: 8px; background: #f0f0f0; border-radius: 10px;">
                                    <div class="progress-bar bg-primary" role="progressbar"
                                         style="width: {{ $percentualFisico }}%; border-radius: 10px;"
                                         aria-valuenow="{{ $percentualFisico }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <div class="d-flex justify-content-between mt-1">
                                    <span class="small fw-bold text-primary">{{ number_format($percentualFisico, 1, ',', '.') }}%</span>
                                    <span class="small text-muted" title="O que falta medir para completar o contrato">Saldo Obra: {{ $fmtMoney($saldoContrato) }}</span>
                                </div>
                            </div>

                            {{-- 3. VALOR TOTAL PAGO (FINANCEIRO) --}}
                            <div class="col-md-4 ps-md-4">
                                <div class="info-label text-success">3. Valor Total Pago</div>
                                <div class="info-value text-success fs-5">{{ $fmtMoney($valorTotalPago) }}</div>
                                <div class="progress mt-2" style="height: 8px; background: #f0f0f0; border-radius: 10px;">
                                    <div class="progress-bar bg-success" role="progressbar"
                                         style="width: {{ $percentualFinanceiro }}%; border-radius: 10px;"
                                         aria-valuenow="{{ $percentualFinanceiro }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <div class="d-flex justify-content-between mt-1">
                                    <span class="small fw-bold text-success">{{ number_format($percentualFinanceiro, 1, ',', '.') }}%</span>
                                    <span class="small text-danger fw-bold" title="Valor medido que ainda não foi pago">A Pagar: {{ $fmtMoney($saldoAPagar) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="section-card border-left-success shadow-sm">
                    <div class="card-header-custom justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle icon-green"><i class="ti ti-coin fs-4"></i></div>
                            <span class="text-uppercase">Recursos</span>
                        </div>

                        {{-- Só mostra o badge se houver saldo medido com 'S' --}}
                        @if($totalMedidoConvenio > 0)
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3">
                {{ number_format($percentualConvenio, 1, ',', '.') }}% Executado (Convênio)
            </span>
                        @endif
                    </div>

                    <div class="card-body p-4">
                        <div class="row g-4">
                            <div class="col-md-5 border-end">
                                <div class="info-label">Origem do Recurso</div>
                                <div class="info-value text-success fs-5">
                                    <i class="ti ti-briefcase me-1"></i> {{ $obra->fonteRecurso?->descricao ?? '—' }}
                                </div>

                                {{-- LÓGICA RESTRITA: Só entra aqui se o Controller achou registros com 'S' --}}
                                @if($totalMedidoConvenio > 0)
                                    <div class="mt-4 p-3 bg-light rounded border border-success border-opacity-25">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span class="info-label mb-0 text-success">Total Medido (Convênio)</span>
                                            <span class="small fw-bold text-success">{{ $fmtMoney($totalMedidoConvenio) }}</span>
                                        </div>
                                        <div class="progress" style="height: 10px; background: rgba(25, 135, 84, 0.1);">
                                            <div class="progress-bar bg-success progress-bar-striped progress-bar-animated"
                                                 role="progressbar"
                                                 style="width: {{ $percentualConvenio }}%"></div>
                                        </div>
                                        <div class="text-end mt-1">
                                            <small class="text-muted" style="font-size: 10px;">Baseado em medições vinculadas ao convênio</small>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <div class="col-md-7 ps-md-4">
                                @if($obra->convenio)
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <div class="info-label">Convênio Vinculado</div>
                                            <div class="info-value text-success">№ {{ $obra->convenio->numero }}</div>
                                        </div>
                                        <a href="{{ route('convenios.show', $obra->convenio_id) }}" class="btn btn-xs btn-outline-success fw-bold">Ver Convênio</a>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <div class="p-2 border rounded bg-white">
                                                <div class="info-label">Valor Repasse</div>
                                                <div class="small fw-bold">{{ $fmtMoney($obra->convenio->valor_repasse) }}</div>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-2 border rounded bg-white">
                                                <div class="info-label">Contrapartida</div>
                                                <div class="small fw-bold">{{ $fmtMoney($obra->convenio->contrapartida) }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="alert alert-light border-dashed mb-0">
                                        <i class="ti ti-info-circle text-info me-1"></i> Recursos Próprios.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>


                {{-- PROCESSO LICITATÓRIO --}}
                <div class="card bg-white rounded-16 border-0 shadow-sm overflow-hidden mb-4">
                    <div class="card-header bg-white border-0 p-4 pb-0 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-3">
                            <div class="icon-circle bg-warning bg-opacity-10 p-2 rounded-12 d-flex align-items-center justify-content-center" style="width:45px; height:45px;">
                                <i class="ti ti-gavel text-warning fs-3"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold text-dark mb-0">Processo Licitatório</h5>
                                <p class="text-muted fs-12 mb-0">Informações da fase de contratação e propostas</p>
                            </div>
                        </div>

                        @if($obra->licitacao)
                            <a href="{{ route('licitacoes.show', $obra->licitacao->id) }}" class="btn btn-sm btn-light border text-primary fw-bold fs-12 px-3 shadow-xs d-flex align-items-center gap-2">
                                <i class="ti ti-eye fs-18"></i>
                                VER PROCESSO COMPLETO
                            </a>
                        @endif
                    </div>

                    <div class="card-body p-4">
                        @if($obra->licitacao)
                            <div class="row g-4 mb-4">
                                {{-- Linha 1: Dados Básicos --}}
                                <div class="col-md-3">
                                    <div class="text-secondary fs-11 fw-bold text-uppercase mb-1" style="letter-spacing: 0.5px;">Número do Processo</div>
                                    <div class="fw-bold text-dark fs-15">№ {{ $obra->licitacao->numero_processo }}</div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-secondary fs-11 fw-bold text-uppercase mb-1" style="letter-spacing: 0.5px;">Modalidade</div>
                                    <div class="fw-bold text-dark fs-15">{{ $obra->licitacao->modalidade }}</div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-secondary fs-11 fw-bold text-uppercase mb-1" style="letter-spacing: 0.5px;">Data de Abertura</div>
                                    <div class="fw-bold text-dark fs-15">
                                        <i class="ti ti-calendar-event text-muted me-1"></i>
                                        {{ $obra->licitacao->data_abertura ? \Carbon\Carbon::parse($obra->licitacao->data_abertura)->format('d/m/Y') : '—' }}
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-secondary fs-11 fw-bold text-uppercase mb-1" style="letter-spacing: 0.5px;">Situação Atual</div>
                                    <div>
                        <span class="badge bg-{{ $obra->licitacao->situacao == 'homologada' ? 'success' : 'warning' }} bg-opacity-10 text-{{ $obra->licitacao->situacao == 'homologada' ? 'success' : 'warning' }} border border-{{ $obra->licitacao->situacao == 'homologada' ? 'success' : 'warning' }} border-opacity-25 fw-bold px-3 py-1 rounded-pill fs-11">
                            {{ strtoupper($obra->licitacao->situacao) }}
                        </span>
                                    </div>
                                </div>
                            </div>

                            {{-- SEÇÃO DE PROPOSTAS / VENCEDOR --}}
                            <div class="border rounded-16 overflow-hidden bg-light bg-opacity-30">
                                <div class="bg-light p-3 border-bottom d-flex justify-content-between align-items-center">
                                    <h6 class="fw-bold text-dark fs-12 mb-0 text-uppercase">Contrato</h6>
                                    <span class="badge bg-white text-dark border small shadow-xs">{{ $propostasObra->count() }} empresas</span>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0 bg-white">
                                        <thead class="bg-light bg-opacity-50">
                                        <tr>
                                            <th class="ps-4 fs-11 text-secondary text-uppercase py-2">Empresa Participante</th>
                                            <th class="text-center fs-11 text-secondary text-uppercase py-2">Valor</th>
                                            <th class="text-center fs-11 text-secondary text-uppercase py-2">Executado</th>
                                            <th class="pe-4 text-end fs-11 text-secondary text-uppercase py-2">Detalhes</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @forelse($propostasObra as $lance)
                                            @php
                                                $agente = optional($lance->vinculoParticipante)->agente;
                                                $isVencedor = ($lance->classificacao == 1 && $lance->habilitada == 1);
                                            @endphp
                                            <tr class="{{ $isVencedor ? 'bg-success bg-opacity-5' : '' }}">
                                                <td class="ps-4">
                                                    <div class="fw-bold fs-14 {{ $isVencedor ? 'text-success' : 'text-dark' }}">
                                                        @if($isVencedor) <i class="ti ti-trophy me-1"></i> @endif
                                                        {{ $agente->nome ?? $agente->razao_social ?? 'Empresa não identificada' }}
                                                    </div>
                                                    <div class="text-muted fs-11">CNPJ: {{ $agente->cnpj ?? '—' }}</div>
                                                </td>
                                                <td class="text-center fw-bold text-dark fs-14">
                                                    {{ $fmtMoney($lance->valor_proposto) }}
                                                </td>
                                                <td class="text-center">
                                                    @if($isVencedor)
                                                        <span class="badge bg-success px-2 py-1">VENCEDORA</span>
                                                    @else
                                                        <span class="badge bg-light text-muted border px-2 py-1">{{ $lance->classificacao }}º Lugar</span>
                                                    @endif
                                                </td>
                                                <td class="pe-4 text-end">
                                                    @if($isVencedor)
                                                        @if($lance->contrato)
                                                            <a href="{{ route('contratos.show', $lance->contrato->id) }}" class="btn btn-xs btn-outline-success fw-bold px-2 py-1 fs-10">
                                                                CONTRATO № {{ $lance->contrato->numero }}
                                                            </a>
                                                        @else
                                                            <a href="{{ route('contratos.create', ['licitacao_id' => $obra->licitacao->id, 'obra_id' => $obra->id, 'empresa_id' => $lance->participante_id]) }}" class="btn btn-xs btn-primary text-white fw-bold px-2 py-1 fs-10 shadow-sm">
                                                                GERAR CONTRATO
                                                            </a>
                                                        @endif
                                                    @else
                                                        <span class="text-muted small">—</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center py-4 text-muted small italic">Nenhuma proposta registrada para esta obra.</td>
                                            </tr>
                                        @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @else
                            {{-- ESTADO VAZIO --}}
                            <div class="text-center py-5 border border-dashed rounded-16">
                                <div class="bg-light bg-opacity-50 rounded-circle d-inline-flex p-3 mb-3">
                                    <i class="ti ti-hourglass-empty fs-2 text-muted opacity-50"></i>
                                </div>
                                <h6 class="text-dark fw-bold mb-1">Aguardando Licitação</h6>
                                <p class="small text-muted mb-0">Este projeto ainda está em fase de instrução processual ou interna.</p>
                            </div>
                        @endif
                    </div>
                </div>

                <style>
                    .btn-xs { padding: 4px 8px; font-size: 10px; border-radius: 6px; }
                    .bg-success.bg-opacity-5 { background-color: rgba(25, 135, 84, 0.05) !important; }
                </style>


                {{-- 2. LOCALIZAÇÃO E MAPA --}}
                <div class="section-card shadow-sm mb-3">
                    <div class="card-header-custom">
                        <div class="icon-circle icon-blue"><i class="ti ti-map-pin fs-4"></i></div>
                        LOCALIZAÇÃO E MAPA
                    </div>
                    <div class="card-body p-3">
                        @foreach($obra->enderecos as $end)
                            <div class="mb-2 p-2 {{ $end->principal ? 'bg-light border-primary' : '' }} border rounded">
                                <div class="fw-bold small d-flex align-items-center">
                                    <i class="ti ti-point text-primary"></i> {{ $end->logradouro }}, {{ $end->numero }}
                                </div>
                                <div class="text-muted small ms-3">{{ $end->bairro }} - {{ $end->cidade }}/{{ $end->uf }}</div>
                            </div>
                        @endforeach

                        @if($obra->enderecoPrincipal && $obra->enderecoPrincipal->latitude)
                            <div class="mt-3 rounded-3 overflow-hidden border" style="height: 180px;">
                                <iframe width="100%" height="100%" frameborder="0" style="border:0"
                                        src="https://www.google.com/maps/embed/v1/view?key={{ config('services.google_maps.key') }}&center={{ $obra->enderecoPrincipal->latitude }},{{ $obra->enderecoPrincipal->longitude }}&zoom=18&maptype=satellite"
                                        allowfullscreen>
                                </iframe>
                            </div>
                        @else
                            <div class="alert alert-warning small p-2 mb-0 mt-2">
                                <i class="ti ti-alert-triangle"></i> Coordenadas GPS não informadas.
                            </div>
                        @endif
                    </div>
                </div>
            </div>


            <div class="col-lg-4">
                    {{-- 1. EXIBIÇÃO DA FOTO DE CAPA --}}
                    @php
                        // Filtra a coleção para encontrar o arquivo marcado como capa (vcapa = 'S')
                        $capa = $arquivosProjetos->where('vcapa', 'S')->first();

                        // Caminho da foto padrão no seu storage (conforme vimos nas imagens anteriores)
                        $urlFotoPadrao = asset('storage/capa-mapa.jpeg');
                    @endphp

                    <div class="section-card shadow-sm border-0 overflow-hidden mb-3">
                        <div class="position-relative">
                            @if($capa)
                                {{-- EXIBE A FOTO DA OBRA --}}
                                <img src="{{ \Storage::url($capa->caminho) }}"
                                     alt="Capa da Obra"
                                     class="img-fluid w-100"
                                     style="height: 220px; object-fit: cover;"
                                     onerror="this.src='{{ $urlFotoPadrao }}';">

                                <div class="position-absolute bottom-0 start-0 w-100 p-3 text-white"
                                     style="background: linear-gradient(transparent, rgba(0,0,0,0.8))">
                                    <div class="d-flex align-items-center">
                                        <i class="ti ti-camera fs-3 me-2"></i>
                                        <div>
                                            <div class="fw-bold small">Capa da Obra</div>
                                            <div class="small opacity-75">{{ Str::limit($capa->descricao, 40) }}</div>
                                        </div>
                                    </div>
                                </div>
                            @else
                                {{-- EXIBE A FOTO PADRÃO (FALLBACK) --}}
                                <img src="{{ $urlFotoPadrao }}"
                                     alt="Capa Padrão"
                                     class="img-fluid w-100"
                                     style="height: 220px; object-fit: cover; filter: brightness(0.7);">

                                <div class="position-absolute bottom-0 start-0 w-100 p-3 text-white"
                                     style="background: linear-gradient(transparent, rgba(0,0,0,0.8))">
                                    <div class="d-flex align-items-center">
                                        <i class="ti ti-photo fs-3 me-2"></i>
                                        <div>
                                            <div class="fw-bold small">Capa da Obra</div>
                                            <div class="small opacity-75">Nenhuma foto personalizada definida</div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- ABAIXO CONTINUA O RESTANTE DO SEU CÓDIGO (ORDENS DE SERVIÇO, DEMANDAS, ETC) --}}
                {{-- CARD DE ORDENS DE SERVIÇO (DETALHAMENTO POR TRECHO) --}}
                <div class="section-card border-left-info shadow-sm">
                    <div class="card-header-custom justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle text-info" style="background: rgba(13, 202, 240, 0.1);"><i class="ti ti-separator-horizontal fs-4"></i></div>
                            <span class="text-uppercase fw-bold">Ordem de Serviço</span>
                        </div>
                        <span class="badge bg-light text-dark border shadow-xs">{{ $obra->ordensServico->count() }} </span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light bg-opacity-50">
                                <tr>
                                    <th class="ps-4 py-2 fs-11 text-secondary text-uppercase">DescriçãoOS</th>
                                    <th class="text-center py-2 fs-11 text-secondary text-uppercase">Valor Alocado</th>
                                    <th class="text-center py-2 fs-11 text-secondary text-uppercase">Execução</th>
                                    <th class="pe-4 text-end py-2 fs-11 text-secondary text-uppercase">Saldo Disponível</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($obra->ordensServico as $os)
                                    @php
                                        $totalMedidoOS = (float) $os->medicoes->sum('valor_medicao');
                                        $tetoOS = (float) ($os->valor_contratado > 0 ? $os->valor_contratado : $os->valor_estimado);
                                        $percentualOS = $tetoOS > 0 ? ($totalMedidoOS / $tetoOS) * 100 : 0;
                                        $saldoOS = max(0, $tetoOS - $totalMedidoOS);
                                    @endphp
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark fs-14">{{ $os->descricao }}</div>
                                            <div class="text-muted" style="font-size: 10px;">ID: #{{ $os->id }} | Status: {{ strtoupper($os->status) }}</div>
                                        </td>
                                        <td class="text-center">
                                            <div class="fw-bold text-dark">{{ $fmtMoney($tetoOS) }}</div>
                                        </td>
                                        <td class="text-center" style="width: 200px;">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="progress flex-grow-1" style="height: 6px; background: #f0f0f0;">
                                                    <div class="progress-bar bg-info" role="progressbar" style="width: {{ $percentualOS }}%"></div>
                                                </div>
                                                <span class="small fw-bold text-info" style="min-width: 35px;">{{ number_format($percentualOS, 0) }}%</span>
                                            </div>
                                            <div class="small text-muted" style="font-size: 9px;">Medido: {{ $fmtMoney($totalMedidoOS) }}</div>
                                        </td>
                                        <td class="pe-4 text-end">
                                <span class="fw-bold {{ $saldoOS <= 0 ? 'text-danger' : 'text-success' }}">
                                    {{ $fmtMoney($saldoOS) }}
                                </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted small italic">
                                            <i class="ti ti-alert-circle me-1"></i> Nenhuma Ordem de Serviço cadastrada para esta obra.
                                        </td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <style>
                    .border-left-info { border-left: 4px solid #0dcaf0 !important; }
                </style>
                {{-- ATIVIDADES E DEMANDAS DA OBRA - PADRÃO TABELA DETALHADA --}}
                <div class="section-card border-left-purple shadow-sm bg-white rounded-10 overflow-hidden mb-4">
                    <div class="card-header-custom justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle icon-purple"><i class="ti ti-list-check fs-4"></i></div>
                            <span class="text-uppercase fw-bold text-dark fs-13">Demandas da Obra</span>
                        </div>
                        <a href="{{ route('demandas.create', ['vinculo_tipo' => 'obra', 'vinculo_id' => $obra->id]) }}"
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
                                            <div class="small text-muted text-truncate" style="max-width: 250px;">{{ Str::limit($demanda->comentario ?? $demanda->descricao, 50) }}</div>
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
                                                <i class="ti ti-calendar-event me-1 text-primary"></i> {{ $demanda->data_inicio ? \Carbon\Carbon::parse($demanda->data_inicio)->format('d/m/y') : '—' }}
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
                                            <p class="small mb-0">Nenhuma demanda registrada para esta obra.</p>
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
                            <a href="{{ route('demandas.index', ['vinculo_tipo' => 'obra', 'vinculo_id' => $obra->id]) }}"
                               class="btn btn-link btn-sm text-purple fw-bold p-0 text-decoration-none small"
                               style="font-size: 11px;">
                                VER TODAS <i class="ti ti-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>


                {{-- SEÇÃO DE ARQUIVOS DA OBRA - PADRÃO MULTI-UPLOAD --}}
                <div class="section-card shadow-sm border-left-purple bg-white rounded-10 overflow-hidden mb-4">
                    <div class="card-header-custom p-3 border-bottom d-flex align-items-center gap-2">
                        <div class="icon-circle icon-purple"><i class="ti ti-file-analytics fs-4"></i></div>
                        <h6 class="fw-bold mb-0 text-dark fs-13 text-uppercase">ARQUIVOS ({{ $arquivosProjetos->count() }})</h6>
                    </div>

                    {{-- FORMULÁRIO DE UPLOAD MULTIPLO --}}
                    <div class="p-3 border-bottom bg-light bg-opacity-50">
                        <form action="{{ route('obras.upload_tradicional') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="obra_id" value="{{ $obra->id }}">
                            <input type="hidden" name="tag" value="Obra">

                            <div class="row g-2 align-items-center">
                                <div class="col">
                                    <div class="input-group shadow-sm">
                                        <input type="file" name="arquivos[]" class="form-control form-control-sm border-white shadow-none" multiple required>
                                        <button type="submit" class="btn btn-primary btn-sm px-3 shadow-none" title="Fazer upload de todos">
                                            <i class="ti ti-upload me-1 text-white"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="col-auto">
                                    <div class="form-check form-switch mb-0 flex-shrink-0 bg-white px-2 py-1 rounded border shadow-xs" style="min-height: 31px; display: flex; align-items: center; gap: 5px;">
                                        <input class="form-check-input ms-0" type="checkbox" name="vcapa" value="S" id="checkCapa">
                                        <label class="form-check-label small fw-bold text-muted" for="checkCapa" style="font-size: 9px; margin-top: 2px;">CAPA</label>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-1">
                                <small class="text-muted" style="font-size: 10px;">* Você pode selecionar vários arquivos segurando Ctrl ou Shift.</small>
                            </div>
                        </form>
                    </div>

                    {{-- LISTA DE ARQUIVOS COM PREVIEW --}}
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush" style="max-height: 400px; overflow-y: auto;">
                            @forelse($arquivosProjetos as $arq)
                                @php
                                    $ext = strtolower(pathinfo($arq->caminho, PATHINFO_EXTENSION));
                                    $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif']);

                                    // Definição de Ícones e Cores
                                    $iconData = match(true) {
                                        $isImage => ['icon' => '', 'color' => ''], // handled by img tag
                                        $ext === 'pdf' => ['icon' => 'ti-file-type-pdf', 'color' => 'text-danger'],
                                        in_array($ext, ['xls', 'xlsx', 'csv']) => ['icon' => 'ti-file-spreadsheet', 'color' => 'text-success'],
                                        in_array($ext, ['doc', 'docx']) => ['icon' => 'ti-file-description', 'color' => 'text-info'],
                                        in_array($ext, ['zip', 'rar', '7z']) => ['icon' => 'ti-file-zip', 'color' => 'text-warning'],
                                        default => ['icon' => 'ti-file-text', 'color' => 'text-secondary'],
                                    };
                                @endphp

                                <div class="list-group-item list-group-item-action py-2 border-0 border-bottom px-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <a href="{{ \Storage::url($arq->caminho) }}" target="_blank" class="d-flex align-items-center overflow-hidden text-decoration-none text-dark flex-grow-1">

                                            {{-- MINIATURA OU ÍCONE --}}
                                            <div class="file-thumb-container me-3 shadow-xs">
                                                @if($isImage)
                                                    <img src="{{ \Storage::url($arq->caminho) }}" alt="Preview" class="img-fluid rounded border">
                                                @else
                                                    <div class="d-flex align-items-center justify-content-center h-100 rounded border bg-light">
                                                        <i class="ti {{ $iconData['icon'] }} {{ $iconData['color'] }} fs-4"></i>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="text-truncate">
                                                <div class="fw-bold small text-dark lh-1 mb-1">
                                                    {{ \Illuminate\Support\Str::limit($arq->titulo ?? $arq->nome, 40) }}
                                                    @if($arq->vcapa == 'S')
                                                        <span class="badge bg-warning text-white ms-1" style="font-size: 8px;">CAPA</span>
                                                    @endif
                                                </div>
                                                <div class="text-muted d-flex align-items-center gap-2" style="font-size: 10px">
                                                    <span class="text-uppercase fw-bold text-secondary">{{ $ext }}</span>
                                                    <span>•</span>
                                                    <span>Postado em {{ $arq->created_at->format('d/m/Y') }}</span>
                                                </div>
                                            </div>
                                        </a>

                                        <div class="d-flex align-items-center gap-1">
                                            <a href="{{ \Storage::url($arq->caminho) }}" download class="btn btn-sm btn-light border p-1" title="Baixar">
                                                <i class="ti ti-download text-muted fs-5"></i>
                                            </a>
                                            <form action="{{ route('obras.delete_arquivo', $arq->id) }}" method="POST" onsubmit="return confirm('Excluir arquivo?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-light border p-1 text-danger">
                                                    <i class="ti ti-trash fs-5"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="p-5 text-center text-muted small">
                                    <i class="ti ti-cloud-off fs-1 opacity-25 d-block mb-2"></i>
                                    Nenhum arquivo anexado.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- RODAPÉ --}}
                    <div class="card-footer bg-light bg-opacity-50 py-2 px-3 border-top">
                        <div class="d-flex justify-content-between align-items-center">
            <span class="small text-muted fw-bold text-uppercase" style="font-size: 9px;">
                Total: {{ $arquivosProjetos->count() }} {{ \Illuminate\Support\Str::plural('Arquivo', $arquivosProjetos->count()) }}
            </span>

                            <a href="{{ route('arquivos.index', ['vinculo_id' => $obra->id, 'tag' => 'Obra']) }}"
                               class="btn btn-link btn-sm text-purple fw-bold p-0 text-decoration-none small"
                               style="font-size: 11px; color: #6f42c1;">
                                VER TODOS <i class="ti ti-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <style>
                    /* Container da Miniatura/Ícone */
                    .file-thumb-container {
                        width: 42px;
                        height: 42px;
                        min-width: 42px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        overflow: hidden;
                    }
                    .file-thumb-container img {
                        width: 100%;
                        height: 100%;
                        object-fit: cover;
                    }

                    /* Custom Scrollbar */
                    .list-group::-webkit-scrollbar { width: 4px; }
                    .list-group::-webkit-scrollbar-track { background: #f1f1f1; }
                    .list-group::-webkit-scrollbar-thumb { background: #ddd; border-radius: 10px; }

                    .border-left-purple { border-left: 4px solid #6f42c1 !important; }
                    .icon-purple { background: rgba(111, 66, 193, 0.1); color: #6f42c1; }

                    /* Efeito de hover suave */
                    .list-group-item-action:hover {
                        background-color: #fcfaff;
                    }
                </style>
@endsection
