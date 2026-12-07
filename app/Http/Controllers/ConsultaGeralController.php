<?php

namespace App\Http\Controllers;

use App\Models\Municipio;
use App\Services\ConsultaGeral;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Consulta geral: lista de obras, projetos, convenios, licitacoes, contratos e medicoes;
 * a ficha de um item com tudo o que esta ligado a ele; e o relatorio geral das obras.
 */
class ConsultaGeralController extends Controller
{
    public function __construct(private ConsultaGeral $consulta) {}

    public function index(Request $request)
    {
        // 'tudo' (padrao): todas as listas juntas
        $tipo = array_key_exists($request->input('tipo'), ConsultaGeral::TIPOS) ? $request->input('tipo') : 'tudo';
        $busca = (string) $request->input('q', '');
        $opcoes = $tipo === 'tudo' ? [] : $this->consulta->filtros($tipo);
        $filtros = [];
        foreach (array_merge(array_keys($opcoes), ['de', 'ate']) as $campo) {
            $filtros[$campo] = (string) $request->input($campo, '');
        }
        $lista = $tipo === 'tudo'
            ? $this->consulta->listaTudo($busca, $filtros, 25, (int) $request->input('page', 1))
            : $this->consulta->lista($tipo, $busca, $filtros)->withQueryString();

        return view('consulta-geral.index', [
            'contagem' => $this->consulta->contagem($busca, $filtros, $tipo),
            'tipos' => ConsultaGeral::TIPOS,
            'tipo' => $tipo,
            'busca' => $busca,
            'lista' => $lista,
            'opcoes' => $opcoes,
            'filtros' => $filtros,
        ]);
    }

    /** Filtros da lista que acompanham o usuario ate a ficha (e de volta). */
    private const FILTROS_LISTA = ['lista', 'q', 'de', 'ate', 'situacao', 'secretaria', 'dinheiro', 'concedente', 'modalidade', 'pagamento'];

    public function ficha(Request $request, string $tipo, int $id)
    {
        $vem = array_filter($request->only(self::FILTROS_LISTA), fn ($v) => $v !== null && $v !== '');
        abort_unless(array_key_exists($tipo, ConsultaGeral::TIPOS), 404);
        $ficha = $this->consulta->ficha($tipo, $id);
        abort_unless($ficha, 404);

        // Voltar: a lista de onde veio, com os mesmos filtros
        $lista = (($vem['lista'] ?? '') === 'tudo' || array_key_exists($vem['lista'] ?? '', ConsultaGeral::TIPOS)) ? $vem['lista'] : $ficha['tipo'];
        $voltar = route('consulta-geral.index', array_merge(['tipo' => $lista], array_diff_key($vem, ['lista' => 1])));

        return view('consulta-geral.ficha', [
            'vem' => $vem,
            'voltar' => $voltar,
            'f' => $ficha,
            'etapas' => ConsultaGeral::ETAPAS,
        ]);
    }

    /**
     * Relatorio geral: obedece os mesmos filtros da Consulta geral (tipo, busca, filtros e periodo).
     * Vindo da ficha de um item (vinculo_tipo/vinculo_id): so as obras ligadas a ele.
     */
    public function relatorio(Request $request)
    {
        $tipos = ConsultaGeral::TIPOS;
        $vTipo = array_key_exists($request->input('vinculo_tipo'), $tipos) ? $request->input('vinculo_tipo') : null;
        $vId = $request->integer('vinculo_id') ?: null;
        // tipo = a aba da Consulta geral; 'geral' = tudo (obras, projetos e todas as outras listas)
        $pedido = $request->input('tipo');
        $tipo = in_array($pedido, ['geral', 'tudo'], true) ? 'geral' : (array_key_exists($pedido, $tipos) ? $pedido : 'geral');
        $geral = $tipo === 'geral';
        if ($geral) $tipo = 'obra';
        $busca = trim((string) $request->input('q', ''));
        $opcoes = $this->consulta->filtros($tipo);
        $filtros = [];
        foreach (array_merge(array_keys($opcoes), ['de', 'ate']) as $campo) {
            $filtros[$campo] = (string) $request->input($campo, '');
        }

        if ($geral) {
            // Geral: so busca e periodo valem
            $filtros = ['de' => $filtros['de'], 'ate' => $filtros['ate']];
            $opcoes = [];
        }
        $item = ($vTipo && $vId) ? $this->consulta->ficha($vTipo, $vId) : null;

        // Aba de convenios, licitacoes, contratos ou medicoes: o relatorio e daquela lista (nao das obras)
        $tabela = (! $item && ! $geral && ! in_array($tipo, ['obra', 'projeto'])) ? $this->consulta->relatorioDoTipo($tipo, $busca, $filtros) : null;

        if ($tabela) {
            $obras = collect();
        } elseif ($item) {
            $obras = $this->consulta->obrasDoRelatorio($this->consulta->idsObrasDoItem($vTipo, $vId));
        } elseif ($geral) {
            $obras = $this->consulta->obrasDoRelatorio(array_merge(
                $this->consulta->idsObrasDaConsulta('obra', $busca, $filtros),
                $this->consulta->idsObrasDaConsulta('projeto', $busca, $filtros)
            ));
        } else {
            $obras = $this->consulta->obrasDoRelatorio($this->consulta->idsObrasDaConsulta($tipo, $busca, $filtros));
        }

        // Linha do tempo (andamento), respeitando o periodo escolhido
        $de = $filtros['de'] ?: null;
        $ate = $filtros['ate'] ?: null;
        $modo = $request->input('modo') === 'resumo' ? 'resumo' : 'completo';
        $andamentos = [];
        $tempo = [];
        if ($tabela) {
            $tiposTempo = [
                'convenio' => ['convenio', 'aditivo', 'cadastro', 'obra', 'medicao', 'pagamento'],
                'licitacao' => ['licitacao', 'contrato', 'aditivo', 'os'],
                'contrato' => ['contrato', 'aditivo', 'os', 'medicao', 'pagamento'],
                'medicao' => ['medicao', 'pagamento'],
            ][$tipo];
            $tempo = $this->consulta->linhaDoTempo($this->consulta->idsObrasDaConsulta($tipo, $busca, $filtros), $tiposTempo, $de, $ate);
            $eventosPeriodo = collect($tempo);
        } else {
            $andamentos = $this->consulta->andamentos($obras->map(fn ($o) => $o->obra->id)->all(), $de, $ate);
            $eventosPeriodo = collect($andamentos)->flatMap(fn ($a) => $a['eventos']);
        }

        // Resumo do que aconteceu (no periodo, ou em toda a historia se nao tiver periodo)
        $soma = fn ($t) => (float) $eventosPeriodo->where('tipo', $t)->sum('valor');
        $conta = fn ($t) => $eventosPeriodo->where('tipo', $t)->count();
        $resumoPeriodo = [
            ['rotulo' => 'Acontecimentos', 'valor' => (string) $eventosPeriodo->count()],
            ['rotulo' => 'Medições lançadas', 'valor' => $conta('medicao') . ' · ' . ConsultaGeral::dinheiro($soma('medicao'))],
            ['rotulo' => 'Pagamentos', 'valor' => $conta('pagamento') . ' · ' . ConsultaGeral::dinheiro($soma('pagamento'))],
            ['rotulo' => 'Aditivos', 'valor' => $conta('aditivo') . ($soma('aditivo') ? ' · +' . ConsultaGeral::dinheiro($soma('aditivo')) : '')],
            ['rotulo' => 'Contratos assinados', 'valor' => $conta('contrato') . ($soma('contrato') ? ' · ' . ConsultaGeral::dinheiro($soma('contrato')) : '')],
        ];

        // Links para trocar o modo (mesmos filtros)
        $linkModo = fn ($m) => route('consulta-geral.relatorio', array_merge($request->except('modo'), ['modo' => $m]));

        // Relatorio geral: depois das obras, as outras listas inteiras
        $extras = $geral ? collect(['convenio', 'licitacao', 'contrato', 'medicao'])->map(fn ($t) => $this->consulta->relatorioDoTipo($t, $busca, $filtros))->all() : [];

        $porSituacao = $tabela ? $tabela['porSituacao'] : $obras->groupBy('situacao')->map->count()->sortDesc();
        $resumo = $tabela ? $tabela['resumo'] : [
            ['rotulo' => 'Obras e projetos', 'valor' => (string) $obras->count()],
            ['rotulo' => 'Valor total', 'valor' => ConsultaGeral::dinheiro((float) $obras->sum('valor'))],
            ['rotulo' => 'Contratado', 'valor' => ConsultaGeral::dinheiro((float) $obras->sum('contratado'))],
            ['rotulo' => 'Já pago', 'valor' => ConsultaGeral::dinheiro((float) $obras->sum('pago'))],
            ['rotulo' => 'Falta pagar', 'valor' => ConsultaGeral::dinheiro((float) $obras->sum(fn ($o) => $o->falta ?? 0))],
        ];

        // Texto dos filtros usados, para o cabecalho do relatorio
        $usados = [];
        foreach ($opcoes as $campo => [$rotulo, $valores]) {
            if ($filtros[$campo] !== '') $usados[] = $rotulo . ': ' . ($valores[$filtros[$campo]] ?? $filtros[$campo]);
        }
        $data = fn ($d) => $d ? date('d/m/Y', strtotime($d)) : '…';
        $periodo = ($filtros['de'] !== '' || $filtros['ate'] !== '') ? $data($filtros['de']) . ' a ' . $data($filtros['ate']) : 'Todo o período';

        $parametros = $geral ? [
            'O que entra' => 'Tudo: obras, projetos, convênios, licitações, contratos e medições',
            'Busca' => $busca !== '' ? $busca : 'Nenhuma',
            'Filtros' => 'Nenhum',
            'Período (com movimento)' => $periodo,
        ] : ($item ? [
            'O que entra' => 'Obras ligadas a: ' . $item['item']['titulo'],
            'Tipo' => $item['tipoNome'],
            'Filtros' => 'Nenhum',
            'Período' => 'Todo o período',
        ] : [
            'O que entra' => $tipos[$tipo]['nome'],
            'Busca' => $busca !== '' ? $busca : 'Nenhuma',
            'Filtros' => $usados ? implode(' · ', $usados) : 'Nenhum',
            'Período (com movimento)' => $periodo,
        ]);
        $parametros['Município'] = session('cliente_nome') ?: (Municipio::first()?->nome ?? '—');

        // Para o "Voltar": a mesma lista, com os mesmos filtros
        $voltar = $item
            ? route('consulta-geral.ficha', [$item['tipo'], $item['item']['id']])
            : route('consulta-geral.index', array_filter(array_merge(['tipo' => $geral ? 'tudo' : $tipo, 'q' => $busca], $filtros), fn ($v) => $v !== ''));

        // Nome sugerido ao salvar o PDF (o navegador usa o titulo da pagina)
        $assunto = $item ? $item['item']['titulo']
            : ($obras->count() === 1 ? $obras->first()->titulo
            : ($geral ? 'Relatório geral' : ($tabela['titulo'] ?? 'Relatório das obras')));
        $periodoArq = ($filtros['de'] ?? '') !== '' || ($filtros['ate'] ?? '') !== ''
            ? ' - ' . (($filtros['de'] ?? '') !== '' ? date('d-m-Y', strtotime($filtros['de'])) : 'início') . ' a ' . (($filtros['ate'] ?? '') !== '' ? date('d-m-Y', strtotime($filtros['ate'])) : 'hoje')
            : '';
        $nomeArquivo = ($modo === 'resumo' ? 'Resumo' : 'Completo') . ' - '
            . \Illuminate\Support\Str::limit(trim(preg_replace('~[\\\\/:*?"<>|#&\']+~u', ' ', $assunto)), 90, '')
            . $periodoArq;

        return view('consulta-geral.relatorio', [
            'obras' => $obras,
            'resumo' => $resumo,
            'porSituacao' => $porSituacao,
            'parametros' => $parametros,
            'item' => $item,
            'nomeArquivo' => preg_replace('/\s+/', ' ', $nomeArquivo),
            'tabela' => $tabela,
            'tempo' => $tempo,
            'andamentos' => $andamentos,
            'modo' => $modo,
            'resumoPeriodo' => $resumoPeriodo,
            'temPeriodo' => (bool) ($de || $ate),
            'linkCompleto' => $linkModo('completo'),
            'linkResumo' => $linkModo('resumo'),
            'extras' => $extras,
            'titulo' => $tabela['titulo'] ?? ($geral ? 'Relatório geral' : ($tipo === 'projeto' ? 'Relatório dos projetos' : 'Relatório das obras')),
            'subtitulo' => $tabela['subtitulo'] ?? ($geral ? 'Tudo do sistema: cada obra com seus vínculos e, depois, as listas de convênios, licitações, contratos e medições' : 'Cada obra com o convênio, a licitação, a empresa contratada e as medições'),
            'qtdRotulo' => $tabela ? $tipos[$tipo]['nome'] : 'Obras',
            'qtd' => $tabela ? count($tabela['linhas']) : $obras->count(),
            'voltar' => $voltar,
            'logo' => $this->logoMunicipio(),
            'codigo' => 'SGO-' . strtoupper(substr(hash('crc32b', 'consulta-geral|' . now()->format('YmdHi')), 0, 7)),
        ]);
    }

    private function logoMunicipio(): ?string
    {
        try {
            $logo = session('cliente_logo');
            if ($logo && Storage::disk('public')->exists($logo)) return asset('storage/' . $logo);
            $mun = Municipio::first();
            if ($mun && $mun->foto && Storage::disk('public')->exists($mun->foto)) return asset('storage/' . $mun->foto);
        } catch (\Throwable $e) {}
        return null;
    }
}
