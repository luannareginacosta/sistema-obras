<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <title>Relatório Fotográfico — {{ $projeto->objeto }}</title>
  <style>
    :root{
      --azul:#0b4f8a; --cinza:#6b7280; --borda:#d1d5db; --bg:#f8fafc; --gap:10px;
    }
    *{ box-sizing:border-box }
    html,body{ height:100% }
    body{ font-family: Arial, Helvetica, sans-serif; color:#111827; font-size:12px; margin:0; background:#fff }
    .wrap{ padding:18mm 14mm 16mm 14mm } /* respeita A4 */

    /* Cabeçalho (timbrado) */
    .cabecalho{
      display:flex; align-items:center; gap:12px; border-bottom:2px solid var(--azul); padding-bottom:8px; margin-bottom:10px;
    }
    .brasao{
      width:64px; height:64px; flex:0 0 64px; background:#eee url('{{ config('app.municipio_logo', asset('images/brasao-exemplo.png')) }}') center/contain no-repeat;
      border-radius:6px; border:1px solid var(--borda);
    }
    .entidade{ line-height:1.2 }
    .entidade .mun{ font-size:16px; font-weight:bold; color:var(--azul); text-transform:uppercase }
    .entidade .sec{ font-size:12px; color:#1f2937 }
    .entidade .end{ font-size:11px; color:var(--cinza) }

    /* Título */
    .titulo{ text-align:center; margin:12px 0 8px 0 }
    .titulo h1{ font-size:18px; margin:0; text-transform:uppercase; letter-spacing:.5px }
    .titulo small{ display:block; color:var(--cinza) }

    /* Tabela de metadados do projeto */
    .box{ border:1px solid var(--borda); border-radius:8px; background:#fff; }
    .meta{ padding:10px; margin-bottom:12px }
    .grid-meta{ display:grid; grid-template-columns: 1fr 1fr; gap:8px 14px }
    .linha{ display:flex; gap:6px }
    .lbl{ min-width:140px; color:#374151; font-weight:bold }
    .val{ color:#111827; }

    /* Grade de fotos */
    .grade{ display:flex; flex-wrap:wrap; gap:var(--gap); }
    .foto{ flex:1 1 calc(33.333% - var(--gap)); border:1px solid var(--borda); border-radius:6px; padding:6px; background:#fff;
           break-inside: avoid; page-break-inside:avoid; }
    .foto img{ width:100%; height:52mm; object-fit:cover; border-radius:4px; display:block; background:#eee }
    .cap{ font-size:11px; color:#374151; margin-top:4px }
    .tag{ display:inline-block; font-size:10px; color:#374151; border:1px solid var(--borda); background:#f9fafb; border-radius:999px; padding:2px 8px; margin-top:4px }
    .idx{ font-size:10px; color:#6b7280; margin-top:2px }

    /* Assinaturas */
    .assinaturas{ display:flex; gap:24px; margin-top:16px }
    .ass-card{ flex:1 1 50%; border:1px solid var(--borda); border-radius:8px; padding:12px; }
    .ass-linha{ height:48px; border-bottom:1px dashed #9ca3af; margin-bottom:6px }
    .ass-rod{ font-size:11px; color:#374151 }

    /* Rodapé fixo com paginação */
    @page{ size: A4; margin: 18mm 14mm 16mm 14mm }
    @media print{
      .wrap{ padding:0 }
      .no-print{ display:none !important }
      .foto img{ height:55mm }
      .footer{
        position:fixed; bottom:10mm; left:14mm; right:14mm; font-size:10px; color:#6b7280; display:flex; justify-content:space-between;
      }
    }
    .footer{ margin-top:10px; font-size:10px; color:#6b7280; display:flex; justify-content:space-between }

    /* Pequenas utilidades */
    .mt-6{ margin-top:6px } .mt-10{ margin-top:10px } .mb-8{ margin-bottom:8px }
    .badge-aux{ display:inline-block; padding:2px 8px; border:1px solid var(--borda); border-radius:999px; background:var(--bg); color:#374151; font-size:10px }
  </style>
</head>
<body>
<div class="wrap">

  {{-- Cabeçalho / Timbrado --}}
  <div class="cabecalho">
    <div class="brasao"></div>
    <div class="entidade">
      <div class="mun">{{ config('app.municipio_nome', 'Prefeitura Municipal de Exemplo') }}</div>
      <div class="sec">{{ config('app.municipio_secretaria', 'Secretaria de Infraestrutura, Urbanismo e Obras') }}</div>
      <div class="end">
        {{ config('app.municipio_endereco', 'Av. Principal, 123 — Centro — CEP 00000-000') }} •
        {{ config('app.municipio_telefone', 'Fone: (00) 0000-0000') }}
      </div>
    </div>
  </div>

  {{-- Título --}}
  <div class="titulo">
    <h1>Relatório Fotográfico de Acompanhamento</h1>
    <small>Gerado em {{ now()->format('d/m/Y H:i') }}</small>
  </div>

  {{-- Metadados do Projeto --}}
  @php
    $lista = isset($fotos) ? $fotos : ($projeto->fotos ?? collect());
    $responsavel = optional($projeto->responsavel)->nome ?? data_get($projeto,'responsavel_nome');
    $fiscal = data_get($projeto,'fiscal_nome');
    $contrato = data_get($projeto,'contrato_numero');
    $convenio = data_get($projeto,'convenio_numero');
    $objeto = $projeto->objeto;
    $end = trim(collect([
      data_get($projeto,'endereco'), data_get($projeto,'bairro'),
      data_get($projeto,'cidade'), data_get($projeto,'uf'), data_get($projeto,'cep')
    ])->filter()->implode(' — '));
    $fonte = optional($projeto->fonteRecurso)->codigo.' — '.optional($projeto->fonteRecurso)->descricao;
  @endphp

  <div class="box meta">
    <div class="grid-meta">
      <div class="linha"><div class="lbl">Projeto:</div><div class="val">{{ $objeto }}</div></div>
      <div class="linha"><div class="lbl">Fonte de Recurso:</div><div class="val">{{ $fonte }}</div></div>

      <div class="linha"><div class="lbl">Endereço da Obra:</div><div class="val">{{ $end ?: '—' }}</div></div>
      <div class="linha"><div class="lbl">Convênio:</div><div class="val">{{ $convenio ?: '—' }}</div></div>

      <div class="linha"><div class="lbl">Contrato:</div><div class="val">{{ $contrato ?: '—' }}</div></div>
      <div class="linha"><div class="lbl">Responsável:</div><div class="val">{{ $responsavel ?: '—' }}</div></div>

      <div class="linha"><div class="lbl">Fiscal/Técnico:</div><div class="val">{{ $fiscal ?: '—' }}</div></div>
      <div class="linha"><div class="lbl">Total de Fotos:</div><div class="val">{{ $lista->count() }}</div></div>
    </div>
  </div>

  {{-- Observações/Resumo opcional --}}
  @if(request('observacoes'))
    <div class="box meta mb-8">
      <div class="linha"><div class="lbl">Observações:</div><div class="val">{{ request('observacoes') }}</div></div>
    </div>
  @endif

  {{-- Grade de Fotos --}}
  @if($lista->count())
    <div class="grade">
      @foreach($lista as $i => $foto)
        @php
          $cap = trim($foto->legenda ?? '');
          $tag = trim($foto->tag ?? '');
          $metaData = data_get($foto->meta, 'data');  // ex.: data da vistoria, se você salvar no meta
        @endphp
        <div class="foto">
          <img src="{{ asset('storage/'.$foto->caminho) }}" alt="Foto {{ $i+1 }}">
          <div class="idx">Foto {{ $i+1 }}</div>
          @if($cap)<div class="cap">{{ $cap }}</div>@endif
          <div class="mt-6">
            @if($tag)<span class="tag">Tag: {{ $tag }}</span>@endif
            @if($metaData)<span class="badge-aux">Data: {{ \Illuminate\Support\Carbon::parse($metaData)->format('d/m/Y') }}</span>@endif
          </div>
        </div>
      @endforeach
    </div>
  @else
    <p><em>Não há fotos para exibir neste relatório.</em></p>
  @endif

  {{-- Assinaturas --}}
  <div class="assinaturas">
    <div class="ass-card">
      <div class="ass-linha"></div>
      <div class="ass-rod">
        <strong>Responsável pelo Projeto</strong><br>
        Nome: {{ $responsavel ?: '________________________________' }}<br>
        Documento/CREA/CAU: ________________________________
      </div>
    </div>
    <div class="ass-card">
      <div class="ass-linha"></div>
      <div class="ass-rod">
        <strong>Fiscal/Técnico</strong><br>
        Nome: {{ $fiscal ?: '________________________________' }}<br>
        Documento/CREA/CAU: ________________________________
      </div>
    </div>
  </div>

  {{-- Rodapé --}}
  <div class="footer">
    <div>{{ config('app.municipio_nome', 'Prefeitura Municipal de Exemplo') }}</div>
    <div>Páginas impressas podem ser cópias não controladas</div>
  </div>

  {{-- Botão para impressão quando aberto no navegador --}}
  <div class="no-print" style="margin:14px 0 0 0; text-align:right;">
    <button onclick="window.print()" style="padding:8px 14px; background:var(--azul); color:#fff; border:none; border-radius:6px; cursor:pointer;">
      Imprimir / Salvar em PDF
    </button>
  </div>

</div>
</body>
</html>
