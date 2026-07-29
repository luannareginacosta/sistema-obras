@extends('layouts.template')

@section('content')
    <style>
        .report-wrap{
            max-width: 980px;
            margin: 0 auto;
            background:#fff;
            padding: 22px 30px;
            border-radius: 10px;
            box-shadow: none;
        }
        .r-title{
            font-size: 18px;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
            margin: 0;
        }
        .r-sub{
            color:#6c757d;
            font-size: 13px;
            margin-top: 4px;
        }
        .r-section{
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid #e9ecef;
        }
        .r-section h6{
            font-size: 13px;
            font-weight: 800;
            letter-spacing: .04em;
            text-transform: uppercase;
            margin-bottom: 10px;
            color: #111;
        }
        .kv{
            display:grid;
            grid-template-columns: 180px 1fr;
            gap: 6px 16px;
            font-size: 13px;
        }
        .k{ color:#6c757d; }
        .v{ color:#111; font-weight: 600; }
        .muted{ color:#6c757d; }
        .chip{
            display:inline-flex;
            align-items:center;
            gap:6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 12px;
            border: 1px solid #e9ecef;
            background: #f8f9fa;
            color:#111;
            font-weight: 600;
            margin-right: 8px;
            margin-bottom: 8px;
        }

        table.r-table{
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        table.r-table th{
            text-align:left;
            background:#f8f9fa;
            border:1px solid #e9ecef;
            padding:8px;
            font-weight:800;
            color:#111;
            white-space: nowrap;
        }
        table.r-table td{
            border:1px solid #f1f3f5;
            padding:8px;
            vertical-align: top;
            color:#111;
        }

        @media print{
            @page { size:A4; margin: 14mm; }
            body *{ visibility: hidden !important; }
            #print-area, #print-area *{ visibility: visible !important; }
            #print-area{ position:absolute; top:0; left:0; width:100%; }
            .no-print{ display:none !important; }
            .report-wrap{ box-shadow:none !important; border-radius:0 !important; padding: 0 !important; }
        }
    </style>

    @php
        use Illuminate\Support\Carbon;
        use Illuminate\Support\Str;

        $fmtDate  = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';
        $fmtMoney = fn($v) => 'R$ ' . number_format((float)($v ?? 0), 2, ',', '.');

        $end = $obra->enderecoPrincipal;

        // Labels “bonitos”
        $situacaoLabel = $obra->situacao ? Str::headline($obra->situacao) : '—';

        // nomes (evita “id” aparecer)
        $secretariaNome = $obra->secretaria->nome ?? '—';
        $tipoNome       = $obra->tipoObra->nome ?? '—';
        $fonteNome      = $obra->fonteRecurso->descricao ?? '—';

        // chips
        $chips = [
            ['Secretaria', $secretariaNome],
            ['Tipo', $tipoNome],
            ['Fonte', $fonteNome],
            ['Situação', $situacaoLabel],
        ];

        $qtdConvenios  = $obra->convenios?->count() ?? 0;
        $qtdLicitacoes = $obra->licitacoes?->count() ?? 0;
        $qtdContratos  = $obra->contratos?->count() ?? 0;

        // helpers de fallback (nunca mostrar id puro como “descrição”)
        $safeNumero = function($model){
            // se tiver "numero" ok, senão tenta "codigo", senão "—"
            return $model->numero ?? $model->codigo ?? '—';
        };
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <button onclick="window.history.back()" class="btn btn-light border">
            <i class="material-symbols-outlined me-1">arrow_back</i> Voltar
        </button>

        <button onclick="window.print()" class="btn btn-outline-primary">
            <i class="material-symbols-outlined me-1">print</i> Imprimir
        </button>
    </div>

    <div id="print-area">
        <div class="report-wrap">

            {{-- Cabeçalho institucional --}}
            <div class="text-center mb-2">
                @if(!empty($municipio?->foto))
                    <img src="{{ asset('storage/'.$municipio->foto) }}" alt="Brasão" style="max-height: 60px;" class="mb-2">
                @endif

                <div class="fw-semibold">
                    PREFEITURA MUNICIPAL DE {{ strtoupper($municipio->nome ?? '__________') }}
                </div>

                @if(!empty($municipio?->endereco))
                    <div class="small">{{ $municipio->endereco }}</div>
                @endif

                <div class="small text-muted">
                    @if($municipio?->cnpj) CNPJ: {{ $municipio->cnpj }} @endif
                    @if($municipio?->telefone) — Tel: {{ $municipio->telefone }} @endif
                    @if($municipio?->site) — Site: {{ $municipio->site }} @endif
                </div>
            </div>

            <hr class="my-3">

            {{-- Título --}}
            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                <div>
                    <h1 class="r-title">Relatório da Obra</h1>
                    <div class="r-sub">
                        {{ now()->format('d/m/Y H:i') }} • SG-Obras
                    </div>
                </div>

                <div class="text-end">
                    <div class="muted" style="font-size:12px;">Identificador</div>
                    <div style="font-weight:800;font-size:16px;">#{{ $obra->id }}</div>
                </div>
            </div>

            {{-- Chips de contexto --}}
            <div class="mt-3">
                @foreach($chips as [$label, $val])
                    <span class="chip">
                    <span class="muted">{{ $label }}:</span>
                    <span>{{ $val }}</span>
                </span>
                @endforeach
            </div>

            {{-- Resumo executivo --}}
            <div class="r-section">
                <h6>Resumo executivo</h6>

                <div class="kv">
                    <div class="k">Objeto</div>
                    <div class="v">{{ $obra->objeto ?? '—' }}</div>

                    <div class="k">Período</div>
                    <div class="v">{{ $fmtDate($obra->data_inicio) }} → {{ $fmtDate($obra->data_fim) }}</div>

                    <div class="k">Valor estimado</div>
                    <div class="v">{{ $fmtMoney($obra->valor_estimado) }}</div>

                    <div class="k">Valor contratado</div>
                    <div class="v">{{ $fmtMoney($obra->valor_contrato) }}</div>

                    @if(!empty($obra->descricaorecurso))
                        <div class="k">Descrição do recurso</div>
                        <div class="v">{{ $obra->descricaorecurso }}</div>
                    @endif

                    @if(!empty($obra->observacao))
                        <div class="k">Observação</div>
                        <div class="v">{{ $obra->observacao }}</div>
                    @endif
                </div>
            </div>

            {{-- Endereço --}}
            <div class="r-section">
                <h6>Localização</h6>

                @if($end)
                    <div class="kv">
                        <div class="k">Endereço</div>
                        <div class="v">
                            {{ $end->logradouro ?? '—' }}
                            @if($end->numero) , {{ $end->numero }} @endif
                            @if($end->bairro) — {{ $end->bairro }} @endif
                        </div>

                        <div class="k">Cidade/UF</div>
                        <div class="v">
                            {{ $end->cidade ?? '—' }} @if($end->uf) / {{ strtoupper($end->uf) }} @endif
                        </div>

                        <div class="k">CEP</div>
                        <div class="v">{{ $end->cep ?? '—' }}</div>

                        <div class="k">Coordenadas</div>
                        <div class="v">
                            @if($end->latitude && $end->longitude)
                                {{ $end->latitude }}, {{ $end->longitude }}
                            @else
                                —
                            @endif
                        </div>
                    </div>
                @else
                    <div class="muted">Nenhum endereço principal cadastrado.</div>
                @endif
            </div>

            {{-- Vínculos (sem IDs) --}}
            <div class="r-section">
                <h6>Vínculos</h6>

                <div class="d-flex flex-wrap gap-2">
                    <span class="chip"><span class="muted">Convênios:</span> <span>{{ $qtdConvenios }}</span></span>
                    <span class="chip"><span class="muted">Licitações:</span> <span>{{ $qtdLicitacoes }}</span></span>
                    <span class="chip"><span class="muted">Contratos:</span> <span>{{ $qtdContratos }}</span></span>
                </div>
            </div>

            {{-- Convênios --}}
            <div class="r-section">
                <h6>Convênios vinculados</h6>

                @if(($obra->convenios?->count() ?? 0) > 0)
                    <table class="r-table">
                        <thead>
                        <tr>
                            <th style="width: 14%;">Número</th>
                            <th style="width: 22%;">Concedente</th>
                            <th>Objeto</th>
                            <th style="width: 18%;">Vigência</th>
                            <th style="width: 14%;" class="text-end">Valor global</th>
                            <th style="width: 12%;">Situação</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($obra->convenios as $c)
                            @php
                                $numero = $c->numero ?? '—';
                                $conced = $c->concedente->descricao ?? $c->concedente->sigla ?? '—';
                                $obj    = $c->objeto_resumido ?? $c->objeto ?? '—';
                            @endphp
                            <tr>
                                <td>{{ $numero }}</td>
                                <td>{{ $conced }}</td>
                                <td>{{ Str::limit($obj, 120) }}</td>
                                <td>{{ $fmtDate($c->vigencia_inicio) }} → {{ $fmtDate($c->vigencia_fim) }}</td>
                                <td class="text-end">{{ $fmtMoney($c->valor_global) }}</td>
                                <td>{{ $c->situacao ? Str::headline($c->situacao) : '—' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="muted">Nenhum convênio vinculado.</div>
                @endif
            </div>

            {{-- Licitações --}}
            <div class="r-section">
                <h6>Licitações vinculadas</h6>

                @if(($obra->licitacoes?->count() ?? 0) > 0)
                    <table class="r-table">
                        <thead>
                        <tr>
                            <th style="width: 16%;">Número</th>
                            <th>Objeto</th>
                            <th style="width: 16%;">Modalidade</th>
                            <th style="width: 16%;">Situação</th>
                            <th style="width: 14%;">Data</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($obra->licitacoes as $l)
                            @php
                                // evita cair em ID
                                $numero = ($l->numero ?? null) ? $l->numero : '—';
                                $obj    = $l->objeto ?? $l->descricao ?? '—';
                                $modal  = $l->modalidade ?? '—';
                                $sit    = $l->situacao ? Str::headline($l->situacao) : '—';
                                $data   = $l->data ?? $l->data_abertura ?? null;
                            @endphp
                            <tr>
                                <td>{{ $numero }}</td>
                                <td>{{ Str::limit($obj, 140) }}</td>
                                <td>{{ $modal }}</td>
                                <td>{{ $sit }}</td>
                                <td>{{ $fmtDate($data) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="muted">Nenhuma licitação vinculada.</div>
                @endif
            </div>

            {{-- Contratos --}}
            <div class="r-section">
                <h6>Contratos vinculados</h6>

                @if(($obra->contratos?->count() ?? 0) > 0)
                    <table class="r-table">
                        <thead>
                        <tr>
                            <th style="width: 16%;">Número</th>
                            <th>Objeto</th>
                            <th style="width: 22%;">Fornecedor</th>
                            <th style="width: 18%;">Vigência</th>
                            <th style="width: 14%;" class="text-end">Valor</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($obra->contratos as $ct)
                            @php
                                $numero = ($ct->numero ?? null) ? $ct->numero : '—';
                                $obj    = $ct->objeto ?? $ct->descricao ?? '—';

                                // fornecedor: tenta campos comuns sem cair em id
                                $forn = $ct->fornecedor_nome
                                    ?? $ct->fornecedor
                                    ?? $ct->empresa
                                    ?? $ct->razao_social
                                    ?? '—';

                                $ini = $ct->vigencia_inicio ?? $ct->data_inicio ?? null;
                                $fim = $ct->vigencia_fim ?? $ct->data_fim ?? null;

                                $valor = $ct->valor_total ?? $ct->valor ?? $ct->valor_contratado ?? 0;
                            @endphp
                            <tr>
                                <td>{{ $numero }}</td>
                                <td>{{ Str::limit($obj, 140) }}</td>
                                <td>{{ $forn }}</td>
                                <td>{{ $fmtDate($ini) }} → {{ $fmtDate($fim) }}</td>
                                <td class="text-end">{{ $fmtMoney($valor) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="muted">Nenhum contrato vinculado.</div>
                @endif
            </div>

            {{-- Timeline --}}
            <div class="r-section">
                <h6>Histórico</h6>

                @if(($timeline?->count() ?? 0) > 0)
                    <table class="r-table">
                        <thead>
                        <tr>
                            <th style="width: 18%;">Data</th>
                            <th style="width: 22%;">Usuário</th>
                            <th style="width: 16%;">Ação</th>
                            <th>Descrição</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($timeline as $t)
                            <tr>
                                <td>{{ $t->created_at ? $t->created_at->format('d/m/Y H:i') : '—' }}</td>
                                <td>{{ $t->usuario->name ?? '—' }}</td>
                                <td>{{ $t->acao ? Str::headline($t->acao) : '—' }}</td>
                                <td>{{ $t->descricao ?? '—' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="muted">Nenhum registro na timeline.</div>
                @endif
            </div>

            <div class="text-center small text-muted mt-4 pt-2 border-top">
                Relatório gerado pelo SG-Obras em {{ now()->format('d/m/Y, H:i') }}
            </div>

        </div>
    </div>
@endsection
