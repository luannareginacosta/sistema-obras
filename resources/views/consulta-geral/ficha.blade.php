@extends('layouts.template')
@section('title', $f['item']['titulo'] . ' - Consulta geral')

@section('content')
@include('consulta-geral._estilo')
@php
    $i = $f['item'];
    $tipoInfo = \App\Services\ConsultaGeral::TIPOS[$f['tipo']];
    $iconesNumeros = ['ri-money-dollar-circle-line' => 'primary', 'ri-checkbox-circle-line' => 'success', 'ri-time-line' => 'warning'];
@endphp

<div class="main-content-container overflow-hidden">
    {{-- CABEÇALHO E CAMINHO --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <h3 class="mb-0 fw-bold">Consulta geral</h3>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb align-items-center mb-0 lh-1">
                <li class="breadcrumb-item">
                    <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                        <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                        <span class="text-body fs-14 hover">Início</span>
                    </a>
                </li>
                <li class="breadcrumb-item"><a href="{{ $voltar }}" class="text-body fs-14 text-decoration-none">{{ $tipoInfo['nome'] }}</a></li>
                <li class="breadcrumb-item active" aria-current="page"><span class="text-secondary fs-14">{{ \Illuminate\Support\Str::limit($i['titulo'], 40) }}</span></li>
            </ol>
        </nav>
    </div>

    {{-- CARD PRINCIPAL: O ITEM ESCOLHIDO --}}
    <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
        <div class="card-body p-20">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <div class="d-flex gap-3 align-items-start min-w-0">
                    <div class="rounded-circle d-flex align-items-center justify-content-center bg-{{ $tipoInfo['cor'] }} bg-opacity-10" style="width:52px;height:52px;flex:0 0 52px;">
                        <i class="{{ $tipoInfo['icone'] }} fs-24 text-{{ $tipoInfo['cor'] }}"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="fs-12 fw-bold text-uppercase text-secondary">{{ $f['tipoNome'] }}</div>
                        <h4 class="fs-20 fw-bold text-dark my-1">{{ $i['titulo'] }}</h4>
                        <div class="fs-14 text-secondary">
                            <span class="cg-ponto" style="background: {{ \App\Services\ConsultaGeral::cor($i['situacao']) }}"></span>{{ $i['situacao'] }}
                            @if($i['sub']) <span class="mx-1">·</span> {{ $i['sub'] }} @endif
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ $voltar }}" class="btn btn-light border fw-medium d-flex align-items-center gap-1"><i class="ri-arrow-left-line"></i> Voltar</a>
                    @if($i['cadastro'])
                        <a href="{{ $i['cadastro'] }}" class="btn btn-outline-primary fw-medium d-flex align-items-center gap-1"><i class="ri-edit-line"></i> Abrir cadastro</a>
                    @endif
                    @if($f['temObras'])
                        <a href="{{ route('consulta-geral.relatorio', array_merge(['vinculo_tipo' => $f['tipo'], 'vinculo_id' => $i['id']], array_intersect_key($vem, ['de' => 1, 'ate' => 1]))) }}" target="_blank" class="btn btn-primary text-white fw-medium d-flex align-items-center gap-1"><i class="ri-printer-line"></i> Imprimir</a>
                    @endif
                </div>
            </div>

            @if($f['etapa'] !== null)
                <div class="mt-4 pt-3 border-top">
                    <div class="fs-12 fw-bold text-uppercase text-secondary mb-2">Em que pé está</div>
                    <div class="cg-etapas">
                        @foreach($etapas as $n => $nome)
                            <div class="{{ $n < $f['etapa'] ? 'feita' : ($n === $f['etapa'] ? 'atual' : '') }}"><span class="b"></span>{{ $nome }}</div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- CARDS DE VALORES --}}
    <div class="row g-3 mb-4">
        @foreach($f['numeros'] as $k => $n)
            @php $icone = array_keys($iconesNumeros)[$k]; $cor = $iconesNumeros[$icone]; @endphp
            <div class="col-12 col-md-4">
                <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                    <div class="card-body p-20 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary fs-14 fw-medium text-uppercase">{{ $n['rotulo'] }}</div>
                            <h2 class="fs-22 fw-bold my-1 text-dark">{{ \App\Services\ConsultaGeral::dinheiro($n['valor']) }}</h2>
                        </div>
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-{{ $cor }} bg-opacity-10" style="width:50px;height:50px;">
                            <i class="{{ $icone }} fs-24 text-{{ $cor }}"></i>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- VÍNCULOS --}}
    <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
        <div class="p-20 pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h4 class="mb-0 fs-18 fw-bold text-dark">O que está ligado {{ $f['artigo'] }} {{ mb_strtolower($f['tipoNome']) }}</h4>
        </div>

        @if(! empty($vem['de']) || ! empty($vem['ate']))
            <div class="ps-20 pe-20 pt-3">
                <div class="alert alert-primary py-2 px-3 mb-0 fs-14 d-flex align-items-center gap-2">
                    <i class="ri-filter-3-line"></i>
                    Aditivos, medições e pagamentos filtrados de {{ ! empty($vem['de']) ? \Illuminate\Support\Carbon::parse($vem['de'])->format('d/m/Y') : 'o início' }}
                    até {{ ! empty($vem['ate']) ? \Illuminate\Support\Carbon::parse($vem['ate'])->format('d/m/Y') : 'hoje' }}, como na lista (obra, convênio, licitação e empresa sempre aparecem). Para ver tudo, limpe as datas abaixo.
                </div>
            </div>
        @endif

        {{-- FILTROS DOS VÍNCULOS --}}
        <div class="p-20 pb-0">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-xl">
                    <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Mostrar</label>
                    <div class="d-flex flex-wrap gap-2" role="group" aria-label="Mostrar">
                        <button type="button" class="btn btn-sm btn-primary text-white cg-filtro-grupo" data-grupo="">Tudo</button>
                        @foreach($f['historia'] as $g => $h)
                            <button type="button" class="btn btn-sm btn-light border cg-filtro-grupo" data-grupo="{{ $g }}">{{ $h['pergunta'] }} <span class="badge bg-secondary bg-opacity-25 text-dark ms-1 cg-qtd" data-grupo="{{ $g }}">{{ count($h['itens']) }}</span></button>
                        @endforeach
                    </div>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Data início</label>
                    <input type="date" id="cg-de" value="{{ $vem['de'] ?? '' }}" class="form-control shadow-none">
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Data fim</label>
                    <input type="date" id="cg-ate" value="{{ $vem['ate'] ?? '' }}" class="form-control shadow-none">
                </div>
                <div class="col-12 col-md-auto">
                    <button type="button" id="cg-limpar" class="btn btn-light border d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; border-radius: 8px;" title="Limpar filtros"><i class="ri-refresh-line"></i></button>
                </div>
            </div>
        </div>

        <div class="p-20 pt-2">
            @foreach($f['historia'] as $g => $h)
                <div class="cg-vinculo" data-grupo="{{ $g }}" data-pordata="{{ $h['porData'] ? 1 : 0 }}">
                    <div class="cg-vinculo-pergunta">{{ $h['pergunta'] }}</div>
                    <div class="cg-vinculo-itens">
                        @forelse($h['itens'] as $x)
                            <div class="cg-item" data-datas="{{ implode(',', $x['datas'] ?? array_filter([$x['data']])) }}">
                                <div class="min-w-0">
                                    @php $link = array_key_exists('url', $x) ? $x['url'] : route('consulta-geral.ficha', array_merge(['tipo' => $x['tipo'], 'id' => $x['id']], $vem)); @endphp
                                    @if($link)<a href="{{ $link }}" class="text-primary fw-bold fs-14 text-decoration-none">{{ $x['titulo'] }}</a>@else<strong class="fs-14">{{ $x['titulo'] }}</strong>@endif
                                    <span class="fs-13 text-secondary ms-2"><span class="cg-ponto" style="background: {{ \App\Services\ConsultaGeral::cor($x['situacao']) }}"></span>{{ $x['situacao'] }}</span>
                                    @if($x['data'])<span class="fs-13 text-secondary ms-2">· {{ \Illuminate\Support\Carbon::parse($x['data'])->format('d/m/Y') }}</span>@endif
                                </div>
                                <span class="fs-14 text-dark fw-medium text-nowrap">{{ \App\Services\ConsultaGeral::dinheiro($x['valor']) }}</span>
                            </div>
                        @empty
                            <span class="fs-14 text-secondary fst-italic">{{ $h['vazio'] }}</span>
                        @endforelse
                        @if(count($h['itens']))
                            <span class="cg-nada fs-14 text-secondary fst-italic" style="display:none">Nada neste período.</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    var grupo = '';
    var de = document.getElementById('cg-de'), ate = document.getElementById('cg-ate');
    function aplicar() {
        var temData = de.value || ate.value;
        document.querySelectorAll('.cg-vinculo').forEach(function (bloco) {
            bloco.style.display = (grupo === '' || bloco.dataset.grupo === grupo) ? '' : 'none';
            var porData = bloco.dataset.pordata === '1';
            var visiveis = 0, itens = bloco.querySelectorAll('.cg-item');
            itens.forEach(function (it) {
                // vinculos fixos (obra, convenio, licitacao, empresa) sempre aparecem;
                // aditivos e medicoes aparecem se alguma data deles (medicao ou pagamento) cair no periodo
                var ok = true;
                if (porData && temData) {
                    var datas = (it.dataset.datas || '').split(',').filter(Boolean);
                    ok = datas.some(function (d) { return (!de.value || d >= de.value) && (!ate.value || d <= ate.value); });
                }
                it.style.display = ok ? '' : 'none';
                if (ok) visiveis++;
            });
            var nada = bloco.querySelector('.cg-nada');
            if (nada) nada.style.display = (itens.length && !visiveis) ? '' : 'none';
            var qtd = document.querySelector('.cg-qtd[data-grupo="' + bloco.dataset.grupo + '"]');
            if (qtd) qtd.textContent = visiveis;
        });
    }
    document.querySelectorAll('.cg-filtro-grupo').forEach(function (b) {
        b.addEventListener('click', function () {
            grupo = b.dataset.grupo;
            document.querySelectorAll('.cg-filtro-grupo').forEach(function (x) {
                var ativo = x === b;
                x.classList.toggle('btn-primary', ativo); x.classList.toggle('text-white', ativo);
                x.classList.toggle('btn-light', !ativo); x.classList.toggle('border', !ativo);
            });
            aplicar();
        });
    });
    de.addEventListener('change', aplicar); ate.addEventListener('change', aplicar);
    aplicar(); // ja abre com o periodo que veio da lista
    document.getElementById('cg-limpar').addEventListener('click', function () {
        de.value = ''; ate.value = ''; document.querySelector('.cg-filtro-grupo[data-grupo=""]').click();
    });
})();
</script>
@endpush
@endsection
