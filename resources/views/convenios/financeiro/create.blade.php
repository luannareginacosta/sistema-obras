@extends('layouts.template')

@section('content')
<div class="main-content-container overflow-hidden">

  {{-- Header --}}
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
    <div>
      <h3 class="mb-0">
        {{ $lancamento->exists ? 'Editar Lançamento Financeiro' : 'Novo Lançamento Financeiro' }}
      </h3>
      <small class="text-secondary d-block mt-1">
        Convênio: <strong>#{{ $convenio->id }}</strong> — Nº <strong>{{ $convenio->numero }}</strong>
      </small>
    </div>
    <div class="d-flex gap-2">
      <a href="{{ route('convenios.financeiro.index', $convenio) }}" class="btn btn-outline-secondary">Voltar</a>
      @if($lancamento->exists)
        <form action="{{ route('convenios.financeiro.destroy', [$convenio, $lancamento]) }}"
              method="POST" onsubmit="return confirm('Excluir este lançamento?')">
          @csrf @method('DELETE')
          <button type="submit" class="btn btn-outline-danger">Excluir</button>
        </form>
      @endif
    </div>
  </div>

  {{-- Alerts --}}
  @if(session('success'))
    <div class="alert alert-success mb-3">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="alert alert-danger mb-3">{{ session('error') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger mb-3">
      <ul class="mb-0">
        @foreach($errors->all() as $e)
          <li>{{ $e }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="card bg-white rounded-10 border border-white">
    <form method="POST"
          enctype="multipart/form-data"  {{-- <== NECESSÁRIO p/ upload --}}
          action="{{ $lancamento->exists
                      ? route('convenios.financeiro.update', [$convenio, $lancamento])
                      : route('convenios.financeiro.store', $convenio) }}">
      @csrf
      @if($lancamento->exists) @method('PUT') @endif

      <div class="card-body p-20">
        <div class="row g-3">

          {{-- Tipo (somente ENTRADA/SAIDA) --}}
          <div class="col-md-3">
            <label class="form-label">Tipo</label>
            @php
              $tipoAtual = old('tipo', $lancamento->tipo ?? 'ENTRADA');
            @endphp
            <select name="tipo" class="form-select" required>
              <option value="ENTRADA" @selected($tipoAtual === 'ENTRADA')>Entrada</option>
              <option value="SAIDA"   @selected($tipoAtual === 'SAIDA')>Saída</option>
            </select>
            @error('tipo') <div class="text-danger small">{{ $message }}</div> @enderror
          </div>

          {{-- Data --}}
          <div class="col-md-3">
            <label class="form-label">Data</label>
            <input type="date" name="data" class="form-control"
                   value="{{ old('data', optional($lancamento->data)->format('Y-m-d')) }}" required>
            @error('data') <div class="text-danger small">{{ $message }}</div> @enderror
          </div>

          {{-- Valor --}}
          <div class="col-md-3">
            <label class="form-label">Valor (R$)</label>
            <input type="number" step="0.01" min="0" name="valor" class="form-control"
                   value="{{ old('valor', isset($lancamento->valor) ? number_format($lancamento->valor, 2, '.', '') : '') }}" required>
            @error('valor') <div class="text-danger small">{{ $message }}</div> @enderror
          </div>

          {{-- Conta bancária --}}
          <div class="col-md-6">
            <label class="form-label">Conta bancária</label>
            <select name="conta_bancaria_id" class="form-select">
              <option value="">— Selecionar —</option>
              @foreach(($contas ?? collect()) as $c)
                <option value="{{ $c->id }}"
                  @selected(old('conta_bancaria_id', $lancamento->conta_bancaria_id ?? null) == $c->id)>
                  {{ $c->rotulo }} @if($c->padrao) — Padrão @endif
                </option>
              @endforeach
            </select>
            <small class="text-secondary">
              Precisa cadastrar uma conta? <a href="{{ route('convenios.contas.index', $convenio) }}">abrir contas</a>.
            </small>
            @error('conta_bancaria_id') <div class="text-danger small">{{ $message }}</div> @enderror
          </div>

          {{-- Origem / Fonte do recurso --}}
          <div class="col-md-3">
            <label class="form-label">Origem</label>
            @php
              $origemAtual = old('fonte_recurso', $lancamento->fonte_recurso);
              $opcoesOrigem = ['Governo Federal','Governo do Estado','Prefeitura Municipal','Outros'];
            @endphp
            <select name="fonte_recurso" class="form-select" required> {{-- alinhe com a validação --}}
              <option value="" disabled @selected(!$origemAtual)>— Selecionar —</option>
              @foreach($opcoesOrigem as $op)
                <option value="{{ $op }}" @selected($origemAtual === $op)>{{ $op }}</option>
              @endforeach
            </select>
            @error('fonte_recurso') <div class="text-danger small">{{ $message }}</div> @enderror
          </div>

          {{-- Comprovante PDF --}}
          <div class="col-md-6">
            <label class="form-label">Comprovante (PDF)</label>
            <input type="file" name="comprovante_pdf" class="form-control" accept="application/pdf">
            @error('comprovante_pdf') <div class="text-danger small">{{ $message }}</div> @enderror

            @if($lancamento->exists && $lancamento->comprovante_pdf)
              <small class="d-block mt-1">
                Atual:
                <a href="{{ Storage::disk('public')->url($lancamento->comprovante_pdf) }}" target="_blank">
                  abrir comprovante
                </a>
              </small>
              <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" name="remover_comprovante" value="1" id="rm_comp">
                <label class="form-check-label" for="rm_comp">Remover comprovante atual</label>
              </div>
            @endif
            <small class="text-secondary d-block mt-1">Apenas PDF, até 10 MB.</small>
          </div>

          {{-- Descrição (documento) --}}
          <div class="col-md-6">
            <label class="form-label">Descrição</label>
            <input type="text" name="documento" class="form-control"
                   value="{{ old('documento', $lancamento->documento) }}" placeholder="Ex.: OB 123, TED, NF 456...">
            @error('documento') <div class="text-danger small">{{ $message }}</div> @enderror
          </div>

          {{-- Observação --}}
          <div class="col-12">
            <label class="form-label">Observação</label>
            <textarea name="observacao" class="form-control" rows="3"
                      placeholder="Observações do lançamento...">{{ old('observacao', $lancamento->observacao) }}</textarea>
            @error('observacao') <div class="text-danger small">{{ $message }}</div> @enderror
          </div>

        </div> {{-- /.row g-3 --}}
      </div> {{-- /.card-body --}}

      <div class="card-footer border-0 d-flex gap-2 p-20 pt-0">
        <a href="{{ route('convenios.financeiro.index', $convenio) }}" class="btn btn-danger text-white">Cancelar</a>
        <button type="submit" class="btn btn-primary text-white">
          {{ $lancamento->exists ? 'Salvar Alterações' : 'Cadastrar Lançamento' }}
        </button>
      </div>
    </form>
  </div>
</div>
@endsection
