@extends('layouts.template')

@section('content')
@php
  // ===== Helpers =====
  $fmtMoney = fn($v,$d=2) => isset($v) ? 'R$ '.number_format((float)$v, $d, ',', '.') : '—';
  $fmtDate  = fn($d)      => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '—';
  $badge = function($txt,$type){
      $map=[ 'aberta'=>'text-success bg-success bg-opacity-10 border border-success',
             'fechada'=>'text-secondary bg-secondary bg-opacity-10 border border-secondary',
             'em_andamento'=>'text-warning bg-warning bg-opacity-10 border border-warning',
             'homologada'=>'text-primary bg-primary bg-opacity-10 border border-primary',
             'fracassada'=>'text-danger bg-danger bg-opacity-10 border border-danger',
             'deserta'=>'text-body bg-light border',
             'revogada'=>'text-danger bg-danger bg-opacity-10 border border-danger',
             'cancelada'=>'text-danger bg-danger bg-opacity-10 border border-danger',
             'suspensa'=>'text-secondary bg-secondary bg-opacity-10 border border-secondary',
             'default'=>'text-body bg-light border' ];
      $cls=$map[strtolower((string)$type)]??$map['default'];
      return '<span class="'.$cls.' fs-14 fw-normal d-inline-block default-badge">'.e($txt ?: '—').'</span>';
  };

  // ===== Métricas (fallback se controller não passar $metrics) =====
  $mx = $metrics ?? [
    'valor_estimado_total' => \App\Models\Licitacao::where('projeto_id',$projeto->id)->sum('valor_estimado'),
    'valor_homolog_total'  => \App\Models\Licitacao::where('projeto_id',$projeto->id)->sum('valor_homologado'),
    'convenios_repasse'    => $projeto->convenios()->sum('valor_repasse'),
    'convenios_contra'     => $projeto->convenios()->sum('contrapartida'),
    'convenios_global'     => $projeto->convenios()->sum('valor_global'),
  ];

  // ===== Obra(s) vinculada(s) =====
  // tenta achar uma obra única ou uma coleção
  $obra    = $obra   ?? ($projeto->obra   ?? null);
  $obras   = collect($obrasProjeto ?? ($projeto->obras ?? []));
  if(!$obra && $obras->count()===1){ $obra = $obras->first(); }
@endphp

{{-- ===== Estilos pontuais + impressão "só corpo" ===== --}}
@push('styles')
<style>
  #report-root { background:#fff; }
  .report-h2 { margin:2px 0 4px; font-weight:700; letter-spacing:.2px; }
  .muted { color:#6b7280; }
  .table { width:100%; border-collapse:collapse; }
  .table th, .table td { border:1px solid #e5e7eb; padding:10px; }
  .table thead th { background:#f3f4f6; white-space:nowrap; }
  .text-right { text-align:right; }
  .text-mono{font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace}

  /* ---- imprimir apenas o conteúdo do relatório ---- */
  @media print {
    /* some tudo do app */
    body * { visibility: hidden !important; }
    /* mostra só o relatório */
    #report-root, #report-root * { visibility: visible !important; }
    #report-root { position: static !important; margin:0 !important; padding:0 !important; border:0 !important; width:100% !important; }

    /* zera molduras do layout */
    .main-content-container, .container, .container-fluid, .content, .card,
    .default-table-area, .table-responsive, header, nav, aside, .sidebar, .topbar, .navbar,
    .breadcrumb, .nav, .nav-tabs, .custom-pagination, .no-print, .btn { display:none !important; }

    html, body { background:#fff !important; margin:0 !important; padding:0 !important; }
    img { max-width:100% !important; height:auto !important; }
    * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }

    /* tamanho/margem da página A4 */
    @page { size: A4; margin: 10mm 10mm 12mm 10mm; }

    /* evita quebras ruins */
    h2, h3, .avoid-break, thead, .block { page-break-inside: avoid; }
    tr { page-break-inside: avoid; }
    .page-break { page-break-before: always; }
  }
</style>
@endpush

<div class="main-content-container overflow-visible">

  {{-- Ações (não imprime) --}}
  <div class="d-flex justify-content-end align-items-center gap-2 mb-2 no-print">
    <a href="{{ route('projetos.show', $projeto) }}" class="btn btn-light border">Voltar</a>
    <button type="button" class="btn btn-primary" onclick="window.print()">
      <i class="ri-printer-line me-1"></i> Imprimir
    </button>
  </div>

  {{-- ===== Corpo do Relatório ===== --}}
  <div id="report-root" class="bg-white p-24 rounded-10 border">

    {{-- Cabeçalho institucional --}}
    <table class="w-100" style="width:100%; border-bottom:2px solid #e5e7eb; margin-bottom:16px;">
      <tr>
        <td style="width:84px; padding-right:12px; vertical-align:top">
          <img src="{{ asset('img/brasao.png') }}" alt="Brasão" style="width:84px; height:auto;">
        </td>
        <td style="vertical-align:top">
          <div class="muted" style="font-size:14px; line-height:1.2;">
            PREFEITURA MUNICIPAL • SECRETARIA DE OBRAS
          </div>
          <h2 class="report-h2">RELATÓRIO GERAL DE OBRA / PROJETO</h2>
          <div style="font-size:14px; color:#111827; line-height:1.3;">
            <strong>Projeto #{{ $projeto->id }}</strong> — {{ $projeto->objeto ?? '—' }}
          </div>
          <div class="muted" style="font-size:12px;">
            Status: <strong>{{ $projeto->status ?? $projeto->Status ?? '—' }}</strong> •
            Fase: <strong>{{ $projeto->fase ?? '—' }}</strong> •
            Gerado em: {{ now()->format('d/m/Y H:i') }}
          </div>
        </td>
        <td style="width:240px; vertical-align:top; text-align:right; font-size:12px; color:#374151;">
          <div><strong>Cadastro:</strong> {{ $fmtDate($projeto->data_cadastro ?? null) }}</div>
          <div><strong>Prev. Conclusão:</strong> {{ $fmtDate($projeto->previsao_conclusao ?? null) }}</div>
          <div><strong>Término:</strong> {{ $fmtDate($projeto->data_fim ?? null) }}</div>
          <div><strong>Fonte Recurso:</strong> {{ optional($projeto->fonteRecurso)->descricao ?? (optional($projeto->fonteRecurso)->codigo ? 'Cód. '.optional($projeto->fonteRecurso)->codigo : '—') }}</div>
        </td>
      </tr>
    </table>

    {{-- 0. Dados da Obra (se houver) --}}
    @if($obra || $obras->count())
      <h3 style="font-size:16px; margin:12px 0 8px;">0. Dados da Obra</h3>

      @if($obra)
        <table class="table w-100 block">
          <tbody>
            <tr><th style="width:220px;">Nome da Obra</th><td>{{ $obra->nome ?? $obra->titulo ?? '—' }}</td></tr>
            <tr><th>Descrição</th><td>{{ $obra->descricao ?? '—' }}</td></tr>
            <tr><th>Localização</th>
              <td>
                {{ $obra->endereco ?? '' }}
                @if(!empty($obra->numero)), {{ $obra->numero }} @endif
                @if(!empty($obra->bairro)), {{ $obra->bairro }} @endif
                @if(!empty($obra->cidade)), {{ $obra->cidade }} @endif
                @if(!empty($obra->uf)) - {{ $obra->uf }} @endif
                @if(!empty($obra->cep)) - {{ $obra->cep }} @endif
              </td>
            </tr>
            <tr>
              <th>Responsável Técnico</th>
              <td>
                {{ $obra->responsavel_tecnico ?? '—' }}
                @if(!empty($obra->crea_cau)) — CREA/CAU: {{ $obra->crea_cau }} @endif
                @if(!empty($obra->art)) — ART: {{ $obra->art }} @endif
              </td>
            </tr>
            <tr>
              <th>Empresa Contratada</th>
              <td>
                {{ optional($obra->empresa)->nome ?? $obra->empresa_nome ?? '—' }}
                @if(!empty($obra->cnpj)) — CNPJ: {{ $obra->cnpj }} @endif
              </td>
            </tr>
            <tr>
              <th>Contrato</th>
              <td>
                Nº {{ optional($obra->contrato)->numero ?? $obra->contrato_numero ?? '—' }}
                @if(!empty($obra->contrato_objeto)) — Objeto: {{ $obra->contrato_objeto }} @endif
                @if(isset($obra->contrato_valor)) — Valor: {{ $fmtMoney($obra->contrato_valor) }} @endif
                @if(!empty($obra->contrato_vigencia_ini) || !empty($obra->contrato_vigencia_fim))
                  — Vigência: {{ $fmtDate($obra->contrato_vigencia_ini ?? null) }} a {{ $fmtDate($obra->contrato_vigencia_fim ?? null) }}
                @endif
              </td>
            </tr>
            <tr>
              <th>Execução Física</th>
              <td>
                @php
                  $exec = $obra->percentual_execucao ?? $obra->execucao ?? null;
                @endphp
                {{ isset($exec) ? number_format((float)$exec,1,',','.') . '%' : '—' }}
                @if(isset($obra->medicao_executada)) — Medição Acum.: {{ $fmtMoney($obra->medicao_executada) }} @endif
                @if(isset($obra->saldo_a_executar)) — Saldo a Executar: {{ $fmtMoney($obra->saldo_a_executar) }} @endif
              </td>
            </tr>
            <tr>
              <th>Cronograma</th>
              <td>
                Início: {{ $fmtDate($obra->data_inicio ?? null) }} —
                Previsão Conclusão: {{ $fmtDate($obra->data_prevista_fim ?? null) }} —
                Última Atualização: {{ $fmtDate($obra->updated_at ?? null) }}
              </td>
            </tr>
            <tr>
              <th>Situação</th>
              <td>{!! $badge(ucfirst(str_replace('_',' ',strtolower($obra->situacao ?? '—'))), strtolower($obra->situacao ?? 'default')) !!}</td>
            </tr>
          </tbody>
        </table>
      @endif

      @if($obras->count() > 1)
        <div class="table-responsive">
          <table class="table w-100">
            <thead>
              <tr>
                <th>#</th>
                <th>Obra</th>
                <th>Localização</th>
                <th>Empresa</th>
                <th>Contrato</th>
                <th class="text-right">Valor Contrato</th>
                <th class="text-right">% Execução</th>
              </tr>
            </thead>
            <tbody>
              @foreach($obras as $o)
                <tr>
                  <td class="text-mono">#{{ $o->id }}</td>
                  <td>{{ $o->nome ?? $o->titulo ?? '—' }}</td>
                  <td>
                    {{ $o->cidade ?? '—' }}{{ !empty($o->uf) ? ' - '.$o->uf : '' }}
                  </td>
                  <td>{{ optional($o->empresa)->nome ?? $o->empresa_nome ?? '—' }}</td>
                  <td>{{ optional($o->contrato)->numero ?? $o->contrato_numero ?? '—' }}</td>
                  <td class="text-right">{{ isset($o->contrato_valor) ? $fmtMoney($o->contrato_valor) : '—' }}</td>
                  <td class="text-right">
                    @php $ex = $o->percentual_execucao ?? $o->execucao ?? null; @endphp
                    {{ isset($ex) ? number_format((float)$ex,1,',','.') . '%' : '—' }}
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    @endif

    {{-- Quadro-resumo financeiro (projeto) --}}
    <h3 style="font-size:16px; margin:20px 0 8px;">1. Quadro-Resumo Financeiro do Projeto</h3>
    <table class="table w-100 block" style="margin-bottom:18px;">
      <thead>
        <tr>
          <th>Valor Previsto</th>
          <th>Estimado (licitações)</th>
          <th>Homologado (licitações)</th>
          <th>Repasse (convênios)</th>
          <th>Contrapartida</th>
          <th>Global (convênios)</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>{{ $fmtMoney($projeto->valor_previsto ?? null) }}</td>
          <td>{{ $fmtMoney($mx['valor_estimado_total'] ?? null) }}</td>
          <td><strong>{{ $fmtMoney($mx['valor_homolog_total'] ?? null) }}</strong></td>
          <td>{{ $fmtMoney($mx['convenios_repasse'] ?? null) }}</td>
          <td>{{ $fmtMoney($mx['convenios_contra'] ?? null) }}</td>
          <td><strong>{{ $fmtMoney($mx['convenios_global'] ?? null) }}</strong></td>
        </tr>
      </tbody>
    </table>

    {{-- 2. Licitações --}}
    <h3 style="font-size:16px; margin:20px 0 8px;">2. Licitações do Projeto</h3>
    <div class="table-responsive">
      <table class="table w-100">
        <thead>
          <tr>
            <th>Nº Processo</th>
            <th>Modalidade</th>
            <th>Datas</th>
            <th class="text-right">Valores</th>
            <th>Status / Situação</th>
            <th>Participantes</th>
          </tr>
        </thead>
        <tbody>
          @forelse($licitacoesProjeto as $l)
            @php
              $dAbert = $fmtDate($l->data_abertura ?? null);
              $dHomol = $fmtDate($l->data_homologacao ?? null);
              $st = strtolower((string)($l->status ?? ''));
              $si = strtolower((string)($l->situacao ?? ''));
            @endphp
            <tr>
              <td class="text-mono">{{ $l->numero_processo ?? '—' }}</td>
              <td>{{ $l->modalidade ?? '—' }}</td>
              <td>
                <div>Abert.: <strong>{{ $dAbert }}</strong></div>
                <div>Homol.: <strong>{{ $dHomol }}</strong></div>
              </td>
              <td class="text-right">
                <div>Estimado: {{ $fmtMoney($l->valor_estimado) }}</div>
                <div><strong>{{ $fmtMoney($l->valor_homologado) }}</strong></div>
              </td>
              <td>
                {!! $badge(ucfirst($st ?: '—'), $st ?: 'default') !!}
                <span class="ms-2">{!! $badge(ucfirst(str_replace('_',' ',$si ?: '—')), $si ?: 'default') !!}</span>
              </td>
              <td>
                <span class="badge bg-secondary-subtle text-secondary border">
                  {{ $l->participantes_count ?? 0 }} participantes
                </span>
                @if($l->empresaVencedora)
                  <div class="small mt-1">Vencedora: <strong>{{ $l->empresaVencedora->nome }}</strong></div>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="6" style="text-align:center;" class="muted">Nenhuma licitação.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    {{-- 3. Participantes --}}
    <h3 style="font-size:16px; margin:20px 0 8px;">3. Participantes</h3>
    <div class="table-responsive">
      <table class="table w-100">
        <thead>
          <tr>
            <th>Empresa</th>
            <th>Licitação</th>
            <th class="text-right">Proposta</th>
            <th>Classificação</th>
            <th>Habilitada</th>
          </tr>
        </thead>
        <tbody>
          @forelse($participantesProjeto as $p)
            <tr>
              <td>{{ $p->agente->nome ?? '—' }}</td>
              <td class="text-mono">#{{ $p->licitacao->id }} — {{ $p->licitacao->numero_processo ?? 's/ nº' }}</td>
              <td class="text-right">{{ $fmtMoney($p->valor_proposta) }}</td>
              <td>{{ $p->classificacao ? $p->classificacao.'º' : '—' }}</td>
              <td>
                @if($p->habilitada)
                  <span class="badge bg-success-subtle text-success border">Sim</span>
                @else
                  <span class="badge bg-danger-subtle text-danger border">Não</span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="5" style="text-align:center;" class="muted">Nenhum participante.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    {{-- 4. Convênios --}}
    <h3 style="font-size:16px; margin:20px 0 8px;">4. Convênios</h3>
    <div class="table-responsive">
      <table class="table w-100">
        <thead>
          <tr>
            <th># / Nº</th>
            <th>Situação</th>
            <th>Concedente</th>
            <th>Vigência</th>
            <th class="text-right">Valores</th>
          </tr>
        </thead>
        <tbody>
          @forelse($conveniosProjeto as $c)
            @php
              $conc  = $c->concedente ?? null;
              $concTxt = trim(($conc?->sigla ? ($conc->sigla.' – ') : '').($conc?->descricao ?? '—'));
              $vig = $fmtDate($c->vigencia_inicio ?? null).' → '.$fmtDate($c->vigencia_fim ?? null);
              $sit = match($c->situacao){ 'assinado'=>'Assinado','em_formalizacao'=>'Em formalização', default=>'—' };
            @endphp
            <tr>
              <td>#{{ $c->id }} — {{ $c->numero ?? 's/ nº' }}</td>
              <td><span class="badge bg-primary bg-opacity-10 text-primary border border-primary">{{ $sit }}</span></td>
              <td>{{ $concTxt }}</td>
              <td>{{ $vig }}</td>
              <td class="text-right">
                <div>Repasse: {{ $fmtMoney($c->valor_repasse ?? 0) }}</div>
                <div>Contrapartida: {{ $fmtMoney($c->contrapartida ?? 0) }}</div>
                <div><strong>Global: {{ $fmtMoney($c->valor_global ?? 0) }}</strong></div>
              </td>
            </tr>
          @empty
            <tr><td colspan="5" style="text-align:center;" class="muted">Nenhum convênio.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    {{-- 5. Demandas --}}
    <h3 style="font-size:16px; margin:20px 0 8px;">5. Demandas</h3>
    <div class="table-responsive">
      <table class="table w-100">
        <thead>
          <tr>
            <th>Título</th>
            <th>Status</th>
            <th>Responsável</th>
            <th class="text-right">Criação</th>
            <th class="text-right">Atualização</th>
          </tr>
        </thead>
        <tbody>
          @forelse($demandasProjeto as $d)
            @php
              $st = strtolower((string)($d->status ?? ''));
              $label = ucfirst(str_replace('_',' ',$st ?: '—'));
            @endphp
            <tr>
              <td>{{ $d->titulo ?? '—' }}</td>
              <td>{!! $badge($label, $st ?: 'default') !!}</td>
              <td>{{ optional($d->responsavel)->nome ?? '—' }}</td>
              <td class="text-right">{{ $fmtDate($d->created_at ?? null) }}</td>
              <td class="text-right">{{ $fmtDate($d->updated_at ?? null) }}</td>
            </tr>
          @empty
            <tr><td colspan="5" style="text-align:center;" class="muted">Nenhuma demanda.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    {{-- 6. Endereços --}}
    @php $enderecos = $projeto->enderecos ?? collect(); @endphp
    @if($enderecos->count())
      <h3 style="font-size:16px; margin:20px 0 8px;">6. Endereços</h3>
      <table class="table w-100">
        <thead>
          <tr>
            <th>Descrição</th>
            <th>Endereço</th>
          </tr>
        </thead>
        <tbody>
          @foreach($enderecos as $e)
            <tr>
              <td>{{ $e->nome ?? $e->descricao ?? '—' }}</td>
              <td>
                {{ $e->logradouro ?? $e->endereco }}
                @if(!empty($e->numero)), {{ $e->numero }} @endif
                @if(!empty($e->bairro)), {{ $e->bairro }} @endif
                @if(!empty($e->cidade)), {{ $e->cidade }} @endif
                @if(!empty($e->uf)) - {{ $e->uf }} @endif
                @if(!empty($e->cep)) - {{ $e->cep }} @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif

    {{-- 7. Anexos --}}
    @php $arquivos = $projeto->arquivos ?? []; @endphp
    @if(!empty($arquivos))
      <h3 style="font-size:16px; margin:20px 0 8px;">7. Anexos do Projeto</h3>
      <table class="table w-100">
        <thead>
          <tr>
            <th>Arquivo</th>
            <th>Observação</th>
          </tr>
        </thead>
        <tbody>
          @foreach($arquivos as $arq)
            @php $nome = $arq->nome ?? basename($arq->caminho ?? 'arquivo'); @endphp
            <tr>
              <td>{{ $nome }}</td>
              <td>{{ $arq->observacao ?? '—' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif

    {{-- Rodapé institucional para impressão --}}
    <div style="margin-top:28px; border-top:2px solid #e5e7eb; padding-top:12px;">
      <table class="w-100">
        <tr>
          <td style="width:50%; padding:10px;">
            <div style="height:64px;"></div>
            <div style="border-top:1px solid #9ca3af; padding-top:6px; text-align:center; font-size:12px;">
              Responsável pelo Relatório / Cargo
            </div>
          </td>
          <td style="width:50%; padding:10px;">
            <div style="height:64px;"></div>
            <div style="border-top:1px solid #9ca3af; padding-top:6px; text-align:center; font-size:12px;">
              Secretário(a) de Obras / Cargo
            </div>
          </td>
        </tr>
      </table>
      <div class="muted" style="text-align:right; font-size:12px;">
        Gerado por {{ config('app.name') }} em {{ now()->format('d/m/Y H:i') }}
      </div>
    </div>
  </div><!-- /#report-root -->
</div>
@endsection
