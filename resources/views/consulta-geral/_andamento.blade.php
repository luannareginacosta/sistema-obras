{{-- Andamento de uma obra: numeros, alertas, prazos e a linha do tempo. $a = andamentoObra(); $resumo = so o periodo --}}
<div class="andamento">
    <div class="andamento-topo">
        <strong>{{ $a['obra']['titulo'] }}</strong>
        <span>{{ $a['obra']['situacao'] }}</span>
    </div>
    @unless($resumo)
        <div class="andamento-nums">
            @foreach($a['numeros'] as $rot => $val)
                <div><small>{{ $rot }}</small>{{ $val }}</div>
            @endforeach
        </div>
    @endunless
    @if(count($a['alertas']))
        <div class="alertas">
            @foreach($a['alertas'] as $al)
                <div class="alerta alerta-{{ $al['nivel'] }}">● {{ $al['texto'] }}</div>
            @endforeach
        </div>
    @endif
    @if(! $resumo && count($a['prazos']))
        <div class="prazos">Próximos prazos: {{ implode(' · ', $a['prazos']) }}</div>
    @endif
    @if(count($a['eventos']))
        @include('consulta-geral._tempo', ['eventos' => $a['eventos']])
    @else
        <div style="font-size:10.5px; color:#64748b; padding:6px 0">Nada aconteceu nesta obra no período escolhido.</div>
    @endif
    @if(! $resumo && ! empty($a['semData']))
        <div class="semdata">
            <small>Sem a data real preenchida (não entram na linha do tempo)</small>
            @foreach($a['semData'] as $e)
                <div>{{ $e['texto'] }}@if($e['valor']) · {{ \App\Services\ConsultaGeral::dinheiro($e['valor']) }}@endif{{ $e['cadastro'] ? ' · cadastrado no sistema em ' . $e['cadastro']->format('d/m/Y') : '' }}</div>
            @endforeach
        </div>
    @endif
</div>
