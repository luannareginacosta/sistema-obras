@extends('layouts.template')
@section('title', 'Consulta geral - SG-Obras')

@section('content')
@include('consulta-geral._estilo')

@php
    $comPeriodo = ($filtros['de'] ?? '') !== '' || ($filtros['ate'] ?? '') !== '';
    $cards = ['tudo' => ['nome' => 'Tudo', 'icone' => 'ri-apps-2-line', 'cor' => 'dark', 'dica' => 'Procure qualquer coisa: obra, convênio, licitação, empresa...']] + $tipos;
    $info = $cards[$tipo];
    $rotuloData = $tipo === 'tudo' ? 'Data' : \App\Services\ConsultaGeral::ROTULO_DATA[$tipo];
@endphp
<div class="main-content-container overflow-hidden">
    {{-- CABEÇALHO E CAMINHO --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <div>
            <h3 class="mb-1 fw-bold">Consulta geral</h3>
            <div class="fs-14 text-secondary">Escolha um item para ver tudo o que está ligado a ele.</div>
        </div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb align-items-center mb-0 lh-1">
                <li class="breadcrumb-item">
                    <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                        <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                        <span class="text-body fs-14 hover">Início</span>
                    </a>
                </li>
                <li class="breadcrumb-item active" aria-current="page"><span class="text-secondary fs-14">Consulta geral</span></li>
            </ol>
        </nav>
    </div>

    {{-- CARDS: UM POR TIPO (clicar troca a lista) --}}
    <div class="row g-3 mb-4">
        @foreach($cards as $chave => $t)
            <div class="col-6 col-md-3 col-xl">
                <a href="{{ route('consulta-geral.index', array_filter(['tipo' => $chave, 'q' => $busca, 'de' => $filtros['de'] ?? '', 'ate' => $filtros['ate'] ?? ''], fn ($v) => $v !== '')) }}"
                   class="cg-tipo card bg-white rounded-10 border h-100 shadow-sm {{ $tipo === $chave ? 'ativo' : 'border-white' }}"
                   @if($tipo === $chave) aria-current="page" @endif>
                    <div class="card-body p-20 d-flex justify-content-between align-items-center gap-2">
                        <div class="min-w-0">
                            <div class="text-secondary fs-13 fw-medium text-uppercase">{{ $t['nome'] }}</div>
                            <h2 class="fs-24 fw-bold my-1 text-dark">{{ $contagem[$chave] ?? 0 }}</h2>
                        </div>
                        <div class="cg-icone rounded-circle d-flex align-items-center justify-content-center bg-{{ $t['cor'] }} bg-opacity-10">
                            <i class="{{ $t['icone'] }} fs-22 text-{{ $t['cor'] }}"></i>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- LISTA --}}
    <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20 pb-0">
            <h4 class="mb-0 fs-18 fw-bold text-dark">{{ $tipo === 'tudo' ? 'Tudo (obras, projetos, convênios, licitações, contratos e medições)' : $info['nome'] }}</h4>
            <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('consulta-geral.relatorio', array_filter(array_merge(['tipo' => $tipo, 'q' => $busca], $filtros), fn ($v) => $v !== '')) }}" target="_blank" class="btn btn-outline-primary fw-medium d-flex align-items-center gap-1" title="Imprime esta lista, com os filtros escolhidos">
                <i class="ri-printer-line"></i> {{ $tipo === 'tudo' ? 'Relatório geral' : 'Relatório de ' . mb_strtolower($info['nome']) }}
            </a>
            </div>
        </div>

        {{-- FILTROS --}}
        <form method="GET" action="{{ route('consulta-geral.index') }}" class="p-20">
            <input type="hidden" name="tipo" value="{{ $tipo }}">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-6 col-xl-3">
                    <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Busca rápida</label>
                    <input type="search" name="q" value="{{ $busca }}" class="form-control shadow-none" placeholder="{{ $info['dica'] }}">
                </div>
                @foreach($opcoes as $campo => [$rotulo, $valores])
                    <div class="col-6 col-md-3 col-xl-2">
                        <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">{{ $rotulo }}</label>
                        <select name="{{ $campo }}" class="form-select shadow-none">
                            <option value="">Todos</option>
                            @foreach($valores as $valor => $texto)
                                <option value="{{ $valor }}" @selected((string) $filtros[$campo] === (string) $valor)>{{ $texto }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Data início</label>
                    <input type="date" name="de" value="{{ $filtros['de'] }}" class="form-control shadow-none">
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Data fim</label>
                    <input type="date" name="ate" value="{{ $filtros['ate'] }}" class="form-control shadow-none">
                </div>
                <div class="col-12 col-md-6 col-xl">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100 fw-bold text-white" style="height: 44px; border-radius: 8px;"><i class="ri-filter-fill me-1"></i> Filtrar</button>
                        <a href="{{ route('consulta-geral.index', ['tipo' => $tipo]) }}" class="btn btn-light border d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; border-radius: 8px;" title="Limpar filtros"><i class="ri-refresh-line"></i></a>
                    </div>
                </div>
            </div>
        </form>

        @if($comPeriodo)
            <div class="ps-20 pe-20 pb-3">
                <div class="alert alert-primary py-2 px-3 mb-0 fs-14 d-flex align-items-center gap-2">
                    <i class="ri-information-line"></i>
                    Aparecem os itens que tiveram algum movimento no período (medição, pagamento, aditivo, contrato…), mesmo que tenham começado antes. A coluna "O que aconteceu no período" mostra o quê.
                </div>
            </div>
        @endif
        <div class="default-table-area mx-minus-1">
            <div class="table-responsive">
                <table class="table align-middle w-100 mb-0">
                    <thead>
                        <tr>
                            <th scope="col" class="fw-medium ps-20 text-secondary fs-12 text-uppercase">Nome</th>
                            <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Detalhe</th>
                            <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase text-nowrap">{{ $rotuloData }}</th>
                            @if($comPeriodo)
                                <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">O que aconteceu no período</th>
                            @endif
                            <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Situação</th>
                            <th scope="col" class="fw-medium text-end text-secondary fs-12 text-uppercase">Valor</th>
                            <th scope="col" class="fw-medium text-end pe-20 text-secondary fs-12 text-uppercase">Vínculos</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lista as $l)
                            @php $url = route('consulta-geral.ficha', array_merge(['tipo' => $l['tipo'], 'id' => $l['id'], 'lista' => $tipo], array_filter(array_merge(['q' => $busca], $filtros), fn ($v) => $v !== ''))); @endphp
                            <tr class="cg-linha" onclick="window.location='{{ $url }}'">
                                <td class="ps-20">@if(! empty($l['tipoNome']))<span class="badge bg-light text-secondary border fw-medium mb-1">{{ $l['tipoNome'] }}</span><br>@endif<a href="{{ $url }}" class="text-primary fw-bold fs-14 text-decoration-none">{{ \Illuminate\Support\Str::limit($l['titulo'], 70) }}</a></td>
                                <td class="fs-13 text-secondary">{{ \Illuminate\Support\Str::limit($l['sub'], 55) ?: '—' }}</td>
                                <td class="fs-13 text-nowrap text-dark">{{ $l['data'] ? \Illuminate\Support\Carbon::parse($l['data'])->format('d/m/Y') : '—' }}</td>
                                @if($comPeriodo)
                                    <td class="fs-13" style="min-width: 240px;">
                                        @forelse(array_slice($l['noPeriodo'] ?? [], -3) as $e)
                                            <div class="text-dark"><span class="text-secondary">{{ $e['data']->format('d/m') }}</span> · {{ \Illuminate\Support\Str::limit($e['texto'], 48) }}</div>
                                        @empty
                                            <span class="text-secondary">—</span>
                                        @endforelse
                                        @if(count($l['noPeriodo'] ?? []) > 3)
                                            <div class="text-primary fs-12">+ {{ count($l['noPeriodo']) - 3 }} no período</div>
                                        @endif
                                    </td>
                                @endif
                                <td class="fs-13 text-nowrap"><span class="cg-ponto" style="background: {{ \App\Services\ConsultaGeral::cor($l['situacao']) }}"></span>{{ $l['situacao'] }}</td>
                                <td class="text-end fs-14 fw-medium text-dark text-nowrap">{{ \App\Services\ConsultaGeral::dinheiro($l['valor']) }}</td>
                                <td class="text-end pe-20">
                                    <a href="{{ $url }}" class="btn btn-sm btn-light border text-primary fw-medium text-nowrap">Ver vínculos <i class="ri-arrow-right-s-line"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $comPeriodo ? 7 : 6 }}" class="text-center text-secondary py-5">
                                    <i class="ri-inbox-line fs-24 d-block mb-1"></i>
                                    {{ ($busca !== '' || array_filter($filtros)) ? 'Nada encontrado com esses filtros.' : 'Ainda não há ' . mb_strtolower($info['nome']) . ' cadastrados.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($lista->hasPages())
            <div class="p-20 pt-3">{{ $lista->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
</div>
@endsection
