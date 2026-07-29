<?php

namespace App\Http\Controllers;

use App\Models\ContaBancaria;
use App\Models\Convenio;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContaBancariaController extends Controller
{
    /**
     * Listagem de contas de um convênio específico
     */
    public function index(Convenio $convenio)
    {
        $contas = $convenio->contas()->latest()->paginate(12);
        return view('convenios.contas.index', compact('convenio', 'contas'));
    }

    /**
     * Formulário de criação
     */
    public function create(Convenio $convenio)
    {
        $conta = new ContaBancaria(['tipo' => 'CONVENIO']);
        return view('convenios.contas.create', [
            'convenio' => $convenio,
            'conta'    => $conta,
        ]);
    }

    /**
     * Salvar nova conta
     */
    public function store(Request $request, Convenio $convenio)
    {
        $data = $this->validateData($request);

        // Garante que o campo padrão seja booleano
        $data['padrao'] = $request->has('padrao') ? 1 : 0;

        $conta = $convenio->contas()->create($data);

        return redirect()
            ->route('convenios.contas.edit', [$convenio->id, $conta->id])
            ->with('success', 'Conta criada com sucesso.');
    }

    /**
     * Formulário de edição
     * AJUSTADO: Agora aceita (Convenio $convenio, ContaBancaria $conta)
     * para bater com a assinatura da rota [convenios/{convenio}/contas/{conta}/edit]
     */
    public function edit(Convenio $convenio, ContaBancaria $conta)
    {
        // Segurança: verifica se a conta realmente pertence a este convênio
        abort_unless($conta->convenio_id === $convenio->id, 404);

        return view('convenios.contas.create', compact('convenio', 'conta'));
    }

    /**
     * Atualizar conta existente
     */
    public function update(Request $request, Convenio $convenio, ContaBancaria $conta)
    {
        abort_unless($conta->convenio_id === $convenio->id, 404);

        $data = $this->validateData($request, $conta->id);
        $data['padrao'] = $request->has('padrao') ? 1 : 0;

        $conta->update($data);

        return redirect()
            ->route('convenios.contas.edit', [$convenio->id, $conta->id])
            ->with('success', 'Conta atualizada com sucesso.');
    }

    /**
     * Excluir conta
     */
    public function destroy(Convenio $convenio, ContaBancaria $conta)
    {
        abort_unless($conta->convenio_id === $convenio->id, 404);

        $conta->delete();

        return redirect()
            ->route('convenios.contas.index', $convenio->id)
            ->with('success', 'Conta excluída com sucesso.');
    }

    /**
     * Centralização da validação para evitar repetição de código
     */
    private function validateData(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'banco'      => ['required', 'string', 'max:100'],
            'agencia'    => ['nullable', 'string', 'max:20'],
            'conta'      => ['nullable', 'string', 'max:30'],
            'operacao'   => ['nullable', 'string', 'max:10'],
            'tipo'       => ['required', Rule::in(['CONVENIO', 'CONTRAPARTIDA', 'OUTRA'])],
            'favorecido' => ['nullable', 'string', 'max:255'],
            'cpf_cnpj'   => ['nullable', 'string', 'max:18'],
            'padrao'     => ['nullable'], // Tratado manualmente como boolean acima
        ], [], [
            'banco' => 'Banco',
            'tipo'  => 'Tipo de Conta',
        ]);
    }
}
