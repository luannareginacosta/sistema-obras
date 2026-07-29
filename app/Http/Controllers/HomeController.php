<?php

namespace App\Http\Controllers;

use App\Models\Obra;
use App\Models\Convenio;
use App\Models\Licitacao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        // Verificação de segurança: Se por acaso cair aqui sem município (ex: sessão expirou),
        // o middleware deve barrar, mas garantimos aqui também.
        if (!session()->has('cliente_id')) {
            return redirect()->route('municipio.escolher');
        }

        // A Trait MultiTenant já cuidará de filtrar Obra, Convenio e Licitacao automaticamente
        $projetosQuery = Obra::where('VProjeto', 'S');
        $execucaoQuery = Obra::whereIn('situacao', ['Em Execução', 'Iniciada', 'Em andamento']);

        $obrasAtrasadas = Obra::where('data_fim', '<', now())
            ->whereNotIn('situacao', ['Concluída', 'Encerrada', 'concluida', 'encerrada'])
            ->count();

        $dashboard = [
            'isCitizen' => false,
            'userName'  => auth()->user()->name ?? 'Usuário',
            'clienteNome' => session('cliente_nome'), // Adicionado para exibir no dashboard
            'kpi' => [
                'atrasadasTotal' => $obrasAtrasadas,
                'conveniosTotal' => Convenio::count(),
                'medias' => [
                    'mes' => Obra::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
                    'dia' => Obra::whereDate('created_at', now()->today())->count(),
                    'ano' => Obra::whereYear('created_at', now()->year)->count(),
                ],
                'totais' => [
                    'convenios'  => Convenio::sum('valor_global') ?? 0,
                    'projetos'   => $projetosQuery->sum('valor_estimado') ?? 0,
                    'execucao'   => $execucaoQuery->sum('valor_contrato') ?? 0,
                    'licitacoes' => Licitacao::sum('valor_estimado') ?? 0,
                ],
                'counts' => [
                    'convenios'  => Convenio::count(),
                    'projetos'   => $projetosQuery->count(),
                    'execucao'   => $execucaoQuery->count(),
                    'licitacoes' => Licitacao::count(),
                ]
            ],
            'series' => [
                'meses12' => [
                    'labels'  => Obra::select(DB::raw("DATE_FORMAT(data_inicio, '%m/%Y') as mes"))
                        ->whereNotNull('data_inicio')
                        ->groupBy('mes')
                        ->orderBy(DB::raw("MIN(data_inicio)"), 'asc')
                        ->pluck('mes')
                        ->toArray(),
                    'criadas' => Obra::select(DB::raw("count(id) as total"))
                        ->whereNotNull('data_inicio')
                        ->groupBy(DB::raw("DATE_FORMAT(data_inicio, '%m/%Y')"))
                        ->orderBy(DB::raw("MIN(data_inicio)"), 'asc')
                        ->pluck('total')
                        ->toArray(),
                ]
            ]
        ];

        return view('home', compact('dashboard'));
    }
}
