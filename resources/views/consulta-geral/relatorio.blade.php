
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Relatório geral das obras - SG-Obras</title>
@include('partials.favicon')
<style>
    * { box-sizing: border-box; }
    body { margin: 0; background: #eef2f7; color: #111827; font-family: Arial, Helvetica, sans-serif; }
    a { color: #164ea6; }
    .barra { max-width: 1120px; margin: 20px auto 12px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; padding: 0 12px; }
    .barra form { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .barra select { height: 36px; border: 1px solid #cfd8e6; border-radius: 6px; padding: 0 8px; font-size: 13px; background: #fff; }
    .btn { height: 36px; display: inline-flex; align-items: center; border: 0; border-radius: 6px; padding: 0 14px; font-size: 13px; font-weight: 700; cursor: pointer; text-decoration: none; }
    .btn-azul { background: #164ea6; color: #fff; }
    .btn-claro { background: #fff; color: #164ea6; border: 1px solid #cfd8e6; }
    .folha { max-width: 1120px; margin: 0 auto 30px; background: #fff; border-radius: 8px; box-shadow: 0 14px 40px rgba(15,23,42,.16); padding: 0 28px 24px; overflow: hidden; }
    .faixa { background: #164ea6; height: 5px; margin: 0 -28px 18px; }
    header.cab { display: grid; grid-template-columns: 150px 1fr 200px; gap: 22px; align-items: start; border-bottom: 1px solid #b8c7dd; padding-bottom: 14px; }
    .logo { height: 70px; display: flex; align-items: center; justify-content: center; }
    .logo img { max-height: 70px; max-width: 150px; object-fit: contain; }
    h1 { margin: 0 0 6px; color: #164ea6; font-size: 22px; text-transform: uppercase; letter-spacing: .02em; }
    .sub1 { font-size: 12px; font-weight: 700; color: #334155; }
    .sub2 { font-size: 11px; color: #64748b; margin-top: 4px; }
    .ident { border: 1px solid #dbe3ee; font-size: 10px; }
    .ident div { display: grid; grid-template-columns: 76px 1fr; border-bottom: 1px solid #dbe3ee; }
    .ident div:last-child { border-bottom: 0; }
    .ident span, .rot { background: #f8fafc; color: #64748b; font-weight: 800; padding: 6px; text-transform: uppercase; font-size: 8.5px; }
    .ident strong { padding: 6px; }
    .caixa { border: 1px solid #dbe3ee; margin-top: 14px; }
    .caixa-titulo { background: #f8fafc; border-bottom: 1px solid #dbe3ee; color: #164ea6; font-size: 10px; font-weight: 800; padding: 7px 9px; text-transform: uppercase; }
    .grade { display: grid; font-size: 10px; }
    .grade > div { padding: 8px 9px; border-right: 1px solid #dbe3ee; }
    .grade > div:last-child { border-right: 0; }
    .grade small { display: block; color: #64748b; font-size: 8.5px; font-weight: 800; text-transform: uppercase; margin-bottom: 3px; }
    .resumo { border: 1px solid #b8c7dd; margin: 14px 0; }
    .resumo-titulo { background: #164ea6; color: #fff; font-size: 11px; font-weight: 800; padding: 8px 10px; text-transform: uppercase; display: flex; justify-content: space-between; }
    .resumo-titulo small { color: #dbeafe; font-size: 8.5px; }
    .resumo .grade strong { font-size: 15px; }
    .porsit { border-top: 1px solid #dbe3ee; padding: 8px 10px; font-size: 10.5px; display: flex; flex-wrap: wrap; gap: 6px 18px; }
    h2 { display: flex; align-items: center; gap: 8px; border-bottom: 1px solid #b8c7dd; color: #164ea6; font-size: 13px; margin: 18px 0 8px; padding-bottom: 7px; text-transform: uppercase; }
    h2:before { content: ''; background: #164ea6; width: 5px; height: 18px; display: inline-block; }
    table.geral { border-collapse: collapse; width: 100%; font-size: 10px; }
    table.geral th { background: #eef4ff; color: #164ea6; font-size: 8.5px; text-align: left; text-transform: uppercase; border: 1px solid #cfd8e6; padding: 6px; }
    table.geral td { border: 1px solid #cfd8e6; padding: 6px; vertical-align: top; }
    table.geral .num { text-align: right; white-space: nowrap; }
    table.geral tr.total td { font-weight: 800; background: #f1f5fb; }
    .obra { border: 1px solid #cfd8e6; border-radius: 6px; overflow: hidden; margin-bottom: 14px; page-break-inside: avoid; }
    .obra-topo { background: #e8eefb; border-bottom: 2px solid #164ea6; padding: 7px 10px; display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; font-size: 11px; }
    .obra-topo strong { color: #164ea6; text-transform: uppercase; }
    .obra-grade { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); font-size: 10.5px; }
    .obra-grade > div { padding: 7px 10px; border-bottom: 1px solid #edf1f6; border-right: 1px solid #edf1f6; }
    .obra-grade small { display: block; color: #64748b; font-size: 8.5px; font-weight: 800; text-transform: uppercase; }
    .falta { color: #8a5a00; }
    .vazio { padding: 30px; text-align: center; color: #64748b; font-size: 12px; }
    footer.rod { border-top: 1px solid #b8c7dd; margin-top: 18px; padding-top: 12px; display: flex; gap: 24px; align-items: center; flex-wrap: wrap; }
    footer.rod img { height: 38px; }
    footer.rod .cmg { font-size: 10px; line-height: 1.45; }
    footer.rod .cmg strong { display: block; font-size: 11px; color: #334155; }
    @media print {
        body { background: #fff; }
        .barra { display: none; }
        .folha { box-shadow: none; margin: 0; max-width: none; border-radius: 0; padding: 0; }
        .faixa { margin: 0 0 14px; }
        @page { size: A4 landscape; margin: 1cm; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
</head>
<body>

<div class="barra">
    <a href="{{ $item ? route('consulta-geral.ficha', [$item['tipo'], $item['item']['id']]) : route('consulta-geral.index') }}" style="font-size:14px; font-weight:700; text-decoration:none">← Voltar para a Consulta geral</a>
    <form method="GET" action="{{ route('consulta-geral.relatorio') }}">
        @if($item)
            <input type="hidden" name="vinculo_tipo" value="{{ $vTipo }}">
            <input type="hidden" name="vinculo_id" value="{{ $vId }}">
            <a href="{{ route('consulta-geral.relatorio') }}" class="btn btn-claro">Ver todas as obras</a>
        @else
            <select name="incluir" aria-label="O que entra">
                <option value="obras" @selected($incluir === 'obras')>Só obras</option>
                <option value="projetos" @selected($incluir === 'projetos')>Só projetos</option>
                <option value="todos" @selected($incluir === 'todos')>Obras e projetos</option>
            </select>
        @endif
        <select name="secretaria_id" aria-label="Secretaria">
            <option value="">Todas as secretarias</option>
            @foreach($secretarias as $s)
                <option value="{{ $s->id }}" @selected($secretariaId === $s->id)>{{ $s->nome }}</option>
            @endforeach
        </select>
        <select name="situacao" aria-label="Situação">
            <option value="">Todas as situações</option>
            @foreach($situacoes as $s)
                <option value="{{ $s }}" @selected($situacao === $s)>{{ $s }}</option>
            @endforeach
        </select>
        <label style="font-size:12px; color:#475569">Data início <input type="date" name="de" value="{{ $de }}" style="height:36px; border:1px solid #cfd8e6; border-radius:6px; padding:0 6px"></label>
        <label style="font-size:12px; color:#475569">Data fim <input type="date" name="ate" value="{{ $ate }}" style="height:36px; border:1px solid #cfd8e6; border-radius:6px; padding:0 6px"></label>
        <button type="submit" class="btn btn-claro">Atualizar</button>
        <button type="button" class="btn btn-azul" onclick="window.print()">Imprimir / salvar PDF</button>
    </form>
</div>

<main class="folha">
    <div class="faixa"></div>

    <header class="cab">
        <div class="logo">
            @if($logo)<img src="{{ $logo }}" alt="Logo do município">@endif
        </div>
        <div>
            <h1>Relatório geral das obras</h1>
            <div class="sub1">Cada obra com o convênio, a licitação, a empresa contratada e as medições</div>
            <div class="sub2">Base operacional: {{ $parametros['Município'] }}</div>
        </div>
        <div class="ident">
            <div><span>Código</span><strong>{{ $codigo }}</strong></div>
            <div><span>Emissão</span><strong>{{ now()->format('d/m/Y H:i') }}</strong></div>
            <div><span>Obras</span><strong>{{ $obras->count() }}</strong></div>
        </div>
    </header>

    <section class="caixa">
        <div class="caixa-titulo">Parâmetros de emissão</div>
        <div class="grade" style="grid-template-columns: repeat(5, minmax(0, 1fr))">
            @foreach($parametros as $rotulo => $valor)
                <div><small>{{ $rotulo }}</small><strong>{{ $valor }}</strong></div>
            @endforeach
        </div>
    </section>

    <section class="resumo">
        <div class="resumo-titulo">Resumo <small>Todas as obras deste relatório</small></div>
        <div class="grade" style="grid-template-columns: repeat(5, minmax(0, 1fr))">
            @foreach($resumo as $r)
                <div><small>{{ $r['rotulo'] }}</small><strong>{{ $r['valor'] }}</strong></div>
            @endforeach
        </div>
        @if($porSituacao->isNotEmpty())
            <div class="porsit">
                @foreach($porSituacao as $sit => $qtd)
                    <span>{{ $sit }}: <strong>{{ $qtd }}</strong></span>
                @endforeach
            </div>
        @endif
    </section>

    @if($obras->isEmpty())
        <div class="vazio">Nenhuma obra encontrada com esses filtros.</div>
    @else
        <h2>Visão geral</h2>
        <table class="geral">
            <thead>
                <tr>
                    <th>Obra</th>
                    <th>De onde vem o dinheiro</th>
                    <th>Licitação</th>
                    <th>Empresa</th>
                    <th>Em que pé está</th>
                    <th class="num">Valor</th>
                    <th class="num">Já pago</th>
                    <th class="num">Falta pagar</th>
                </tr>
            </thead>
            <tbody>
                @foreach($obras as $o)
                    <tr>
                        <td><strong>{{ $o->titulo }}</strong>@if($o->projeto)<br><span style="color:#64748b">Projeto</span>@endif</td>
                        <td>{{ $o->dinheiro }}</td>
                        <td>{!! $o->licitacao ? e($o->licitacao) : '<span class="falta">Ainda não tem</span>' !!}</td>
                        <td>{!! $o->empresa ? e($o->empresa) : '<span class="falta">Ainda não contratada</span>' !!}</td>
                        <td>{{ $o->situacao }}</td>
                        <td class="num">{{ \App\Services\ConsultaGeral::dinheiro($o->valor) }}</td>
                        <td class="num"><strong>{{ \App\Services\ConsultaGeral::dinheiro($o->pago) }}</strong></td>
                        <td class="num">{{ \App\Services\ConsultaGeral::dinheiro($o->falta) }}</td>
                    </tr>
                @endforeach
                <tr class="total">
                    <td colspan="5">Total</td>
                    <td class="num">{{ \App\Services\ConsultaGeral::dinheiro((float) $obras->sum('valor')) }}</td>
                    <td class="num">{{ \App\Services\ConsultaGeral::dinheiro((float) $obras->sum('pago')) }}</td>
                    <td class="num">{{ \App\Services\ConsultaGeral::dinheiro((float) $obras->sum(fn ($o) => $o->falta ?? 0)) }}</td>
                </tr>
            </tbody>
        </table>

        <h2>Cada obra em detalhe</h2>
        @foreach($obras as $o)
            <div class="obra">
                <div class="obra-topo"><strong>{{ $o->titulo }}</strong><span>{{ $o->sub ? $o->sub . ' · ' : '' }}{{ $o->situacao }} · etapa: {{ $o->etapaNome }}</span></div>
                <div class="obra-grade">
                    <div><small>De onde vem o dinheiro</small>{{ $o->dinheiro }}</div>
                    <div><small>Como a empresa foi escolhida</small>{!! $o->licitacao ? e($o->licitacao) : '<span class="falta">Ainda não tem licitação</span>' !!}</div>
                    <div><small>Empresa contratada</small>
                        @forelse($o->contratos as $c)
                            <div>{{ $c['titulo'] }} · {{ $c['sub'] }} · {{ \App\Services\ConsultaGeral::dinheiro($c['valor']) }}</div>
                        @empty
                            <span class="falta">Ainda não tem empresa contratada</span>
                        @endforelse
                    </div>
                    <div><small>Medições e pagamentos</small>
                        @forelse($o->medicoes as $m)
                            <div>{{ $m['titulo'] }} · {{ \App\Services\ConsultaGeral::dinheiro($m['valor']) }} · {{ $m['situacao'] }}</div>
                        @empty
                            <span class="falta">Nenhuma medição ainda</span>
                        @endforelse
                    </div>
                    <div><small>Valores</small>Valor {{ \App\Services\ConsultaGeral::dinheiro($o->valor) }} · Contratado {{ \App\Services\ConsultaGeral::dinheiro($o->contratado) }} · Medido {{ \App\Services\ConsultaGeral::dinheiro($o->medido) }}</div>
                    <div><small>Pagamentos</small>Já pago {{ \App\Services\ConsultaGeral::dinheiro($o->pago) }} · Falta pagar {{ \App\Services\ConsultaGeral::dinheiro($o->falta) }}</div>
                </div>
            </div>
        @endforeach
    @endif

    <footer class="rod">
        <img src="{{ asset('assets/images/logo-sgo.png') }}" alt="SG-Obras">
        <div class="cmg">
            <strong>CMG Assessoria e Tecnologia</strong>
            CNPJ: 15.490.217/0001-02<br>
            Rua Monsenhor Frota 328 Centro Ico Ceara<br>
            www.cmg.net.br - contato@cmg.net.br - (88) 9.9906-6632
        </div>
    </footer>
</main>
</body>
</html>
