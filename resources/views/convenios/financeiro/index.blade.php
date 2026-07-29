@extends('layouts.template')

@section('content')
    <div class="main-content-container overflow-hidden">
        {{-- Header + breadcrumb --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <div>
                <h3 class="mb-0 fw-bold">Financeiro do Convênio</h3>
                <small class="text-secondary d-block mt-1">
                    Convênio: <b>{{ $convenio->numero }}</b>
                    @if($convenio->concedente) — {{ $convenio->concedente->sigla ? $convenio->concedente->sigla.' – ' : '' }}{{ $convenio->concedente->descricao }} @endif
                </small>
            </div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item"><a class="text-decoration-none text-body fs-14" href="{{ route('convenios.index') }}">Convênios</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><span class="text-secondary fs-14 text-uppercase fw-bold">Financeiro</span></li>
                </ol>
            </nav>
        </div>

        @php
            $fmt = fn($v) => 'R$ '.number_format((float)$v, 2, ',', '.');
            $saldoPos   = ($saldo ?? 0) >= 0;
            $saldoClass = $saldoPos ? 'text-primary' : 'text-danger';
        @endphp

        {{-- Cards de Resumo --}}
        <div class="row g-3 mb-4">
            <div class="col-xxl-3 col-md-6">
                <div class="card bg-white p-20 rounded-10 border border-white h-100 shadow-sm">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="text-secondary fs-14 fw-medium text-uppercase d-block mb-1">Valor Global</span>
                            <h2 class="fs-24 fw-bold mb-1 text-dark">{{ $fmt($prevTotal) }}</h2>
                            <div class="fs-12 text-muted">Repasse: {{ $fmt($prevRepasse) }} | Contra.: {{ $fmt($prevContra) }}</div>
                        </div>
                        <i class="ri-pie-chart-line fs-22 text-info opacity-50"></i>
                    </div>
                </div>
            </div>

            <div class="col-xxl-3 col-md-6">
                <div class="card bg-white p-20 rounded-10 border border-white h-100 shadow-sm">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="text-secondary fs-14 fw-medium text-uppercase d-block mb-1 text-success">Entradas</span>
                            <h2 class="fs-24 fw-bold mb-1 text-success">{{ $fmt($entradas) }}</h2>
                            <small class="text-muted d-block">{{ $pctEntradasGlobal }}% do global</small>
                        </div>
                        <i class="ri-arrow-left-down-line fs-22 text-success opacity-50"></i>
                    </div>
                </div>
            </div>

            <div class="col-xxl-3 col-md-6">
                <div class="card bg-white p-20 rounded-10 border border-white h-100 shadow-sm">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="text-secondary fs-14 fw-medium text-uppercase d-block mb-1 text-danger">Saídas</span>
                            <h2 class="fs-24 fw-bold mb-1 text-danger">{{ $fmt($saidas) }}</h2>
                            <small class="text-muted d-block">{{ $pctSaidasGlobal }}% do global</small>
                        </div>
                        <i class="ri-arrow-right-up-line fs-22 text-danger opacity-50"></i>
                    </div>
                </div>
            </div>

            <div class="col-xxl-3 col-md-6">
                <div class="card bg-white p-20 rounded-10 border border-white h-100 shadow-sm">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="text-secondary fs-14 fw-medium text-uppercase d-block mb-1 {{ $saldoClass }}">Saldo</span>
                            <h2 class="fs-24 fw-bold mb-1 {{ $saldoClass }}">{{ $fmt($saldo) }}</h2>
                            <small class="text-muted d-block">Disponível em conta</small>
                        </div>
                        <i class="ri-bank-line fs-22 {{ $saldoClass }} opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- Filtros + Ações --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="p-20 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-3">
                <a href="{{ route('convenios.financeiro.create', $convenio) }}"
                   class="btn btn-primary fw-bold text-white d-inline-flex align-items-center gap-2 py-2 px-4 shadow-sm" style="border-radius: 8px;">
                    <i class="material-symbols-outlined fs-20">add</i>
                    <span>Novo Lançamento</span>
                </a>

                <form class="row g-2 m-0" method="GET" action="{{ route('convenios.financeiro.index', $convenio) }}">
                    <div class="col-auto">
                        <select name="tipo" class="form-select shadow-none">
                            <option value="">Tipos</option>
                            @foreach($tiposValidos as $t)
                                <option value="{{ $t }}" @selected($t == $tipo)>{{ ucfirst(strtolower($t)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-auto">
                        <input type="text" name="q" class="form-control shadow-none" value="{{ $q }}" placeholder="Ref/Obs...">
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-light border fw-bold text-primary px-3 shadow-none">
                            <i class="ri-filter-3-line"></i>
                        </button>
                        <a href="{{ route('convenios.financeiro.index', $convenio) }}" class="btn btn-light border px-3 shadow-none" title="Resetar">
                            <i class="ri-refresh-line"></i>
                        </a>
                    </div>
                </form>
            </div>

            {{-- Tabela --}}
            <div class="default-table-area">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                        <tr>
                            <th class="ps-20">Data / Tipo</th>
                            <th>Descrição / Origem</th>
                            <th>Ref. Documento</th>
                            <th>Fonte / Recurso</th>
                            <th class="text-end">Valor</th>
                            <th class="text-end pe-20">Ações</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($lancamentos as $l)
                            @php $isEntrada = strtoupper($l->tipo) === 'ENTRADA'; @endphp
                            <tr>
                                <td class="ps-20">
                                    <div class="fw-bold text-dark fs-13">{{ \Carbon\Carbon::parse($l->data)->format('d/m/Y') }}</div>
                                    <span class="badge {{ $isEntrada ? 'text-success bg-success' : 'text-danger bg-danger' }} bg-opacity-10 fs-10 fw-normal">
                                        {{ $isEntrada ? 'ENTRADA' : 'SAÍDA' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="text-dark fw-medium fs-12">{{ Str::limit($l->observacao, 50) ?: 'Sem descrição' }}</div>
                                    @if($l->fonte == 'MEDIÇÃO')
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info fs-9 py-0">AUTO: MEDIÇÃO</span>
                                    @endif
                                </td>
                                <td class="text-secondary fs-12">
                                    {{-- EXIBE APENAS O NOME DO TIPO (FORNECEDOR/TRIBUTOS) --}}
                                    @if(str_contains($l->documento, '('))
                                        <span class="text-primary fw-bold text-uppercase" style="font-size: 11px;">
                                            {{ Str::between($l->documento, '(', ')') }}
                                        </span>
                                    @else
                                        {{ $l->documento ?: '—' }}
                                    @endif
                                </td>
                                <td class="text-body">
                                    <div class="fs-11 fw-bold text-uppercase">{{ $l->fonte_recurso ?: '—' }}</div>
                                    <small class="text-muted fs-10">{{ $l->conta->nome ?? 'S/ Conta Bancária' }}</small>
                                </td>
                                <td class="text-end fw-bold {{ $isEntrada ? 'text-success' : 'text-danger' }}">
                                    {{ $isEntrada ? '' : '-' }}{{ 'R$ '.number_format($l->valor, 2, ',', '.') }}
                                </td>
                                <td class="text-end pe-20">
                                    <div class="d-flex justify-content-end" style="gap: 12px;">

                                        {{-- Link para Medição (Lógica robusta para evitar erro de parâmetro) --}}
                                        @if($l->fonte == 'MEDIÇÃO' && str_contains($l->documento, 'PAG-MED'))
                                            @php
                                                // Ex: PAG-MED-11-22 (INSS)
                                                $partes = explode('-', $l->documento);
                                                $idBruto = $partes[2] ?? null;
                                                // Isola o número limpando o que vem depois (espaço/parêntese)
                                                $medId = $idBruto ? explode(' ', trim($idBruto))[0] : null;
                                            @endphp
                                            @if($medId && is_numeric($medId))
                                                <a href="{{ route('medicoes.show', ['medicao' => $medId]) }}" class="text-warning" title="Ver Medição Origem">
                                                    <i class="material-symbols-outlined fs-18">visibility</i>
                                                </a>
                                            @endif
                                        @endif

                                        @if(!empty($l->comprovante_pdf))
                                            <a href="{{ Storage::disk('public')->url($l->comprovante_pdf) }}" target="_blank" class="text-info" title="Ver PDF">
                                                <i class="material-symbols-outlined fs-18">picture_as_pdf</i>
                                            </a>
                                        @endif

                                        <a href="{{ route('convenios.financeiro.edit', [$convenio, $l]) }}" class="text-primary" title="Editar">
                                            <i class="material-symbols-outlined fs-18">edit</i>
                                        </a>

                                        <form method="POST" action="{{ route('convenios.financeiro.destroy', [$convenio, $l]) }}" class="d-inline" onsubmit="return confirm('Excluir este lançamento?')">
                                            @csrf @method('DELETE')
                                            <button class="bg-transparent p-0 border-0 text-body" title="Excluir">
                                                <i class="material-symbols-outlined fs-18">delete</i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-secondary py-5">Nenhum lançamento financeiro encontrado.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 showing-wrap pt-15 p-20">
                    <span class="fs-14 text-muted">
                      @if ($lancamentos->total())
                            Mostrando {{ $lancamentos->firstItem() }} a {{ $lancamentos->lastItem() }} de {{ $lancamentos->total() }} registros
                        @else
                            Sem registros para exibir
                        @endif
                    </span>
                    <nav class="custom-pagination">
                        {{ $lancamentos->appends(request()->query())->links() }}
                    </nav>
                </div>
            </div>
        </div>
    </div>
@endsection
