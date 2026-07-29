@extends('layouts.template')

@section('content')

<div class="card p-4">
    <h4 class="mb-3">Relatório Individual de Convênio</h4>

    <form method="GET" action="">
        <label class="form-label">Selecione o convênio</label>
        <select class="form-select" onchange="if(this.value) window.location=this.value">
            <option value="">Escolha...</option>
            @foreach($convenios as $c)
              <option value="{{ route('convenios.relatorios.individual.show', $c) }}">
                {{ $c->numero }} — {{ $c->concedente->sigla ?? '' }}
              </option>
            @endforeach
        </select>
    </form>
</div>

@endsection
