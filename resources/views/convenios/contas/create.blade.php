@extends('layouts.template')

@section('content')
    <div class="main-content-container overflow-hidden">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <div>
                <h3 class="mb-0">
                    {{ $conta->exists ? 'Editar Conta Bancária' : 'Nova Conta Bancária' }}
                </h3>
                <small class="text-secondary d-block mt-1">
                    Convênio: <b>{{ $convenio->numero }}</b>
                    @if($convenio->concedente)
                        — {{ $convenio->concedente->sigla ? $convenio->concedente->sigla.' – ' : '' }}{{ $convenio->concedente->descricao }}
                    @endif
                </small>
            </div>
            <a href="{{ route('convenios.contas.index', $convenio) }}" class="btn btn-light">Voltar</a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $e) <li>{{ $e }}</li> @endforeach
                </ul>
            </div>
        @endif

        <div class="card bg-white rounded-10 border border-white">
            {{--
                CORREÇÃO AQUI:
                Para o update, passamos [$convenio, $conta] para preencher os dois parâmetros da rota.
            --}}
            <form class="p-20" method="POST"
                  action="{{ $conta->exists
                      ? route('convenios.contas.update', [$convenio, $conta])
                      : route('convenios.contas.store', $convenio) }}">

                @csrf
                @if($conta->exists)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="label">Banco *</label>
                        <select name="banco" class="form-select" required>
                            <option value="">— Selecione —</option>
                            <option value="001" @selected(old('banco', $conta->banco) == '001')>001 - Banco do Brasil</option>
                            <option value="104" @selected(old('banco', $conta->banco) == '104')>104 - Caixa Econômica Federal</option>
                            <option value="237" @selected(old('banco', $conta->banco) == '237')>237 - Bradesco</option>
                            <option value="341" @selected(old('banco', $conta->banco) == '341')>341 - Itaú</option>
                            <option value="033" @selected(old('banco', $conta->banco) == '033')>033 - Santander</option>
                            <option value="260" @selected(old('banco', $conta->banco) == '260')>260 - Nubank</option>
                            <option value="077" @selected(old('banco', $conta->banco) == '077')>077 - Banco Inter</option>
                            <option value="336" @selected(old('banco', $conta->banco) == '336')>336 - C6 Bank</option>
                            <option value="748" @selected(old('banco', $conta->banco) == '748')>748 - Sicredi</option>
                            <option value="756" @selected(old('banco', $conta->banco) == '756')>756 - Sicoob</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="label">Agência</label>
                        <input type="text" name="agencia" class="form-control"
                               value="{{ old('agencia', $conta->agencia) }}">
                    </div>

                    <div class="col-md-3">
                        <label class="label">Conta</label>
                        <input type="text" name="conta" class="form-control"
                               value="{{ old('conta', $conta->conta) }}">
                    </div>

                    <div class="col-md-3">
                        <label class="label">Operação</label>
                        <input type="text" name="operacao" class="form-control"
                               value="{{ old('operacao', $conta->operacao) }}">
                    </div>

                    <div class="col-md-3">
                        <label class="label">Tipo *</label>
                        @php $tipos = ['CONVENIO','CONTRAPARTIDA','OUTRA']; @endphp
                        <select name="tipo" class="form-select" required>
                            @foreach($tipos as $t)
                                <option value="{{ $t }}" @selected(old('tipo', $conta->tipo) === $t)>
                                    {{ ucfirst(strtolower($t)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="label">Favorecido</label>
                        <input type="text" name="favorecido" class="form-control"
                               value="{{ old('favorecido', $conta->favorecido) }}">
                    </div>

                    <div class="col-md-3">
                        <label class="label">CPF/CNPJ</label>
                        <input type="text" name="cpf_cnpj" class="form-control"
                               value="{{ old('cpf_cnpj', $conta->cpf_cnpj) }}">
                    </div>

                    <div class="col-md-3 d-flex align-items-end">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="padrao" name="padrao" value="1"
                                @checked(old('padrao', $conta->padrao))>
                            <label for="padrao" class="form-check-label">Definir como padrão</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-4" style="gap:10px;">
                    <a href="{{ route('convenios.contas.index', $convenio) }}" class="btn btn-light">Cancelar</a>
                    <button type="submit" class="btn btn-primary text-white">
                        {{ $conta->exists ? 'Salvar alterações' : 'Criar conta' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
