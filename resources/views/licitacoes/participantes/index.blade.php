@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Str;

        $isVencedora = fn($p) => $p->vencedora === 'S';
        $fmtMoney = fn($v) => $v !== null ? 'R$ '.number_format($v, 2, ',', '.') : '—';
    @endphp

    <div class="main-content-container overflow-hidden">

        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0">
                Participantes da Licitação
                <span class="text-secondary">#{{ $licitacao->numero ?? $licitacao->id }}</span>
            </h3>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item"><a href="{{ route('licitacoes.index') }}">Licitações</a></li>
                    <li class="breadcrumb-item active"><span class="text-secondary">Participantes</span></li>
                </ol>
            </nav>
        </div>

        {{-- INFO LICITAÇÃO --}}
        <div class="card bg-white rounded-10 border border-white mb-4">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <strong>Objeto</strong><br>
                        {{ $licitacao->objeto ?? '—' }}
                    </div>
                    <div class="col-md-2">
                        <strong>Modalidade</strong><br>
                        {{ $licitacao->modalidade ?? '—' }}
                    </div>
                    <div class="col-md-2">
                        <strong>Status</strong><br>
                        {{ $licitacao->status ?? '—' }}
                    </div>
                    <div class="col-md-2">
                        <strong>Valor Estimado</strong><br>
                        {{ $fmtMoney($licitacao->valor_estimado) }}
                    </div>
                </div>
            </div>
        </div>

        {{-- CARD TABELA --}}
        <div class="card bg-white rounded-10 border border-white mb-4">

            {{-- TOPO --}}
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
                <a href="{{ route('licitacoes.participantes.create', $licitacao) }}"
                   class="bg-transparent text-primary fs-16 border-0 p-0 text-decoration-none">
                    + Novo Participante
                </a>
            </div>

            {{-- TABELA --}}
            <div class="default-table-area mx-minus-1 table-to-do-list">
                <div class="table-responsive">
                    <table class="table align-middle w-100">
                        <thead>
                        <tr>
                            <th>Empresa</th>
                            <th>CNPJ</th>
                            <th class="text-center">Classificação</th>
                            <th class="text-end">Proposta</th>
                            <th class="text-center">Vencedora</th>
                            <th class="text-end">Ação</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($participantes as $p)
                            <tr>
                                {{-- EMPRESA --}}
                                <td class="text-body fw-medium">
                                    {{ $p->empresa->nome ?? '—' }}
                                </td>

                                {{-- CNPJ --}}
                                <td class="text-body">
                                    {{ $p->empresa->cnpj ?? '—' }}
                                </td>

                                {{-- CLASSIFICAÇÃO --}}
                                <td class="text-center">
                                    {{ $p->classificacao ?? '—' }}
                                </td>

                                {{-- VALOR --}}
                                <td class="text-end">
                                    {{ $fmtMoney($p->valor_proposta) }}
                                </td>

                                {{-- VENCEDORA --}}
                                <td class="text-center">
                                    @if($isVencedora($p))
                                        <span class="default-badge text-success bg-success bg-opacity-10">
                                            SIM
                                        </span>
                                    @else
                                        <span class="default-badge text-secondary bg-secondary bg-opacity-10">
                                            NÃO
                                        </span>
                                    @endif
                                </td>

                                {{-- AÇÕES --}}
                                <td class="text-end">
                                    <div class="d-flex justify-content-end" style="gap:12px;">

                                        {{-- DEFINIR VENCEDORA --}}
                                        @unless($isVencedora($p))
                                            <form method="POST"
                                                  action="{{ route('licitacoes.participantes.vencedora', [$licitacao, $p]) }}"
                                                  onsubmit="return confirm('Definir esta empresa como vencedora?')">
                                                @csrf
                                                <button class="bg-transparent p-0 border-0"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-title="Definir vencedora">
                                                    <i class="material-symbols-outlined text-success">emoji_events</i>
                                                </button>
                                            </form>
                                        @endunless

                                        {{-- GERAR CONTRATO --}}
                                        @if($isVencedora($p))
                                            <a href="{{ route('contratos.create', [
            'licitacao_id' => $licitacao->id,
            'empresa_id'   => $p->empresa_id
        ]) }}"
                                               class="bg-transparent p-0 border-0"
                                               data-bs-toggle="tooltip"
                                               data-bs-title="Gerar contrato">
                                                <i class="material-symbols-outlined text-primary">description</i>
                                            </a>
                                        @endif


                                        {{-- EDITAR --}}
                                        <a href="{{ route('licitacoes.participantes.edit', [$licitacao, $p]) }}"
                                           class="bg-transparent p-0 border-0"
                                           data-bs-toggle="tooltip"
                                           data-bs-title="Editar">
                                            <i class="material-symbols-outlined text-primary">edit</i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-secondary py-4">
                                    Nenhum participante cadastrado.
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- PAGINAÇÃO --}}
                @if($participantes instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
                    <div class="d-flex justify-content-between align-items-center text-center flex-wrap gap-2 pt-15 p-20">
                    <span class="fs-15">
                        Mostrando {{ $participantes->firstItem() }} a {{ $participantes->lastItem() }}
                        de {{ $participantes->total() }} registros
                    </span>
                        <nav class="custom-pagination">
                            {{ $participantes->links() }}
                        </nav>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
