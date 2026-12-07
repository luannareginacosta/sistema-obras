@extends('layouts.template')
@section('title', 'Consulta geral - SG-Obras')

@section('content')
@include('consulta-geral._estilo')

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
        @foreach($tipos as $chave => $t)
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ route('consulta-geral.index', ['tipo' => $chave]) }}"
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
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
            <h4 class="mb-0 fs-18 fw-bold text-dark">{{ $tipos[$tipo]['nome'] }}</h4>

            <div class="d-flex align-items-center flex-wrap gap-2">
                <form method="GET" action="{{ route('consulta-geral.index') }}" class="d-flex gap-2" role="search">
                    <input type="hidden" name="tipo" value="{{ $tipo }}">
                    <div class="input-group" style="min-width: 300px;">
                        <span class="input-group-text bg-white"><i class="ri-search-line text-secondary"></i></span>
                        <input type="search" name="q" value="{{ $busca }}" class="form-control shadow-none" placeholder="{{ $tipos[$tipo]['dica'] }}" aria-label="Buscar">
                    </div>
                    <button type="submit" class="btn btn-primary text-white fw-medium px-3">Buscar</button>
                    @if($busca !== '')
                        <a href="{{ route('consulta-geral.index', ['tipo' => $tipo]) }}" class="btn btn-light border d-flex align-items-center" title="Limpar busca"><i class="ri-refresh-line"></i></a>
                    @endif
                </form>
                <a href="{{ route('consulta-geral.relatorio') }}" target="_blank" class="btn btn-outline-primary fw-medium d-flex align-items-center gap-1">
                    <i class="ri-printer-line"></i> Relatório geral
                </a>
            </div>
        </div>

        <div class="default-table-area mx-minus-1">
            <div class="table-responsive">
                <table class="table align-middle w-100 mb-0">
                    <thead>
                        <tr>
                            <th scope="col" class="fw-medium ps-20 text-secondary fs-12 text-uppercase">Nome</th>
                            <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Detalhe</th>
                            <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Situação</th>
                            <th scope="col" class="fw-medium text-end text-secondary fs-12 text-uppercase">Valor</th>
                            <th scope="col" class="fw-medium text-end pe-20 text-secondary fs-12 text-uppercase">Vínculos</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lista as $l)
                            @php $url = route('consulta-geral.ficha', [$l['tipo'], $l['id']]); @endphp
                            <tr class="cg-linha" onclick="window.location='{{ $url }}'">
                                <td class="ps-20"><a href="{{ $url }}" class="text-primary fw-bold fs-14 text-decoration-none">{{ \Illuminate\Support\Str::limit($l['titulo'], 70) }}</a></td>
                                <td class="fs-13 text-secondary">{{ \Illuminate\Support\Str::limit($l['sub'], 55) ?: '—' }}</td>
                                <td class="fs-13 text-nowrap"><span class="cg-ponto" style="background: {{ \App\Services\ConsultaGeral::cor($l['situacao']) }}"></span>{{ $l['situacao'] }}</td>
                                <td class="text-end fs-14 fw-medium text-dark text-nowrap">{{ \App\Services\ConsultaGeral::dinheiro($l['valor']) }}</td>
                                <td class="text-end pe-20">
                                    <a href="{{ $url }}" class="btn btn-sm btn-light border text-primary fw-medium text-nowrap">Ver vínculos <i class="ri-arrow-right-s-line"></i></a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-secondary py-5">
                                    <i class="ri-inbox-line fs-24 d-block mb-1"></i>
                                    {{ $busca !== '' ? 'Nada encontrado. Confira o que foi digitado.' : 'Ainda não há ' . mb_strtolower($tipos[$tipo]['nome']) . ' cadastrados.' }}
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
