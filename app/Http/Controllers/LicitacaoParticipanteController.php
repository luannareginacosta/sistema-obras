<?php

namespace App\Http\Controllers;

use App\Models\Licitacao;
use App\Models\LicitacaoParticipante;
use App\Models\Agente;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class LicitacaoParticipanteController extends Controller
{
    public function index(Licitacao $licitacao)
    {
        $licitacao->load(['participantes.agente']);

        // 🔹 LISTAGEM COM PAGINAÇÃO (necessária pro Blade)
        $participantes = $licitacao->participantes()
            ->with('agente')
            ->orderByRaw("CASE WHEN vencedora = 'S' THEN 0 ELSE 1 END")
            ->orderByRaw("COALESCE(classificacao, 999999)")
            ->orderBy('valor_proposta')
            ->paginate(10);

        /* ==========================
           📊 CARDS (RESUMO)
        ===========================*/
        $cards = [
            'total_participantes' => $licitacao->participantes()->count(),

            'total_vencedoras' => $licitacao->participantes()
                ->where('vencedora', 'S')
                ->count(),

            'total_habilitadas' => $licitacao->participantes()
                ->where('habilitada', true)
                ->count(),

            'menor_proposta' => $licitacao->participantes()
                ->whereNotNull('valor_proposta')
                ->min('valor_proposta'),

            'valor_homologado' => $licitacao->participantes()
                ->where('vencedora', 'S')
                ->sum('valor_proposta'),
        ];

        return view('licitacoes.participantes.index', compact(
            'licitacao',
            'participantes',
            'cards'
        ));
    }

    public function create(Licitacao $licitacao)
    {
        return view('licitacoes.participantes.create', [
            'licitacao'    => $licitacao,
            'participante' => new LicitacaoParticipante(),
            'empresas'     => Agente::empresas()->orderBy('nome')->get(),
        ]);
    }

    public function store(Request $request, Licitacao $licitacao)
    {
        $data = $request->validate([
            'agente_id' => [
                'required',
                'exists:agentes,id',
                Rule::unique('licitacao_participantes', 'agente_id')
                    ->where(fn ($q) => $q->where('licitacao_id', $licitacao->id)),
            ],
            'valor_proposta' => 'nullable|numeric|min:0',
            'habilitada'     => 'nullable|boolean',
            'observacao'     => 'nullable|string|max:1000',
        ]);

        $participante = new LicitacaoParticipante($data);
        $participante->licitacao_id = $licitacao->id;
        $participante->habilitada   = $request->boolean('habilitada');
        $participante->vencedora    = 'N';
        $participante->save();

        $this->reclassificar($licitacao);

        return redirect()
            ->route('licitacoes.participantes.index', $licitacao)
            ->with('success', 'Participante criado!');
    }

    public function edit(Licitacao $licitacao, LicitacaoParticipante $participante)
    {
        abort_if($participante->licitacao_id !== $licitacao->id, 404);

        return view('licitacoes.participantes.create', [
            'licitacao'    => $licitacao,
            'participante' => $participante,
            'empresas'     => Agente::empresas()->orderBy('nome')->get(),
        ]);
    }

    public function update(Request $request, Licitacao $licitacao, LicitacaoParticipante $participante)
    {
        abort_if($participante->licitacao_id !== $licitacao->id, 404);

        $data = $request->validate([
            'agente_id' => [
                'required',
                'exists:agentes,id',
                Rule::unique('licitacao_participantes', 'agente_id')
                    ->where(fn ($q) => $q->where('licitacao_id', $licitacao->id))
                    ->ignore($participante->id),
            ],
            'valor_proposta' => 'nullable|numeric|min:0',
            'habilitada'     => 'nullable|boolean',
            'observacao'     => 'nullable|string|max:1000',
        ]);

        $participante->fill($data);
        $participante->habilitada = $request->boolean('habilitada');
        $participante->save();

        $this->reclassificar($licitacao);

        return redirect()
            ->route('licitacoes.participantes.index', $licitacao)
            ->with('success', 'Participante atualizado!');
    }

    public function destroy(LicitacaoParticipante $participante)
    {
        $licitacaoId = $participante->licitacao_id;
        $participante->delete();

        return redirect()
            ->route('licitacoes.participantes.index', $licitacaoId)
            ->with('success', 'Participante removido!');
    }

    /* =====================================================
       🏆 DEFINIR VENCEDORA (PERMITE MÚLTIPLAS)
    ======================================================*/
    public function definirVencedora(Licitacao $licitacao, LicitacaoParticipante $participante)
    {
        abort_if($participante->licitacao_id !== $licitacao->id, 404);

        DB::transaction(function () use ($licitacao, $participante) {

            $participante->update([
                'vencedora'  => 'S',
                'habilitada' => true,
            ]);

            $licitacao->update([
                'situacao' => 'homologada',
                'status'   => 'fechada',
            ]);

            $this->reclassificar($licitacao);
        });

        return redirect()
            ->route('licitacoes.participantes.index', $licitacao)
            ->with('success', 'Empresa definida como vencedora!');
    }

    /* =====================================================
       🔄 RECLASSIFICAÇÃO AUTOMÁTICA
    ======================================================*/
    private function reclassificar(Licitacao $licitacao): void
    {
        $participantes = LicitacaoParticipante::where('licitacao_id', $licitacao->id)
            ->where('habilitada', true)
            ->orderByRaw("CASE WHEN vencedora = 'S' THEN 0 ELSE 1 END")
            ->orderBy('valor_proposta')
            ->get();

        $posicao = 1;

        foreach ($participantes as $p) {
            $p->update([
                'classificacao' => $posicao++
            ]);
        }
    }
}
