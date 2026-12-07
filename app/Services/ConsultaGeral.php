<?php

namespace App\Services;

use App\Models\Contrato;
use App\Models\Convenio;
use App\Models\Licitacao;
use App\Models\Medicao;
use App\Models\Obra;
use Illuminate\Database\Eloquent\Collection as Lista;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Consulta geral: lista obras, projetos, convenios, licitacoes, contratos e medicoes
 * e monta, para um item escolhido, tudo o que esta ligado a ele.
 *
 * Ligacoes usadas (as mesmas do sistema):
 *   obra.convenio_id, obra.licitacao_id, contrato.obra_id, contrato.licitacao_id,
 *   medicao.contrato_id, medicao.obra_id, medicao -> pagamentos.
 * Projeto = obra com VProjeto = 'S' (ainda so no papel).
 */
class ConsultaGeral
{
    public const TIPOS = [
        'obra'      => ['nome' => 'Obras',      'icone' => 'ri-building-2-line',     'cor' => 'primary', 'um' => 'Obra',      'dica' => 'Procure a obra pelo nome ou pela secretaria'],
        'projeto'   => ['nome' => 'Projetos',   'icone' => 'ri-draft-line',          'cor' => 'warning', 'um' => 'Projeto',   'dica' => 'Procure o projeto pelo nome'],
        'convenio'  => ['nome' => 'Convênios',  'icone' => 'ri-hand-coin-line',      'cor' => 'success', 'um' => 'Convênio',  'dica' => 'Procure pelo número, objeto ou por quem paga'],
        'licitacao' => ['nome' => 'Licitações', 'icone' => 'ri-auction-line',        'cor' => 'info',    'um' => 'Licitação', 'dica' => 'Procure pelo número ou pelo objeto'],
        'contrato'  => ['nome' => 'Contratos',  'icone' => 'ri-file-text-line',      'cor' => 'danger',  'um' => 'Contrato',  'dica' => 'Procure pelo número ou pela empresa'],
        'medicao'   => ['nome' => 'Medições',   'icone' => 'ri-ruler-2-line',        'cor' => 'secondary', 'um' => 'Medição',   'dica' => 'Procure pela obra ou pela competência'],
    ];

    /** Coluna de data usada nos filtros de periodo (data inicio / data fim). */
    public const DATA = [
        'obra' => 'data_inicio', 'projeto' => 'data_inicio', 'convenio' => 'vigencia_inicio',
        'licitacao' => 'data_abertura', 'contrato' => 'data_inicio', 'medicao' => 'data_inicio',
    ];

    public const ETAPAS = ['Projeto', 'Dinheiro garantido', 'Licitação', 'Empresa contratada', 'Em obra', 'Concluída'];

    /* ===================== LISTA ===================== */

    public function lista(string $tipo, string $busca, array $f = [], int $porPagina = 25): LengthAwarePaginator
    {
        $p = $this->consulta($tipo, $busca, $f)->paginate($porPagina);
        $p->setCollection($p->getCollection()->map(fn ($m) => $this->linha($tipo, $m)));
        return $p;
    }

    /** A linha (titulo, situacao, valor...) de qualquer item. */
    public function linha(string $tipo, $m): array
    {
        return match ($tipo) {
            'obra', 'projeto' => $this->linhaObra($m),
            'convenio' => $this->linhaConvenio($m),
            'licitacao' => $this->linhaLicitacao($m),
            'contrato' => $this->linhaContrato($m),
            default => $this->linhaMedicao($m),
        };
    }

    /** Ids das obras ligadas aos itens que a consulta (tipo + busca + filtros) encontra. */
    public function idsObrasDaConsulta(string $tipo, string $busca, array $f): array
    {
        $q = $this->consulta($tipo, $busca, $f)->reorder();
        switch ($tipo) {
            case 'obra':
            case 'projeto':
                return $q->pluck('id')->all();
            case 'convenio':
                return Obra::whereIn('convenio_id', $q->pluck('id'))->pluck('id')->all();
            case 'licitacao':
                return Obra::whereIn('licitacao_id', $q->pluck('id'))->pluck('id')->all();
            case 'contrato':
                $cts = $q->get(['id', 'obra_id', 'licitacao_id']);
                return Obra::whereIn('id', $cts->pluck('obra_id')->filter())
                    ->orWhereIn('licitacao_id', $cts->whereNull('obra_id')->pluck('licitacao_id')->filter())
                    ->pluck('id')->all();
            default:
                $meds = $q->with('contrato:id,obra_id')->get(['id', 'obra_id', 'contrato_id']);
                return $meds->map(fn ($m) => $m->obra_id ?: $m->contrato?->obra_id)->filter()->unique()->values()->all();
        }
    }

    /** A consulta (com busca e filtros) de um tipo, ainda sem paginar. */
    public function consulta(string $tipo, string $busca, array $f = [])
    {
        $b = trim($busca);
        $f = array_filter($f, fn ($v) => $v !== null && $v !== '');
        $like = '%' . $b . '%';

        switch ($tipo) {
            case 'projeto':
            case 'obra':
                $q = Obra::with(['secretaria', 'tipoObra', 'medicoes.pagamentos']);
                $tipo === 'projeto'
                    ? $q->where('VProjeto', 'S')
                    : $q->where(fn ($w) => $w->where('VProjeto', '!=', 'S')->orWhereNull('VProjeto'));
                if ($b !== '') {
                    $q->where(fn ($w) => $w->where('objeto', 'like', $like)
                        ->orWhereHas('secretaria', fn ($s) => $s->where('nome', 'like', $like)));
                }
                if (isset($f['situacao'])) $q->where('situacao', $f['situacao']);
                if (isset($f['secretaria'])) $q->where('secretaria_id', $f['secretaria']);
                if (isset($f['dinheiro'])) $f['dinheiro'] === 'com' ? $q->whereNotNull('convenio_id') : $q->whereNull('convenio_id');
                $this->periodo($q, $tipo, $f);
                return $q->orderBy('objeto');

            case 'convenio':
                $q = Convenio::with('concedente');
                if ($b !== '') {
                    $q->where(fn ($w) => $w->where('numero', 'like', $like)
                        ->orWhere('objeto_resumido', 'like', $like)
                        ->orWhereHas('concedente', fn ($c) => $c->where('descricao', 'like', $like)->orWhere('sigla', 'like', $like)));
                }
                if (isset($f['situacao'])) $q->where('situacao', $f['situacao']);
                if (isset($f['concedente'])) $q->where('concedente_id', $f['concedente']);
                $this->periodo($q, $tipo, $f);
                return $q->orderByDesc('id');

            case 'licitacao':
                $q = Licitacao::query();
                if ($b !== '') {
                    $q->where(fn ($w) => $w->where('numero_processo', 'like', $like)
                        ->orWhere('objeto', 'like', $like)
                        ->orWhere('modalidade', 'like', $like));
                }
                if (isset($f['situacao'])) $q->where(fn ($w) => $w->where('status', $f['situacao'])->orWhere(fn ($x) => $x->whereNull('status')->where('situacao', $f['situacao'])));
                if (isset($f['modalidade'])) $q->where('modalidade', $f['modalidade']);
                $this->periodo($q, $tipo, $f);
                return $q->orderByDesc('id');

            case 'contrato':
                $q = Contrato::with(['empresaParticipante.agente', 'obra']);
                if ($b !== '') {
                    $q->where(fn ($w) => $w->where('numero', 'like', $like)
                        ->orWhereHas('empresaParticipante.agente', fn ($a) => $a->where('nome', 'like', $like))
                        ->orWhereHas('obra', fn ($o) => $o->where('objeto', 'like', $like)));
                }
                if (isset($f['situacao'])) $q->where('status', $f['situacao']);
                $this->periodo($q, $tipo, $f);
                return $q->orderByDesc('id');

            case 'medicao':
            default:
                $q = Medicao::with(['obra', 'contrato.empresaParticipante.agente', 'pagamentos']);
                if ($b !== '') {
                    $q->where(fn ($w) => $w->where('competencia', 'like', $like)
                        ->orWhere('numero', 'like', $like)
                        ->orWhereHas('obra', fn ($o) => $o->where('objeto', 'like', $like)));
                }
                if (($f['pagamento'] ?? '') === 'com') $q->whereHas('pagamentos');
                if (($f['pagamento'] ?? '') === 'sem') $q->whereDoesntHave('pagamentos');
                $this->periodo($q, $tipo, $f);
                return $q->orderByDesc('id');
        }
    }

    /** Os filtros de cada tipo: [campo => [rotulo, [valor => texto]]]. */
    public function filtros(string $tipo): array
    {
        $lista = fn ($valores) => collect($valores)->filter()->unique()->sort()->mapWithKeys(fn ($v) => [$v => $v])->all();
        $todos = fn (string $rotulo, array $opcoes) => [$rotulo, $opcoes];
        try {
            switch ($tipo) {
                case 'obra':
                case 'projeto':
                    $base = Obra::query();
                    $tipo === 'projeto' ? $base->where('VProjeto', 'S') : $base->where(fn ($w) => $w->where('VProjeto', '!=', 'S')->orWhereNull('VProjeto'));
                    return [
                        'situacao' => $todos('Situação', $lista((clone $base)->distinct()->pluck('situacao'))),
                        'secretaria' => $todos('Secretaria', \App\Models\Secretaria::orderBy('nome')->pluck('nome', 'id')->all()),
                        'dinheiro' => $todos('Convênio', ['com' => 'Com convênio', 'sem' => 'Sem convênio']),
                    ];
                case 'convenio':
                    return [
                        'situacao' => $todos('Situação', $lista(Convenio::distinct()->pluck('situacao'))),
                        'concedente' => $todos('Quem paga', \App\Models\Concedente::whereIn('id', Convenio::distinct()->pluck('concedente_id')->filter())->orderBy('descricao')->pluck('descricao', 'id')->all()),
                    ];
                case 'licitacao':
                    return [
                        'situacao' => $todos('Situação', $lista(Licitacao::distinct()->pluck('status')->merge(Licitacao::whereNull('status')->distinct()->pluck('situacao')))),
                        'modalidade' => $todos('Modalidade', $lista(Licitacao::distinct()->pluck('modalidade'))),
                    ];
                case 'contrato':
                    return ['situacao' => $todos('Situação', collect($lista(Contrato::distinct()->pluck('status')))->map(fn ($v) => ucfirst($v))->all())];
                case 'medicao':
                    return ['pagamento' => $todos('Pagamento', ['sem' => 'A pagar (sem pagamento)', 'com' => 'Com pagamento'])];
            }
        } catch (\Throwable $e) {}
        return [];
    }

    /** Quantos itens de cada tipo existem na base (para os cards do topo). */
    public function contagem(): array
    {
        $projetos = Obra::where('VProjeto', 'S')->count();
        return [
            'obra' => Obra::count() - $projetos,
            'projeto' => $projetos,
            'convenio' => Convenio::count(),
            'licitacao' => Licitacao::count(),
            'contrato' => Contrato::count(),
            'medicao' => Medicao::count(),
        ];
    }

    /* ===================== FICHA (um item e seus vinculos) ===================== */

    /** Devolve null se o item nao existir (ou for de outra base). */
    public function ficha(string $tipo, int $id): ?array
    {
        $obras = collect();
        $convenios = collect();
        $licitacoes = collect();
        $contratos = collect();
        $medicoes = collect();

        switch ($tipo) {
            case 'obra':
            case 'projeto':
                $item = Obra::find($id);
                if (! $item) return null;
                $tipo = $item->VProjeto === 'S' ? 'projeto' : 'obra';
                $linha = $this->linhaObra($item);
                $this->expandirObras(collect([$item]), $convenios, $licitacoes, $contratos, $medicoes);
                break;

            case 'convenio':
                $item = Convenio::with('concedente')->find($id);
                if (! $item) return null;
                $linha = $this->linhaConvenio($item);
                $obras = $item->obras()->get();
                $this->expandirObras($obras, $convenios, $licitacoes, $contratos, $medicoes);
                $convenios = collect();
                break;

            case 'licitacao':
                $item = Licitacao::find($id);
                if (! $item) return null;
                $linha = $this->linhaLicitacao($item);
                $obras = $item->obras()->get();
                $this->expandirObras($obras, $convenios, $licitacoes, $contratos, $medicoes);
                $contratos = $contratos->merge($item->contratos()->get())->unique('id');
                $medicoes = $medicoes->merge(Medicao::whereIn('contrato_id', $contratos->pluck('id'))->get())->unique('id');
                $licitacoes = collect();
                break;

            case 'contrato':
                $item = Contrato::with(['empresaParticipante.agente', 'obra', 'licitacao'])->find($id);
                if (! $item) return null;
                $linha = $this->linhaContrato($item);
                $obras = $item->obra ? collect([$item->obra]) : ($item->licitacao_id ? Obra::where('licitacao_id', $item->licitacao_id)->get() : collect());
                $licitacoes = $item->licitacao ? collect([$item->licitacao]) : $obras->pluck('licitacao')->filter();
                $convenios = $obras->pluck('convenio')->filter();
                $medicoes = $item->medicoes()->get();
                break;

            case 'medicao':
                $item = Medicao::with(['obra', 'contrato.obra', 'contrato.licitacao', 'contrato.empresaParticipante.agente', 'pagamentos'])->find($id);
                if (! $item) return null;
                $linha = $this->linhaMedicao($item);
                $contratos = $item->contrato ? collect([$item->contrato]) : collect();
                $obra = $item->obra ?: $item->contrato?->obra;
                $obras = $obra ? collect([$obra]) : collect();
                $lic = $item->contrato?->licitacao ?: $obra?->licitacao;
                $licitacoes = $lic ? collect([$lic]) : collect();
                $convenios = $obras->pluck('convenio')->filter();
                break;

            default:
                return null;
        }

        $convenios = $this->limpa($convenios);
        $licitacoes = $this->limpa($licitacoes);
        $contratos = $this->limpa($contratos);
        $medicoes = $this->limpa($medicoes);
        $obras = $this->limpa($obras);
        $contratos->loadMissing('empresaParticipante.agente', 'obra');
        $medicoes->loadMissing('pagamentos', 'obra');
        $convenios->loadMissing('concedente');

        // Numeros: valor do item, ja pago e falta pagar
        $medsDoItem = $tipo === 'medicao' ? collect([$item]) : $medicoes;
        $pago = (float) $medsDoItem->sum(fn ($m) => $m->pagamentos->sum('valor_pago'));
        if ($tipo === 'medicao') {
            $base = (float) $item->valor_medicao;
        } elseif ($tipo === 'contrato') {
            $base = $this->valorContrato($item);
        } else {
            $base = (float) $contratos->sum(fn ($c) => $this->valorContrato($c));
        }
        $numeros = [
            ['rotulo' => $this->rotuloValor($tipo), 'valor' => $linha['valor']],
            ['rotulo' => 'Já pago', 'valor' => $pago],
            ['rotulo' => 'Falta pagar', 'valor' => $base > 0 ? max(0, $base - $pago) : null],
        ];

        // Etapa: a da propria obra, ou a da obra mais adiantada ligada ao item
        $obrasDaEtapa = in_array($tipo, ['obra', 'projeto']) ? collect([$item]) : $obras;
        $etapa = $obrasDaEtapa->isEmpty() ? null : $obrasDaEtapa->map(fn ($o) => $this->etapaObra($o))->max();

        // A historia: perguntas simples e as respostas
        $obrasLinhas = $obras->map(fn ($o) => $this->linhaObra($o));
        $historia = [];
        if (! in_array($tipo, ['obra', 'projeto'])) {
            $historia[] = $this->pergunta(
                in_array($tipo, ['convenio', 'licitacao']) ? 'Obras e projetos' : 'Obra',
                $obrasLinhas,
                in_array($tipo, ['convenio', 'licitacao']) ? 'Nenhuma obra ligada ainda' : 'Não está ligado a uma obra'
            );
        }
        if ($tipo !== 'convenio') {
            $semConvenio = 'Sem convênio: recurso próprio ou ainda não informado';
            if (in_array($tipo, ['obra', 'projeto']) && $item->fonteRecurso) {
                $semConvenio = 'Sem convênio · fonte: ' . $item->fonteRecurso->descricao;
            }
            $historia[] = $this->pergunta('De onde vem o dinheiro', $convenios->map(fn ($c) => $this->linhaConvenio($c)), $semConvenio);
        }
        if ($tipo !== 'licitacao') {
            $historia[] = $this->pergunta('Como a empresa foi escolhida', $licitacoes->map(fn ($l) => $this->linhaLicitacao($l)), 'Ainda não tem licitação');
        }
        if ($tipo !== 'contrato') {
            $historia[] = $this->pergunta('Empresa contratada', $contratos->map(fn ($c) => $this->linhaContrato($c)), 'Ainda não tem empresa contratada');
        }
        if ($tipo !== 'medicao') {
            $historia[] = $this->pergunta('Medições e pagamentos', $medicoes->map(fn ($m) => $this->linhaMedicao($m)), 'Nenhuma medição ainda');
        }

        return [
            'tipo'     => $tipo,
            'tipoNome' => self::TIPOS[$tipo]['um'],
            'artigo'   => in_array($tipo, ['obra', 'licitacao', 'medicao']) ? 'a esta' : 'a este',
            'item'     => $linha,
            'etapa'    => $etapa,
            'numeros'  => $numeros,
            'historia' => $historia,
            'temObras' => in_array($tipo, ['obra', 'projeto']) || $obras->isNotEmpty(),
        ];
    }

    /**
     * A partir de obras: convenios, licitacoes, contratos (da obra, ou da licitacao sem obra definida)
     * e medicoes (dos contratos ou da propria obra).
     */
    private function expandirObras(Collection $obras, Collection &$convenios, Collection &$licitacoes, Collection &$contratos, Collection &$medicoes): void
    {
        if ($obras->isEmpty()) return;
        $obras = $this->limpa($obras);
        $obras->loadMissing('convenio', 'licitacao');
        $ids = $obras->pluck('id');
        $lics = $obras->pluck('licitacao_id')->filter()->unique();

        $convenios = $convenios->merge($obras->pluck('convenio')->filter());
        $licitacoes = $licitacoes->merge($obras->pluck('licitacao')->filter());
        $cts = Contrato::where(function ($w) use ($ids, $lics) {
            $w->whereIn('obra_id', $ids);
            if ($lics->isNotEmpty()) {
                $w->orWhere(fn ($x) => $x->whereNull('obra_id')->whereIn('licitacao_id', $lics));
            }
        })->get();
        $contratos = $contratos->merge($cts);
        $medicoes = $medicoes->merge(Medicao::where(function ($w) use ($ids, $cts) {
            $w->whereIn('obra_id', $ids);
            if ($cts->isNotEmpty()) $w->orWhereIn('contrato_id', $cts->pluck('id'));
        })->get());
    }

    /** Tira vazios e repetidos e devolve uma colecao do Eloquent (para poder usar loadMissing). */
    private function limpa($itens): Lista
    {
        return new Lista(collect($itens)->filter()->unique(fn ($m) => $m->getKey())->values()->all());
    }

    /**
     * Filtro de periodo (data inicio / data fim): entra o item que TEVE MOVIMENTO no periodo,
     * nao so o que comecou nele. Ex.: obra de janeiro com medicao, pagamento ou aditivo
     * cadastrado em novembro entra no filtro de novembro.
     */
    private function periodo($q, string $tipo, array $f): void
    {
        $de = (! empty($f['de']) && strtotime($f['de'])) ? $f['de'] : null;
        $ate = (! empty($f['ate']) && strtotime($f['ate'])) ? $f['ate'] : null;
        if (! $de && ! $ate) return;

        $pagamentos = ['medicao_pagamentos', ['data_pagamento', 'created_at'], []];
        $medicoes = ['medicoes', ['data_inicio', 'data_fim', 'created_at'], ['pagamentos' => $pagamentos]];
        $aditivos = ['contrato_aditivos', ['data_assinatura', 'created_at'], []];
        $contratos = ['contratos', ['data_inicio', 'created_at'], ['aditivos' => $aditivos, 'medicoes' => $medicoes]];
        $obras = ['obras', ['data_inicio', 'created_at'], ['medicoes' => $medicoes, 'contratos' => $contratos]];

        $arvore = match ($tipo) {
            'obra', 'projeto' => $obras,
            'convenio' => ['convenios', ['vigencia_inicio', 'created_at'], [
                'aditivos' => ['convenio_aditivos', ['data_assinatura', 'created_at'], []],
                'obras' => $obras,
            ]],
            'licitacao' => ['licitacoes', ['data_abertura', 'data_homologacao', 'created_at'], ['contratos' => $contratos]],
            'contrato' => $contratos,
            default => $medicoes,
        };

        $q->where(fn ($w) => $this->movimento($w, $arvore, $de, $ate));
    }

    /** Monta: (alguma data da tabela no periodo) OU (algum filho com movimento no periodo). */
    private function movimento($w, array $no, ?string $de, ?string $ate): void
    {
        [$tabela, $colunas, $filhos] = $no;
        foreach ($this->colunasQueExistem($tabela, $colunas) as $c) {
            $w->orWhere(function ($x) use ($tabela, $c, $de, $ate) {
                if ($de) $x->whereDate("$tabela.$c", '>=', $de);
                if ($ate) $x->whereDate("$tabela.$c", '<=', $ate);
            });
        }
        foreach ($filhos as $relacao => $filho) {
            $w->orWhereHas($relacao, fn ($x) => $x->where(fn ($y) => $this->movimento($y, $filho, $de, $ate)));
        }
    }

    private array $colunasCache = [];

    private function colunasQueExistem(string $tabela, array $colunas): array
    {
        try {
            $existentes = $this->colunasCache[$tabela] ??= \Illuminate\Support\Facades\Schema::getColumnListing($tabela);
        } catch (\Throwable $e) {
            return [];
        }
        return array_values(array_intersect($colunas, $existentes));
    }

    private function pergunta(string $pergunta, Collection $itens, string $vazio): array
    {
        return ['pergunta' => $pergunta, 'itens' => $itens->values()->all(), 'vazio' => $vazio];
    }

    private function rotuloValor(string $tipo): string
    {
        return [
            'obra' => 'Valor da obra', 'projeto' => 'Valor previsto', 'convenio' => 'Valor do convênio',
            'licitacao' => 'Valor da licitação', 'contrato' => 'Valor do contrato', 'medicao' => 'Valor da medição',
        ][$tipo];
    }

    /* ===================== RELATORIO GERAL ===================== */

    /**
     * Relatorio de um tipo que nao e obra (convenios, licitacoes, contratos, medicoes):
     * os itens da lista (com os mesmos filtros) em tabela, com totais e resumo.
     * Devolve: titulo, subtitulo, colunas [rotulo => num?], linhas, totais, resumo, movimentos (so medicoes).
     */
    public function relatorioDoTipo(string $tipo, string $busca, array $f): array
    {
        $R = fn ($v) => self::dinheiro($v === null ? null : (float) $v);
        $d = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d/m/Y') : '—';
        $q = $this->consulta($tipo, $busca, $f);

        switch ($tipo) {
            case 'convenio':
                $itens = $q->with(['concedente', 'obras.medicoes.pagamentos'])->get();
                $linhas = $itens->map(function ($c) use ($R, $d) {
                    $pago = (float) $c->obras->flatMap->medicoes->sum(fn ($m) => $m->pagamentos->sum('valor_pago'));
                    return ['_pago' => $pago, 'cols' => [
                        $this->linhaConvenio($c)['titulo'],
                        $c->concedente?->descricao ?: '—',
                        $this->linhaConvenio($c)['situacao'],
                        $d($c->vigencia_inicio) . ' a ' . $d($c->vigencia_fim),
                        $c->obras->pluck('objeto')->map(fn ($o) => \Illuminate\Support\Str::limit($o, 60))->implode('; ') ?: 'Nenhuma obra ligada',
                        $R($c->valor_global), $R($c->valor_repasse), $R($c->contrapartida), $R($pago),
                    ]];
                });
                return [
                    'titulo' => 'Relatório de convênios',
                    'subtitulo' => 'Cada convênio com quem paga, a vigência, as obras ligadas e o que já foi pago nelas',
                    'colunas' => ['Convênio' => 0, 'Quem paga' => 0, 'Situação' => 0, 'Vigência' => 0, 'Obras ligadas' => 0, 'Valor global' => 1, 'Repasse' => 1, 'Contrapartida' => 1, 'Já pago nas obras' => 1],
                    'linhas' => $linhas->pluck('cols')->all(),
                    'totais' => [5 => $R($itens->sum('valor_global')), 6 => $R($itens->sum('valor_repasse')), 7 => $R($itens->sum('contrapartida')), 8 => $R($linhas->sum('_pago'))],
                    'resumo' => [
                        ['rotulo' => 'Convênios', 'valor' => (string) $itens->count()],
                        ['rotulo' => 'Valor global', 'valor' => $R($itens->sum('valor_global'))],
                        ['rotulo' => 'Repasse', 'valor' => $R($itens->sum('valor_repasse'))],
                        ['rotulo' => 'Contrapartida', 'valor' => $R($itens->sum('contrapartida'))],
                        ['rotulo' => 'Já pago nas obras', 'valor' => $R($linhas->sum('_pago'))],
                    ],
                    'porSituacao' => $itens->map(fn ($c) => $this->linhaConvenio($c)['situacao'])->countBy()->sortDesc(),
                    'movimentos' => null,
                ];

            case 'licitacao':
                $itens = $q->with(['obras', 'contratos.empresaParticipante.agente'])->get();
                $est = (float) $itens->sum('valor_estimado');
                $hom = (float) $itens->sum('valor_homologado');
                return [
                    'titulo' => 'Relatório de licitações',
                    'subtitulo' => 'Cada licitação com o objeto, a situação, as obras e a empresa contratada',
                    'colunas' => ['Licitação' => 0, 'Objeto' => 0, 'Situação' => 0, 'Abertura' => 0, 'Obras' => 0, 'Empresa' => 0, 'Estimado' => 1, 'Homologado' => 1],
                    'linhas' => $itens->map(fn ($l) => [
                        $this->linhaLicitacao($l)['titulo'],
                        \Illuminate\Support\Str::limit((string) $l->objeto, 90) ?: '—',
                        $this->linhaLicitacao($l)['situacao'],
                        $d($l->data_abertura),
                        $l->obras->pluck('objeto')->map(fn ($o) => \Illuminate\Support\Str::limit($o, 50))->implode('; ') ?: '—',
                        $l->contratos->map(fn ($c) => $this->nomeEmpresa($c))->filter()->unique()->implode(', ') ?: 'Ainda não contratada',
                        $R($l->valor_estimado), $R($l->valor_homologado),
                    ])->all(),
                    'totais' => [6 => $R($est), 7 => $R($hom)],
                    'resumo' => [
                        ['rotulo' => 'Licitações', 'valor' => (string) $itens->count()],
                        ['rotulo' => 'Valor estimado', 'valor' => $R($est)],
                        ['rotulo' => 'Valor homologado', 'valor' => $R($hom)],
                        ['rotulo' => 'Economia', 'valor' => $R($hom > 0 ? max(0, $est - $hom) : 0)],
                        ['rotulo' => 'Com empresa contratada', 'valor' => (string) $itens->filter(fn ($l) => $l->contratos->isNotEmpty())->count()],
                    ],
                    'porSituacao' => $itens->map(fn ($l) => $this->linhaLicitacao($l)['situacao'])->countBy()->sortDesc(),
                    'movimentos' => null,
                ];

            case 'contrato':
                $itens = $q->with(['obra', 'empresaParticipante.agente', 'medicoes.pagamentos'])->get();
                $linhas = $itens->map(function ($c) use ($R, $d) {
                    $valor = $this->valorContrato($c);
                    $medido = (float) $c->medicoes->sum('valor_medicao');
                    $pago = (float) $c->medicoes->sum(fn ($m) => $m->pagamentos->sum('valor_pago'));
                    return ['_v' => $valor, '_m' => $medido, '_p' => $pago, 'cols' => [
                        $this->nomeEmpresa($c) ?: '—',
                        $c->numero ?: '#' . $c->id,
                        \Illuminate\Support\Str::limit((string) $c->obra?->objeto, 70) ?: '—',
                        $this->linhaContrato($c)['situacao'],
                        $d($c->data_inicio) . ' a ' . $d($c->data_fim),
                        $R($valor), $R($medido), $R($pago), $R(max(0, $valor - $pago)),
                    ]];
                });
                return [
                    'titulo' => 'Relatório de contratos',
                    'subtitulo' => 'Cada contrato com a empresa, a obra, a vigência e quanto já foi medido e pago',
                    'colunas' => ['Empresa' => 0, 'Contrato' => 0, 'Obra' => 0, 'Situação' => 0, 'Vigência' => 0, 'Valor' => 1, 'Medido' => 1, 'Pago' => 1, 'Falta pagar' => 1],
                    'linhas' => $linhas->pluck('cols')->all(),
                    'totais' => [5 => $R($linhas->sum('_v')), 6 => $R($linhas->sum('_m')), 7 => $R($linhas->sum('_p')), 8 => $R(max(0, $linhas->sum('_v') - $linhas->sum('_p')))],
                    'resumo' => [
                        ['rotulo' => 'Contratos', 'valor' => (string) $itens->count()],
                        ['rotulo' => 'Valor contratado', 'valor' => $R($linhas->sum('_v'))],
                        ['rotulo' => 'Medido', 'valor' => $R($linhas->sum('_m'))],
                        ['rotulo' => 'Pago', 'valor' => $R($linhas->sum('_p'))],
                        ['rotulo' => 'Falta pagar', 'valor' => $R(max(0, $linhas->sum('_v') - $linhas->sum('_p')))],
                    ],
                    'porSituacao' => $itens->map(fn ($c) => $this->linhaContrato($c)['situacao'])->countBy()->sortDesc(),
                    'movimentos' => null,
                ];

            case 'medicao':
            default:
                $itens = $q->with(['obra', 'contrato.empresaParticipante.agente', 'pagamentos'])->get();
                $linhas = $itens->map(function ($m) use ($R, $d) {
                    $valor = (float) $m->valor_medicao;
                    $pago = (float) $m->pagamentos->sum('valor_pago');
                    return ['_v' => $valor, '_p' => $pago, 'cols' => [
                        $this->linhaMedicao($m)['titulo'],
                        \Illuminate\Support\Str::limit((string) ($m->obra?->objeto ?: $m->contrato?->obra?->objeto), 70) ?: '—',
                        $m->contrato ? ($this->nomeEmpresa($m->contrato) ?: 'Contrato ' . $m->contrato->numero) : '—',
                        $d($m->data_inicio) . ' a ' . $d($m->data_fim),
                        $this->linhaMedicao($m)['situacao'],
                        $R($valor), $R($pago), $R(max(0, $valor - $pago)),
                    ]];
                });
                $movimentos = $itens->flatMap(fn ($m) => $m->pagamentos->map(fn ($p) => [
                    'data' => $p->data_pagamento, 'medicao' => $this->linhaMedicao($m)['titulo'],
                    'obra' => \Illuminate\Support\Str::limit((string) $m->obra?->objeto, 60) ?: '—',
                    'tipo' => $p->tipo_pagamento ?: '—', 'status' => $p->status_pagamento ?: '—', 'valor' => (float) $p->valor_pago,
                ]))->sortByDesc(fn ($x) => $x['data'] ? $x['data']->format('Y-m-d') : '')->values()
                    ->map(fn ($x) => [$d($x['data']), $x['medicao'], $x['obra'], $x['tipo'], $x['status'], $R($x['valor'])]);
                $pendentes = $linhas->filter(fn ($l) => $l['_v'] - $l['_p'] > 0.009);
                return [
                    'titulo' => 'Relatório de medições e pagamentos',
                    'subtitulo' => 'Cada medição com a obra, a empresa, o valor, o que já foi pago e o que está pendente',
                    'colunas' => ['Medição' => 0, 'Obra' => 0, 'Empresa' => 0, 'Período' => 0, 'Situação' => 0, 'Valor' => 1, 'Pago' => 1, 'Pendente' => 1],
                    'linhas' => $linhas->pluck('cols')->all(),
                    'totais' => [5 => $R($linhas->sum('_v')), 6 => $R($linhas->sum('_p')), 7 => $R(max(0, $linhas->sum('_v') - $linhas->sum('_p')))],
                    'resumo' => [
                        ['rotulo' => 'Medições', 'valor' => (string) $itens->count()],
                        ['rotulo' => 'Valor medido', 'valor' => $R($linhas->sum('_v'))],
                        ['rotulo' => 'Pago', 'valor' => $R($linhas->sum('_p'))],
                        ['rotulo' => 'Pendente', 'valor' => $R(max(0, $linhas->sum('_v') - $linhas->sum('_p')))],
                        ['rotulo' => 'Medições pendentes', 'valor' => (string) $pendentes->count()],
                    ],
                    'porSituacao' => $itens->map(fn ($m) => $this->linhaMedicao($m)['situacao'])->countBy()->sortDesc(),
                    'movimentos' => [
                        'colunas' => ['Data' => 0, 'Medição' => 0, 'Obra' => 0, 'Tipo' => 0, 'Status' => 0, 'Valor pago' => 1],
                        'linhas' => $movimentos->all(),
                        'total' => $R($linhas->sum('_p')),
                    ],
                ];
        }
    }

    /**
     * Linha do tempo do relatorio: o que aconteceu com essas obras, em ordem de data.
     * $tipos limita os acontecimentos (ex.: aba de medicoes so mostra medicoes e pagamentos).
     * Com periodo, so o que caiu dentro dele; sem periodo, os ultimos $limite.
     * Devolve ['eventos' => [...], 'cortados' => int].
     */
    public function linhaDoTempo(array $obraIds, ?array $tipos = null, ?string $de = null, ?string $ate = null, int $limite = 60): array
    {
        $quer = fn ($t) => $tipos === null || in_array($t, $tipos, true);
        $ev = collect();
        $add = function ($data, string $tipo, string $texto, ?float $valor = null, string $obra = '') use (&$ev, $de, $ate) {
            if (! $data) return;
            $d = \Illuminate\Support\Carbon::parse($data);
            if ($de && $d->lt(\Illuminate\Support\Carbon::parse($de)->startOfDay())) return;
            if ($ate && $d->gt(\Illuminate\Support\Carbon::parse($ate)->endOfDay())) return;
            $ev->push(['data' => $d, 'tipo' => $tipo, 'texto' => $texto, 'valor' => $valor, 'obra' => $obra]);
        };
        if (! $obraIds) return ['eventos' => [], 'cortados' => 0];

        $obras = Obra::with(['convenio', 'licitacao'])->whereIn('id', $obraIds)->get();
        $nome = fn ($o) => \Illuminate\Support\Str::limit((string) ($o?->objeto), 70);

        foreach ($obras as $o) {
            if ($quer('obra')) $add($o->data_inicio, 'obra', ($o->VProjeto === 'S' ? 'Projeto' : 'Obra') . ' começou', null, $nome($o));
            if ($quer('obra') && str_contains(mb_strtolower((string) $o->situacao), 'conclu')) $add($o->data_fim, 'obra', 'Obra concluída', null, $nome($o));
        }
        if ($quer('convenio')) {
            foreach ($obras->pluck('convenio')->filter()->unique('id') as $c) {
                $add($c->vigencia_inicio, 'convenio', $this->linhaConvenio($c)['titulo'] . ' começou a valer', (float) $c->valor_global);
                foreach ($c->aditivos()->get() as $ad) {
                    $add($ad->data_assinatura, 'convenio', 'Aditivo do ' . $this->linhaConvenio($c)['titulo'], null);
                }
            }
        }
        if ($quer('licitacao')) {
            foreach ($obras->pluck('licitacao')->filter()->unique('id') as $l) {
                $t = $this->linhaLicitacao($l)['titulo'];
                $add($l->data_abertura, 'licitacao', 'Abertura da ' . $t, (float) $l->valor_estimado);
                $add($l->data_homologacao, 'licitacao', 'Homologação da ' . $t, (float) $l->valor_homologado);
            }
        }

        $lics = $obras->pluck('licitacao_id')->filter()->unique();
        $contratos = Contrato::with(['obra', 'empresaParticipante.agente', 'aditivos', 'medicoes.pagamentos', 'medicoes.obra'])
            ->where(function ($w) use ($obraIds, $lics) {
                $w->whereIn('obra_id', $obraIds);
                if ($lics->isNotEmpty()) $w->orWhere(fn ($x) => $x->whereNull('obra_id')->whereIn('licitacao_id', $lics));
            })->get();
        $medicoes = Medicao::with(['obra', 'pagamentos'])->whereIn('obra_id', $obraIds)->get()
            ->merge($contratos->flatMap->medicoes)->unique('id');

        foreach ($contratos as $c) {
            $empresa = $this->nomeEmpresa($c) ?: 'empresa';
            if ($quer('contrato')) $add($c->data_inicio, 'contrato', 'Contrato ' . ($c->numero ?: '#' . $c->id) . ' assinado com ' . $empresa, $this->valorContrato($c), $nome($c->obra));
            if ($quer('aditivo')) {
                foreach ($c->aditivos as $ad) {
                    $add($ad->data_assinatura ?: $ad->created_at, 'aditivo', 'Aditivo ' . ($ad->numero ?: '') . ' do contrato ' . ($c->numero ?: '#' . $c->id) . ($ad->tipo ? ' (' . $ad->tipo . ')' : ''),
                        (float) $ad->acrescimo_global > 0 ? (float) $ad->acrescimo_global : null, $nome($c->obra));
                }
            }
        }
        foreach ($medicoes as $m) {
            $t = $this->linhaMedicao($m)['titulo'];
            if ($quer('medicao')) $add($m->data_fim ?: ($m->data_inicio ?: $m->created_at), 'medicao', $t . ' lançada', (float) $m->valor_medicao, $nome($m->obra));
            if ($quer('pagamento')) {
                foreach ($m->pagamentos as $p) {
                    $add($p->data_pagamento ?: $p->created_at, 'pagamento', 'Pagamento da ' . $t, (float) $p->valor_pago, $nome($m->obra));
                }
            }
        }

        $ordenado = $ev->sortByDesc(fn ($e) => $e['data']->format('Y-m-d'))->values();
        $cortados = max(0, $ordenado->count() - $limite);
        return ['eventos' => $ordenado->take($limite)->all(), 'cortados' => $cortados];
    }

    /** Obras do relatorio: as obras (e projetos) com esses ids, com tudo o que precisa para imprimir. */
    public function obrasDoRelatorio(array $ids): Collection
    {
        $q = Obra::with(['secretaria', 'tipoObra', 'fonteRecurso', 'convenio.concedente', 'licitacao',
            'contratos.empresaParticipante.agente', 'medicoes.pagamentos'])
            ->whereIn('id', $ids ?: [0]);

        $obras = $q->orderBy('objeto')->get();

        // Contratos da licitacao sem obra definida tambem contam para a obra
        $semObra = Contrato::with(['empresaParticipante.agente', 'medicoes.pagamentos'])
            ->whereNull('obra_id')->whereIn('licitacao_id', $obras->pluck('licitacao_id')->filter()->unique())
            ->get()->groupBy('licitacao_id');

        return $obras->map(function (Obra $o) use ($semObra) {
            $cts = collect($o->contratos->all())->merge($o->licitacao_id ? ($semObra[$o->licitacao_id] ?? []) : []);
            $cts = $this->limpa($cts);
            $meds = $this->limpa(collect($o->medicoes->all())->merge($cts->flatMap(fn ($c) => $c->medicoes->all())));
            $meds->loadMissing('pagamentos');
            $pago = (float) $meds->sum(fn ($m) => $m->pagamentos->sum('valor_pago'));
            $medido = (float) $meds->sum('valor_medicao');
            $contratado = (float) $cts->sum(fn ($c) => $this->valorContrato($c));
            $linha = $this->linhaObra($o);
            $etapa = $this->etapaObra($o, $cts, $meds);
            $conv = $o->convenio;
            $lic = $o->licitacao;
            $empresa = $cts->map(fn ($c) => $this->nomeEmpresa($c))->filter()->unique()->implode(', ');

            return (object) [
                'obra' => $o,
                'titulo' => $linha['titulo'],
                'sub' => $linha['sub'],
                'projeto' => $o->VProjeto === 'S',
                'situacao' => $linha['situacao'],
                'etapa' => $etapa,
                'etapaNome' => $etapa >= 6 ? 'Concluída' : self::ETAPAS[$etapa],
                'valor' => $linha['valor'],
                'contratado' => $contratado,
                'medido' => $medido,
                'pago' => $pago,
                'falta' => $contratado > 0 ? max(0, $contratado - $pago) : null,
                'dinheiro' => $conv ? $this->linhaConvenio($conv)['titulo'] . ($conv->concedente ? ' · ' . $conv->concedente->descricao : '')
                    : ($o->fonteRecurso ? 'Fonte: ' . $o->fonteRecurso->descricao : 'Recurso próprio / não informado'),
                'licitacao' => $lic ? $this->linhaLicitacao($lic)['titulo'] : null,
                'empresa' => $empresa ?: null,
                'contratos' => $cts->map(fn ($c) => $this->linhaContrato($c))->values()->all(),
                'medicoes' => $meds->sortBy('numero')->map(fn ($m) => $this->linhaMedicao($m))->values()->all(),
            ];
        });
    }

    public function idsObrasDoItem(string $tipo, int $id): array
    {
        $f = $this->ficha($tipo, $id);
        if (! $f) return [];
        if (in_array($f['tipo'], ['obra', 'projeto'])) return [$id];
        foreach ($f['historia'] as $h) {
            if (in_array($h['pergunta'], ['Obras e projetos', 'Obra'])) {
                return collect($h['itens'])->pluck('id')->all();
            }
        }
        return [];
    }

    /* ===================== LINHAS (o que aparece de cada coisa) ===================== */

    public function linhaObra(Obra $o): array
    {
        $projeto = $o->VProjeto === 'S';
        return [
            'tipo' => $projeto ? 'projeto' : 'obra',
            'id' => $o->id,
            'titulo' => $o->objeto ?: 'Obra #' . $o->id,
            'sub' => $o->secretaria?->nome ?: ($o->tipoObra?->nome ?: ''),
            'situacao' => $o->situacao ?: ($projeto ? 'Só no papel' : 'Sem situação'),
            'valor' => (float) ($o->valor_contrato > 0 ? $o->valor_contrato : $o->valor_estimado),
            'data' => $o->data_inicio ? \Illuminate\Support\Carbon::parse($o->data_inicio)->format('Y-m-d') : null,
            'cadastro' => $this->rota('obras.show', $o->id),
        ];
    }

    public function linhaConvenio(Convenio $c): array
    {
        return [
            'tipo' => 'convenio',
            'id' => $c->id,
            'titulo' => 'Convênio ' . ($c->numero ?: '#' . $c->id),
            'sub' => $c->concedente?->descricao ?: ($c->objeto_resumido ?: ''),
            'situacao' => $c->situacao ?: ($c->vigencia_fim ? 'Vale até ' . $c->vigencia_fim->format('m/Y') : 'Sem situação'),
            'valor' => (float) $c->valor_global,
            'data' => $c->vigencia_inicio ? \Illuminate\Support\Carbon::parse($c->vigencia_inicio)->format('Y-m-d') : null,
            'cadastro' => $this->rota('convenios.show', $c->id),
        ];
    }

    public function linhaLicitacao(Licitacao $l): array
    {
        return [
            'tipo' => 'licitacao',
            'id' => $l->id,
            'titulo' => trim(($l->modalidade ?: 'Licitação') . ' ' . ($l->numero_processo ?: '#' . $l->id)),
            'sub' => $l->objeto ?: '',
            'situacao' => $l->status ?: ($l->situacao ?: 'Sem situação'),
            'valor' => (float) ($l->valor_homologado > 0 ? $l->valor_homologado : $l->valor_estimado),
            'data' => $l->data_abertura ? \Illuminate\Support\Carbon::parse($l->data_abertura)->format('Y-m-d') : null,
            'cadastro' => $this->rota('licitacoes.show', $l->id),
        ];
    }

    public function linhaContrato(Contrato $c): array
    {
        $empresa = $this->nomeEmpresa($c);
        return [
            'tipo' => 'contrato',
            'id' => $c->id,
            'titulo' => $empresa ?: 'Contrato ' . ($c->numero ?: '#' . $c->id),
            'sub' => 'Contrato ' . ($c->numero ?: '#' . $c->id) . ($c->obra ? ' · ' . $c->obra->objeto : ''),
            'situacao' => $c->status ? ucfirst($c->status) : 'Sem situação',
            'valor' => $this->valorContrato($c),
            'data' => $c->data_inicio ? \Illuminate\Support\Carbon::parse($c->data_inicio)->format('Y-m-d') : null,
            'cadastro' => $this->rota('contratos.show', $c->id),
        ];
    }

    public function linhaMedicao(Medicao $m): array
    {
        $valor = (float) $m->valor_medicao;
        $pago = (float) $m->pagamentos->sum('valor_pago');
        $situacao = $pago <= 0 ? 'A pagar' : ($pago + 0.009 >= $valor ? 'Paga' : 'Paga em parte');
        $num = trim((string) $m->numero);
        $titulo = $num === '' ? 'Medição #' . $m->id : (ctype_digit($num) ? (int) $num . 'ª medição' : $num);
        $titulo .= $m->competencia ? ' (' . $m->competencia . ')' : '';
        return [
            'tipo' => 'medicao',
            'id' => $m->id,
            'titulo' => $titulo,
            'sub' => $m->obra?->objeto ?: ($m->contrato ? 'Contrato ' . $m->contrato->numero : ''),
            'situacao' => $situacao,
            'valor' => $valor,
            'data' => $m->data_inicio ? \Illuminate\Support\Carbon::parse($m->data_inicio)->format('Y-m-d') : null,
            'cadastro' => $this->rota('medicoes.show', $m->id),
        ];
    }

    /* ===================== AJUDANTES ===================== */

    /** 0..6: indice da etapa atual (6 = tudo concluido). */
    public function etapaObra(Obra $o, ?Collection $contratos = null, ?Collection $medicoes = null): int
    {
        $sit = mb_strtolower((string) $o->situacao);
        if (str_contains($sit, 'conclu')) return 6;
        $contratos ??= Contrato::where('obra_id', $o->id)->get(['id']);
        $medicoes ??= $o->relationLoaded('medicoes') ? $o->medicoes : $o->medicoes()->get(['id']);

        $etapa = 0;
        if ($o->VProjeto !== 'S' || $o->convenio_id || $o->licitacao_id) $etapa = 1;
        if ($o->convenio_id || $o->fonte_recurso_id) $etapa = max($etapa, 2);
        if ($o->licitacao_id) $etapa = max($etapa, 3);
        if ($contratos->isNotEmpty()) $etapa = max($etapa, 4);
        if ($medicoes->isNotEmpty() || str_contains($sit, 'execu') || str_contains($sit, 'paralis')) $etapa = max($etapa, 4);
        return $etapa;
    }

    public function valorContrato(Contrato $c): float
    {
        foreach (['valor_final', 'valor_total', 'valor_inicial'] as $campo) {
            if ((float) $c->{$campo} > 0) return (float) $c->{$campo};
        }
        return 0.0;
    }

    public function nomeEmpresa(Contrato $c): ?string
    {
        try {
            return $c->empresaParticipante?->agente?->nome;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Cor do pontinho da situacao: verde (terminado/pago), azul (andando), vermelho (parado), cinza (resto). */
    public static function cor(string $situacao): string
    {
        $s = mb_strtolower($situacao);
        if (preg_match('/paralis|suspens|distrat|cancel|vencid|desert|fracass/', $s)) return '#dc2626';
        if (preg_match('/conclu|^paga$|homolog|encerr|finaliz|adjudic/', $s)) return '#16a34a';
        if (preg_match('/execu|andamento|licit|aberto|ativo|vigen|a pagar|em parte|vale at|aprovad/', $s)) return '#1f66e5';
        return '#d19a14';
    }

    public static function dinheiro(?float $v): string
    {
        return $v === null ? '—' : 'R$ ' . number_format($v, 2, ',', '.');
    }

    private function rota(string $nome, int $id): ?string
    {
        try {
            return \Illuminate\Support\Facades\Route::has($nome) ? route($nome, $id) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
