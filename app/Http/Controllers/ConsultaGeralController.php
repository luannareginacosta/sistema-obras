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
        $tipo = array_key_exists($request->input('tipo'), ConsultaGeral::TIPOS) ? $request->input('tipo') : 'obra';
        $busca = (string) $request->input('q', '');
        $opcoes = $this->consulta->filtros($tipo);
        $filtros = [];
        foreach (array_merge(array_keys($opcoes), ['de', 'ate']) as $campo) {
            $filtros[$campo] = (string) $request->input($campo, '');
        }
        $lista = $this->consulta->lista($tipo, $busca, $filtros)->withQueryString();

        return view('consulta-geral.index', [
            'contagem' => $this->consulta->contagem(),
            'tipos' => ConsultaGeral::TIPOS,
            'tipo' => $tipo,
            'busca' => $busca,
            'lista' => $lista,
            'opcoes' => $opcoes,
            'filtros' => $filtros,
        ]);
    }

    public function ficha(string $tipo, int $id)
    {
        abort_unless(array_key_exists($tipo, ConsultaGeral::TIPOS), 404);
        $ficha = $this->consulta->ficha($tipo, $id);
        abort_unless($ficha, 404);

        return view('consulta-geral.ficha', [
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
        $tipo = array_key_exists($request->input('tipo'), $tipos) ? $request->input('tipo') : 'obra';
        $busca = trim((string) $request->input('q', ''));
        $opcoes = $this->consulta->filtros($tipo);
        $filtros = [];
        foreach (array_merge(array_keys($opcoes), ['de', 'ate']) as $campo) {
            $filtros[$campo] = (string) $request->input($campo, '');
        }

        $item = ($vTipo && $vId) ? $this->consulta->ficha($vTipo, $vId) : null;
        $ids = $item ? $this->consulta->idsObrasDoItem($vTipo, $vId) : $this->consulta->idsObrasDaConsulta($tipo, $busca, $filtros);
        $obras = $this->consulta->obrasDoRelatorio($ids);

        $porSituacao = $obras->groupBy('situacao')->map->count()->sortDesc();
        $resumo = [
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

        $parametros = $item ? [
            'O que entra' => 'Obras ligadas a: ' . $item['item']['titulo'],
            'Tipo' => $item['tipoNome'],
            'Filtros' => 'Nenhum',
            'Período' => 'Todo o período',
        ] : [
            'O que entra' => $tipo === 'obra' || $tipo === 'projeto' ? $tipos[$tipo]['nome'] : 'Obras ligadas aos ' . mb_strtolower($tipos[$tipo]['nome']),
            'Busca' => $busca !== '' ? $busca : 'Nenhuma',
            'Filtros' => $usados ? implode(' · ', $usados) : 'Nenhum',
            'Período (' . ['obra' => 'início da obra', 'projeto' => 'início', 'convenio' => 'vigência', 'licitacao' => 'abertura', 'contrato' => 'início do contrato', 'medicao' => 'início da medição'][$tipo] . ')' => $periodo,
        ];
        $parametros['Município'] = session('cliente_nome') ?: (Municipio::first()?->nome ?? '—');

        // Para o "Voltar": a mesma lista, com os mesmos filtros
        $voltar = $item
            ? route('consulta-geral.ficha', [$item['tipo'], $item['item']['id']])
            : route('consulta-geral.index', array_filter(array_merge(['tipo' => $tipo, 'q' => $busca], $filtros), fn ($v) => $v !== ''));

        return view('consulta-geral.relatorio', [
            'obras' => $obras,
            'resumo' => $resumo,
            'porSituacao' => $porSituacao,
            'parametros' => $parametros,
            'item' => $item,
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
