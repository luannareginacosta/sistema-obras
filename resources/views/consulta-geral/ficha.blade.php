@extends('layouts.template')
@section('title', $f['item']['titulo'] . ' - Consulta geral')

@section('content')
@include('consulta-geral._estilo')
@php $i = $f['item']; @endphp

<div class="cg">
    <div class="cg-ficha-topo">
        <a href="{{ route('consulta-geral.index', ['tipo' => $f['tipo']]) }}" class="cg-voltar">← Voltar para a lista</a>
        <div style="display:flex; gap:8px; flex-wrap:wrap">
            @if($i['cadastro'])
                <a href="{{ $i['cadastro'] }}" class="cg-botao"><i class="ri-edit-line"></i>Abrir cadastro</a>
            @endif
            @if($f['temObras'])
                <a href="{{ route('consulta-geral.relatorio', ['vinculo_tipo' => $f['tipo'], 'vinculo_id' => $i['id']]) }}" class="cg-botao" target="_blank"><i class="ri-printer-line"></i>Imprimir</a>
            @endif
        </div>
    </div>

    <section class="cg-cabeca">
        <div>
            <small>{{ $f['tipoNome'] }} · <span class="cg-ponto" style="background: {{ \App\Services\ConsultaGeral::cor($i['situacao']) }}; margin-right:4px"></span>{{ $i['situacao'] }}</small>
            <h2>{{ $i['titulo'] }}</h2>
            @if($i['sub'])<p>{{ $i['sub'] }}</p>@endif
        </div>

        @if($f['etapa'] !== null)
            <div class="cg-etapas" aria-label="Em que pé está">
                @foreach($etapas as $n => $nome)
                    <div class="{{ $n < $f['etapa'] ? 'feita' : ($n === $f['etapa'] ? 'atual' : '') }}"><span class="b"></span>{{ $nome }}</div>
                @endforeach
            </div>
        @endif

        <div class="cg-numeros">
            @foreach($f['numeros'] as $n)
                <div><span>{{ $n['rotulo'] }}</span><strong>{{ \App\Services\ConsultaGeral::dinheiro($n['valor']) }}</strong></div>
            @endforeach
        </div>
    </section>

    <section class="cg-historia">
        @foreach($f['historia'] as $h)
            <div>
                <span class="pergunta">{{ $h['pergunta'] }}</span>
                <div class="respostas">
                    @forelse($h['itens'] as $x)
                        <span>
                            <a href="{{ route('consulta-geral.ficha', [$x['tipo'], $x['id']]) }}">{{ $x['titulo'] }}</a>
                            <span class="cg-cinza" style="font-size:14px">· {{ $x['situacao'] }} · {{ \App\Services\ConsultaGeral::dinheiro($x['valor']) }}</span>
                        </span>
                    @empty
                        <span class="falta">{{ $h['vazio'] }}</span>
                    @endforelse
                </div>
            </div>
        @endforeach
    </section>
</div>
@endsection
