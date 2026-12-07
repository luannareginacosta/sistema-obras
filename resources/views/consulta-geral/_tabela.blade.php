{{-- Tabela simples do relatorio. $colunas = [rotulo => 1 se for valor], $linhas = [[...]], $totais = [indice => texto] --}}
<table class="geral">
    <thead>
        <tr>
            @foreach($colunas as $rotulo => $num)
                <th class="{{ $num ? 'num' : '' }}">{{ $rotulo }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse($linhas as $linha)
            <tr>
                @foreach(array_values($linha) as $i => $cel)
                    <td class="{{ array_values($colunas)[$i] ?? 0 ? 'num' : '' }}">@if($i === 0)<strong>{{ $cel }}</strong>@else{{ $cel }}@endif</td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($colunas) }}" style="text-align:center; color:#64748b; padding:16px">Nada encontrado com esses filtros.</td></tr>
        @endforelse
        @if(! empty($totais) && count($linhas))
            @php $primeiro = min(array_keys($totais)); @endphp
            <tr class="total">
                <td colspan="{{ $primeiro }}">Total</td>
                @for($i = $primeiro; $i < count($colunas); $i++)
                    <td class="num">{{ $totais[$i] ?? '' }}</td>
                @endfor
            </tr>
        @endif
    </tbody>
</table>
