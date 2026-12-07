{{-- Lista de acontecimentos em ordem de data (mais antigo primeiro).
     $eventos: [data, tipo, texto, detalhe, valor, intervalo, atraso, obraNome?] --}}
@php
    $corTempo = ['cadastro' => '#64748b', 'obra' => '#164ea6', 'convenio' => '#16a34a', 'licitacao' => '#d97706', 'contrato' => '#be185d', 'os' => '#0f766e', 'aditivo' => '#7c3aed', 'medicao' => '#0891b2', 'pagamento' => '#15803d', 'registro' => '#94a3b8', 'conclusao' => '#16a34a'];
    $nomeTempo = ['cadastro' => 'Cadastro', 'obra' => 'Obra', 'convenio' => 'Convênio', 'licitacao' => 'Licitação', 'contrato' => 'Contrato', 'os' => 'Ordem de serviço', 'aditivo' => 'Aditivo', 'medicao' => 'Medição', 'pagamento' => 'Pagamento', 'registro' => 'Histórico', 'conclusao' => 'Conclusão'];
    $mesAtual = null;
@endphp
<div class="tempo">
    @foreach($eventos as $e)
        @php $mes = ucfirst($e['data']->copy()->locale('pt_BR')->translatedFormat('F \d\e Y')); @endphp
        @if($mes !== $mesAtual)
            <div class="tempo-mes">{{ $mes }}</div>
            @php $mesAtual = $mes; @endphp
        @endif
        <div class="tempo-ev">
            <span class="tempo-data">{{ $e['data']->format('d/m/Y') }}</span>
            <span class="tempo-ponto" style="background: {{ $corTempo[$e['tipo']] ?? '#64748b' }}"></span>
            <div class="tempo-texto">
                <span class="tempo-tag" style="color: {{ $corTempo[$e['tipo']] ?? '#64748b' }}">{{ $nomeTempo[$e['tipo']] ?? '' }}</span>
                <strong>{{ $e['texto'] }}</strong>@if($e['valor']) · {{ \App\Services\ConsultaGeral::dinheiro($e['valor']) }}@endif
                @if(! empty($e['intervalo']))<span class="tempo-int">+{{ $e['intervalo'] }} {{ $e['intervalo'] == 1 ? 'dia' : 'dias' }}</span>@endif
                @if($e['detalhe'] || ! empty($e['obraNome']) || ($e['atraso'] ?? 0) > 30)
                    <div class="tempo-obra">
                        {{ $e['detalhe'] }}
                        @if(! empty($e['obraNome'])){{ $e['detalhe'] ? ' · ' : '' }}{{ $e['obraNome'] }}@endif
                        @if(($e['atraso'] ?? 0) > 30)<span style="color:#b45309"> · lançado no sistema {{ $e['atraso'] }} dias depois</span>@endif
                    </div>
                @endif
            </div>
        </div>
    @endforeach
</div>
