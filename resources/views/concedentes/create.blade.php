@extends('layouts.template')

@section('content')
    <div class="main-content-container">
        <div class="mb-4">
            <h3>{{ $concedente->exists ? 'Editar Concedente' : 'Novo Concedente' }}</h3>
        </div>

        <div class="card bg-white p-4">
            <form method="POST"
                  action="{{ $concedente->exists ? route('concedentes.update', $concedente) : route('concedentes.store') }}">
                @csrf
                @if($concedente->exists) @method('PUT') @endif

                <div class="row">
                    {{-- Descrição --}}
                    <div class="col-lg-6 mb-3">
                        <label class="label">Descrição / Nome do Órgão</label>
                        <input type="text" name="descricao" class="form-control"
                               value="{{ old('descricao', $concedente->descricao) }}" required>
                    </div>

                    {{-- Sigla --}}
                    <div class="col-lg-3 mb-3">
                        <label class="label">Sigla</label>
                        <input type="text" name="sigla" class="form-control"
                               value="{{ old('sigla', $concedente->sigla) }}">
                    </div>

                    {{-- Esfera --}}
                    <div class="col-lg-3 mb-3">
                        <label class="label">Esfera</label>
                        <select name="esfera" class="form-select" required>
                            <option value="">Selecione...</option>
                            <option value="federal" @selected(old('esfera', $concedente->esfera) == 'federal')>Federal</option>
                            <option value="estadual" @selected(old('esfera', $concedente->esfera) == 'estadual')>Estadual</option>
                            <option value="municipal" @selected(old('esfera', $concedente->esfera) == 'municipal')>Municipal</option>
                            <option value="privado" @selected(old('esfera', $concedente->esfera) == 'privado')>Privado</option>
                        </select>
                    </div>

                    <div class="col-12 mt-3">
                        <button type="submit" class="btn btn-primary text-white">Salvar</button>
                        <a href="{{ route('concedentes.index') }}" class="btn btn-danger text-white">Cancelar</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
