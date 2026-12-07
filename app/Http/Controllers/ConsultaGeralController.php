<?php

namespace App\Http\Controllers;

use App\Models\Municipio;
use App\Models\Secretaria;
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

    public function relatorio(Request $request)
    {
        $incluir = in_array($request->input('incluir'), ['obras', 'projetos', 'todos']) ? $request->input('incluir') : 'obras';
        $secretariaId = $request->integer('secretaria_id') ?: null;
        $situacao = $request->input('situacao') ?: null;
        $vTipo = array_key_exists($request->input('vinculo_tipo'), ConsultaGeral::TIPOS) ? $request->input('vinculo_tipo') : null;
        $vId = $request->integer('vinculo_id') ?: null;
        $de = $request->input('de') ?: null;
        $ate = $request->input('ate') ?: null;

        $obras = $this->consulta->obrasDoRelatorio($incluir, $secretariaId, $situacao, $vTipo, $vId, $de, $ate);
        $item = ($vTipo && $vId) ? $this->consulta->ficha($vTipo, $vId) : null;

        $porSituacao = $obras->groupBy('situacao')->map->count()->sortDesc();
        $resumo = [
            ['rotulo' => 'Obras e projetos', 'valor' => (string) $obras->count()],
            ['rotulo' => 'Valor total', 'valor' => ConsultaGeral::dinheiro((float) $obras->sum('valor'))],
            ['rotulo' => 'Contratado', 'valor' => ConsultaGeral::dinheiro((float) $obras->sum('contratado'))],
            ['rotulo' => 'Já pago', 'valor' => ConsultaGeral::dinheiro((float) $obras->sum('pago'))],
            ['rotulo' => 'Falta pagar', 'valor' => ConsultaGeral::dinheiro((float) $obras->sum(fn ($o) => $o->falta ?? 0))],
        ];

        $secretarias = Secretaria::orderBy('nome')->get(['id', 'nome']);
        $situacoes = \App\Models\Obra::query()->whereNotNull('situacao')->distinct()->orderBy('situacao')->pluck('situacao');

        $parametros = [
            'O que entra' => $item ? 'Ligadas a: ' . $item['item']['titulo'] : ['obras' => 'Só obras', 'projetos' => 'Só projetos', 'todos' => 'Obras e projetos'][$incluir],
            'Secretaria' => $secretariaId ? ($secretarias->firstWhere('id', $secretariaId)?->nome ?? '—') : 'Todas',
            'Situação' => $situacao ?: 'Todas',
            'Período (início da obra)' => ($de || $ate) ? (($de ? date('d/m/Y', strtotime($de)) : '…') . ' a ' . ($ate ? date('d/m/Y', strtotime($ate)) : '…')) : 'Todo o período',
            'Município' => session('cliente_nome') ?: (Municipio::first()?->nome ?? '—'),
        ];

        return view('consulta-geral.relatorio', [
            'obras' => $obras,
            'resumo' => $resumo,
            'porSituacao' => $porSituacao,
            'parametros' => $parametros,
            'incluir' => $incluir,
            'secretarias' => $secretarias,
            'situacoes' => $situacoes,
            'secretariaId' => $secretariaId,
            'situacao' => $situacao,
            'de' => $de,
            'ate' => $ate,
            'vTipo' => $vTipo,
            'vId' => $vId,
            'item' => $item,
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
