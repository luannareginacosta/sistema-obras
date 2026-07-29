@extends('layouts.template')

@section('content')
<div class="main-content-container overflow-hidden">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
    <h3 class="mb-0">
      {{ $resp->exists ? 'Editar Responsável Técnico' : 'Novo Responsável Técnico' }}
    </h3>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb align-items-center mb-0 lh-1">
        <li class="breadcrumb-item">
          <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
            <span class="text-body fs-14 hover">Dashboard</span>
          </a>
        </li>
        <li class="breadcrumb-item"><span>Obras</span></li>
        <li class="breadcrumb-item">
          <a href="{{ route('projetos.show', $projeto) }}" class="text-decoration-none">Projeto</a>
        </li>
        <li class="breadcrumb-item active" aria-current="page">
          <span class="text-secondary">{{ $resp->exists ? 'Editar Responsável' : 'Novo Responsável' }}</span>
        </li>
      </ol>
    </nav>
  </div>

  @if(session('ok')) <div class="alert alert-success">{{ session('ok') }}</div> @endif
  @if($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
  @endif

  <div class="card bg-white p-20 rounded-10 border border-white mb-4">
    <form method="POST"
          action="{{ $resp->exists
                      ? route('projeto-responsaveis.update', [$projeto, $resp])
                      : route('projeto-responsaveis.store', $projeto) }}">
      @csrf
      @if($resp->exists) @method('PUT') @endif

      <div class="row g-3">
        {{-- Agente --}}
        <div class="col-lg-6">
          <label class="label fs-16 mb-2" for="agente_id">Agente</label>
          <select name="agente_id" id="agente_id" class="form-select" required>
            <option value="">Selecione...</option>
            @foreach($agentes as $a)
              <option value="{{ $a->id }}"
                @selected(old('agente_id', $resp->agente_id) == $a->id)>{{ $a->nome }}</option>
            @endforeach
          </select>
        </div>

        {{-- Tipo de Responsabilidade --}}
        <div class="col-lg-6">
          <label class="label fs-16 mb-2" for="tipo_responsabilidade_id">Tipo de responsabilidade</label>
          <select name="tipo_responsabilidade_id" id="tipo_responsabilidade_id" class="form-select">
            <option value="">—</option>
            @foreach($tipos as $t)
              <option value="{{ $t->id }}"
                @selected(old('tipo_responsabilidade_id', $resp->tipo_responsabilidade_id) == $t->id)>
                {{ $t->descricao }} {{ $t->ativo ? '' : '(inativo)' }}
              </option>
            @endforeach
          </select>
        </div>

        {{-- Principal --}}
        <div class="col-lg-3">
          <label class="label fs-16 mb-2 d-block">Principal</label>
          <input type="hidden" name="principal" value="0">
          <div class="form-check mt-1">
            <input class="form-check-input" type="checkbox" id="principal" name="principal" value="1"
                   {{ old('principal', (bool)$resp->principal) ? 'checked' : '' }}>
            <label class="form-check-label" for="principal">Sim</label>
          </div>
        </div>

        {{-- Início / Fim --}}
        <div class="col-lg-3">
          <label class="label fs-16 mb-2" for="inicio">Início</label>
          <input type="date" class="form-control" id="inicio" name="inicio"
                 value="{{ old('inicio', optional($resp->inicio)->format('Y-m-d')) }}">
        </div>
        <div class="col-lg-3">
          <label class="label fs-16 mb-2" for="fim">Fim</label>
          <input type="date" class="form-control" id="fim" name="fim"
                 value="{{ old('fim', optional($resp->fim)->format('Y-m-d')) }}">
        </div>

        {{-- Liberação --}}
        <div class="col-lg-3">
          <label class="label fs-16 mb-2" for="tipo_liberacao">Tipo de liberação</label>
          <input type="text" class="form-control" id="tipo_liberacao" name="tipo_liberacao" maxlength="100"
                 value="{{ old('tipo_liberacao', $resp->tipo_liberacao) }}" placeholder="Ex.: Portaria, Despacho...">
        </div>
        <div class="col-lg-3">
          <label class="label fs-16 mb-2" for="numero_liberacao">Nº da liberação</label>
          <input type="text" class="form-control" id="numero_liberacao" name="numero_liberacao" maxlength="100"
                 value="{{ old('numero_liberacao', $resp->numero_liberacao) }}" placeholder="Ex.: 123/2025">
        </div>

        {{-- Observação --}}
        <div class="col-lg-12">
          <label class="label fs-16 mb-2" for="observacao">Observação</label>
          <textarea class="form-control" id="observacao" name="observacao" rows="3" maxlength="500">{{ old('observacao', $resp->observacao) }}</textarea>
        </div>

        {{-- Botões --}}
        <div class="col-lg-12">
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary fw-normal text-white">
              {{ $resp->exists ? 'Salvar Alterações' : 'Adicionar Responsável' }}
            </button>
            <a href="{{ route('projetos.show', $projeto) }}" class="btn btn-danger fw-normal text-white">Cancelar</a>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>
@endsection
