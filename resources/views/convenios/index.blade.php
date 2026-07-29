@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Str;
        use Carbon\Carbon;

        // Funções auxiliares padronizadas
        $cleanLabel = fn($s) => preg_replace('/^[\p{So}\p{Sk}\p{Sm}\p{Sc}\p{Cn}]+\s*/u', '', (string)$s);
        $fmtMoney   = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
        $fmtDate    = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';

        // Classes de cor para Esferas
        $esferaClasses = [
            'federal'   => 'text-primary bg-primary bg-opacity-10',
            'estadual'  => 'text-success bg-success bg-opacity-10',
            'municipal' => 'text-info bg-info bg-opacity-10',
            'privado'   => 'text-secondary bg-secondary bg-opacity-10',
        ];
    @endphp

    <div class="main-content-container overflow-hidden">
        {{-- Header + Breadcrumb --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0 fw-bold">Gestão de Convênios</h3>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary fs-14">Convênios</span>
                    </li>
                </ol>
            </nav>
        </div>

        {{-- CARDS DE RESUMO (KPIs) --}}
        <div class="row g-3 mb-4">
            @php
                $cards = [
                    ['label'=>'Total Geral', 'qtd'=>'total_qtd', 'val'=>'total_valor', 'bg'=>'primary', 'icon'=>'ri-folders-line'],
                    ['label'=>'Em Análise',  'qtd'=>'elab_qtd',  'val'=>'elab_valor',  'bg'=>'warning', 'icon'=>'ri-search-eye-line'],
                    ['label'=>'Em Execução', 'qtd'=>'exec_qtd',  'val'=>'exec_valor',  'bg'=>'success', 'icon'=>'ri-shield-check-line'],
                    ['label'=>'Concluídos',  'qtd'=>'conc_qtd',  'val'=>'conc_valor',  'bg'=>'info',    'icon'=>'ri-checkbox-circle-line'],
                ];
            @endphp
            @foreach($cards as $card)
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                        <div class="card-body p-20 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-secondary fs-14 fw-medium text-uppercase">{{ $card['label'] }}</div>
                                <h2 class="fs-24 fw-bold my-1 text-dark">{{ $stats[$card['qtd']] ?? 0 }}</h2>
                                <div class="fs-13 text-muted">{{ $fmtMoney($stats[$card['val']] ?? 0) }}</div>
                            </div>
                            <div class="rounded-circle d-flex align-items-center justify-content-center bg-{{ $card['bg'] }} bg-opacity-10" style="width:50px;height:50px;">
                                <i class="{{ $card['icon'] }} fs-24 text-{{ $card['bg'] }}"></i>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- FILTROS AVANÇADOS --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="p-20">
                <form method="GET" action="{{ route('convenios.index') }}">
                    <div class="row g-3 align-items-end">

                        <div class="col-md-3">
                            <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase">Busca Rápida</label>
                            <input type="text" name="q" class="form-control shadow-none" placeholder="Número ou Objeto..." value="{{ request('q') }}">
                        </div>

                        <div class="col-md-3">
                            <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase">Concedente (Órgão)</label>
                            <select name="f_concedente_id" class="form-select shadow-none">
                                <option value="">Todos</option>
                                @foreach($concedentes as $con)
                                    <option value="{{ $con->id }}" @selected(request('f_concedente_id') == $con->id)>
                                        {{ $con->sigla ?? Str::limit($con->descricao, 20) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase">Esfera</label>
                            <select name="f_esfera" class="form-select shadow-none">
                                <option value="">Todas</option>
                                <option value="federal" @selected(request('f_esfera') == 'federal')>Federal</option>
                                <option value="estadual" @selected(request('f_esfera') == 'estadual')>Estadual</option>
                                <option value="municipal" @selected(request('f_esfera') == 'municipal')>Municipal</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="label text-secondary fs-12 fw-bold mb-2 d-block text-uppercase">Situação</label>
                            <select name="f_situacao" class="form-select shadow-none">
                                <option value="">Todas</option>
                                @foreach($situacoesMap as $k => $v)
                                    <option value="{{ $k }}" @selected(request('f_situacao') == $k)>{{ $cleanLabel($v['label']) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary w-100 fw-bold py-2 text-white shadow-sm" style="height: 44px; border-radius: 8px;">
                                    Filtrar
                                </button>
                                <a href="{{ route('convenios.index') }}" class="btn btn-light border d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px; border-radius: 8px;" title="Limpar Filtros">
                                    <i class="ri-refresh-line"></i>
                                </a>
                            </div>
                        </div>

                    </div>
                </form>
            </div>
        </div>

        {{-- TABELA DE LISTAGEM --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
                <h4 class="mb-0 fs-18 fw-bold text-dark">Relação de Convênios</h4>
                <div class="d-flex align-items-center gap-3">
                    <a href="{{ route('convenios.relatorio', request()->query()) }}" target="_blank" class="bg-transparent text-secondary fs-14 border-0 p-0 text-decoration-none fw-medium d-flex align-items-center gap-1">
                        <span class="material-symbols-outlined fs-20">description</span> Gerar Relatório
                    </a>

                    <a href="{{ route('convenios.create') }}" class="bg-transparent text-primary fs-14 border-0 p-0 text-decoration-none fw-medium d-flex align-items-center gap-1">
                        <span class="material-symbols-outlined fs-20">add</span> Novo Convênio
                    </a>
                </div>
            </div>

            <div class="default-table-area mx-minus-1">
                <div class="table-responsive">
                    <table class="table align-middle w-100 mb-0">
                        <thead>
                        <tr>
                            <th scope="col" class="fw-medium ps-20 text-secondary fs-12 text-uppercase">Número / Objeto</th>
                            <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Concedente</th>
                            <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Situação</th>
                            <th scope="col" class="fw-medium text-end text-secondary fs-12 text-uppercase">Financeiro / Vigência</th>
                            <th scope="col" class="fw-medium text-end pe-20 text-secondary fs-12 text-uppercase">Ações</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($convenios as $c)
                            @php
                                $esfera = $c->concedente->esfera ?? 'federal';
                                $dias = $c->dias_para_fim;
                                $valGlobal = (float)($c->valor_global ?? 0);
                                $valRepasse = (float)($c->valor_repasse ?? 0);
                            @endphp
                            <tr>
                                <td class="ps-20">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="badge {{ $esferaClasses[$esfera] ?? 'bg-light' }} fs-10 fw-bold px-2 py-1 rounded-1 text-uppercase">
                                            {{ $esfera }}
                                        </span>
                                        <span class="text-dark fw-bold fs-14">№ {{ $c->numero ?? '---' }}</span>
                                    </div>
                                    <div class="text-primary fw-bold fs-15">{{ Str::limit($c->objeto_resumido ?? $c->objeto, 85) }}</div>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark fs-14">{{ $c->concedente->sigla ?? '---' }}</div>
                                    <div class="text-muted fs-11">{{ Str::limit($c->concedente->descricao ?? '', 40) }}</div>
                                </td>
                                <td>
                                    <span class="text-dark bg-light fs-13 fw-medium d-inline-block border shadow-none" style="padding: 4px 12px; border-radius: 20px;">
                                        {{ $cleanLabel($situacoesMap[$c->situacao]['label'] ?? $c->situacao) }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex flex-column align-items-end">
                                        <div class="fs-14 fw-bold text-dark">{{ $fmtMoney($valGlobal) }}</div>
                                        <div class="fs-11 text-muted fw-semibold">Repasse: {{ $fmtMoney($valRepasse) }}</div>

                                        <div class="mt-1">
                                            @if (is_null($dias))
                                                <span class="fs-11 text-muted">Sem vigência</span>
                                            @elseif ($dias > 30)
                                                <span class="text-success fw-bold fs-11"><i class="ri-calendar-check-line"></i> {{ $fmtDate($c->vigencia_fim) }}</span>
                                            @elseif ($dias >= 0)
                                                <span class="text-warning fw-bold fs-11"><i class="ri-error-warning-line"></i> Vence em {{ $dias }}d</span>
                                            @else
                                                <span class="text-danger fw-bold fs-11"><i class="ri-close-circle-line"></i> Vencido</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="pe-20 text-end">
                                    <div class="d-flex justify-content-end" style="gap: 12px;">
                                        <a href="{{ route('convenios.show', $c) }}" title="Visualizar"><i class="material-symbols-outlined fs-18 text-primary">visibility</i></a>
                                        <a href="{{ route('convenios.edit', $c) }}" title="Editar"><i class="material-symbols-outlined fs-18 text-body">edit</i></a>
                                        <form action="{{ route('convenios.destroy', $c) }}" method="POST" class="d-inline" onsubmit="return confirm('Excluir este convênio?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="bg-transparent border-0 p-0"><i class="material-symbols-outlined fs-18 text-body">delete</i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-5 text-muted">Nenhum convênio encontrado.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- RODAPÉ --}}
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-20 border-top bg-light bg-opacity-25">
                    @if($convenios->total() > 0)
                        <span class="fs-14 text-body">
                            Exibindo <b>{{ $convenios->firstItem() }}</b> a <b>{{ $convenios->lastItem() }}</b> de <b>{{ $convenios->total() }}</b> registros
                        </span>
                        <div class="pagination-area">
                            {{ $convenios->links() }}
                        </div>
                    @else
                        <span class="fs-14 text-muted">Nenhum registro para exibir.</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
