@extends('layouts.template')

@section('content')
<div class="main-content-container overflow-hidden">
  {{-- Header + Breadcrumb --}}
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
    <h3 class="mb-0">
      {{ isset($tipo) && $tipo?->exists ? 'Editar Tipo de Responsabilidade' : 'Novo Tipo de Responsabilidade' }}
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
        <li class="breadcrumb-item active" aria-current="page">
          <span class="text-secondary">
            {{ isset($tipo) && $tipo?->exists ? 'Editar' : 'Novo' }} Tipo de Responsabilidade
          </span>
        </li>
      </ol>
    </nav>
  </div>

  {{-- Alerts --}}
  @if(session('ok')) <div class="alert alert-success">{{ session('ok') }}</div> @endif
  @if($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
  @endif

  <div class="card bg-white p-20 rounded-10 border border-white mb-4">
    <form method="POST"
          action="{{ isset($tipo) && $tipo?->exists
                      ? route('tipos-responsabilidade.update', $tipo)
                      : route('tipos-responsabilidade.store') }}">
      @csrf
      @if(isset($tipo) && $tipo?->exists) @method('PUT') @endif

      <div class="row">
        {{-- Descrição --}}
        <div class="col-lg-8">
          <div class="mb-20">
            <label class="label fs-16 mb-2">Descrição</label>
            <div class="form-floating">
              <input type="text"
                     name="descricao"
                     id="tpDescricao"
                     class="form-control"
                     placeholder="Ex.: Coordenador(a), Fiscal, Executor…"
                     maxlength="120"
                     required
                     value="{{ old('descricao', $tipo->descricao ?? '') }}">
              <label for="tpDescricao">Descrição</label>
            </div>
          </div>
        </div>

        {{-- Status Ativo --}}
        <div class="col-lg-4">
          <div class="mb-20">
            <label class="label fs-16 mb-2 d-block">Status</label>
            @php
              $checked = old('ativo', isset($tipo) ? (bool)$tipo->ativo : true);
            @endphp
            <div class="form-check mt-2">
    <input type="hidden" name="ativo" value="0">
<input type="checkbox" class="form-check-input" id="tpAtivo" name="ativo" value="1"
       {{ old('ativo', $tipo->ativo ?? true) ? 'checked' : '' }}>
<label for="tpAtivo" class="form-check-label">Ativo</label>
            </div>
          </div>
        </div>

        {{-- Botões --}}
        <div class="col-lg-12">
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary fw-normal text-white">
              {{ isset($tipo) && $tipo?->exists ? 'Salvar Alterações' : 'Criar Tipo' }}
            </button>
            <a href="{{ route('tipos-responsabilidade.index') }}" class="btn btn-danger fw-normal text-white">Cancelar</a>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>
@endsection
