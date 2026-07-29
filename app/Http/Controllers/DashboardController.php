<?php

namespace App\Http\Controllers;

use App\Models\{Obra, Licitacao, Convenio, Medicao, Secretaria};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // 1. DADOS DOS CARDS - Forçando float e arredondamento de 2 casas
        $cards = [
            'obras_qtd'        => Obra::where('VProjeto', 'N')->count(),
            'obras_valor'      => (float) round(Obra::sum('valor_contrato') ?? 0, 2),
            'licitacoes_qtd'   => Licitacao::count(),
            'licitacoes_valor' => (float) round(Licitacao::sum('valor_estimado') ?? 0, 2),
            'convenios_qtd'    => Convenio::count(),
            'convenios_valor'  => (float) round(Convenio::sum('valor_global') ?? 0, 2),
            'projetos_qtd'     => Obra::where('VProjeto', 'S')->count(),
            'projetos_valor'   => (float) round(Obra::where('VProjeto', 'S')->sum('valor_estimado') ?? 0, 2),
        ];

        // 2. GRÁFICO COMPARATIVO MENSAL
        $grafico_comparativo = Obra::selectRaw("
                DATE_FORMAT(data_inicio, '%Y-%m-01') as mes_ref,
                SUM(CASE WHEN VProjeto != 'S' OR VProjeto IS NULL THEN 1 ELSE 0 END) as total_obras,
                SUM(CASE WHEN VProjeto = 'S' THEN 1 ELSE 0 END) as total_projetos
            ")
            ->whereNotNull('data_inicio')
            ->where('data_inicio', '>', '1900-01-01')
            ->groupBy('mes_ref')
            ->orderBy('mes_ref', 'asc')
            ->get();

        // 3. GRÁFICO DE SECRETARIAS
        $obras_secretaria = Obra::leftJoin('secretarias', 'secretarias.id', '=', 'obras.secretaria_id')
            ->selectRaw("
                COALESCE(secretarias.sigla, LEFT(secretarias.nome, 3)) as secretaria_sigla,
                COALESCE(secretarias.nome, 'Não Informada') as secretaria_nome,
                COUNT(obras.id) as total
            ")
            ->groupBy('secretarias.sigla', 'secretarias.nome', 'obras.secretaria_id')
            ->orderBy('total', 'desc')
            ->take(8)
            ->get();

        // 4. GRÁFICO DE PIZZA
        $fontes_dados = Obra::selectRaw("
                SUM(CASE WHEN convenio_id IS NOT NULL THEN 1 ELSE 0 END) as qtd_convenio,
                SUM(CASE WHEN convenio_id IS NULL THEN 1 ELSE 0 END) as qtd_proprio,
                SUM(CASE WHEN convenio_id IS NOT NULL THEN COALESCE(valor_contrato, 0) ELSE 0 END) as valor_convenio,
                SUM(CASE WHEN convenio_id IS NULL THEN COALESCE(valor_contrato, 0) ELSE 0 END) as valor_proprio
            ")
            ->first();

        // 5. GRÁFICO DE MEDIÇÕES
        $grafico_medicoes = Medicao::selectRaw("
                DATE_FORMAT(data_inicio, '%Y-%m-01') as mes_ref,
                SUM(valor_medicao) as total_valor
            ")
            ->whereNotNull('data_inicio')
            ->where('data_inicio', '>', '1900-01-01')
            ->groupBy('mes_ref')
            ->orderBy('mes_ref', 'asc')
            ->get();

        return view('dashboard.index', compact(
            'cards', 'grafico_comparativo', 'obras_secretaria', 'fontes_dados', 'grafico_medicoes'
        ));
    }

    public function data(Request $request)
    {
        try {
            $projetos_mes = Obra::selectRaw("DATE_FORMAT(data_inicio, '%Y-%m-01') as ym, COUNT(*) as total")
                ->where('VProjeto', 'S')
                ->whereNotNull('data_inicio')
                ->where('data_inicio', '>', '1900-01-01')
                ->groupBy('ym')
                ->orderBy('ym', 'asc')
                ->get();

            $secretaria = Obra::leftJoin('secretarias as s', 's.id', '=', 'obras.secretaria_id')
                ->selectRaw("COALESCE(s.nome, 'Não Informado') as nome_secretaria, COUNT(obras.id) as total")
                ->groupBy('s.nome', 'obras.secretaria_id')
                ->orderBy('total', 'desc')
                ->get();

            return response()->json([
                'projetos_mes' => $projetos_mes,
                'secretaria'   => $secretaria
            ]);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
