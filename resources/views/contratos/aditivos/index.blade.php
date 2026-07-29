@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Carbon;
        use Illuminate\Support\Str;
        use App\Models\ContratoAditivo;

        Carbon::setLocale('pt_BR');

        $fmtDate  = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';
        $fmtMoney = fn($v) => !is_null($v) ? ('R$ '.number_format((float)$v, 2, ',', '.')) : '—';

        $TIPO_ESPECIAL = 'PRORROG_VIG_ATUALIZA_VALOR';

        $tipoLabel = fn($t) => match($t){
            'VALOR'                      => 'Valor',
            'PRORROGACAO'                => 'Prorrogação',
            'PRORROG_VIG_ATUALIZA_VALOR' => 'Prorrog. + Atualização',
            'REMANEJAMENTO'              => 'Remanejamento',
            'OUTRO'                      => 'Outro',
            default                      => $t ?? '—'
        };

        $SUBTIPOS_NAO_CONTA_LIMITE = ['REAJUSTE','REPACTUACAO','REEQUILIBRIO','ATRASO_PAGAMENTO'];

        $statusMap = [
            'VIGENTE'  => ['label' => 'Vigente',  'color' => 'success'],
            'RASCUNHO' => ['label' => 'Rascunho', 'color' => 'secondary'],
            'REVOGADO' => ['label' => 'Revogado', 'color' => 'danger'],
        ];

        // Cálculos de KPI
        $adQ = $contrato->aditivos();
        $adValorVig = ContratoAditivo::query()->where('contrato_id', $contrato->id)->where('tipo','VALOR')->where('status','VIGENTE');

        $kpiAcr = (float) (clone $adValorVig)->whereHas('subtipo', fn($q) => $q->whereNotIn('codigo', $SUBTIPOS_NAO_CONTA_LIMITE))->sum('acrescimo_repasse');
        $kpiAcrSemLimite = (float) (clone $adValorVig)->whereHas('subtipo', fn($q) => $q->whereIn('codigo', $SUBTIPOS_NAO_CONTA_LIMITE))->sum('acrescimo_repasse');
        $kpiSup = (float) (clone $adValorVig)->sum('acrescimo_contrapartida');
        $kpiAditado = (float) (clone $adValorVig)->sum('acrescimo_global') + (float) ContratoAditivo::where('contrato_id', $contrato->id)->where('tipo', $TIPO_ESPECIAL)->where('status', 'VIGENTE')->sum('acrescimo_global');

        $valorInicial = $contrato->valor_inicial;
        $valorFinal   = $contrato->valor_final ?? $contrato->valor_total;
        $deltaContrato = (!is_null($valorInicial) && !is_null($valorFinal)) ? (float)$valorFinal - (float)$valorInicial : null;
    @endphp

    <div class="main-content-container overflow-hidden">
        {{-- HEADER E BREADCRUMB --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <div>
                <h3 class="mb-0 fw-bold text-dark">Aditivos do Contrato</h3>
                <div class="text-muted fs-14 mt-1">Contrato: <span class="fw-bold text-primary">{{ $contrato->numero ?? ('#' . $contrato->id) }}</span></div>
            </div>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary fs-14">Aditivos</span>
                    </li>
                </ol>
            </nav>
        </div>

        {{-- KPI CARDS - PADRÃO 3 LINHAS --}}
        <div class="row g-3 mb-4">
            {{-- Valor Atual --}}
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                    <div class="card-body p-20 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary fs-13 fw-bold text-uppercase">Valor Atual Vigente</div>
                            <h2 class="fs-24 fw-bold my-1 text-dark">{{ $fmtMoney($valorFinal) }}</h2>
                            <div class="fs-13 fw-medium {{ ($deltaContrato ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ ($deltaContrato ?? 0) >= 0 ? '+' : '' }}{{ $fmtMoney($deltaContrato) }} <span class="text-muted fw-normal">(Aditivos)</span>
                            </div>
                        </div>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary bg-opacity-10" style="width:50px;height:50px;">
                            <i class="ri-file-list-3-line fs-24 text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Saldo Aditivado --}}
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                    <div class="card-body p-20 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary fs-13 fw-bold text-uppercase">Saldo Líquido</div>
                            <h2 class="fs-24 fw-bold my-1 text-dark">{{ $fmtMoney($kpiAditado) }}</h2>
                            <div class="fs-13 text-muted">Acréscimos − Supressões</div>
                        </div>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-success bg-opacity-10" style="width:50px;height:50px;">
                            <i class="ri-shield-check-line fs-24 text-success"></i>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Acréscimos --}}
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                    <div class="card-body p-20 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary fs-13 fw-bold text-uppercase">Acréscimos (Lim. %)</div>
                            <h2 class="fs-24 fw-bold my-1 text-dark">{{ $fmtMoney($kpiAcr) }}</h2>
                            <div class="fs-13 text-muted">Extra Limite: {{ $fmtMoney($kpiAcrSemLimite) }}</div>
                        </div>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-info bg-opacity-10" style="width:50px;height:50px;">
                            <i class="ri-add-circle-line fs-24 text-info"></i>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Supressões --}}
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                    <div class="card-body p-20 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary fs-13 fw-bold text-uppercase">Supressões (Lim. %)</div>
                            <h2 class="fs-24 fw-bold my-1 text-dark">{{ $fmtMoney($kpiSup) }}</h2>
                            <div class="fs-13 text-muted">Reduções ao contrato</div>
                        </div>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-danger bg-opacity-10" style="width:50px;height:50px;">
                            <i class="ri-subtract-line fs-24 text-danger"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- LISTAGEM - ESTILO TO-DO LIST --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
                <h4 class="mb-0 fs-18 fw-bold text-dark">Relação de Termos Aditivos</h4>
                <div class="d-flex gap-3">
                    <a href="{{ route('contratos.show', $contrato) }}" class="text-secondary fs-14 border-0 p-0 text-decoration-none fw-bold d-flex align-items-center">
                        <span class="material-symbols-outlined me-1">arrow_back</span> Voltar
                    </a>
                    <a href="{{ route('arquivos.index', ['tag' => 'Contrato', 'contrato_id' => $contrato->id]) }}" class="text-secondary fs-14 border-0 p-0 text-decoration-none fw-bold d-flex align-items-center">
                        <span class="material-symbols-outlined me-1">attach_file</span> Arquivos
                    </a>
                    <a href="{{ route('contratos.aditivos.create', $contrato) }}" class="text-primary fs-14 border-0 p-0 text-decoration-none fw-bold d-flex align-items-center">
                        <span class="material-symbols-outlined me-1">add</span> Novo Aditivo
                    </a>
                </div>
            </div>

            <div class="default-table-area mx-minus-1 table-to-do-list">
                <div class="table-responsive">
                    <table class="table align-middle w-100">
                        <thead class="bg-light bg-opacity-50">
                        <tr>
                            <th scope="col" class="fw-bold ps-20 text-secondary fs-11 text-uppercase">Nº Aditivo / Tipo</th>
                            <th scope="col" class="fw-bold text-secondary fs-11 text-uppercase">Situação</th>
                            <th scope="col" class="fw-bold text-secondary fs-11 text-uppercase">Assinatura</th>
                            <th scope="col" class="fw-bold text-end text-secondary fs-11 text-uppercase">Impacto (R$)</th>
                            <th scope="col" class="fw-bold text-end pe-20 text-secondary fs-11 text-uppercase">Ações</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($aditivos as $a)
                            @php
                                $impacto = ($a->tipo === 'VALOR' || $a->tipo === $TIPO_ESPECIAL) ? ($a->acrescimo_global ?? (($a->acrescimo_repasse ?? 0) - ($a->acrescimo_contrapartida ?? 0))) : null;
                                $stCfg = $statusMap[$a->status] ?? ['label' => $a->status ?? '—', 'color' => 'secondary'];
                            @endphp
                            <tr>
                                <td class="ps-20">
                                    <div class="text-dark fw-bold fs-14">{{ $a->numero ?? ('ID: #' . $a->id) }}</div>
                                    <div class="text-muted fs-11 text-uppercase fw-medium mt-1">{{ $tipoLabel($a->tipo) }}</div>
                                </td>
                                <td>
                                        <span class="bg-{{ $stCfg['color'] }} bg-opacity-10 text-{{ $stCfg['color'] }} fs-12 fw-bold d-inline-block default-badge border border-{{ $stCfg['color'] }} border-opacity-25" style="border-radius: 20px; padding: 4px 12px;">
                                            <span style="font-size: 10px;">●</span> {{ $stCfg['label'] }}
                                        </span>
                                </td>
                                <td class="text-secondary fs-13">
                                    <i class="ri-calendar-line text-primary me-1"></i> {{ $fmtDate($a->data_assinatura) }}
                                </td>
                                <td class="text-end">
                                    @if(!is_null($impacto))
                                        <div class="fw-bold fs-14 {{ $impacto >= 0 ? 'text-success' : 'text-danger' }}">
                                            {{ $impacto >= 0 ? '+' : '' }}{{ $fmtMoney($impacto) }}
                                        </div>
                                    @else
                                        <span class="text-muted fs-12 italic">Sem impacto financeiro</span>
                                    @endif
                                </td>
                                <td class="pe-20 text-end">
                                    <div class="d-flex justify-content-end gap-3">
                                        {{-- BOTÃO SHOW (O OLHINHO) --}}
                                        {{-- Ajuste a rota para a sua rota de detalhamento do aditivo se ela existir --}}
                                        <a href="{{ route('contratos.aditivos.show', $a) }}" title="Ver Detalhes">
                                            <span class="material-symbols-outlined fs-20 text-primary">visibility</span>
                                        </a>


                                        <a href="{{ route('contratos.aditivos.edit', $a) }}" title="Editar Termo">
                                            <span class="material-symbols-outlined fs-20 text-secondary">edit</span>
                                        </a>

                                        <form action="{{ route('contratos.aditivos.destroy', $a) }}" method="POST" class="d-inline" onsubmit="return confirm('Deseja excluir este aditivo permanentemente?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="bg-transparent border-0 p-0 text-secondary">
                                                <span class="material-symbols-outlined fs-20">delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-5 text-muted">Nenhum termo aditivo registrado.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                @if(method_exists($aditivos, 'hasPages') && $aditivos->hasPages())
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 showing-wrap pt-15 p-20">
                        <span class="fs-14 text-body">Mostrando {{ $aditivos->firstItem() }} a {{ $aditivos->lastItem() }} de {{ $aditivos->total() }} registros</span>
                        {{ $aditivos->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
