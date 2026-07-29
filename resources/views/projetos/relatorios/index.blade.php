@extends('layouts.template')

@section('content')
@php
  $fmtMoney = fn($v) => $v !== null ? ('R$ '.number_format((float)$v, 2, ',', '.')) : '—';
  $fmtDate  = fn($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') : '—';
  $badge = function($txt, $type) {
    $type = strtolower((string)($type ?: 'default'));
    $map = [
      'aberta'=>'text-success bg-success bg-opacity-10 border border-success',
      'fechada'=>'text-secondary bg-secondary bg-opacity-10 border border-secondary',
      'em_andamento'=>'text-warning bg-warning bg-opacity-10 border border-warning',
      'homologada'=>'text-primary bg-primary bg-opacity-10 border border-primary',
      'fracassada'=>'text-danger bg-danger bg-opacity-10 border border-danger',
      'deserta'=>'text-body bg-light border',
      'revogada'=>'text-danger bg-danger bg-opacity-10 border border-danger',
      'cancelada'=>'text-danger bg-danger bg-opacity-10 border border-danger',
      'suspensa'=>'text-secondary bg-secondary bg-opacity-10 border border-secondary',
      'default'=>'text-body bg-light border',
    ];
    $cls = $map[$type] ?? $map['default'];
    $txt = $txt ?: '—';
    return '<span class="'.$cls.' fs-15 fw-normal d-inline-block default-badge">'.e($txt).'</span>';
  };
@endphp

<div class="main-content-container overflow-hidden">
  {{-- Header --}}
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
    <div>
      <h3 class="mb-0">Relatório Geral — Projeto #{{ $projeto->id }}</h3>
      <small class="text-secondary d-block mt-1">
        Objeto: <strong>{{ $projeto->objeto ?? '—' }}</strong>
      </small>
    </div>
    <div class="d-flex gap-2">
      <a href="{{ route('projetos.show', $projeto) }}" class="btn btn-light border">Voltar ao Projeto</a>
      <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
        <i class="ri-printer-line me-1"></i> Imprimir
      </button>
      @if (Route::has('projetos.relatorio.pdf'))
        <a href="{{ route('projetos.relatorio.pdf', $projeto) }}" class="btn btn-primary">
          <i class="ri-file-pdf-line me-1"></i> PDF
        </a>
      @endif
    </div>
  </div>

  {{-- RESUMO --}}
  <div class="card bg-white rounded-10 border border-white mb-4">
    <div class="default-table-area">
      <div class="table-responsive">
        <table class="table align-middle w-100">
          <thead>
            <tr><th colspan="6">Resumo do Projeto</th></tr>
          </thead>
          <tbody>
            <tr>
              <td><strong>Status</strong><br>{{ $projeto->status ?? $projeto->Status ?? '—' }}</td>
              <td><strong>Fase</strong><br>{{ $projeto->fase ?? '—' }}</td>
              <td><strong>Cadastro</strong><br>{{ $fmtDate($projeto->data_cadastro ?? null) }}</td>
              <td><strong>Prev. Conclusão</strong><br>{{ $fmtDate($projeto->previsao_conclusao ?? null) }}</td>
              <td><strong>Término</strong><br>{{ $fmtDate($projeto->data_fim ?? null) }}</td>
              <td><strong>Fonte Recurso</strong><br>{{ optional($projeto->fonteRecurso)->descricao ?? (optional($projeto->fonteRecurso)->codigo ? 'Código: '.optional($projeto->fonteRecurso)->codigo : '—') }}</td>
            </tr>
            <tr>
              <td><strong>Valor Previsto</strong><br>{{ $fmtMoney($projeto->valor_previsto ?? null) }}</td>
              <td><strong>Licitações</strong><br>Total: {{ $metrics['licitacoes_total'] }} (Abertas: {{ $metrics['licitacoes_abertas'] }} / Fechadas: {{ $metrics['licitacoes_fechadas'] }})</td>
              <td><strong>Estimado (soma)</strong><br>{{ $fmtMoney($metrics['valor_estimado_total']) }}</td>
              <td><strong>Homologado (soma)</strong><br>{{ $fmtMoney($metrics['valor_homolog_total']) }}</td>
              <td><strong>Participantes</strong><br>{{ $metrics['participantes_total'] }}</td>
              <td><strong>Top vencedora</strong><br>{{ $metrics['top_vencedora']->nome ?? '—' }}</td>
            </tr>
            <tr>
              <td><strong>Convênios</strong><br>{{ $metrics['convenios_total'] }}</td>
              <td><strong>Repasse (soma)</strong><br>{{ $fmtMoney($metrics['convenios_repasse']) }}</td>
              <td><strong>Contrapartida (soma)</strong><br>{{ $fmtMoney($metrics['convenios_contra']) }}</td>
              <td><strong>Global (soma)</strong><br>{{ $fmtMoney($metrics['convenios_global']) }}</td>
              <td><strong>Demandas</strong><br>Total: {{ $metrics['demandas_total'] }}</td>
              <td><strong>Demandas</strong><br>Pend.: {{ $metrics['demandas_pendentes'] }} • Concl.: {{ $metrics['demandas_concluidas'] }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  {{-- LICITAÇÕES --}}
  <div class="card bg-white rounded-10 border border-white mb-4">
    <div class="default-table-area mx-minus-1">
      <div class="table-responsive">
        <table class="table align-middle w-100">
          <thead>
            <tr>
              <th>Nº Processo</th>
              <th>Modalidade</th>
              <th>Datas</th>
              <th class="text-end">Valores</th>
              <th>Status / Situação</th>
              <th>Participantes</th>
              <th class="text-end">Ações</th>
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
                <td class="text-end">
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
                <td class="text-end">
                  <a href="{{ route('licitacoes.participantes.index', $l) }}" class="btn btn-sm btn-outline-success">Participantes</a>
                </td>
              </tr>
            @empty
              <tr><td colspan="7" class="text-center text-secondary py-4">Nenhuma licitação.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-20">
        <span class="fs-15">
          @if ($licitacoesProjeto->total())
            Mostrando {{ $licitacoesProjeto->firstItem() }} a {{ $licitacoesProjeto->lastItem() }} de {{ $licitacoesProjeto->total() }} registros
          @else
            Mostrando 0 registros
          @endif
        </span>
        {{ $licitacoesProjeto->links() }}
      </div>
    </div>
  </div>

  {{-- PARTICIPANTES --}}
  <div class="card bg-white rounded-10 border border-white mb-4">
    <div class="default-table-area mx-minus-1">
      <div class="table-responsive">
        <table class="table align-middle w-100">
          <thead>
            <tr>
              <th>Empresa</th>
              <th>Licitação</th>
              <th class="text-end">Proposta</th>
              <th>Classificação</th>
              <th>Habilitada</th>
              <th class="text-end">Ações</th>
            </tr>
          </thead>
          <tbody>
            @forelse($participantesProjeto as $p)
              <tr>
                <td>{{ $p->agente->nome ?? '—' }}</td>
                <td class="text-mono">#{{ $p->licitacao->id }} — {{ $p->licitacao->numero_processo ?? 's/ nº' }}</td>
                <td class="text-end">{{ $fmtMoney($p->valor_proposta) }}</td>
                <td>{{ $p->classificacao ? $p->classificacao.'º' : '—' }}</td>
                <td>
                  @if($p->habilitada)
                    <span class="badge bg-success-subtle text-success border">Sim</span>
                  @else
                    <span class="badge bg-danger-subtle text-danger border">Não</span>
                  @endif
                </td>
                <td class="text-end">
                  <a href="{{ route('licitacoes.participantes.edit', [$p->licitacao_id, $p->id]) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="text-center text-secondary py-4">Nenhum participante.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-20">
        <span class="fs-15">
          @if ($participantesProjeto->total())
            Mostrando {{ $participantesProjeto->firstItem() }} a {{ $participantesProjeto->lastItem() }} de {{ $participantesProjeto->total() }} registros
          @else
            Mostrando 0 registros
          @endif
        </span>
        {{ $participantesProjeto->links() }}
      </div>
    </div>
  </div>

  {{-- CONVÊNIOS --}}
  <div class="card bg-white rounded-10 border border-white mb-4">
    <div class="default-table-area mx-minus-1">
      <div class="table-responsive">
        <table class="table align-middle w-100">
          <thead>
            <tr>
              <th># / Nº</th>
              <th>Situação</th>
              <th>Concedente</th>
              <th>Vigência</th>
              <th class="text-end">Valores</th>
              <th class="text-end">Ações</th>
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
                <td class="text-end">
                  <div>Repasse: {{ $fmtMoney($c->valor_repasse ?? 0) }}</div>
                  <div>Contrapartida: {{ $fmtMoney($c->contrapartida ?? 0) }}</div>
                  <div><strong>Global: {{ $fmtMoney($c->valor_global ?? 0) }}</strong></div>
                </td>
                <td class="text-end">
                  <a href="{{ route('convenios.edit', $c) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="text-center text-secondary py-4">Nenhum convênio.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-20">
        <span class="fs-15">
          @if ($conveniosProjeto->total())
            Mostrando {{ $conveniosProjeto->firstItem() }} a {{ $conveniosProjeto->lastItem() }} de {{ $conveniosProjeto->total() }} registros
          @else
            Mostrando 0 registros
          @endif
        </span>
        {{ $conveniosProjeto->links() }}
      </div>
    </div>
  </div>

  {{-- DEMANDAS --}}
  <div class="card bg-white rounded-10 border border-white mb-4">
    <div class="default-table-area mx-minus-1">
      <div class="table-responsive">
        <table class="table align-middle w-100">
          <thead>
            <tr>
              <th>Título</th>
              <th>Status</th>
              <th>Responsável</th>
              <th class="text-end">Criação</th>
              <th class="text-end">Atualização</th>
              <th class="text-end">Ações</th>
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
                <td class="text-end">{{ $fmtDate($d->created_at ?? null) }}</td>
                <td class="text-end">{{ $fmtDate($d->updated_at ?? null) }}</td>
                <td class="text-end">
                  <a href="{{ route('demandas.edit', $d) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="text-center text-secondary py-4">Nenhuma demanda.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-20">
        <span class="fs-15">
          @if ($demandasProjeto->total())
            Mostrando {{ $demandasProjeto->firstItem() }} a {{ $demandasProjeto->lastItem() }} de {{ $demandasProjeto->total() }} registros
          @else
            Mostrando 0 registros
          @endif
        </span>
        {{ $demandasProjeto->links() }}
      </div>
    </div>
  </div>
</div>

{{-- CSS de impressão mínimo --}}
@push('styles')
<style>
  @media print{
    .btn, .no-print, nav, .breadcrumb, .custom-pagination { display:none !important; }
    .card{ box-shadow:none !important; border:1px solid #eee !important; }
    body{ -webkit-print-color-adjust:exact; print-color-adjust:exact; }
  }
</style>
@endpush
@endsection
