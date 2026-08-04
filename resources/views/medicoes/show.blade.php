@extends('layouts.template')

@section('content')
    {{-- Import Tabler Icons --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">

    @php
        use Illuminate\Support\Carbon;
        use Illuminate\Support\Str;
        Carbon::setLocale('pt_BR');

        $fmtDate     = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';
        $fmtMoney    = fn($v) => !is_null($v) ? ('R$ '.number_format((float)$v, 2, ',', '.')) : '—';

        $status = strtolower($medicao->status_medicao);
        $statusClasses = match($status) {
            'paga'      => 'bg-success-subtle text-success border-success-subtle',
            'aprovada'  => 'bg-primary-subtle text-primary border-primary-subtle',
            'rascunho'  => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
            'cancelada' => 'bg-danger-subtle text-danger border-danger-subtle',
            default     => 'bg-secondary-subtle text-secondary border-secondary-subtle',
        };
    @endphp

    <style>
        /* SaaS Refinements */
        body { background-color: #f6f8fa; }
        .main-content-container { max-width: 1400px; margin: 0 auto; }

        .section-card {
            border: none;
            border-radius: 12px;
            background: #fff;
            margin-bottom: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05), 0 1px 2px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .card-header-custom {
            background: #fff;
            border-bottom: 1px solid #f1f1f1;
            padding: 16px 20px;
            font-weight: 700;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .info-label { font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 800; letter-spacing: 0.5px; margin-bottom: 4px; }
        .info-value { font-size: 14px; color: #1e293b; font-weight: 600; }

        .icon-circle {
            width: 36px; height: 36px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.2s;
        }

        /* Border Left Accent */
        .border-left-primary { border-left: 4px solid #066fd1 !important; }
        .border-left-success { border-left: 4px solid #10b981 !important; }
        .border-left-warning { border-left: 4px solid #f59e0b !important; }
        .border-left-purple { border-left: 4px solid #8b5cf6 !important; }

        /* Utility Classes */
        .bg-primary-subtle { background-color: #e0f2fe !important; }
        .bg-success-subtle { background-color: #dcfce7 !important; }
        .bg-purple-subtle { background-color: #f3e8ff !important; }
        .fs-11 { font-size: 11px; }
        .btn-white { background: #fff; border: 1px solid #e2e8f0; color: #475569; }
        .btn-white:hover { background: #f8fafc; color: #1e293b; }

        /* Table SaaS Style */
        .table thead th {
            background: #f8fafc;
            text-transform: uppercase;
            font-size: 10px;
            font-weight: 700;
            color: #64748b;
            padding: 12px 20px;
            border-top: none;
        }
        .table tbody td { padding: 16px 20px; border-color: #f1f5f9; }
        .list-scroll::-webkit-scrollbar { width: 4px; }
        .list-scroll::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
    </style>

    <div class="main-content-container p-4">

        {{-- HEADER --}}
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1">
                        <li class="breadcrumb-item small"><a href="#" class="text-decoration-none">Obras</a></li>
                        <li class="breadcrumb-item small active">Medições</li>
                    </ol>
                </nav>
                <h2 class="mb-0 fw-bold tracking-tight text-dark">
                    Medição № {{ $medicao->numero }}
                    <span class="text-muted fw-normal">/ {{ $medicao->competencia }}</span>
                </h2>
                <div class="mt-2 d-flex flex-wrap gap-2">
                    <span class="badge border {{ $statusClasses }} px-3 py-2 rounded-pill fw-bold shadow-xs">
                        <i class="ti ti-circle-filled fs-11 me-1"></i> {{ strtoupper($status) }}
                    </span>
                    <span class="badge bg-white text-secondary border px-3 py-2 rounded-pill shadow-xs fw-medium">
                        <i class="ti ti-file-text me-1 text-primary"></i> CONTRATO {{ $medicao->contrato->numero }}
                    </span>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('contratos.show', $medicao->contrato_id) }}" class="btn btn-white btn-sm px-3 fw-bold shadow-sm">
                    <i class="ti ti-arrow-left me-1"></i> Contrato
                </a>
                <a href="{{ route('relatorios.medicao.individual', $medicao->id) }}" class="btn btn-outline-secondary btn-sm px-3 fw-bold shadow-sm"><i class="ti ti-file-report me-1"></i> Relatório</a>
                <a href="{{ route('medicoes.edit', $medicao) }}" class="btn btn-primary btn-sm px-3 fw-bold shadow-sm">
                    <i class="ti ti-edit me-1"></i> Editar Medição
                </a>
            </div>
        </div>

        <div class="row">
            {{-- COLUNA ESQUERDA --}}
            <div class="col-lg-8">

                {{-- CARD INFORMAÇÕES --}}
                <div class="section-card border-left-primary">
                    <div class="card-header-custom">
                        <div class="icon-circle bg-primary-subtle text-primary"><i class="ti ti-file-analytics fs-5"></i></div>
                        DADOS DA MEDIÇÃO
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-4">
                            <div class="col-md-7 border-md-end">
                                <div class="info-label">Objeto da Obra</div>
                                <div class="info-value text-dark fs-6 mb-1">{{ $medicao->obra->objeto }}</div>
                                <div class="d-flex align-items-center gap-2 text-muted small">
                                    <i class="ti ti-map-pin-filled text-primary"></i>
                                    {{ $medicao->obra->cidade }} — {{ $medicao->obra->uf }}
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="row">
                                    <div class="col-6">
                                        <div class="info-label">Início</div>
                                        <div class="info-value"><i class="ti ti-calendar-event me-1 text-muted"></i>{{ $fmtDate($medicao->data_inicio) }}</div>
                                    </div>
                                    <div class="col-6">
                                        <div class="info-label">Término</div>
                                        <div class="info-value"><i class="ti ti-calendar-check me-1 text-muted"></i>{{ $fmtDate($medicao->data_fim) }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-12">
                                <div class="p-3 rounded-4 bg-purple-subtle border border-purple-subtle">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="icon-circle bg-white text-purple shadow-sm"><i class="ti ti-route fs-5"></i></div>
                                        <div>
                                            <div class="info-label text-purple opacity-75">Trecho / Ordem de Serviço</div>
                                            <div class="info-value text-purple fs-5">
                                                {{ $medicao->ordemServico->descricao ?? 'N/A' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-12 pt-2">
                                <div class="info-label">Empresa Contratada</div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="info-value">{{ $medicao->contrato->empresaParticipante?->agente?->razao_social ?? '—' }}</span>
                                    <span class="badge bg-light text-muted border-0 fw-bold fs-11">CNPJ: {{ $medicao->contrato->empresaParticipante?->agente?->cnpj ?? '-' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- CARD FINANCEIRO --}}
                <div class="section-card border-left-success">
                    <div class="card-header-custom">
                        <div class="icon-circle bg-success-subtle text-success"><i class="ti ti-coin fs-5"></i></div>
                        RESUMO FINANCEIRO
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="p-3 border border-dashed rounded-3">
                                    <div class="info-label">Valor Bruto</div>
                                    <div class="info-value fs-5">{{ $fmtMoney($medicao->valor_medicao) }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 bg-success bg-opacity-10 border border-success border-opacity-20 rounded-3">
                                    <div class="info-label text-success">Liquidado</div>
                                    <div class="info-value text-success fs-5">{{ $fmtMoney($totalPagoNestaMedicao) }}</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 bg-purple bg-opacity-10 border border-purple border-opacity-20 rounded-3">
                                    <div class="info-label text-purple">Saldo do Trecho</div>
                                    <div class="info-value text-purple fs-5">
                                        {{ $medicao->ordemServico ? $fmtMoney($medicao->ordemServico->saldo_disponivel) : '—' }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if($medicao->observacao)
                            <div class="mt-4 p-3 bg-light rounded-3 border-start border-primary border-4">
                                <div class="info-label">Parecer do Fiscal</div>
                                <div class="text-dark small lh-base italic">"{{ $medicao->observacao }}"</div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- TABELA PAGAMENTOS --}}
                <div class="section-card border-left-warning">
                    <div class="card-header-custom justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle bg-warning-subtle text-warning"><i class="ti ti-receipt fs-5"></i></div>
                            PAGAMENTOS REALIZADOS
                        </div>
                        <a href="{{ route('medicoes.pagamentos.index', ['medicao' => $medicao->id]) }}" class="btn btn-sm btn-primary fw-bold shadow-sm px-3">
                            Gerenciar
                        </a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                            <tr>
                                <th>Ordem / Doc</th>
                                <th>Data</th>
                                <th class="text-end">Valor Pago</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($medicao->pagamentos as $pag)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $pag->numero_ordem ?? 'S/N' }}</div>
                                        <div class="small text-muted">{{ Str::limit($pag->observacao, 45) ?: 'Sem notas' }}</div>
                                    </td>
                                    <td class="text-muted fw-medium small"><i class="ti ti-calendar me-1"></i> {{ $fmtDate($pag->data_pagamento) }}</td>
                                    <td class="text-end">
                                        <div class="fw-bold text-success">{{ $fmtMoney($pag->valor_pago) }}</div>
                                        <span class="badge bg-success-subtle text-success fs-10 fw-bold border-0">LIQUIDADO</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center py-5">
                                        <i class="ti ti-receipt-off fs-1 text-muted opacity-25"></i>
                                        <p class="text-muted mt-2 small">Nenhum registro encontrado.</p>
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- COLUNA DIREITA --}}
            <div class="col-lg-4">

                {{-- CARD DEMANDAS --}}
                <div class="section-card border-left-purple">
                    <div class="card-header-custom justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <div class="icon-circle bg-purple-subtle text-purple"><i class="ti ti-list-check fs-5"></i></div>
                            DEMANDAS
                        </div>
                        <a href="{{ route('demandas.create', ['vinculo_tipo' => 'medicao', 'vinculo_id' => $medicao->id]) }}" class="btn btn-sm btn-purple text-white shadow-sm" style="background: #8b5cf6;">
                            <i class="ti ti-plus"></i>
                        </a>
                    </div>
                    <div class="card-body p-0">
                        @forelse($demandas as $demanda)
                            <div class="p-3 border-bottom d-flex flex-column gap-2 hover-bg" onclick="window.location='{{ route('demandas.show', $demanda) }}'" style="cursor: pointer;">
                                <div class="d-flex justify-content-between align-items-start">
                                    <span class="fw-bold text-dark small">{{ Str::limit($demanda->objeto ?? $demanda->titulo, 40) }}</span>
                                    @php
                                        $st = strtolower($demanda->status);
                                        $color = match($st) {
                                            'concluido', 'concluída' => 'success',
                                            'em_andamento', 'execução' => 'primary',
                                            default => 'warning'
                                        };
                                    @endphp
                                    <span class="badge bg-{{ $color }}-subtle text-{{ $color }} fs-10 border-0">{{ strtoupper($demanda->status) }}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle bg-light border text-center fw-bold text-purple" style="width: 24px; height: 24px; line-height: 22px; font-size: 9px;">
                                            {{ strtoupper(substr($demanda->responsavel->nome ?? '?', 0, 2)) }}
                                        </div>
                                        <span class="text-muted" style="font-size: 11px;">{{ $demanda->responsavel->nome ?? 'S/R' }}</span>
                                    </div>
                                    <span class="text-muted" style="font-size: 11px;"><i class="ti ti-calendar-event me-1"></i>{{ $fmtDate($demanda->data_fim) }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="p-4 text-center text-muted small">Nenhuma demanda ativa.</div>
                        @endforelse
                    </div>
                    <div class="card-footer bg-white text-center py-2 border-top">
                        <a href="{{ route('demandas.index', ['vinculo_tipo' => 'medicao', 'vinculo_id' => $medicao->id]) }}" class="text-purple fw-bold fs-11 text-decoration-none">VER TUDO <i class="ti ti-arrow-right"></i></a>
                    </div>
                </div>

                {{-- CARD ARQUIVOS --}}
                <div class="section-card border-left-purple">
                    <div class="card-header-custom">
                        <div class="icon-circle bg-purple-subtle text-purple"><i class="ti ti-camera fs-5"></i></div>
                        FOTOS E ANEXOS
                    </div>
                    <div class="p-3 bg-light bg-opacity-50 border-bottom">
                        <form action="{{ route('medicoes.upload', $medicao->id) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="vinculo_id" value="{{ $medicao->id }}">
                            <div class="input-group input-group-sm">
                                <input type="file" name="arquivos[]" class="form-control" multiple required>
                                <button class="btn btn-purple text-white px-3" type="submit" style="background: #8b5cf6;"><i class="ti ti-upload"></i></button>
                            </div>
                        </form>
                    </div>
                    <div class="list-scroll" style="max-height: 300px; overflow-y: auto;">
                        @foreach($arquivosMedicao as $arq)
                            <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-3 overflow-hidden">
                                    <i class="ti ti-file-text fs-3 text-muted"></i>
                                    <div class="text-truncate">
                                        <a href="{{ \Storage::url($arq->caminho) }}" target="_blank" class="fw-bold text-dark small text-decoration-none d-block">{{ Str::limit($arq->nome, 25) }}</a>
                                        <span class="text-muted" style="font-size: 9px;">{{ strtoupper(pathinfo($arq->caminho, PATHINFO_EXTENSION)) }} • {{ $arq->created_at->format('d/m/y') }}</span>
                                    </div>
                                </div>
                                <div class="d-flex gap-1">
                                    <a href="{{ \Storage::url($arq->caminho) }}" download class="btn btn-sm btn-light border-0"><i class="ti ti-download text-muted"></i></a>
                                    <form action="{{ route('medicoes.arquivo.remover', $arq->id) }}" method="POST">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-light border-0 text-danger"><i class="ti ti-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- HISTÓRICO --}}
                <div class="section-card border-left-primary">
                    <div class="card-header-custom p-3 fs-13">
                        <i class="ti ti-history text-primary"></i> ÚLTIMAS ATIVIDADES
                    </div>
                    <div class="card-body p-3">
                        <div class="d-flex gap-3 mb-3">
                            <div class="vr bg-primary bg-opacity-25 rounded" style="width: 2px;"></div>
                            <div>
                                <div class="fw-bold small">Medição Aberta</div>
                                <div class="text-muted fs-11">{{ $fmtDate($medicao->created_at) }} às {{ $medicao->created_at->format('H:i') }}</div>
                            </div>
                        </div>
                        @if($medicao->status_medicao == 'paga')
                            <div class="d-flex gap-3">
                                <div class="vr bg-success bg-opacity-25 rounded" style="width: 2px;"></div>
                                <div>
                                    <div class="fw-bold small">Status: Paga</div>
                                    <div class="text-muted fs-11">Liquidação finalizada pelo sistema.</div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection
