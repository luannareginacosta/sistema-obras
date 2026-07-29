@extends('layouts.template')
@section('content')
@php
    $isEdit = isset($fonte);
    $title  = $isEdit ? 'Editar Fonte de Recurso' : 'Nova Fonte de Recurso';
    $action = $isEdit ? route('fontes.update',$fonte) : route('fontes.store');
    $method = $isEdit ? 'PUT' : 'POST';
@endphp

<div class="main-content-container overflow-hidden">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <h3 class="mb-0">{{ $title }}</h3>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb align-items-center mb-0 lh-1">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('fontes.index') }}" class="text-decoration-none">Fontes</a></li>
                <li class="breadcrumb-item active"><span class="text-secondary">{{ $isEdit ? 'Editar' : 'Criar' }}</span></li>
            </ol>
        </nav>
    </div>

    <div class="card bg-white p-20 rounded-10 border border-white mb-4">
        <form method="POST" action="{{ $action }}">
            @csrf
            @if($method !== 'POST') @method($method) @endif

            <div class="mb-20">
                <label class="label fs-16 mb-2">Código *</label>
                <input type="text" name="codigo" class="form-control @error('codigo') is-invalid @enderror"
                       value="{{ old('codigo',$fonte->codigo ?? '') }}" required>
                @error('codigo') <small class="text-danger">{{ $message }}</small> @enderror
            </div>

            <div class="mb-20">
                <label class="label fs-16 mb-2">Descrição *</label>
                <input type="text" name="descricao" class="form-control @error('descricao') is-invalid @enderror"
                       value="{{ old('descricao',$fonte->descricao ?? '') }}" required>
                @error('descricao') <small class="text-danger">{{ $message }}</small> @enderror
            </div>

            <div class="mb-20">
                <label class="label fs-16 mb-2">Tipo *</label>
                <select name="tipo" class="form-select @error('tipo') is-invalid @enderror" required>
                    @php $tipo = old('tipo',$fonte->tipo ?? 'outro'); @endphp
                    <option value="municipal" {{ $tipo=='municipal'?'selected':'' }}>Municipal</option>
                    <option value="estadual"  {{ $tipo=='estadual'?'selected':'' }}>Estadual</option>
                    <option value="federal"   {{ $tipo=='federal'?'selected':'' }}>Federal</option>
                    <option value="privado"   {{ $tipo=='privado'?'selected':'' }}>Privado</option>
                    <option value="convenio"  {{ $tipo=='convenio'?'selected':'' }}>Convênio</option>
                    <option value="outro"     {{ $tipo=='outro'?'selected':'' }}>Outro</option>
                </select>
                @error('tipo') <small class="text-danger">{{ $message }}</small> @enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary fw-normal text-white">{{ $isEdit?'Atualizar':'Salvar' }}</button>
                <a href="{{ route('fontes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
@endsection
