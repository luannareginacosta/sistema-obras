{{-- resources/views/convenios/aditivos/create.blade.php --}}
@extends('layouts.template')

@section('content')
    <div class="main-content-container overflow-hidden">

        {{-- Header + Breadcrumb --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <div>
                <h3 class="mb-0">
                    {{ isset($aditivo) && $aditivo->exists ? 'Editar Aditivo' : 'Novo Aditivo' }}
                </h3>
                <small class="text-secondary d-block mt-1">
                    Convênio: <b>{{ $convenio->numero }}</b>
                    @if($convenio->concedente)
                        — {{ $convenio->concedente->sigla ? $convenio->concedente->sigla.' – ' : '' }}{{ $convenio->concedente->descricao }}
                    @endif
                </small>
            </div>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item"><a class="text-decoration-none" href="{{ route('convenios.index') }}">Convênios</a></li>
                    <li class="breadcrumb-item">
                        <a class="text-decoration-none" href="{{ route('convenios.aditivos.index', $convenio) }}">Aditivos</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary">{{ isset($aditivo) && $aditivo->exists ? 'Editar' : 'Novo' }}</span>
                    </li>
                </ol>
            </nav>
        </div>

        {{-- Mensagens --}}
        @if(session('success')) <div class="alert alert-success mb-3">{{ session('success') }}</div> @endif
        @if(session('error'))   <div class="alert alert-danger  mb-3">{{ session('error') }}</div> @endif
        @if($errors->any())
            <div class="alert alert-danger mb-3">
                <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="card bg-white rounded-10 border border-white mb-4">
            <form class="p-20" method="POST" enctype="multipart/form-data" id="form_principal"
                  action="{{ (isset($aditivo) && $aditivo->exists)
                  ? route('convenios.aditivos.update', [$convenio, $aditivo])
                  : route('convenios.aditivos.store',  $convenio) }}">
                @csrf
                @if(isset($aditivo) && $aditivo->exists) @method('PUT') @endif

                <div class="row g-3">
                    {{-- Número / Data de assinatura --}}
                    <div class="col-md-4">
                        <label class="form-label">Número</label>
                        <input type="text" name="numero" class="form-control"
                               value="{{ old('numero', $aditivo->numero ?? '') }}"
                               placeholder="Ex.: 1º Termo Aditivo">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Data de Assinatura *</label>
                        <input type="date" name="data_assinatura" class="form-control"
                               value="{{ old('data_assinatura', optional($aditivo->data_assinatura ?? null)->toDateString()) }}"
                               required>
                    </div>

                    {{-- Tipo / Status --}}
                    <div class="col-md-4">
                        <label class="form-label">Tipo *</label>
                        @php
                            $TIPOS = [
                              'VALOR'          => 'Acréscimo/Supressão de Valor',
                              'PRORROGACAO'    => 'Prorrogação de Prazo',
                              'REMANEJAMENTO'  => 'Remanejamento',
                              'OUTRO'          => 'Outro',
                            ];
                            $tipoSel = old('tipo', $aditivo->tipo ?? 'VALOR'); // padrão: VALOR
                        @endphp
                        <select name="tipo" id="sl_tipo" class="form-select" required>
                            @foreach($TIPOS as $k=>$v)
                                <option value="{{ $k }}" @selected($tipoSel === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Status *</label>
                        @php
                            $STATUS = ['RASCUNHO'=>'Rascunho','VIGENTE'=>'Vigente','REVOGADO'=>'Revogado'];
                            $statusSel = old('status', $aditivo->status ?? 'VIGENTE');
                        @endphp
                        <select name="status" id="sl_status" class="form-select" required>
                            @foreach($STATUS as $k=>$v)
                                <option value="{{ $k }}" @selected($statusSel === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- ====== BLOCO: VALORES (quando tipo = VALOR) ====== --}}
                    @php
                        $v_rep  = old('acrescimo_repasse',      $aditivo->acrescimo_repasse ?? '');
                        $v_ctr  = old('acrescimo_contrapartida',$aditivo->acrescimo_contrapartida ?? '');
                        $v_glb  = old('acrescimo_global',       $aditivo->acrescimo_global ?? '');
                    @endphp
                    <div id="bloco_valor" class="col-12">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Valor Repasse (R$)</label>
                                <input type="number" step="any" name="acrescimo_repasse" id="inp_repasse" class="form-control"
                                       value="{{ $v_rep }}" placeholder="Ex.: 50000.00 ou -1000.00">
                                <small class="text-secondary">Use valor negativo para redução (supressão).</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Valor Contrapartida (R$)</label>
                                <input type="number" step="any" name="acrescimo_contrapartida" id="inp_contra" class="form-control"
                                       value="{{ $v_ctr }}" placeholder="Ex.: 10000.00 ou -500.00">
                                <small class="text-secondary">Use valor negativo para redução (supressão).</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Acréscimo Global (R$)</label>
                                <input type="number" step="any" name="acrescimo_global" id="inp_global"
                                       class="form-control" value="{{ $v_glb }}" readonly>
                                <small class="text-secondary">Calculado: repasse + contrapartida.</small>
                            </div>
                        </div>
                    </div>

                    {{-- ====== BLOCO: VIGÊNCIA (quando tipo = PRORROGACAO) ====== --}}
                    <div id="bloco_prazo" class="col-12 d-none">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nova Vigência (início)</label>
                                <input type="date" name="novo_vigencia_inicio" class="form-control"
                                       value="{{ old('novo_vigencia_inicio', optional($aditivo->novo_vigencia_inicio ?? null)->toDateString()) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nova Vigência (fim)</label>
                                <input type="date" name="novo_vigencia_fim" class="form-control"
                                       value="{{ old('novo_vigencia_fim', optional($aditivo->novo_vigencia_fim ?? null)->toDateString()) }}">
                            </div>
                        </div>
                    </div>

                    {{-- PDF + Justificativa --}}
                    <div class="col-md-6">
                        <label class="form-label">Documento (PDF)</label>
                        <input type="file" name="documento_pdf" class="form-control" accept="application/pdf">
                        @isset($aditivo->documento_pdf)
                            <small class="d-block mt-1">
                                Atual: <a href="{{ Storage::disk('public')->url($aditivo->documento_pdf) }}" target="_blank">abrir PDF</a>
                            </small>
                        @endisset
                    </div>

                    <div class="col-12">
                        <label class="form-label">Justificativa</label>
                        <textarea name="justificativa" class="form-control" rows="3"
                                  placeholder="Descreva o motivo do aditivo...">{{ old('justificativa', $aditivo->justificativa ?? '') }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mt-4">
                    <a href="{{ route('convenios.aditivos.index', $convenio) }}" class="btn btn-light">Cancelar</a>

                    <div class="d-flex" style="gap:10px;">
                        @if(isset($aditivo) && $aditivo->exists)
                            <button type="submit" form="form_deletar" class="btn btn-outline-danger"
                                    onclick="return confirm('Excluir este aditivo? Os efeitos serão revertidos no convênio.');">
                                Excluir
                            </button>
                        @endif

                        <button type="submit" class="btn btn-primary text-white">
                            {{ isset($aditivo) && $aditivo->exists ? 'Salvar alterações' : 'Criar Aditivo' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- FORMULÁRIO DE EXCLUSÃO (Isolado para não quebrar o HTML) --}}
    @if(isset($aditivo) && $aditivo->exists)
        <form id="form_deletar" method="POST" action="{{ route('convenios.aditivos.destroy', [$convenio, $aditivo]) }}" class="d-none">
            @csrf @method('DELETE')
        </form>
    @endif

    @push('scripts')
        @verbatim
            <script>
                (function(){
                    const slTipo   = document.getElementById('sl_tipo');
                    const blocoVal = document.getElementById('bloco_valor');
                    const blocoPrz = document.getElementById('bloco_prazo');

                    const inpRep   = document.getElementById('inp_repasse');
                    const inpCtr   = document.getElementById('inp_contra');
                    const inpGlb   = document.getElementById('inp_global');

                    function toggleBlocos() {
                        const t = slTipo.value;

                        // Tratamento de exibição usando classes Bootstrap nativas
                        if (t === 'VALOR') {
                            blocoVal.classList.remove('d-none');
                            blocoPrz.classList.add('d-none');
                        } else if (t === 'PRORROGACAO') {
                            blocoVal.classList.add('d-none');
                            blocoPrz.classList.remove('d-none');
                        } else {
                            blocoVal.classList.add('d-none');
                            blocoPrz.classList.add('d-none');
                        }
                    }

                    function toNum(v) {
                        const n = parseFloat(v);
                        return isNaN(n) ? 0 : n;
                    }

                    function recomputeGlobal() {
                        const rep = toNum(inpRep.value);
                        const ctr = toNum(inpCtr.value);

                        // Calcula o valor total respeitando somas e subtrações
                        const total = rep + ctr;
                        inpGlb.value = total.toFixed(2);
                    }

                    slTipo.addEventListener('change', toggleBlocos);
                    inpRep?.addEventListener('input', recomputeGlobal);
                    inpCtr?.addEventListener('input', recomputeGlobal);

                    // Inicialização
                    toggleBlocos();
                    recomputeGlobal();
                })();
            </script>
        @endverbatim
    @endpush
@endsection
