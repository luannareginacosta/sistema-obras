@extends('layouts.template')

@section('content')
    @php
        // Verifica se estamos em modo de edição
        $isEdit = isset($lance) && $lance->exists;

        $action = $isEdit
            ? route('licitacoes.lances.update', [$licitacao->id, $lance->id])
            : route('licitacoes.lances.store', $licitacao->id);
    @endphp

    <style>
        .card-header-custom { background: #f8f9fa; border-bottom: 1px solid #eee; padding: 15px 20px; font-weight: 700; color: #333; display: flex; align-items: center; gap: 10px; border-radius: 12px 12px 0 0 !important; }
        .section-card { border: 1px solid #eef0f2; border-radius: 12px; background: #fff; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,.02); }
        .icon-circle { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: #f0f4f8; color: #555; }
        .icon-blue { color: #0d6efd !important; background: rgba(13, 110, 253, 0.1) !important; }
        .border-left-primary { border-left: 4px solid #0d6efd !important; }
        .val-estimado-box { background: #f0f7ff; border: 1px dashed #0d6efd; border-radius: 8px; padding: 10px 15px; }
    </style>

    <div class="main-content-container p-4">
        {{-- CABEÇALHO --}}
        <div class="d-flex justify-content-between align-items-center mb-4" style="max-width: 900px; margin: 0 auto;">
            <div>
                <h2 class="mb-0 fw-bold">{{ $isEdit ? 'Editar Lance' : 'Novo Lance' }}</h2>
                <p class="text-muted small text-uppercase mb-0">Processo: <strong>{{ $licitacao->numero_processo }}</strong></p>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="val-estimado-box d-none d-md-block shadow-sm">
                    <span class="small text-uppercase fw-bold text-primary d-block" style="font-size: 10px;">Estimativa da Licitação</span>
                    <span class="fw-bold text-dark fs-5">R$ {{ number_format($licitacao->valor_estimado, 2, ',', '.') }}</span>
                </div>
                <a href="{{ route('licitacoes.lances', $licitacao->id) }}" class="btn btn-white border shadow-sm">
                    <i class="ti ti-arrow-left me-1"></i> Voltar
                </a>
            </div>
        </div>

        {{-- CARD PRINCIPAL --}}
        <div class="section-card border-left-primary shadow-sm" style="max-width: 900px; margin: 0 auto;">
            <div class="card-header-custom">
                <div class="icon-circle icon-blue"><i class="ti ti-gavel fs-4"></i></div>
                {{ $isEdit ? 'ALTERAR DADOS DA PROPOSTA' : 'DADOS DA PROPOSTA FINANCEIRA' }}
            </div>

            <div class="card-body p-4">
                <form action="{{ $action }}" method="POST">
                    @csrf
                    @if($isEdit) @method('PUT') @endif

                    <div class="row g-4">
                        {{-- SELEÇÃO DA EMPRESA --}}
                        <div class="col-md-12">
                            <label class="form-label fw-bold text-dark small text-uppercase">Empresa Participante *</label>
                            <select name="participante_id" class="form-select border-2" required>
                                <option value="">-- Selecione uma empresa da licitação --</option>
                                @foreach($participantes as $p)
                                    <option value="{{ $p->id }}"
                                        {{ (old('participante_id', $lance->participante_id ?? '') == $p->id) ? 'selected' : '' }}>
                                        {{ $p->agente->nome ?? $p->agente->razao_social }} ({{ $p->agente->cnpj }})
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text text-muted small">Somente empresas vinculadas a esta licitação.</div>
                        </div>

                        {{-- SELEÇÃO DA OBRA --}}
                        <div class="col-md-12">
                            <label class="form-label fw-bold text-dark small text-uppercase">Obra / Lote Relacionado *</label>
                            <select name="obra_id" class="form-select border-2" required>
                                <option value="">-- Selecione a Obra --</option>
                                @foreach($licitacao->obras as $obra)
                                    <option value="{{ $obra->id }}"
                                        {{ (old('obra_id', $lance->obra_id ?? '') == $obra->id) ? 'selected' : '' }}>
                                        {{ $obra->objeto }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- VALOR DO LANCE --}}
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small text-uppercase">Valor Proposto (R$) *</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold text-muted">R$</span>
                                <input type="text" name="valor_proposto"
                                       class="form-control form-control-lg money fw-bold text-primary"
                                       placeholder="0,00"
                                       value="{{ old('valor_proposto', isset($lance) ? number_format($lance->valor_proposto, 2, ',', '.') : '') }}"
                                       required>
                            </div>
                        </div>

                        {{-- SITUAÇÃO --}}
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark small text-uppercase">Situação de Habilitação</label>
                            <select name="habilitada" class="form-select form-select-lg">
                                {{-- Valor 1 para Habilitada (corresponde ao antigo 'S') --}}
                                <option value="1" {{ (old('habilitada', $lance->habilitada ?? '') == '1') ? 'selected' : '' }}>
                                    Habilitada (Entra no Ranking)
                                </option>
                                {{-- Valor 0 para Inabilitada (corresponde ao antigo 'N') --}}
                                <option value="0" {{ (old('habilitada', $lance->habilitada ?? '') == '0') ? 'selected' : '' }}>
                                    Inabilitada / Desclassificada
                                </option>
                            </select>
                            <div class="form-text fs-12 text-muted">
                                Apenas empresas habilitadas participam do cálculo automático da classificação.
                            </div>
                        </div>

                    <div class="text-end mt-5 pt-4 border-top">
                        <button type="submit" class="btn btn-success btn-lg px-5 shadow fw-bold">
                            <i class="ti ti-device-floppy me-1"></i> {{ $isEdit ? 'ATUALIZAR LANCE' : 'GRAVAR LANCE' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
