<?php

namespace App\Http\Controllers;

use App\Models\Medicao;
use App\Models\MedicaoPagamento;
use App\Models\MedicaoPagamentoArquivo;
use App\Models\ConvenioFinanceiro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PagamentoMedicaoController extends Controller
{
    /**
     * LISTAGEM (sempre vinculada a UMA medição)
     */
    public function index(Request $request, Medicao $medicao)
    {
        $statusFilter     = $request->get('status_pagamento');
        $tipoFilter       = $request->get('tipo_pagamento');
        $descricaoFilter  = trim((string) $request->get('descricao'));

        $kpiQuery = MedicaoPagamento::query()->where('medicao_id', $medicao->id);

        $stats = [
            'total_qtd'     => (clone $kpiQuery)->count(),
            'total_valor'   => (float) (clone $kpiQuery)->sum('valor_pago'),
            'aguard_qtd'    => (clone $kpiQuery)->where('status_pagamento', 'aguardando')->count(),
            'aguard_valor'  => (float) (clone $kpiQuery)->where('status_pagamento', 'aguardando')->sum('valor_pago'),
            'parcial_qtd'   => (clone $kpiQuery)->where('status_pagamento', 'parcial')->count(),
            'parcial_valor' => (float) (clone $kpiQuery)->where('status_pagamento', 'parcial')->sum('valor_pago'),
            'pago_qtd'      => (clone $kpiQuery)->where('status_pagamento', 'pago')->count(),
            'pago_valor'    => (float) (clone $kpiQuery)->where('status_pagamento', 'pago')->sum('valor_pago'),
        ];

        $pagQuery = MedicaoPagamento::query()
            ->where('medicao_id', $medicao->id)
            ->withCount('arquivos')
            ->with('arquivos');

        if (!empty($statusFilter)) $pagQuery->where('status_pagamento', $statusFilter);
        if (!empty($tipoFilter))   $pagQuery->where('tipo_pagamento', $tipoFilter);

        if ($descricaoFilter !== '') {
            $pagQuery->where(function ($q) use ($descricaoFilter) {
                $q->where('id', $descricaoFilter)
                    ->orWhere('observacao', 'like', "%{$descricaoFilter}%")
                    ->orWhereHas('arquivos', function ($aq) use ($descricaoFilter) {
                        $aq->where('nome_arquivo', 'like', "%{$descricaoFilter}%");
                    });
            });
        }

        $pagamentos = $pagQuery->orderByDesc('data_pagamento')->orderByDesc('id')->paginate(10)->withQueryString();

        return view('medicoes.pagamento.index', [
            'medicao'         => $medicao,
            'pagamentos'      => $pagamentos,
            'stats'           => $stats,
            'statusFilter'    => $statusFilter,
            'tipoFilter'      => $tipoFilter,
            'descricaoFilter' => $descricaoFilter,
        ]);
    }

    public function create(Medicao $medicao)
    {
        return view('medicoes.pagamento.create', [
            'medicao'          => $medicao,
            'pagamento'        => null,
            'pagamentoArquivos'=> [],
        ]);
    }

    /**
     * STORE com Integração Financeira via Pagamento
     */
    public function store(Request $request, Medicao $medicao)
    {
        $data = $request->validate([
            'valor_pago'       => ['required', 'numeric', 'min:0.01'],
            'data_pagamento'   => ['nullable', 'date'],
            'status_pagamento' => ['required', 'in:aguardando,parcial,pago'],
            'tipo_pagamento'   => ['required', 'integer', 'between:1,10'],
            'observacao'       => ['nullable', 'string', 'max:500'],
            'comprovantes'     => ['nullable', 'array'],
            'comprovantes.*'   => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
        ]);

        return DB::transaction(function () use ($request, $medicao, $data) {
            $medicaoLock = Medicao::whereKey($medicao->id)->lockForUpdate()->first();

            $this->validarLimiteValorPagamento($medicaoLock, (float) $data['valor_pago']);

            $pag = MedicaoPagamento::create([
                'medicao_id'       => $medicao->id,
                'valor_pago'       => $data['valor_pago'],
                'data_pagamento'   => $data['data_pagamento'] ?? null,
                'status_pagamento' => $data['status_pagamento'],
                'tipo_pagamento'   => $data['tipo_pagamento'],
                'observacao'       => $data['observacao'] ?? null,
            ]);

            $this->salvarArquivos($request, $pag);

            // ✅ Sincroniza o Financeiro do Convênio baseado neste pagamento
            $this->sincronizarFinanceiroConvenio($medicao, $pag);

            return redirect()->route('medicoes.pagamentos.index', $medicao)->with('success', 'Pagamento registrado com sucesso!');
        });
    }

    public function edit(Medicao $medicao, MedicaoPagamento $pagamento)
    {
        $this->assertVinculo($medicao, $pagamento);
        $pagamento->load('arquivos');

        return view('medicoes.pagamento.create', [
            'medicao'           => $medicao,
            'pagamento'         => $pagamento,
            'pagamentoArquivos' => $pagamento->arquivos ?? [],
        ]);
    }

    /**
     * UPDATE com Integração Financeira
     */
    public function update(Request $request, Medicao $medicao, MedicaoPagamento $pagamento)
    {
        $this->assertVinculo($medicao, $pagamento);

        $data = $request->validate([
            'valor_pago'       => ['required', 'numeric', 'min:0.01'],
            'data_pagamento'   => ['nullable', 'date'],
            'status_pagamento' => ['required', 'in:aguardando,parcial,pago'],
            'tipo_pagamento'   => ['required', 'integer', 'between:1,10'],
            'observacao'       => ['nullable', 'string', 'max:500'],
            'comprovantes'     => ['nullable', 'array'],
            'comprovantes.*'   => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
        ]);

        return DB::transaction(function () use ($request, $medicao, $pagamento, $data) {
            $medicaoLock = Medicao::whereKey($medicao->id)->lockForUpdate()->first();

            $this->validarLimiteValorPagamento($medicaoLock, (float) $data['valor_pago'], (int) $pagamento->id);

            $pagamento->update([
                'valor_pago'       => $data['valor_pago'],
                'data_pagamento'   => $data['data_pagamento'] ?? null,
                'status_pagamento' => $data['status_pagamento'],
                'tipo_pagamento'   => $data['tipo_pagamento'],
                'observacao'       => $data['observacao'] ?? null,
            ]);

            $this->salvarArquivos($request, $pagamento);

            // ✅ Atualiza o Financeiro do Convênio
            $this->sincronizarFinanceiroConvenio($medicao, $pagamento);

            return redirect()->route('medicoes.pagamentos.index', $medicao)->with('success', 'Pagamento atualizado com sucesso!');
        });
    }

    public function destroy(Medicao $medicao, MedicaoPagamento $pagamento)
    {
        $this->assertVinculo($medicao, $pagamento);

        return DB::transaction(function () use ($medicao, $pagamento) {
            // Remove registro financeiro vinculado a este pagamento
            ConvenioFinanceiro::where('documento', "PAG-MED-{$medicao->id}-{$pagamento->id}")->delete();

            $pagamento->load('arquivos');
            foreach ($pagamento->arquivos as $a) {
                if (!empty($a->arquivo)) Storage::disk('public')->delete($a->arquivo);
                $a->delete();
            }

            $pagamento->delete();
            return redirect()->route('medicoes.pagamentos.index', $medicao)->with('success', 'Pagamento removido com sucesso!');
        });
    }

    /**
     * Helper para sincronizar cada pagamento com o Convênio
     */
    /**
     * Helper para sincronizar cada pagamento com o Convênio
     * AJUSTADO: Agora ignora medições de recurso próprio e obras sem convênio.
     */
    private function sincronizarFinanceiroConvenio(Medicao $medicao, MedicaoPagamento $pagamento)
    {
        // 1. Verificação de Impacto: Se a medição for Recurso Próprio ('N'),
        // não deve gerar lançamento na tabela de convênios.
        if ($medicao->vimpactoconvenio !== 'S') {
            return;
        }

        $obra = $medicao->obra;

        // 2. Verificação de Vínculo: Se a obra não tiver convenio_id,
        // interrompe para evitar erro de coluna nula no banco.
        if (!$obra || !$obra->convenio_id) {
            return;
        }

        // Identificador único para evitar duplicidade (Padrão: PAG-MED-10-50)
        $refId = "PAG-MED-{$medicao->id}-{$pagamento->id}";

        $nomesTipos = [
            1 => 'FORNECEDOR', 3 => 'INSS', 4 => 'ISS', 5 => 'IRRF',
            6 => 'PIS', 7 => 'COFINS', 8 => 'CSLL', 9 => 'OUTROS', 10 => 'OUTRO'
        ];
        $tipoNome = $nomesTipos[$pagamento->tipo_pagamento] ?? 'PAG';

        $documentoFinal = "{$refId} ({$tipoNome})";

        // Realiza o Upsert apenas se passou nas validações acima
        ConvenioFinanceiro::updateOrCreate(
            ['documento' => $documentoFinal],
            [
                'convenio_id'   => $obra->convenio_id,
                'tipo'          => 'SAIDA',
                'data'          => $pagamento->data_pagamento ?? now(),
                'valor'         => $pagamento->valor_pago,
                'fonte_recurso' => 'CONVÊNIO',
                'observacao'    => "Pg Med № {$medicao->numero} - " . ($pagamento->observacao ?? ''),
                'fonte'         => 'MEDIÇÃO'
            ]
        );
    }
    public function destroyComprovante(Medicao $medicao, MedicaoPagamento $pagamento, MedicaoPagamentoArquivo $arquivo)
    {
        $this->assertVinculo($medicao, $pagamento);
        if ((int) $arquivo->pagamento_id !== (int) $pagamento->id) abort(404);
        if (!empty($arquivo->arquivo)) Storage::disk('public')->delete($arquivo->arquivo);
        $arquivo->delete();
        return back()->with('success', 'Comprovante removido!');
    }

    private function assertVinculo(Medicao $medicao, MedicaoPagamento $pagamento): void
    {
        if ((int) $pagamento->medicao_id !== (int) $medicao->id) abort(404);
    }

    private function validarLimiteValorPagamento(Medicao $medicao, float $valorNovo, ?int $ignorarPagamentoId = null): void
    {
        $valorMedicao = (float) ($medicao->valor_medicao ?? 0);
        if ($valorMedicao <= 0) throw ValidationException::withMessages(['valor_pago' => 'Defina o valor da medição antes de lançar pagamentos.']);

        $somaOutros = (float) MedicaoPagamento::query()
            ->where('medicao_id', $medicao->id)
            ->when($ignorarPagamentoId, fn($q) => $q->where('id', '!=', $ignorarPagamentoId))
            ->sum('valor_pago');

        if (($somaOutros + $valorNovo) > ($valorMedicao + 0.05)) {
            $restante = max(0, $valorMedicao - $somaOutros);
            throw ValidationException::withMessages([
                'valor_pago' => "Ultrapassa o valor da medição. Limite: {$this->fmtMoney($valorMedicao)}. Restante: {$this->fmtMoney($restante)}."
            ]);
        }
    }

    private function salvarArquivos(Request $request, MedicaoPagamento $pagamento): void
    {
        if (!$request->hasFile('comprovantes')) return;
        foreach ((array) $request->file('comprovantes') as $file) {
            if (!$file) continue;
            $path = $file->store("medicoes/{$pagamento->medicao_id}/pagamentos/{$pagamento->id}", 'public');
            MedicaoPagamentoArquivo::create([
                'pagamento_id'    => $pagamento->id,
                'arquivo'         => $path,
                'nome_arquivo'    => $file->getClientOriginalName(),
                'mime_arquivo'    => $file->getClientMimeType(),
                'tamanho_arquivo' => $file->getSize(),
            ]);
        }
    }

    private function fmtMoney(float $v): string { return 'R$ ' . number_format($v, 2, ',', '.'); }
}
