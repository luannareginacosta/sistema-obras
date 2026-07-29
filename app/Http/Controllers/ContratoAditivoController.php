<?php

namespace App\Http\Controllers;

use App\Models\Contrato;
use App\Models\ContratoAditivo;
use App\Models\Obra;
use App\Models\AditivoSubtipo;
use App\Models\ArquivoProjeto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ContratoAditivoController extends Controller
{
    private const TIPO_ESPECIAL = 'PRORROG_VIG_ATUALIZA_VALOR';

    private const SUBTIPOS_NAO_CONTA_LIMITE = [
        'REAJUSTE',
        'REPACTUACAO',
        'REEQUILIBRIO',
        'ATRASO_PAGAMENTO',
    ];

    public function index(Contrato $contrato)
    {
        $aditivos = $contrato->aditivos()->orderByDesc('id')->paginate(10);
        return view('contratos.aditivos.index', compact('contrato', 'aditivos'));
    }

    public function show(ContratoAditivo $aditivo)
    {
        $aditivo->load(['contrato', 'subtipo']);
        $contrato = $aditivo->contrato;

        $arquivosContrato = ArquivoProjeto::where('vinculo_id', $contrato->id)
            ->where('tag', 'contrato')
            ->orderByDesc('created_at')
            ->get();

        return view('contratos.aditivos.show', compact('aditivo', 'contrato', 'arquivosContrato'));
    }

    public function create(Contrato $contrato)
    {
        $obrasDaLicitacao = Obra::where('licitacao_id', $contrato->licitacao_id)->get();
        [$jaAcrescido, $jaSuprimido, $valorExecutado] = $this->getContextoLimites($contrato, null);
        $aditivoSubtipos = AditivoSubtipo::orderBy('tipo')->orderBy('id')->get();

        return view('contratos.aditivos.create', compact(
            'contrato', 'jaAcrescido', 'jaSuprimido', 'valorExecutado', 'aditivoSubtipos', 'obrasDaLicitacao'
        ));
    }

    public function store(Request $request, Contrato $contrato)
    {
        $base = $this->validateBase($request, null);
        $payload = $this->normalizeByTipo($base, $contrato, null);

        if ($request->hasFile('documento_pdf')) {
            $payload['documento_pdf'] = $request->file('documento_pdf')
                ->store("contratos/{$contrato->id}/aditivos", 'public');
        }

        DB::transaction(function () use ($contrato, $payload, $request) {
            $aditivo = $contrato->aditivos()->create($payload);

            // Salva os itens na tabela contrato_aditivo_itens
            $this->salvarItensAditivo($aditivo, $request);

            $this->recalcularValorFinalContrato($contrato->fresh());
        });

        return redirect()->route('contratos.aditivos.index', $contrato)
            ->with('success', 'Aditivo criado com sucesso.');
    }

    public function edit(ContratoAditivo $aditivo)
    {
        $contrato = $aditivo->contrato;
        $obrasDaLicitacao = Obra::where('licitacao_id', $contrato->licitacao_id)->get();

        // ✅ Carrega os valores salvos na tabela de itens para os arrays da View
        $aditivo->composicao_acrescimo = $aditivo->itens()
            ->where('tipo', 'ACRESCIMO')
            ->pluck('valor_aditivado', 'obra_id')
            ->toArray();

        $aditivo->composicao_supressao = $aditivo->itens()
            ->where('tipo', 'SUPRESSAO')
            ->pluck('valor_aditivado', 'obra_id')
            ->toArray();

        [$jaAcrescido, $jaSuprimido, $valorExecutado] = $this->getContextoLimites($contrato, $aditivo);
        $aditivoSubtipos = AditivoSubtipo::orderBy('tipo')->orderBy('id')->get();

        return view('contratos.aditivos.create', compact(
            'contrato', 'aditivo', 'jaAcrescido', 'jaSuprimido', 'valorExecutado', 'aditivoSubtipos', 'obrasDaLicitacao'
        ));
    }
    public function update(Request $request, ContratoAditivo $aditivo)
    {
        $base = $this->validateBase($request, $aditivo);
        $update = $this->normalizeByTipo($base, $aditivo->contrato, $aditivo);

        if ($request->hasFile('documento_pdf')) {
            if ($aditivo->documento_pdf && Storage::disk('public')->exists($aditivo->documento_pdf)) {
                Storage::disk('public')->delete($aditivo->documento_pdf);
            }
            $update['documento_pdf'] = $request->file('documento_pdf')
                ->store("contratos/{$aditivo->contrato_id}/aditivos", 'public');
        }

        DB::transaction(function () use ($aditivo, $update, $request) {
            $aditivo->update($update);

            // Sincroniza os itens (deleta antigos e salva novos)
            $aditivo->itens()->delete();
            $this->salvarItensAditivo($aditivo, $request);

            $this->recalcularValorFinalContrato($aditivo->contrato->fresh());
        });

        return redirect()->route('contratos.aditivos.index', $aditivo->contrato)
            ->with('success', 'Aditivo atualizado com sucesso.');
    }

    public function destroy(ContratoAditivo $aditivo)
    {
        $contrato = $aditivo->contrato;
        DB::transaction(function () use ($aditivo, $contrato) {
            if ($aditivo->documento_pdf && Storage::disk('public')->exists($aditivo->documento_pdf)) {
                Storage::disk('public')->delete($aditivo->documento_pdf);
            }
            $aditivo->delete();
            $this->recalcularValorFinalContrato($contrato->fresh());
        });

        return redirect()->route('contratos.aditivos.index', $contrato)
            ->with('success', 'Aditivo excluído.');
    }

    /**
     * Auxiliar para salvar a composição por obra na tabela contrato_aditivo_itens
     */
    private function salvarItensAditivo($aditivo, Request $request)
    {
        // Salva os Acréscimos
        foreach ($request->input('composicao_acrescimo', []) as $obraId => $valor) {
            if ($valor > 0) {
                DB::table('contrato_aditivo_itens')->insert([
                    'aditivo_id' => $aditivo->id,
                    'obra_id'    => $obraId,
                    'valor_aditivado' => $valor,
                    'tipo'       => 'ACRESCIMO',
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
        }

        // Salva as Supressões
        foreach ($request->input('composicao_supressao', []) as $obraId => $valor) {
            if ($valor > 0) {
                DB::table('contrato_aditivo_itens')->insert([
                    'aditivo_id' => $aditivo->id,
                    'obra_id'    => $obraId,
                    'valor_aditivado' => $valor,
                    'tipo'       => 'SUPRESSAO',
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
        }
    }

    private function recalcularValorFinalContrato(Contrato $contrato): void
    {
        // 1. Calcula o Valor Final do Contrato (Financeiro)
        $valorInicialContrato = (float)($contrato->valor_total ?? 0);

        $impactoGlobal = (float)ContratoAditivo::where('contrato_id', $contrato->id)
            ->whereIn('status', ['VIGENTE', 'AUTORIZADO'])
            ->sum('acrescimo_global');

        $novoValorFinal = $valorInicialContrato + $impactoGlobal;

        // --- NOVO: Lógica para Atualizar Vigência (Prazo) ---
        // Buscamos o aditivo de prorrogação mais recente que esteja ativo
        $ultimoAditivoPrazo = ContratoAditivo::where('contrato_id', $contrato->id)
            ->whereIn('status', ['VIGENTE', 'AUTORIZADO'])
            ->whereIn('tipo', ['PRORROGACAO', self::TIPO_ESPECIAL])
            ->whereNotNull('novo_vigencia_fim')
            ->orderByDesc('novo_vigencia_fim') // Prioriza a data de término mais longa
            ->first();

        // Preparamos os dados para o update do contrato
        $dadosUpdate = [
            'valor_final' => $novoValorFinal
        ];

        // Se houver aditivo de prazo, atualizamos as datas no contrato
        if ($ultimoAditivoPrazo) {
            $dadosUpdate['data_inicio'] = $ultimoAditivoPrazo->novo_vigencia_inicio;
            $dadosUpdate['data_fim']    = $ultimoAditivoPrazo->novo_vigencia_fim;
        }

        // 2. Atualiza o Contrato (Valor e Datas)
        $contrato->update($dadosUpdate);

        if ($contrato->licitacao_id) {
            // --- ATUALIZA A LICITAÇÃO ---
            \App\Models\Licitacao::withoutGlobalScopes()
                ->where('id', $contrato->licitacao_id)
                ->update(['valor_homologado' => $novoValorFinal]);

            // --- ATUALIZA AS OBRAS ---
            // Se sua tabela de obras também precisar refletir a nova data de fim,
            // adicione 'data_fim' (ou o nome da sua coluna de prazo) no array abaixo.
            \App\Models\Obra::where('licitacao_id', $contrato->licitacao_id)
                ->update([
                    'valor_contrato' => $novoValorFinal
                ]);
        }
    }

    private function validateBase(Request $request, ?ContratoAditivo $editing = null): array
    {
        $tipo = $request->input('tipo');

        // 1. Regras Base (Sempre obrigatórias)
        $rules = [
            'numero'          => 'nullable|string|max:50',
            'data_assinatura' => 'required|date',
            'tipo'            => ['required', Rule::in(['VALOR', 'PRORROGACAO', self::TIPO_ESPECIAL, 'REMANEJAMENTO', 'OUTRO'])],
            'status'          => ['required', Rule::in(['EM_ANDAMENTO', 'AUTORIZADO', 'VIGENTE', 'ENCERRADO'])],
            'vconvenio'       => ['required', Rule::in(['S', 'N'])],
            'justificativa'   => 'nullable|string',
            'documento_pdf'   => 'nullable|file|mimes:pdf|max:20480',
        ];

        // 2. Regras específicas por Tipo de Aditivo
        if ($tipo === 'VALOR') {
            $rules['subtipos_id'] = 'required|exists:aditivo_subtipos,id';
            $rules['composicao_acrescimo'] = 'nullable|array';
            $rules['composicao_supressao'] = 'nullable|array';
        } elseif ($tipo === 'PRORROGACAO') {
            $rules['subtipos_id'] = 'required|exists:aditivo_subtipos,id';
            $rules['novo_vigencia_inicio'] = 'required|date';
            $rules['novo_vigencia_fim']    = 'required|date|after_or_equal:novo_vigencia_inicio';
        } elseif ($tipo === self::TIPO_ESPECIAL) {
            $rules['novo_vigencia_inicio'] = 'required|date';
            $rules['novo_vigencia_fim']    = 'required|date';
        }

        // Mensagens personalizadas
        $messages = [
            'required' => 'O campo :attribute é obrigatório.',
            'after_or_equal' => 'A data final não pode ser anterior à data inicial.',
            'exists' => 'O subtipo selecionado é inválido.',
        ];

        $data = $request->validate($rules, $messages);

        // 3. Validação de Saldo e Limites Legais (Apenas se for VALOR e VIGENTE)
        if ($tipo === 'VALOR' && $data['status'] === 'VIGENTE') {

            // ✅ CORREÇÃO DO ERRO DE COLLECTION:
            // Tentamos pegar o contrato da rota ou do input e garantimos que seja um Objeto Único
            $contratoParam = $request->route('contrato');

            if ($contratoParam instanceof \App\Models\Contrato) {
                $contrato = $contratoParam;
            } else {
                // Se for apenas o ID, buscamos o objeto único
                $contratoId = $contratoParam ?? $request->input('contrato_id') ?? ($editing ? $editing->contrato_id : null);
                $contrato = \App\Models\Contrato::findOrFail($contratoId);
            }

            // Soma os valores distribuídos pelas obras para validar o total do aditivo
            $totalA = collect($request->input('composicao_acrescimo', []))->sum();
            $totalS = collect($request->input('composicao_supressao', []))->sum();

            // Atribui ao array de dados para persistência
            $data['acrescimo_repasse'] = (float) $totalA;
            $data['acrescimo_contrapartida'] = (float) $totalS;

            // Chama a trava de 25% / 50% passando o objeto Contrato único
            $this->validateSaldoLimites($contrato, $data, $editing);
        }

        return $data;
    }
    private function validateSaldoLimites(Contrato $contrato, array $data, ?ContratoAditivo $editing = null): void
    {
        $subtipo = AditivoSubtipo::find($data['subtipos_id'] ?? null);
        if (!$subtipo || in_array(strtoupper($subtipo->codigo), self::SUBTIPOS_NAO_CONTA_LIMITE)) return;

        $valorBase = (float)($contrato->valor_inicial ?? $contrato->valor_total ?? 0);
        $q = ContratoAditivo::where('contrato_id', $contrato->id)->where('tipo', 'VALOR')->where('status', 'VIGENTE');
        if ($editing) $q->where('id', '!=', $editing->id);

        $jaAcrescido = (float)$q->sum('acrescimo_repasse');
        $jaSuprimido = (float)$q->sum('acrescimo_contrapartida');

        if (!is_null($subtipo->lim_a)) {
            $maxA = ($valorBase * (float)$subtipo->lim_a) - $jaAcrescido;
            if ($data['acrescimo_repasse'] > ($maxA + 0.01)) $this->backError('acrescimo_repasse', "Saldo insuficiente.");
        }
    }

    private function normalizeByTipo(array $base, Contrato $contrato, ?ContratoAditivo $editing = null): array
    {
        $payload = [
            'numero'          => $base['numero'] ?? null,
            'data_assinatura' => $base['data_assinatura'],
            'tipo'            => $base['tipo'],
            'status'          => $base['status'],
            'vconvenio'       => $base['vconvenio'] ?? 'N',
            'justificativa'   => $base['justificativa'] ?? null,
            'subtipos_id'     => $base['subtipos_id'] ?? null,
        ];

        // Se for do tipo VALOR, calcula o impacto financeiro
        if ($base['tipo'] === 'VALOR') {
            $a = collect($base['composicao_acrescimo'] ?? [])->sum();
            $s = collect($base['composicao_supressao'] ?? [])->sum();
            $payload['acrescimo_repasse'] = $a;
            $payload['acrescimo_contrapartida'] = $s;
            $payload['acrescimo_global'] = $a - $s;
        }

        // ✅ ADIÇÃO CRÍTICA: Se for PRORROGACAO ou ESPECIAL, salva as datas no Aditivo
        if (in_array($base['tipo'], ['PRORROGACAO', self::TIPO_ESPECIAL])) {
            $payload['novo_vigencia_inicio'] = $base['novo_vigencia_inicio'] ?? null;
            $payload['novo_vigencia_fim']    = $base['novo_vigencia_fim'] ?? null;
        }

        return $payload;
    }

    private function getContextoLimites(Contrato $contrato, ?ContratoAditivo $ignorando = null): array
    {
        $q = ContratoAditivo::where('contrato_id', $contrato->id)->where('tipo', 'VALOR')->where('status', 'VIGENTE');
        if ($ignorando) $q->where('id', '!=', $ignorando->id);
        return [(float)$q->sum('acrescimo_repasse'), (float)$q->sum('acrescimo_contrapartida'), (float)($contrato->valor_executado ?? 0)];
    }

    private function backError($field, $message) { redirect()->back()->withErrors([$field => $message])->withInput()->send(); exit; }
}
