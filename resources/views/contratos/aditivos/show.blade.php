@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Carbon;
        use Illuminate\Support\Str;

        $fmtMoney = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
        $fmtDate  = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';

        $impacto = $aditivo->acrescimo_global;

        $statusMap = [
            'VIGENTE'  => ['label' => 'Vigente',  'color' => 'success', 'dot' => '#198754'],
            'RASCUNHO' => ['label' => 'Rascunho', 'color' => 'secondary', 'dot' => '#6c757d'],
            'REVOGADO' => ['label' => 'Revogado', 'color' => 'danger', 'dot' => '#dc3545'],
        ];
        $stCfg = $statusMap[$aditivo->status] ?? ['label' => $aditivo->status ?? '—', 'color' => 'secondary', 'dot' => '#6c757d'];
    @endphp

    <div class="main-content-container overflow-hidden">
        {{-- HEADER E AÇÕES --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4 mt-2">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-primary bg-opacity-10 text-primary fw-bold px-2 py-1 fs-10 text-uppercase">Gestão de Aditivos</span>
                    <span class="text-muted fs-12">• Registro № {{ $aditivo->id }}</span>
                </div>
                <h3 class="mb-0 fw-bold text-dark">{{ $aditivo->numero ?? 'Termo de Aditamento' }}</h3>
            </div>

            <div class="d-flex gap-2">
                <a href="{{ route('contratos.aditivos.index', $contrato) }}" class="btn btn-outline-secondary border-0 fw-bold fs-13 d-flex align-items-center gap-2">
                    <i class="ri-arrow-left-line fs-18"></i> Voltar
                </a>
                <a href="{{ route('contratos.aditivos.edit', $aditivo) }}" class="btn btn-primary fw-bold px-4 py-2 shadow-sm text-white d-flex align-items-center gap-2" style="border-radius: 10px;">
                    <i class="ri-edit-box-line fs-18"></i> EDITAR ADITIVO
                </a>
            </div>
        </div>

        <div class="row g-4">
            {{-- COLUNA DA ESQUERDA: IMPACTO E DETALHES --}}
            <div class="col-12 col-xl-8">

                {{-- 1. IMPACTO FINANCEIRO --}}
                @if(!is_null($impacto) && $impacto != 0)
                    <div class="section-card shadow-sm border-left-success bg-white mb-4">
                        <div class="card-header-custom">
                            <div class="icon-circle icon-green"><i class="ti ti-currency-dollar fs-4"></i></div>
                            IMPACTO FINANCEIRO NO CONTRATO
                        </div>
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center gap-4">
                                <div>
                                    <h2 class="fw-bold {{ $impacto >= 0 ? 'text-success' : 'text-danger' }} mb-0">
                                        {{ $impacto >= 0 ? '+' : '' }}{{ $fmtMoney($impacto) }}
                                    </h2>
                                    <span class="fs-12 text-muted fw-bold text-uppercase">{{ $impacto >= 0 ? 'Acréscimo' : 'Supressão' }} ao Valor Vigente</span>
                                </div>
                                <div class="vr opacity-10 mx-2"></div>
                                <div>
                                    <div class="text-secondary fs-11 fw-bold text-uppercase mb-1">Subtipo Aplicado</div>
                                    <div class="fw-bold text-dark fs-15">{{ $aditivo->subtipo->label ?? 'Não Especificado' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- 2. DADOS DO INSTRUMENTO --}}
                <div class="section-card shadow-sm border-left-primary bg-white mb-4">
                    <div class="card-header-custom">
                        <div class="icon-circle icon-blue"><i class="ti ti-info-circle fs-4"></i></div>
                        DADOS DO INSTRUMENTO
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-4">
                            <div class="col-md-4">
                                <label class="text-secondary fs-11 fw-bold text-uppercase mb-1 d-block">Data de Assinatura</label>
                                <div class="fw-bold text-dark fs-14"><i class="ri-calendar-check-line text-primary me-1"></i> {{ $fmtDate($aditivo->data_assinatura) }}</div>
                            </div>
                            <div class="col-md-4">
                                <label class="text-secondary fs-11 fw-bold text-uppercase mb-1 d-block">Status do Termo</label>
                                <div>
                                    <span class="badge bg-light text-dark border fw-medium px-3 py-2" style="border-radius: 20px;">
                                        <span style="color: {{ $stCfg['dot'] }}; font-size: 10px;">●</span> {{ $stCfg['label'] }}
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="text-secondary fs-11 fw-bold text-uppercase mb-1 d-block">Impacto no Convênio</label>
                                <div class="fw-bold text-dark fs-14">{{ $aditivo->vconvenio == 'S' ? '✅ Sim' : '❌ Não' }}</div>
                            </div>

                            @if($aditivo->novo_vigencia_fim)
                                <div class="col-md-4">
                                    <label class="text-secondary fs-11 fw-bold text-uppercase mb-1 d-block">Nova Data de Vigência</label>
                                    <div class="fw-bold text-primary fs-14"><i class="ri-history-line me-1"></i> {{ $fmtDate($aditivo->novo_vigencia_fim) }}</div>
                                </div>
                            @endif

                            <div class="col-12">
                                <label class="text-secondary fs-11 fw-bold text-uppercase mb-2 d-block">Justificativa e Objeto do Aditivo</label>
                                <div class="p-3 bg-light rounded-12 fs-14 text-secondary leading-relaxed border-start border-primary border-4">
                                    {!! nl2br(e($aditivo->justificativa ?? 'Nenhuma justificativa informada.')) !!}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- COLUNA DA DIREITA: CONTEXTO E ARQUIVOS --}}
            <div class="col-12 col-xl-4">

                {{-- 3. CONTRATO VINCULADO --}}
                <div class="section-card shadow-sm border-left-info bg-white mb-4">
                    <div class="card-header-custom">
                        <div class="icon-circle icon-info"><i class="ti ti-file-description fs-4"></i></div>
                        CONTRATO VINCULADO
                    </div>
                    <div class="card-body p-4">
                        <div class="p-3 border rounded-12 mb-3 bg-light bg-opacity-50">
                            <div class="fw-bold text-primary fs-14 mb-1">{{ $contrato->numero }}</div>
                            <div class="text-muted fs-12 mb-2 lh-sm">{{ Str::limit($contrato->objeto, 120) }}</div>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <span class="text-secondary fs-11 fw-bold text-uppercase">Valor Vigente</span>
                                <span class="fw-bold text-dark">{{ $fmtMoney($contrato->valor_final) }}</span>
                            </div>
                        </div>
                        <a href="{{ route('contratos.show', $contrato) }}" class="btn btn-light border w-100 fw-bold fs-12 py-2">VER CONTRATO COMPLETO</a>
                    </div>
                </div>

                {{-- 4. ARQUIVOS (PADRÃO LICITAÇÃO) --}}
                <div class="section-card shadow-sm border-left-purple bg-white rounded-10 overflow-hidden">
                    <div class="card-header-custom">
                        <div class="icon-circle icon-purple"><i class="ti ti-file-analytics fs-4"></i></div>
                        ARQUIVOS ({{ $arquivosContrato->count() }})
                    </div>

                    {{-- FORMULÁRIO DE UPLOAD INTEGRADO --}}
                    <div class="p-3 border-bottom bg-light bg-opacity-50">
                        <form action="{{ route('obras.upload_tradicional') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="vinculo_id" value="{{ $aditivo->id }}">
                            <input type="hidden" name="tag" value="Aditivo">

                            <div class="input-group mb-2 shadow-sm">
                                <input type="file" name="arquivo" class="form-control form-control-sm border-white" required>
                                <button type="submit" class="btn btn-primary btn-sm px-3 shadow-none">
                                    <i class="ti ti-upload"></i>
                                </button>
                            </div>
                            <input type="text" name="titulo" class="form-control form-control-sm border-white shadow-sm" placeholder="Título (Ex: Termo Assinado)">
                        </form>
                    </div>

                    {{-- LISTAGEM DE ARQUIVOS EM LIST-GROUP --}}
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            @forelse($arquivosContrato as $arq)
                                @php
                                    $isPdf = Str::contains($arq->caminho, '.pdf');
                                    $isXls = Str::contains($arq->caminho, ['.xls', '.xlsx', '.csv']);
                                @endphp
                                <div class="list-group-item list-group-item-action py-3 border-0 border-bottom">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <a href="{{ \Storage::url($arq->caminho) }}" target="_blank" class="d-flex align-items-center text-decoration-none text-dark overflow-hidden flex-grow-1">
                                            <div class="me-3">
                                                @if($isPdf)
                                                    <i class="ti ti-file-type-pdf fs-2 text-danger"></i>
                                                @elseif($isXls)
                                                    <i class="ti ti-file-type-xls fs-2 text-success"></i>
                                                @else
                                                    <i class="ti ti-file-text fs-2 text-secondary"></i>
                                                @endif
                                            </div>
                                            <div class="text-truncate">
                                                <div class="fw-bold fs-13">{{ $arq->titulo ?? $arq->nome }}</div>
                                                <div class="text-muted fs-11">{{ $arq->created_at->format('d/m/Y') }}</div>
                                            </div>
                                        </a>

                                        <div class="d-flex align-items-center gap-2">
                                            <a href="{{ \Storage::url($arq->caminho) }}" target="_blank" class="text-muted p-1" title="Baixar">
                                                <i class="ti ti-download fs-18"></i>
                                            </a>

                                            <form action="{{ route('obras.delete_arquivo', $arq->id) }}" method="POST" onsubmit="return confirm('Excluir este arquivo?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="bg-transparent border-0 p-1 text-danger opacity-75 hover-opacity-100" title="Excluir">
                                                    <i class="ti ti-trash fs-18"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="p-5 text-center text-muted small">
                                    <i class="ti ti-file-off fs-1 d-block opacity-25 mb-2"></i>
                                    Nenhum arquivo anexado.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- PADRONIZAÇÃO DE ESTILOS --}}
    <style>
        .section-card { border-radius: 12px; overflow: hidden; border: 1px solid #eef0f7; }
        .card-header-custom {
            padding: 12px 20px;
            background: #fff;
            border-bottom: 1px solid #f1f3f9;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 800;
            color: #475569;
            font-size: 12px;
            letter-spacing: 0.5px;
        }
        .icon-circle {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .border-left-primary { border-left: 4px solid #0d6efd !important; }
        .border-left-success { border-left: 4px solid #198754 !important; }
        .border-left-info { border-left: 4px solid #0dcaf0 !important; }
        .border-left-purple { border-left: 4px solid #6f42c1 !important; }

        .icon-blue { background: rgba(13, 110, 253, 0.1); color: #0d6efd; }
        .icon-green { background: rgba(25, 135, 84, 0.1); color: #198754; }
        .icon-info { background: rgba(13, 202, 240, 0.1); color: #0dcaf0; }
        .icon-purple { background: rgba(111, 66, 193, 0.1); color: #6f42c1; }

        .btn-primary { background-color: #0d6efd; border-color: #0d6efd; }
        .hover-opacity-100:hover { opacity: 1 !important; }
    </style>
@endsection
