<?php

namespace App\Http\Controllers;

use App\Models\Convenio;
use App\Models\ConvenioCronograma;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class ConvenioCronogramaController extends Controller
{
    public function index(Convenio $convenio, Request $request)
    {
        // filtros
        $status = strtoupper((string) $request->get('status', ''));
        $comp   = $request->get('comp');   // yyyy-mm
        $inicio = $request->get('inicio');
        $fim    = $request->get('fim');
        $q      = trim((string) $request->get('q', ''));

        $statusValidos = ['PREVISTO','EXECUTADO','ATRASADO'];

        $qry = ConvenioCronograma::query()
            ->where('convenio_id', $convenio->id);

        if ($status && in_array($status, $statusValidos, true)) {
            $qry->where('status', $status);
        }

        if ($comp) {
            $qry->where('competencia', $comp);
        }

        if ($inicio) {
            $qry->whereDate('data_prevista', '>=', $inicio);
        }
        if ($fim) {
            $qry->whereDate('data_prevista', '<=', $fim);
        }

        if ($q !== '') {
            $qry->where('observacao', 'like', "%{$q}%");
        }

        $parcelas = $qry->orderByRaw('COALESCE(parcela, 999999), COALESCE(data_prevista, "9999-12-31"), id')
            ->paginate(15);

        // totais para os cards
        $totPrev = (float) ConvenioCronograma::where('convenio_id', $convenio->id)->sum('valor_previsto');
        $totExec = (float) ConvenioCronograma::where('convenio_id', $convenio->id)->sum('valor_executado');
        $totSaldo = $totPrev - $totExec;

        return view('convenios.cronograma.index', compact(
            'convenio',
            'parcelas',
            'statusValidos',
            'status',
            'comp',
            'inicio',
            'fim',
            'q',
            'totPrev',
            'totExec',
            'totSaldo'
        ));
    }

    public function create(Convenio $convenio)
    {
        $parcela = new ConvenioCronograma();
        return view('convenios.cronograma.create', compact('convenio','parcela'));
    }

    /**
     * Store: aceita unitário (form antigo) ou em massa (tela no estilo do passo 3).
     */
    public function store(Request $request, Convenio $convenio)
    {
        // Se vier em lote (mesmo layout do passo 3)
        $temLote = $request->hasAny(['parcelas_repasse', 'parcelas_contra']);

        if ($temLote) {
            return $this->storeLote($request, $convenio);
        }

        // Fallback: cadastro unitário (mantém seu comportamento atual)
        $data = $this->validateData($request);
        $data['status'] = $this->inferirStatus($data);

        $convenio->cronograma()->create($data);

        return redirect()
            ->route('convenios.cronograma.index', $convenio)
            ->with('success', 'Parcela do cronograma criada com sucesso.');
    }

    /**
     * Edição (view única).
     */
    public function edit(Convenio $convenio, ConvenioCronograma $cronograma)
    {
        abort_unless($cronograma->convenio_id === $convenio->id, 404);

        $item = $cronograma; // <- a view espera $item
        return view('convenios.cronograma.create', compact('convenio','item'));
    }

    public function executar(Convenio $convenio, ConvenioCronograma $parcela)
    {
        abort_unless($parcela->convenio_id === $convenio->id, 404);

        $parcela->update([
            'status'           => 'EXECUTADO',
            'valor_executado'  => $parcela->valor_previsto,
        ]);

        return back()->with('success', 'Parcela marcada como EXECUTADA e valor executado preenchido.');
    }

    public function update(Request $request, Convenio $convenio, ConvenioCronograma $parcela)
    {
        abort_unless($parcela->convenio_id === $convenio->id, 404);

        $data = $request->validate([
            'parcela'          => ['nullable','integer','min:1'],
            'competencia'      => ['nullable','string','max:7'], // AAAA-MM
            'data_prevista'    => ['nullable','date'],
            'status'           => ['required', Rule::in(['PREVISTO','EXECUTADO','ATRASADO'])],
            'valor_previsto'   => ['nullable','numeric','min:0'],
            'valor_executado'  => ['nullable','numeric','min:0'],
            'observacao'       => ['nullable','string'],
            'fonte'            => ['nullable', Rule::in(['REPASSE','CONTRAPARTIDA'])],
        ]);

        if (($data['status'] ?? null) === 'EXECUTADO') {
            $vp = $data['valor_previsto'] ?? $parcela->valor_previsto;
            if (!isset($data['valor_executado']) || $data['valor_executado'] === null) {
                $data['valor_executado'] = $vp;
            }
        }

        $parcela->update($data);

        return redirect()
            ->route('convenios.cronograma.index', $convenio)
            ->with('success', 'Parcela atualizada.');
    }

    /**
     * Exclui uma parcela.
     */
    public function destroy(Convenio $convenio, ConvenioCronograma $cronograma)
    {
        abort_unless($cronograma->convenio_id === $convenio->id, 404);

        $cronograma->delete();

        return back()->with('success', 'Parcela excluída com sucesso.');
    }

    /* ========================== PRIVADOS ========================== */

    /**
     * Lote: recebe arrays 'parcelas_repasse' e 'parcelas_contra' no formato:
     * [
     *   ['percent'=>?, 'valor'=>?, 'competencia'=>?, 'data_prevista'=>?, 'observacao'=>?],
     *   ...
     * ]
     * Recalcula 'valor_previsto' por VALOR explícito ou por % da BASE.
     * Se 'regerar_cronograma' = 1, apaga tudo antes de inserir.
     */
    private function storeLote(Request $request, Convenio $convenio)
    {
        $enabled = (bool) $request->boolean('cronograma_enabled', true);
        $repasseBase = (float) ($convenio->valor_repasse ?? 0);
        $contraBase  = (float) ($convenio->contrapartida  ?? 0);

        $repasse = $request->input('parcelas_repasse', []);
        $contra  = $request->input('parcelas_contra',  []);

        // Nada a salvar (ou desativado)
        if (!$enabled || (empty($repasse) && empty($contra))) {
            return redirect()
                ->route('convenios.cronograma.index', $convenio)
                ->with('success', 'Cronograma atualizado.');
        }

        // Monta as linhas finalizadas para insert
        $linhas = [];
        $linhas = array_merge(
            $linhas,
            $this->montarLinhas($repasse, 'REPASSE', $repasseBase, $convenio->id),
            $this->montarLinhas($contra,  'CONTRAPARTIDA', $contraBase, $convenio->id),
        );

        // Validação leve de cada linha (competência AAAA-MM, datas e numéricos)
        foreach ($linhas as $ln) {
            if (!empty($ln['competencia']) && !preg_match('/^\d{4}\-\d{2}$/', $ln['competencia'])) {
                return back()->with('error', 'Competência inválida em alguma parcela. Use AAAA-MM.')->withInput();
            }
            if (($ln['valor_previsto'] ?? 0) < 0) {
                return back()->with('error', 'Valor previsto não pode ser negativo.')->withInput();
            }
        }

        DB::transaction(function() use ($request, $convenio, $linhas) {
            if ($request->boolean('regerar_cronograma', false)) {
                $convenio->cronograma()->delete();
            }

            // Inserção em lote
            foreach ($linhas as $attrs) {
                $attrs['status'] = $this->inferirStatus($attrs + ['valor_executado' => $attrs['valor_executado'] ?? 0]);
                ConvenioCronograma::create($attrs);
            }
        });

        return redirect()
            ->route('convenios.cronograma.index', $convenio)
            ->with('success', 'Cronograma salvo com sucesso.');
    }

    /**
     * Converte um array de linhas da view em atributos prontos para insert.
     * - Se 'valor' > 0, usa como 'valor_previsto'.
     * - Senão, se 'percent' > 0, calcula por percent sobre $base.
     * - Garante 'parcela' sequencial (1..N) na ordem recebida.
     */
    private function montarLinhas(array $linhas, string $fonte, float $base, int $convenioId): array
    {
        $out = [];
        $i = 0;

        foreach ($linhas as $row) {
            $i++;
            $percent      = (float) ($row['percent'] ?? 0);
            $valorExplic  = (float) ($row['valor']   ?? 0);
            $competencia  = trim((string) ($row['competencia']   ?? ''));
            $dataPrevista = $row['data_prevista'] ?? null;
            $observacao   = trim((string) ($row['observacao']    ?? ''));

            $valorPrevisto = $valorExplic > 0
                ? $valorExplic
                : round(($base * ($percent / 100)), 2);

            // Se nada informado, ignora linha vazia
            $linhaVazia = ($percent <= 0 && $valorExplic <= 0 && !$competencia && !$dataPrevista && !$observacao);
            if ($linhaVazia) {
                $i--; // não incrementa parcela visual para linhas vazias
                continue;
            }

            $out[] = [
                'convenio_id'     => $convenioId,
                'fonte'           => $fonte, // REPASSE | CONTRAPARTIDA
                'parcela'         => $i,
                'competencia'     => $competencia ?: null,
                'data_prevista'   => $dataPrevista ?: null,
                'valor_previsto'  => $valorPrevisto,
                'valor_executado' => 0,
                'status'          => 'PREVISTO',
                'observacao'      => $observacao ?: null,
            ];
        }

        return $out;
    }

    /**
     * Validação centralizada (form unitário).
     */
    private function validateData(Request $r): array
    {
        return $r->validate([
            'parcela'         => ['nullable','integer','min:1'],
            'competencia'     => ['nullable','string','regex:/^\d{4}\-\d{2}$/'], // AAAA-MM
            'data_prevista'   => ['nullable','date'],
            'valor_previsto'  => ['required','numeric','min:0'],
            'valor_executado' => ['required','numeric','min:0'],
            'status'          => ['nullable', Rule::in(['PREVISTO','EXECUTADO','ATRASADO'])],
            'observacao'      => ['nullable','string'],
        ]);
    }

    /**
     * Deduz status.
     */
    private function inferirStatus(array $data): string
    {
        $prev = (float)($data['valor_previsto']  ?? 0);
        $exec = (float)($data['valor_executado'] ?? 0);
        $dataPrevista = $data['data_prevista'] ?? null;

        if ($prev > 0 && $exec >= $prev) {
            return 'EXECUTADO';
        }

        if ($dataPrevista && now()->toDateString() > $dataPrevista && $exec < $prev) {
            return 'ATRASADO';
        }

        return 'PREVISTO';
    }
}
