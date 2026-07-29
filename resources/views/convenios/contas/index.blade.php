@extends('layouts.template')

@section('content')
<div class="main-content-container overflow-hidden">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
    <div>
      <h3 class="mb-0">Contas bancárias</h3>
      <small class="text-secondary d-block mt-1">
        Convênio: <b>{{ $convenio->numero }}</b>
        @if($convenio->concedente) — {{ $convenio->concedente->sigla ? $convenio->concedente->sigla.' – ' : '' }}{{ $convenio->concedente->descricao }} @endif
      </small>
    </div>
    <a href="{{ route('convenios.contas.create', $convenio) }}" class="btn btn-primary text-white">+ Nova conta</a>
  </div>

  @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
  @if(session('error'))   <div class="alert alert-danger">{{ session('error') }}</div> @endif

  <div class="row">
    @forelse($contas as $conta)
      <div class="col-xxl-3 col-md-4 col-sm-6">
        <div class="card bg-white p-20 rounded-10 border border-white mb-4">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <h4 class="fs-16 mb-1">{{ $conta->rotulo }}</h4>
              <div class="text-secondary small">
                Tipo: <b>{{ ucfirst(strtolower($conta->tipo)) }}</b>
                @if($conta->padrao)
                  <span class="badge bg-success bg-opacity-10 text-success ms-2">Padrão</span>
                @endif
              </div>
              @if($conta->favorecido)
                <div class="text-secondary small mt-1">
                  Favorecido: <span class="text-body">{{ $conta->favorecido }}</span>
                  @if($conta->cpf_cnpj)
                    — <span class="text-body">{{ $conta->cpf_cnpj_mascarado ?? $conta->cpf_cnpj }}</span>
                  @endif
                </div>
              @endif
            </div>
            <div class="dropdown">
              <button class="bg-transparent p-0 border-0" data-bs-toggle="dropdown" aria-expanded="false" title="Ações">
                <i class="material-symbols-outlined fs-18 text-secondary">more_vert</i>
              </button>
              <ul class="dropdown-menu dropdown-menu-end">
<li>
  <a class="dropdown-item"
     href="{{ route('convenios.contas.edit', ['convenio' => $convenio->id, 'conta' => $conta->id]) }}">
    Editar
  </a>
</li>           <li>
  <form action="{{ route('convenios.contas.destroy', [$convenio, $conta]) }}"
        method="POST"
        onsubmit="return confirm('Excluir esta conta?');">
    @csrf
    @method('DELETE')
    <button type="submit" class="dropdown-item text-danger">Excluir</button>
  </form>
</li>

              </ul>
            </div>
          </div>

          <div class="mt-2">
            <div class="text-secondary small">Banco</div>
            <div class="text-body">{{ $conta->banco }}</div>
            @if($conta->agencia || $conta->conta || $conta->operacao)
              <div class="text-secondary small mt-2">Detalhes</div>
              <div class="text-body">
                @if($conta->agencia) Ag. {{ $conta->agencia }} @endif
                @if($conta->conta) • C/C {{ $conta->conta }} @endif
                @if($conta->operacao) • Op. {{ $conta->operacao }} @endif
              </div>
            @endif
          </div>
        </div>
      </div>
    @empty
      <div class="col-12">
        <div class="card bg-white p-20 rounded-10 border border-white">
          <div class="text-center text-secondary">Nenhuma conta cadastrada para este convênio.</div>
        </div>
      </div>
    @endforelse
  </div>

  <div class="d-flex justify-content-center">
    {{ $contas->links() }}
  </div>
</div>
@endsection
