@extends('layouts.template')
@section('title', 'Consulta geral - SG-Obras')

@section('content')
@include('consulta-geral._estilo')


<div class="cg">
    <div class="cg-topo">
        <div>
            <h1>Consulta geral</h1>
            <p>Clique numa linha para ver tudo o que está ligado a ela.</p>
        </div>
        <a href="{{ route('consulta-geral.relatorio') }}" class="cg-botao" target="_blank"><i class="ri-printer-line"></i>Relatório geral</a>
    </div>

    <div class="cg-barra">
        <nav class="cg-abas" aria-label="Tipo">
            @foreach($tipos as $chave => $t)
                <a href="{{ route('consulta-geral.index', ['tipo' => $chave]) }}" class="{{ $tipo === $chave ? 'ativa' : '' }}">{{ $t['nome'] }}</a>
            @endforeach
        </nav>
        <form method="GET" action="{{ route('consulta-geral.index') }}" class="cg-busca" role="search">
            <input type="hidden" name="tipo" value="{{ $tipo }}">
            <i class="ri-search-line"></i>
            <input type="search" name="q" value="{{ $busca }}" placeholder="{{ $tipos[$tipo]['dica'] }}" aria-label="Buscar">
        </form>
    </div>

    @if($lista->isEmpty())
        <div class="cg-vazio">{{ $busca !== '' ? 'Nada encontrado. Confira o que foi digitado.' : 'Ainda não há ' . mb_strtolower($tipos[$tipo]['nome']) . ' cadastrados.' }}</div>
    @else
        <table class="cg-tabela">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th class="cg-esconde">Detalhe</th>
                    <th>Situação</th>
                    <th style="text-align:right">Valor</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($lista as $l)
                    @php $url = route('consulta-geral.ficha', [$l['tipo'], $l['id']]); @endphp
                    <tr class="cg-linha" onclick="window.location='{{ $url }}'">
                        <td><a href="{{ $url }}" class="cg-nome">{{ $l['titulo'] }}</a></td>
                        <td class="cg-cinza cg-esconde">{{ \Illuminate\Support\Str::limit($l['sub'], 60) }}</td>
                        <td><span class="cg-ponto" style="background: {{ \App\Services\ConsultaGeral::cor($l['situacao']) }}"></span>{{ $l['situacao'] }}</td>
                        <td class="cg-valor">{{ \App\Services\ConsultaGeral::dinheiro($l['valor']) }}</td>
                        <td class="cg-seta">›</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="cg-paginas">{{ $lista->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
