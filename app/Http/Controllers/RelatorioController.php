<?php

namespace App\Http\Controllers;

use App\Exports\ObrasExport;
use App\Models\Agente;
use App\Models\Concedente;
use App\Models\Contrato;
use App\Models\Convenio;
use App\Models\Demanda;
use App\Models\FonteRecurso;
use App\Models\Medicao;
use App\Models\Municipio;
use App\Models\Obra;
use App\Models\Secretaria;
use App\Models\TipoObra;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class RelatorioController extends Controller
{
    public function index()
    {
        $grupos = [
            'Gestão de obras' => [
                [
                    'titulo' => 'Obras e projetos',
                    'descricao' => 'Visão técnica e financeira consolidada, com filtros, ficha individual, Excel e impressão.',
                    'icone' => 'engineering',
                    'rota' => 'relatorios.geral',
                    'destaque' => true,
                ],
                [
                    'titulo' => 'Mapa geral de obras',
                    'descricao' => 'Distribuição geográfica e situação atual das obras cadastradas.',
                    'icone' => 'map',
                    'rota' => 'obras.mapa',
                ],
                [
                    'titulo' => 'Arquivos e documentos',
                    'descricao' => 'Relação dos documentos anexados aos processos e projetos.',
                    'icone' => 'folder_open',
                    'rota' => 'arquivos.relatorio',
                ],
                [
                    'titulo' => 'Linha do tempo',
                    'descricao' => 'Histórico cronológico dos eventos e movimentações das obras.',
                    'icone' => 'timeline',
                    'rota' => 'timeline.relatorio',
                ],
            ],
            'Processos e instrumentos' => [
                [
                    'titulo' => 'Convênios',
                    'descricao' => 'Repasses, contrapartidas, saldos e situação dos instrumentos de convênio.',
                    'icone' => 'handshake',
                    'rota' => 'relatorios.convenios',
                ],
                [
                    'titulo' => 'Licitações',
                    'descricao' => 'Processos licitatórios, modalidades, valores homologados e economia gerada.',
                    'icone' => 'gavel',
                    'rota' => 'relatorios.licitacoes',
                ],
                [
                    'titulo' => 'Contratos',
                    'descricao' => 'Vigência, aditivos, valores contratados e saldo a medir por empresa.',
                    'icone' => 'contract',
                    'rota' => 'relatorios.contratos',
                ],
            ],
            'Execução e acompanhamento' => [
                [
                    'titulo' => 'Medições e pagamentos',
                    'descricao' => 'Valores medidos, pagamentos realizados e saldos pendentes por obra.',
                    'icone' => 'payments',
                    'rota' => 'relatorios.medicoes',
                ],
                [
                    'titulo' => 'Demandas',
                    'descricao' => 'Produtividade, responsáveis, prazos, checklists e andamento das tarefas.',
                    'icone' => 'assignment',
                    'rota' => 'relatorios.demandas',
                ],
                [
                    'titulo' => 'Agentes e empresas',
                    'descricao' => 'Pessoas, fiscais, responsáveis e empresas vinculadas aos processos.',
                    'icone' => 'groups',
                    'rota' => 'relatorios.agentes',
                ],
            ],
        ];

        return view('relatorios.index', compact('grupos'));
    }

    public function relatorioDemandas(Request $request)
    {
        $colunasDisponiveis = [
            'objeto' => 'Demanda / Tarefa',
            'responsavel' => 'Responsável',
            'vinculo_objeto' => 'Vínculo (Objeto)',
            'datas' => 'Período',
            'progresso' => 'Progresso',
            'dias_em_aberto' => 'Dias em aberto',
            'situacao' => 'Status',
        ];

        $colunasSelecionadas = array_values(array_intersect(
            $request->input('colunas', array_keys($colunasDisponiveis)),
            array_keys($colunasDisponiveis)
        ));

        if ($colunasSelecionadas === []) {
            $colunasSelecionadas = array_keys($colunasDisponiveis);
        }

        $query = Demanda::with([
            'responsavel:id,nome',
            'obra:id,objeto',
            'convenio:id,numero,objeto_resumido',
            'licitacao:id,numero_processo,objeto',
        ])->withCount([
            'itens as itens_total_count',
            'itens as itens_feitos_count' => fn ($q) => $q->where('feito', true),
        ]);

        $busca = trim((string) $request->input('q'));
        if ($busca !== '') {
            $query->where(function ($q) use ($busca) {
                $q->where('objeto', 'like', "%{$busca}%")
                    ->orWhereHas('responsavel', fn ($r) => $r->where('nome', 'like', "%{$busca}%"));
            });
        }

        if ($request->filled('f_responsavel_id')) {
            $query->where('id_responsavel', $request->integer('f_responsavel_id'));
        }

        if ($request->filled('f_status')) {
            $query->where('status', $request->input('f_status'));
        }

        $statusLabels = [
            'cadastrado' => 'Cadastrado',
            'em_andamento' => 'Em andamento',
            'pausado' => 'Pausado',
            'concluido' => 'Concluído',
        ];

        $dadosFormatados = $query->latest('id')->get()->map(function (Demanda $demanda) use ($statusLabels) {
            $inicio = $demanda->data_inicio ?? $demanda->data_cadastro;
            $fim = $demanda->data_conclusao ?? $demanda->data_fim;
            $dataLimite = $fim ?? now();
            $totalItens = (int) $demanda->itens_total_count;
            $itensFeitos = (int) $demanda->itens_feitos_count;

            $vinculo = match ($demanda->vinculo_tipo) {
                'obra' => $demanda->obra
                    ? 'Obra — '.$demanda->obra->objeto
                    : 'Obra não localizada',
                'convenio' => $demanda->convenio
                    ? 'Convênio '.($demanda->convenio->numero ?? '').' — '.($demanda->convenio->objeto_resumido ?? '')
                    : 'Convênio não localizado',
                'licitacao' => $demanda->licitacao
                    ? 'Licitação '.($demanda->licitacao->numero_processo ?? '').' — '.($demanda->licitacao->objeto ?? '')
                    : 'Licitação não localizada',
                default => ucfirst((string) ($demanda->vinculo_tipo ?: 'Sem vínculo')),
            };

            return (object) [
                'raw' => $demanda,
                'objeto' => $demanda->objeto,
                'responsavel' => $demanda->responsavel->nome ?? 'Não informado',
                'vinculo_objeto' => trim($vinculo, ' —'),
                'datas' => ($inicio ? Carbon::parse($inicio)->format('d/m/Y') : '—')
                    .' a '.($fim ? Carbon::parse($fim)->format('d/m/Y') : 'Em aberto'),
                'progresso' => $totalItens > 0 ? (int) floor(($itensFeitos / $totalItens) * 100) : 0,
                'dias_em_aberto' => $inicio ? Carbon::parse($inicio)->diffInDays(Carbon::parse($dataLimite)) : 0,
                'situacao' => $statusLabels[$demanda->status] ?? ucfirst(str_replace('_', ' ', (string) $demanda->status)),
            ];
        });

        if ($request->input('acao') === 'excel') {
            $cabecalhos = array_intersect_key($colunasDisponiveis, array_flip($colunasSelecionadas));

            return Excel::download(
                new ObrasExport($dadosFormatados, $cabecalhos, 'RELATÓRIO DE DEMANDAS'),
                'relatorio_demandas_'.now()->format('Y-m-d').'.xlsx'
            );
        }

        $viewData = [
            'dadosFormatados' => $dadosFormatados,
            'municipio' => Municipio::first(),
            'responsaveis' => Agente::orderBy('nome')->get(['id', 'nome']),
            'colunasDisponiveis' => $colunasDisponiveis,
            'colunasSelecionadas' => $colunasSelecionadas,
        ];

        if ($request->input('acao') === 'pdf') {
            return $this->baixarPdf('relatorios.demandas', $viewData, 'relatorio-demandas.pdf');
        }

        return view('relatorios.demandas', $viewData);
    }

    public function fichaIndividualMedicao(Request $request, $id)
    {
        $medicao = \App\Models\Medicao::with([
            'obra.secretaria',
            'contrato.empresa',
            'pagamentos',
            'itens', // ✅ Carrega os itens da planilha de medição
            'arquivos',
        ])->findOrFail($id);

        $municipio = \App\Models\Municipio::first();

        // Cálculos financeiros
        $valorMedido = (float) $medicao->valor_medicao;
        $valorPago = (float) $medicao->pagamentos->sum('valor_pago');
        $saldoAPagar = $valorMedido - $valorPago;

        $viewData = compact(
            'medicao', 'municipio', 'valorMedido', 'valorPago', 'saldoAPagar'
        );

        if ($request->input('acao') === 'pdf') {
            return $this->baixarPdf('relatorios.medicao_individual', $viewData, 'medicao-'.$medicao->id.'.pdf', 'portrait');
        }

        return view('relatorios.medicao_individual', $viewData);
    }

    public function fichaIndividualDemanda(Request $request, $id)
    {
        $demanda = Demanda::with(['responsavel', 'checklists.itens'])->findOrFail($id);
        $municipio = Municipio::first();
        $viewData = compact('demanda', 'municipio');

        if ($request->input('acao') === 'pdf') {
            return $this->baixarPdf('relatorios.demanda_individual', $viewData, 'demanda-'.$demanda->id.'.pdf', 'portrait');
        }

        return view('relatorios.demanda_individual', $viewData);
    }

    public function fichaIndividualAgente(Request $request, $id)
    {
        $agente = Agente::with('ocupacao')->findOrFail($id);
        $municipio = Municipio::first();
        $viewData = compact('agente', 'municipio');

        if ($request->input('acao') === 'pdf') {
            return $this->baixarPdf('relatorios.agente_individual', $viewData, 'agente-'.$agente->id.'.pdf', 'portrait');
        }

        return view('relatorios.agente_individual', $viewData);
    }

    public function relatorioGeral(Request $request)
    {
        // 1. Definição das colunas disponíveis (Adicionado 'vprojeto')
        $colunasDisponiveis = [
            'objeto' => 'Objeto',
            'secretaria' => 'Secretaria',
            'vprojeto' => 'Tipo (Proj/Obra)', // Nova coluna
            'empresa' => 'Empresa',
            'vencimento' => 'Vencimento',
            'vigencia' => 'Vigência',
            'valor_contrato' => 'V. Contratado',
            'valor_medido' => 'V. Medido',
            'valor_pago' => 'V. Pago',
            'saldo' => 'Saldo a Pagar',
            'situacao' => 'Situação',
        ];

        $colunasSelecionadas = $request->input('colunas', array_keys($colunasDisponiveis));

        // 2. Filtros
        $q = trim((string) $request->q);
        $situacaoFilter = $request->situacao;
        $tipoObraFilter = $request->tipo_obra_id;
        $fonteFilter = $request->fonte_recurso_id;
        $secretariaFilter = $request->secretaria_id;

        // Ajuste aqui: Garantir que pegue o nome correto do campo vindo do form (v_projeto)
        $projetoFilter = $request->input('v_projeto');

        $documentoFilter = $request->filtro_documento;

        $query = Obra::with([
            'tipoObra', 'fonteRecurso', 'secretaria',
            'contratos.empresaParticipante.agente',
            'medicoes.pagamentos',
        ]);

        if ($q !== '') {
            $query->where(function ($query) use ($q) {
                $query->where('objeto', 'like', "%{$q}%")
                    ->orWhereHas('secretaria', fn ($qq) => $qq->where('nome', 'like', "%{$q}%"));
            });
        }

        if ($situacaoFilter) {
            $query->where('situacao', $situacaoFilter);
        }
        if ($tipoObraFilter) {
            $query->where('tipo_obra_id', $tipoObraFilter);
        }
        if ($secretariaFilter) {
            $query->where('secretaria_id', $secretariaFilter);
        }
        if ($fonteFilter) {
            $query->where('fonte_recurso_id', $fonteFilter);
        }

        // Aplicação do Filtro de Projeto/Obra
        if ($projetoFilter) {
            $query->where('VProjeto', $projetoFilter);
        }

        if ($documentoFilter === 'com_convenio') {
            $query->whereNotNull('convenio_id');
        } elseif ($documentoFilter === 'com_licitacao') {
            $query->whereNotNull('licitacao_id');
        } elseif ($documentoFilter === 'completo') {
            $query->whereNotNull('convenio_id')->whereNotNull('licitacao_id');
        }

        $obras = $query->get();
        $municipio = Municipio::first();

        // 3. Processamento dos Dados
        $dadosFormatados = $obras->map(function ($o) {
            $vContrato = (float) ($o->valor_contrato ?? 0);
            $vMedido = (float) $o->medicoes->sum('valor_medicao');
            $vPago = (float) $o->medicoes->flatMap->pagamentos->sum('valor_pago');

            $contrato = $o->contratos->first();
            $dataFim = $contrato->data_fim ?? $o->data_fim;

            return (object) [
                'raw' => $o,
                'empresa' => $contrato->empresa->nome ?? 'Sem Contrato',
                'tipo_label' => $o->VProjeto === 'S' ? 'Projeto' : 'Obra', // Label formatada
                'valor_medido' => $vMedido,
                'perc_medido' => $vContrato > 0 ? ($vMedido / $vContrato) * 100 : 0,
                'valor_a_medir' => $vContrato - $vMedido,
                'perc_a_medir' => $vContrato > 0 ? (($vContrato - $vMedido) / $vContrato) * 100 : 0,
                'valor_pago' => $vPago,
                'valor_a_pagar' => $vMedido - $vPago,
                'data_final' => $dataFim,
                'vigencia' => $dataFim ? (int) now()->diffInDays($dataFim, false) : 0,
            ];
        });

        // 4. Lógica de Exportação (Ajustada para incluir vprojeto)
        if ($request->acao == 'excel') {
            $headers = [];
            foreach ($colunasSelecionadas as $c) {
                $headers[$c] = $colunasDisponiveis[$c];
            }

            $dadosExcel = $dadosFormatados->map(function ($d) use ($colunasSelecionadas) {
                $linha = [];
                if (in_array('objeto', $colunasSelecionadas)) {
                    $linha['objeto'] = $d->raw->objeto;
                }
                if (in_array('secretaria', $colunasSelecionadas)) {
                    $linha['secretaria'] = $d->raw->secretaria->nome ?? '—';
                }
                if (in_array('vprojeto', $colunasSelecionadas)) {
                    $linha['vprojeto'] = $d->tipo_label;
                } // Adicionado
                if (in_array('empresa', $colunasSelecionadas)) {
                    $linha['empresa'] = $d->empresa;
                }
                if (in_array('valor_contrato', $colunasSelecionadas)) {
                    $linha['valor_contrato'] = $d->raw->valor_contrato;
                }
                if (in_array('valor_medido', $colunasSelecionadas)) {
                    $linha['valor_medido'] = $d->valor_medido;
                }
                if (in_array('valor_pago', $colunasSelecionadas)) {
                    $linha['valor_pago'] = $d->valor_pago;
                }
                if (in_array('saldo', $colunasSelecionadas)) {
                    $linha['saldo'] = $d->valor_a_pagar;
                }
                if (in_array('situacao', $colunasSelecionadas)) {
                    $linha['situacao'] = $d->raw->situacao;
                }

                return (object) $linha;
            });

            return Excel::download(new ObrasExport($dadosExcel, $headers), 'relatorio_obras.xlsx');
        }

        $viewData = [
            'dadosFormatados' => $dadosFormatados,
            'obras' => $obras,
            'municipio' => $municipio,
            'secretarias' => Secretaria::all(),
            'tipos' => TipoObra::all(),
            'fontes' => FonteRecurso::all(),
            'colunasDisponiveis' => $colunasDisponiveis,
            'colunasSelecionadas' => $colunasSelecionadas,
            'q' => $q,
            'projetoFilter' => $projetoFilter,
            'secretariaFilter' => $secretariaFilter,
        ];

        if ($request->input('acao') === 'pdf') {
            return $this->baixarPdf('relatorios.pdf.obras', $viewData, 'relatorio-geral-obras.pdf');
        }

        return view('relatorios.geral_obras', $viewData);
    }

    public function relatorioGeralPdf(Request $request)
    {
        $request->merge(['acao' => 'pdf']);

        return $this->relatorioGeral($request);
    }

    public function relatorioLicitacoes(Request $request)
    {
        // 1. Colunas disponíveis para o usuário escolher
        $colunasDisponiveis = [
            'numero' => 'Nº Licitação',
            'objeto' => 'Objeto',
            'modalidade' => 'Modalidade',
            'data_abertura' => 'Data Abertura',
            'valor_estimado' => 'V. Estimado',
            'valor_homologado' => 'V. Homologado',
            'economia' => 'Economia (R$)',
            'situacao' => 'Status Processo',
        ];

        $colunasSelecionadas = $request->input('colunas', array_keys($colunasDisponiveis));

        // 2. Filtros
        $q = trim((string) $request->q);
        $secretariaFilter = $request->secretaria_id;

        $query = \App\Models\Licitacao::with(['obras.secretaria']);

        if ($q !== '') {
            $query->where(function ($query) use ($q) {
                $query->where('numero_processo', 'like', "%{$q}%")
                    ->orWhere('objeto', 'like', "%{$q}%");
            });
        }
        if ($secretariaFilter) {
            $query->whereHas('obras', fn ($obra) => $obra->where('secretaria_id', $secretariaFilter));
        }

        $licitacoes = $query->orderByDesc('data_abertura')->orderByDesc('id')->get();
        $municipio = Municipio::first();

        // 3. Processamento dos Dados
        $dadosFormatados = $licitacoes->map(function ($lic) {
            $vEstimado = (float) ($lic->valor_estimado ?? 0);
            $vHomologado = (float) ($lic->valor_homologado ?? 0);

            return (object) [
                'raw' => $lic,
                'numero' => $lic->numero_processo ?? '—',
                'objeto' => $lic->objeto ?? '—',
                'modalidade' => $lic->modalidade ?? '—',
                'data_abertura' => $lic->data_abertura,
                'valor_estimado' => $vEstimado,
                'valor_homologado' => $vHomologado,
                'economia' => $vEstimado - $vHomologado,
                'situacao' => $lic->situacao ?? $lic->status ?? 'Em Andamento',
                'situacao_lic' => $lic->situacao ?? $lic->status ?? 'Em Andamento',
            ];
        });

        // 4. Exportação Excel
        if ($request->acao == 'excel') {
            $headers = [];
            foreach ($colunasSelecionadas as $c) {
                $headers[$c] = $colunasDisponiveis[$c];
            }

            $dadosExcel = $dadosFormatados->map(function ($d) use ($colunasSelecionadas) {
                $linha = [];
                foreach ($colunasSelecionadas as $coluna) {
                    $linha[$coluna] = match ($coluna) {
                        'data_abertura' => $d->data_abertura?->format('d/m/Y') ?? '—',
                        default => $d->{$coluna} ?? '',
                    };
                }

                return (object) $linha;
            });

            return Excel::download(
                new ObrasExport($dadosExcel, $headers, 'RELATÓRIO DE LICITAÇÕES'),
                'relatorio_licitacoes.xlsx'
            );
        }

        $viewData = [
            'dadosFormatados' => $dadosFormatados,
            'municipio' => $municipio,
            'secretarias' => Secretaria::all(),
            'colunasDisponiveis' => $colunasDisponiveis,
            'colunasSelecionadas' => $colunasSelecionadas,
        ];

        if ($request->input('acao') === 'pdf') {
            return $this->baixarPdf('relatorios.licitacoes', $viewData, 'relatorio-licitacoes.pdf');
        }

        return view('relatorios.licitacoes', $viewData);
    }

    public function relatorioConvenios(Request $request)
    {
        // 1. Definição das colunas disponíveis (Idêntico ao que aparece no checkbox da View)
        $colunasDisponiveis = [
            'numero' => 'Nº Convênio',
            'numero_complementar' => 'Nº Complementar',
            'objeto_convenio' => 'Objeto Convênio',
            'obra_vinculada' => 'Obra Vinculada',
            'numero_contrato' => 'Nº Contrato',
            'vigencia_contrato' => 'Vigência Contrato',
            'concedente' => 'Concedente',
            'valor_repasse' => 'V. Repasse',
            'contrapartida' => 'Contrapartida',
            'valor_global' => 'V. Global',
            'entradas_financeiro' => 'Entradas R$',
            'valor_pago_financeiro' => 'Valor Pago R$',
            'saldo_em_conta' => 'Saldo em Conta R$',
            'valor_medido' => 'V. Medido (Obras)',
            'saldo_convenio' => 'Saldo Convênio',
            'vigencia' => 'Vigência Conv.',
            'situacao' => 'Situação',
        ];

        $colunasSelecionadas = $request->boolean('colunas_enviadas')
            ? array_values(array_intersect($request->input('colunas', []), array_keys($colunasDisponiveis)))
            : array_keys($colunasDisponiveis);

        // 2. Captura de Filtros
        $q = trim((string) $request->q);
        $esfera = $request->esfera;
        $concedenteId = $request->concedente_id;
        $situacao = $request->situacao;
        $vigencia = $request->vigencia;
        $vigenciaInicio = $request->date('vigencia_inicio');
        $vigenciaFim = $request->date('vigencia_fim');
        $situacoesConvenio = [
            'proposta' => 'Proposta',
            'em_analise' => 'Em Análise',
            'aprovado_analise' => 'Aprovado',
            'assinado' => 'Assinado',
            'empenhado' => 'Empenhado',
            'em_execucao' => 'Em Execução',
            'em_acompanhamento' => 'Em Acompanhamento',
            'com_pendencias' => 'Com Pendências',
            'pcp' => 'PCP (Contas Parcial)',
            'pcf' => 'PCF (Contas Final)',
            'aprovado_final' => 'Aprovado Final',
            'paralisado' => 'Paralisado',
            'reprovado' => 'Reprovado',
            'cancelado' => 'Cancelado',
        ];

        // 3. Query com as relações necessárias
        $query = Convenio::with([
            'concedente',
            'numeracoes',
            'financeiro',
            'obras.licitacao.contratos',
            'obras.medicoes',
        ]);

        if ($q !== '') {
            $query->where(function ($query) use ($q) {
                $query->where('numero', 'like', "%{$q}%")
                    ->orWhere('objeto_resumido', 'like', "%{$q}%");
            });
        }

        if ($esfera) {
            $query->whereHas('concedente', function ($qr) use ($esfera) {
                $qr->where('esfera', $esfera);
            });
        }

        if ($concedenteId) {
            $query->where('concedente_id', $concedenteId);
        }

        if ($situacao) {
            $query->where('situacao', $situacao);
        }

        if ($vigencia) {
            $hoje = now()->startOfDay();

            match ($vigencia) {
                'vigentes' => $query->whereDate('vigencia_fim', '>=', $hoje),
                'vencidos' => $query->whereDate('vigencia_fim', '<', $hoje),
                'vence_30' => $query->whereBetween('vigencia_fim', [$hoje, $hoje->copy()->addDays(30)->endOfDay()]),
                'vence_60' => $query->whereBetween('vigencia_fim', [$hoje, $hoje->copy()->addDays(60)->endOfDay()]),
                'vence_90' => $query->whereBetween('vigencia_fim', [$hoje, $hoje->copy()->addDays(90)->endOfDay()]),
                'sem_vigencia' => $query->whereNull('vigencia_fim'),
                default => null,
            };
        }

        if ($vigenciaInicio) {
            $query->whereDate('vigencia_inicio', '>=', $vigenciaInicio);
        }

        if ($vigenciaFim) {
            $query->whereDate('vigencia_fim', '<=', $vigenciaFim);
        }

        $convenios = $query
            ->orderByDesc('vigencia_inicio')
            ->orderByDesc('id')
            ->get();
        $municipio = Municipio::find(session('cliente_id')) ?? Municipio::first();

        // 4. Processamento dos dados (Formatação para View e Excel)
        $dadosFormatados = $convenios->map(function ($c) use ($situacoesConvenio) {
            $numComp = $c->numeracoes->first();
            $txtComplementar = $numComp ? "{$numComp->descricao}: {$numComp->numero}" : '—';

            $obra = $c->obras->first();
            $contrato = ($obra && $obra->licitacao) ? $obra->licitacao->contratos->first() : null;

            $entradas = (float) $c->financeiro->where('tipo', 'ENTRADA')->sum('valor');
            $saidas = (float) $c->financeiro->where('tipo', 'SAIDA')->sum('valor');

            $vMedidoObras = $c->obras->sum(fn ($o) => $o->medicoes->sum('valor_medicao'));

            return (object) [
                'raw' => $c,
                'numero' => $c->numero ?? '—',
                'numero_complementar' => $txtComplementar,
                'objeto' => $c->objeto_resumido ?? '—',
                'obra_vinculada' => $obra->objeto ?? 'Nenhuma obra vinculada',
                'numero_contrato' => $contrato->numero ?? '—',
                'vigencia_contrato_data' => $contrato?->data_fim ? $contrato->data_fim->format('d/m/Y') : '—',
                'vigencia_contrato_dias' => $contrato?->data_fim ? (int) now()->diffInDays($contrato->data_fim, false) : 0,
                'concedente_sigla' => $c->concedente->sigla ?? '—',
                'entradas' => $entradas,
                'valor_pago' => $saidas,
                'saldo_conta' => $entradas - $saidas,
                'valor_repasse' => (float) $c->valor_repasse,
                'contrapartida' => (float) $c->contrapartida,
                'valor_global' => (float) $c->valor_global,
                'valor_medido' => $vMedidoObras,
                'saldo_convenio' => (float) $c->valor_global - $vMedidoObras,
                'vigencia_conv_data' => $c->vigencia_fim?->format('d/m/Y') ?? '—',
                'vigencia_conv' => $c->vigencia_fim ? (int) now()->diffInDays($c->vigencia_fim, false) : 0,
                'situacao' => $c->situacao ?? '—',
                'situacao_label' => $situacoesConvenio[$c->situacao] ?? ucfirst(str_replace('_', ' ', (string) $c->situacao)),
            ];
        });

        // 5. Lógica de Exportação EXCEL (Dinâmica com todas as colunas)
        if ($request->acao == 'excel') {
            $headers = [];
            foreach ($colunasSelecionadas as $c) {
                $headers[$c] = $colunasDisponiveis[$c];
            }

            $dadosExcel = $dadosFormatados->map(function ($d) use ($colunasSelecionadas) {
                $valores = [
                    'numero' => $d->numero,
                    'numero_complementar' => $d->numero_complementar,
                    'objeto_convenio' => $d->objeto,
                    'obra_vinculada' => $d->obra_vinculada,
                    'numero_contrato' => $d->numero_contrato,
                    'vigencia_contrato' => $d->vigencia_contrato_data === '—'
                        ? '—'
                        : "{$d->vigencia_contrato_data} ({$d->vigencia_contrato_dias} dias)",
                    'concedente' => $d->concedente_sigla,
                    'valor_repasse' => $d->valor_repasse,
                    'contrapartida' => $d->contrapartida,
                    'valor_global' => $d->valor_global,
                    'entradas_financeiro' => $d->entradas,
                    'valor_pago_financeiro' => $d->valor_pago,
                    'saldo_em_conta' => $d->saldo_conta,
                    'valor_medido' => $d->valor_medido,
                    'saldo_convenio' => $d->saldo_convenio,
                    'vigencia' => $d->vigencia_conv_data === '—'
                        ? '—'
                        : "{$d->vigencia_conv_data} ({$d->vigencia_conv} dias)",
                    'situacao' => $d->situacao_label,
                ];

                $linha = [];

                foreach ($colunasSelecionadas as $coluna) {
                    $linha[$coluna] = $valores[$coluna] ?? '';
                }

                return (object) $linha;
            });

            return Excel::download(new ObrasExport($dadosExcel, $headers), 'relatorio_convenios.xlsx');
        }

        $viewData = [
            'dadosFormatados' => $dadosFormatados,
            'municipio' => $municipio,
            'colunasDisponiveis' => $colunasDisponiveis,
            'colunasSelecionadas' => $colunasSelecionadas,
            'concedentes' => Concedente::orderBy('sigla')->get(),
            'secretarias' => Secretaria::all(),
            'q' => $q,
            'esfera' => $esfera,
            'concedente_id' => $concedenteId,
            'situacao' => $situacao,
            'vigencia' => $vigencia,
            'vigencia_inicio' => $vigenciaInicio?->format('Y-m-d'),
            'vigencia_fim' => $vigenciaFim?->format('Y-m-d'),
            'situacoesConvenio' => $situacoesConvenio,
        ];

        if ($request->acao === 'pdf') {
            return $this->baixarPdf('relatorios.pdf.convenios', $viewData, 'relatorio-convenios.pdf');
        }

        return view('relatorios.convenios', $viewData);
    }

    public function fichaIndividualLicitacao(Request $request, $id)
    {
        $licitacao = \App\Models\Licitacao::with([
            'obras.secretaria',
            'participantes.agente',
            'lances.vinculoParticipante.agente',
            'lances.obra',
            'contratos.empresaParticipante.agente',
            'arquivos',
        ])->findOrFail($id);

        $municipio = Municipio::first();
        $valorEstimado = (float) $licitacao->valor_estimado;
        $valorHomologado = (float) $licitacao->valor_homologado;
        $economia = $valorEstimado - $valorHomologado;
        $viewData = compact('licitacao', 'municipio', 'valorEstimado', 'valorHomologado', 'economia');

        if ($request->input('acao') === 'pdf') {
            return $this->baixarPdf('relatorios.licitacao_individual', $viewData, 'licitacao-'.$licitacao->id.'.pdf', 'portrait');
        }

        return view('relatorios.licitacao_individual', $viewData);
    }

    public function relatorioConveniosPdf(Request $request)
    {
        $request->merge(['acao' => 'pdf']);

        return $this->relatorioConvenios($request);
    }

    public function relatorioContratos(Request $request)
    {
        // 1. Colunas disponíveis
        $colunasDisponiveis = [
            'numero' => 'Nº Contrato',
            'empresa' => 'Empresa Contratada',
            'objeto_obra' => 'Obra Principal',
            'vigencia' => 'Período Vigência',
            'prazo' => 'Prazo Restante',
            'valor_inicial' => 'V. Inicial',
            'valor_aditivos' => 'Aditivos',
            'valor_final' => 'V. Atualizado',
            'valor_medido' => 'V. Medido',
            'saldo' => 'Saldo a Medir',
            'situacao' => 'Status',
        ];

        $colunasSelecionadas = $request->input('colunas', array_keys($colunasDisponiveis));

        // 2. Query e Filtros
        $q = trim((string) $request->q);
        $statusFilter = $request->status;

        $query = Contrato::with(['empresaParticipante.agente', 'obra', 'medicoes', 'aditivos']);

        if ($q !== '') {
            $query->where(function ($qq) use ($q) {
                $qq->where('numero', 'like', "%{$q}%")
                    ->orWhereHas('empresaParticipante.agente', fn ($wa) => $wa->where('nome', 'like', "%{$q}%"))
                    ->orWhereHas('obra', fn ($wo) => $wo->where('objeto', 'like', "%{$q}%"));
            });
        }

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        // AQUI DEFINIMOS A VARIÁVEL $contratos QUE ESTAVA FALTANDO
        $contratos = $query->get();
        $municipio = Municipio::first();

        // 3. Processamento dos Dados (Garantindo o objeto 'raw')
        $dadosFormatados = $contratos->map(function ($c) {
            // Ajuste: usando valor_inicial ou valor_total dependendo do seu preenchimento
            $vInicial = (float) ($c->valor_inicial ?? $c->valor_total ?? 0);
            $vAditivos = (float) $c->aditivos->sum('acrescimo_global');
            $vFinal = $vInicial + $vAditivos;
            $vMedido = (float) $c->medicoes->sum('valor_medicao');

            $hoje = now();
            $statusNormalizado = strtolower((string) $c->status);
            $concluido = in_array($statusNormalizado, ['concluido', 'concluído', 'encerrado', 'finalizado'], true);
            $prazoRestante = !$concluido && $c->data_fim ? (int) $hoje->diffInDays($c->data_fim, false) : null;
            $empresa = $c->empresaParticipante?->agente ?? \App\Models\Agente::find($c->empresa_id);

            return (object) [
                'raw' => $c, // Permite acessar $d->raw->id no Blade
                'id' => $c->id,
                'numero' => $c->numero ?? '—',
                'empresa' => $empresa?->nome ?? '—',
                'objeto_obra' => $c->obra->objeto ?? '—',
                'data_inicio' => $c->data_inicio,
                'data_fim' => $c->data_fim,
                'prazo' => $prazoRestante,
                'valor_inicial' => $vInicial,
                'valor_aditivos' => $vAditivos,
                'valor_final' => $vFinal,
                'valor_medido' => $vMedido,
                'saldo' => $vFinal - $vMedido,
                'status' => $c->status,
            ];
        });

        // 4. Lógica de Exportação Excel
        if ($request->acao == 'excel') {
            $headers = [];
            foreach ($colunasSelecionadas as $col) {
                $headers[$col] = $colunasDisponiveis[$col];
            }

            $dadosExcel = $dadosFormatados->map(function ($d) use ($colunasSelecionadas) {
                $linha = [];
                foreach ($colunasSelecionadas as $coluna) {
                    $linha[$coluna] = match ($coluna) {
                        'vigencia' => ($d->data_inicio?->format('d/m/Y') ?? '—').' a '.($d->data_fim?->format('d/m/Y') ?? '—'),
                        'prazo' => $d->prazo === null ? 'Concluído' : $d->prazo.' dias',
                        'situacao' => $d->status,
                        default => $d->{$coluna} ?? '',
                    };
                }

                return (object) $linha;
            });

            return Excel::download(
                new ObrasExport($dadosExcel, $headers, 'RELATÓRIO DE CONTRATOS'),
                'relatorio_contratos.xlsx'
            );
        }

        // AQUI ENVIAMOS AS VARIÁVEIS PARA A VIEW
        $viewData = [
            'dadosFormatados' => $dadosFormatados,
            'contratos' => $contratos, // <--- Agora a variável existe na View
            'municipio' => $municipio,
            'colunasDisponiveis' => $colunasDisponiveis,
            'colunasSelecionadas' => $colunasSelecionadas,
            'q' => $q,
        ];

        if ($request->input('acao') === 'pdf') {
            return $this->baixarPdf('relatorios.contratos', $viewData, 'relatorio-contratos.pdf');
        }

        return view('relatorios.contratos', $viewData);
    }

    public function relatorioMedicoes(Request $request)
    {
        // 1. Colunas disponíveis
        $colunasDisponiveis = [
            'numero' => 'Nº Medição',
            'obra' => 'Obra',
            'contrato' => 'Nº Contrato',
            'competencia' => 'Competência',
            'periodo' => 'Período Medido',
            'valor_medicao' => 'V. Medido',
            'valor_pago' => 'V. Pago',
            'saldo_pagar' => 'Saldo a Pagar',
            'status' => 'Status',
        ];

        $colunasSelecionadas = $request->input('colunas', array_keys($colunasDisponiveis));

        // 2. Query com filtros
        $query = Medicao::with(['obra', 'contrato', 'pagamentos']);

        if ($request->filled('q')) {
            $q = $request->q;
            $query->whereHas('obra', fn ($wo) => $wo->where('objeto', 'like', "%{$q}%"))
                ->orWhere('numero', 'like', "%{$q}%");
        }

        if ($request->filled('f_status')) {
            $query->where('status_medicao', $request->f_status);
        }

        $medicoes = $query->orderByDesc('data_inicio')->get();
        $municipio = Municipio::first();

        // 3. Processamento dos Dados
        $dadosFormatados = $medicoes->map(function ($m) {
            $vMedido = (float) $m->valor_medicao;
            $vPago = (float) $m->pagamentos->sum('valor_pago');

            return (object) [
                'raw' => $m,
                'numero' => $m->numero.'ª Medição',
                'obra' => $m->obra->objeto ?? '—',
                'contrato' => $m->contrato->numero ?? '—',
                'competencia' => $m->competencia ?? '—',
                'periodo' => ($m->data_inicio ? $m->data_inicio->format('d/m/Y') : '--').' a '.($m->data_fim ? $m->data_fim->format('d/m/Y') : '--'),
                'valor_medicao' => $vMedido,
                'valor_pago' => $vPago,
                'saldo_pagar' => $vMedido - $vPago,
                'status' => $m->status_medicao,
            ];
        });

        // 4. Lógica de Exportação Excel
        if ($request->acao == 'excel') {
            $headers = [];
            foreach ($colunasSelecionadas as $col) {
                $headers[$col] = $colunasDisponiveis[$col];
            }

            $dadosExcel = $dadosFormatados->map(function ($d) use ($colunasSelecionadas) {
                $linha = [];
                foreach ($colunasSelecionadas as $col) {
                    $linha[$col] = $d->$col ?? '';
                }

                return (object) $linha;
            });

            return \Maatwebsite\Excel\Facades\Excel::download(
                new \App\Exports\ObrasExport($dadosExcel, $headers, 'RELATÓRIO DE MEDIÇÕES E PAGAMENTOS'),
                'relatorio_medicoes.xlsx'
            );
        }

        $viewData = [
            'dadosFormatados' => $dadosFormatados,
            'municipio' => $municipio,
            'colunasDisponiveis' => $colunasDisponiveis,
            'colunasSelecionadas' => $colunasSelecionadas,
        ];

        if ($request->input('acao') === 'pdf') {
            return $this->baixarPdf('relatorios.medicoes', $viewData, 'relatorio-medicoes.pdf');
        }

        return view('relatorios.medicoes', $viewData);
    }

    public function relatorioAgentes(Request $request)
    {
        // 1. Colunas disponíveis
        $colunasDisponiveis = [
            'tipo' => 'Tipo (PF/PJ)',
            'nome' => 'Nome / Razão Social',
            'documento' => 'CPF / CNPJ',
            'categoria' => 'Categoria / Ocupação',
            'contato' => 'E-mail / Telefone',
            'data_inicio' => 'Data Início',
            'status' => 'Status',
        ];

        $colunasSelecionadas = $request->input('colunas', array_keys($colunasDisponiveis));

        // 2. Query com Filtros
        $query = Agente::with('ocupacao');

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where('nome', 'like', "%{$q}%")
                ->orWhere('cpf', 'like', "%{$q}%")
                ->orWhere('cnpj', 'like', "%{$q}%");
        }

        if ($request->input('f_tipo') === 'pj') {
            $query->where('tipo', 'empresa');
        } elseif ($request->input('f_tipo') === 'pf') {
            $query->whereIn('tipo', ['servidor', 'contratado']);
        }

        if ($request->filled('f_status')) {
            $query->where('status', $request->f_status);
        }

        $agentes = $query->orderBy('nome')->get();
        $municipio = Municipio::first();

        // 3. Processamento dos Dados
        $dadosFormatados = $agentes->map(function ($a) {
            return (object) [
                'raw' => $a,
                'tipo' => $a->tipo === 'empresa' ? 'PJ' : 'PF',
                'nome' => $a->nome,
                'documento' => $a->tipo == 'pj' ? $a->cnpj : $a->cpf,
                'categoria' => $a->ocupacao->nome ?? $a->categoria ?? '—',
                'contato' => $a->email.($a->telefone ? ' | '.$a->telefone : ''),
                'data_inicio' => $a->data_inicio ? \Carbon\Carbon::parse($a->data_inicio)->format('d/m/Y') : '—',
                'status' => $a->status ?? 'Ativo',
            ];
        });

        // 4. Lógica de Exportação Excel
        if ($request->acao == 'excel') {
            $headers = [];
            foreach ($colunasSelecionadas as $col) {
                $headers[$col] = $colunasDisponiveis[$col];
            }

            $dadosExcel = $dadosFormatados->map(function ($d) use ($colunasSelecionadas) {
                $linha = [];
                foreach ($colunasSelecionadas as $col) {
                    $linha[$col] = $d->$col ?? '';
                }

                return (object) $linha;
            });

            return \Maatwebsite\Excel\Facades\Excel::download(
                new \App\Exports\ObrasExport($dadosExcel, $headers, 'RELATÓRIO DE AGENTES'),
                'relatorio_agentes.xlsx'
            );
        }

        $viewData = [
            'dadosFormatados' => $dadosFormatados,
            'municipio' => $municipio,
            'colunasDisponiveis' => $colunasDisponiveis,
            'colunasSelecionadas' => $colunasSelecionadas,
        ];

        if ($request->input('acao') === 'pdf') {
            return $this->baixarPdf('relatorios.agentes', $viewData, 'relatorio-agentes.pdf');
        }

        return view('relatorios.agentes', $viewData);

    }

    public function fichaIndividual(Request $request, $id)
    {
        // 1. DADOS CADASTRAIS, LOCALIZAÇÃO E VINCULAÇÕES
        $obra = Obra::with([
            'licitacao',
            'convenio',
            'secretaria',
            'tipoObra',
            'fonteRecurso',
            'enderecos', // ✅ Busca todos os endereços vinculados
            'demandas.responsavel', // ✅ Busca as demandas e quem as cadastrou
        ])->findOrFail($id);

        $municipio = Municipio::first();

        // 2. VINCULAÇÃO DE CONTRATO (LanceVencedor -> Contrato -> Empresa)
        $lanceVencedor = \App\Models\LanceParticipante::where('obra_id', $obra->id)
            ->whereNotNull('contrato_id')
            ->with([
                'vinculoParticipante.agente',
                'contrato.empresaParticipante.agente',
                'contrato.aditivos',
            ])
            ->first();

        $contratoObra = $lanceVencedor ? $lanceVencedor->contrato : null;
        $empresaContratada = $contratoObra?->empresaParticipante?->agente
            ?? $lanceVencedor?->vinculoParticipante?->agente
            ?? ($contratoObra?->empresa_id ? \App\Models\Agente::find($contratoObra->empresa_id) : null);

        // 3. CÁLCULOS FINANCEIROS (Vigências e Aditivos)
        $valorInicial = (float) ($obra->valor_contrato ?? 0);
        $valorAditivos = $contratoObra ? (float) $contratoObra->aditivos->sum('acrescimo_global') : 0;
        $valorTotalContrato = $valorInicial + $valorAditivos;

        // 4. MEDIÇÕES E PAGAMENTOS
        $medicoes = \App\Models\Medicao::where('obra_id', $obra->id)
            ->with('pagamentos')
            ->orderBy('numero', 'asc')
            ->get();

        $valorTotalMedido = (float) $medicoes->sum('valor_medicao');
        $valorTotalPago = (float) \App\Models\MedicaoPagamento::whereIn('medicao_id', $medicoes->pluck('id'))->sum('valor_pago');

        // 5. ARQUIVOS AGRUPADOS POR VÍNCULO (DNA da Obra)
        $medicoesIds = $medicoes->pluck('id');
        $todosArquivos = \App\Models\ArquivoProjeto::where(function ($q) use ($obra, $medicoesIds) {
            $q->where(function ($q1) use ($obra) {
                $q1->where('tag', 'Obra')->where('vinculo_id', $obra->id);
            });
            if ($obra->licitacao_id) {
                $q->orWhere(function ($q2) use ($obra) {
                    $q2->where('tag', 'Licitacao')->where('vinculo_id', $obra->licitacao_id);
                });
            }
            if ($obra->convenio_id) {
                $q->orWhere(function ($q3) use ($obra) {
                    $q3->where('tag', 'Convenio')->where('vinculo_id', $obra->convenio_id);
                });
            }
            if ($medicoesIds->isNotEmpty()) {
                $q->orWhere(function ($q4) use ($medicoesIds) {
                    $q4->where('tag', 'Medicao')->whereIn('vinculo_id', $medicoesIds);
                });
            }
        })->get();

        $viewData = compact(
            'obra', 'municipio', 'contratoObra', 'empresaContratada', 'medicoes',
            'valorTotalMedido', 'valorTotalPago', 'todosArquivos',
            'valorTotalContrato', 'valorAditivos'
        );

        if ($request->input('acao') === 'pdf') {
            return $this->baixarPdf('relatorios.pdf.obra_individual', $viewData, 'obra-'.$obra->id.'.pdf', 'portrait');
        }

        return view('relatorios.obra_individual', $viewData);
    }

    public function fichaIndividualContrato(Request $request, $id)
    {
        $contrato = \App\Models\Contrato::with([
            'empresa',            // Busca direto na tabela agentes
            'obra.convenio',      // Busca o objeto e o convênio via obra
            'licitacao',
            'aditivos.subtipo',
            'medicoes' => fn ($q) => $q->with('pagamentos')->orderBy('numero', 'asc'),
            'demandas.responsavel',
        ])->findOrFail($id);

        $municipio = \App\Models\Municipio::first();

        // ... cálculos de valores e arquivos (conforme códigos anteriores)
        // 2. BUSCA DE ARQUIVOS
        $arquivos = \App\Models\ArquivoProjeto::where(function ($q) use ($contrato) {
            $q->where(function ($q1) use ($contrato) {
                $q1->where('tag', 'contrato')->where('vinculo_id', $contrato->id);
            });
            if ($contrato->obra_id) {
                $q->orWhere(function ($q2) use ($contrato) {
                    $q2->where('tag', 'Obra')->where('vinculo_id', $contrato->obra_id);
                });
            }
        })->orderBy('created_at', 'desc')->get();

        // 3. CÁLCULOS FINANCEIROS
        $valorInicial = (float) ($contrato->valor_inicial ?? 0);
        $totalAditivos = (float) $contrato->aditivos->sum('acrescimo_global');
        $valorAtualizado = $valorInicial + $totalAditivos;
        $totalMedido = (float) $contrato->medicoes->sum('valor_medicao');
        $totalPago = (float) $contrato->medicoes->flatMap->pagamentos->sum('valor_pago');
        $saldoRemanescente = $valorAtualizado - $totalMedido;
        $percentualExecucao = $valorAtualizado > 0 ? ($totalMedido / $valorAtualizado) * 100 : 0;

        $viewData = compact(
            'contrato', 'municipio', 'arquivos', 'valorInicial',
            'totalAditivos', 'valorAtualizado', 'totalMedido', 'totalPago',
            'saldoRemanescente', 'percentualExecucao'
        );

        if ($request->input('acao') === 'pdf') {
            return $this->baixarPdf('relatorios.contrato_individual', $viewData, 'contrato-'.$contrato->id.'.pdf', 'portrait');
        }

        return view('relatorios.contrato_individual', $viewData);
    }

    public function fichaIndividualConvenio(Request $request, $id)
    {
        // 1. DADOS CADASTRAIS E VINCULAÇÕES COMPLETAS
        $convenio = \App\Models\Convenio::with([
            'concedente',
            'obras.licitacao',
            'aditivos',
            'financeiros.conta', // Histórico financeiro
            'cronogramas',       // Cronograma de metas
            'numeracoes',        // Registros e códigos (Siconv, etc)
            'links',             // Links externos
            'demandas.responsavel',
        ])->findOrFail($id);

        $municipio = \App\Models\Municipio::first();

        // 2. BUSCA DE TODOS OS ARQUIVOS VINCULADOS (Agrupados por Tag)
        $obrasIds = $convenio->obras->pluck('id');
        $todosArquivos = \App\Models\ArquivoProjeto::where(function ($q) use ($convenio, $obrasIds) {
            $q->where(function ($q1) use ($convenio) {
                $q1->where('tag', 'Convenio')->where('vinculo_id', $convenio->id);
            });
            if ($obrasIds->isNotEmpty()) {
                $q->orWhere(function ($q2) use ($obrasIds) {
                    $q2->where('tag', 'Obra')->whereIn('vinculo_id', $obrasIds);
                });
            }
        })->get();

        // 3. LICITAÇÕES ÚNICAS VIA OBRAS
        $licitacoesIds = $convenio->obras->pluck('licitacao_id')->filter()->unique();
        $licitacoes = \App\Models\Licitacao::whereIn('id', $licitacoesIds)->get();

        // 4. CÁLCULOS FINANCEIROS
        $valorRepasse = (float) $convenio->valor_repasse;
        $valorContrapartida = (float) $convenio->contrapartida;
        $valorTotalOriginal = (float) $convenio->valor_global;
        $valorTotalAtualizado = $convenio->valor_global_efetivo;

        $viewData = compact(
            'convenio', 'municipio', 'todosArquivos', 'valorRepasse',
            'valorContrapartida', 'valorTotalOriginal', 'valorTotalAtualizado', 'licitacoes'
        );

        if ($request->input('acao') === 'pdf') {
            return Pdf::loadView('relatorios.convenio_individual', $viewData)
                ->setPaper('a4', 'portrait')
                ->download('convenio-'.$convenio->id.'.pdf');
        }

        return view('relatorios.convenio_individual', $viewData);

    }

    private function baixarPdf(string $view, array $viewData, string $arquivo, string $orientacao = 'landscape')
    {
        return Pdf::loadView($view, $viewData)
            ->setPaper('a4', $orientacao)
            ->download($arquivo);
    }
}
