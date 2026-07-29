@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Str;

        // Funções auxiliares para manter a consistência do padrão enviado
        $fmtMoney = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
    @endphp

    <div class="main-content-container overflow-hidden">
        {{-- HEADER E BREADCRUMB --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <div>
                <h3 class="mb-0 fw-bold">Lances e Classificação</h3>
                <p class="text-muted mb-0 fs-14">Processo: <span class="fw-bold text-dark">{{ $licitacao->numero_processo }}</span></p>
            </div>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('licitacoes.index') }}" class="text-decoration-none text-body fs-14">Licitações</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary fs-14">Lances</span>
                    </li>
                </ol>
            </nav>
        </div>

        {{-- BOTÕES DE AÇÃO SUPERIOR --}}
        <div class="d-flex justify-content-end gap-2 mb-4">
            <a href="{{ route('licitacoes.show', $licitacao->id) }}" class="btn btn-light border bg-white fw-bold px-3 shadow-sm">
                <i class="ri-arrow-left-line me-1"></i> Voltar
            </a>
            <a href="{{ route('licitacoes.lances.create', $licitacao->id) }}" class="btn btn-primary fw-bold px-3 shadow-sm" style="color: white;">
                <i class="ri-add-line me-1"></i> Registrar Lance
            </a>
        </div>

        @foreach($licitacao->obras as $obra)
            <div class="card bg-white rounded-10 border-0 mb-4 shadow-sm">
                <div class="card-header bg-white border-0 p-4 pb-0">
                    <h5 class="mb-0 fw-bold d-flex align-items-center" style="color: #475569;">
                        <div class="bg-primary bg-opacity-10 p-2 rounded-3 me-3">
                            <i class="ri-building-2-line text-primary"></i>
                        </div>
                        OBRA: {{ $obra->objeto }}
                    </h5>
                </div>

                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table align-middle table-hover mb-0">
                            <thead class="bg-light bg-opacity-50">
                            <tr>
                                <th width="120" class="ps-4 py-3 fw-bold text-secondary fs-12 text-uppercase text-center">Pos.</th>
                                <th class="py-3 fw-bold text-secondary fs-12 text-uppercase">Empresa Participante / CNPJ</th>
                                <th class="py-3 fw-bold text-secondary fs-12 text-uppercase text-center">Valor do Lance</th>
                                <th class="py-3 fw-bold text-secondary fs-12 text-uppercase text-center">Status</th>
                                <th width="150" class="pe-4 py-3 fw-bold text-secondary fs-12 text-uppercase text-end">Ações</th>
                            </tr>
                            </thead>
                            <tbody>
                            @php
                                $lancesObra = $lances->where('obra_id', $obra->id);
                            @endphp
                            @forelse($lancesObra as $lance)
                                @php
                                    // BLINDAGEM CONTRA LANCES ÓRFÃOS
                                    $vinculo = $lance->vinculoParticipante;
                                    $agente = optional($vinculo)->agente;
                                    $isFirst = ($lance->classificacao == 1 && $lance->habilitada == 1);
                                @endphp
                                <tr class="{{ $isFirst ? 'bg-success bg-opacity-10' : '' }}">
                                    <td class="ps-4 text-center">
                                        @if($isFirst)
                                            <div class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-2 fw-bold" style="border-radius: 30px;">
                                                <i class="ri-trophy-line me-1"></i> 1º Lugar
                                            </div>
                                        @else
                                            <span class="fw-bold fs-15 text-secondary">
                                                {{ $lance->classificacao ? '#'.$lance->classificacao : '-' }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark fs-14">
                                            {{-- Uso do optional em cascata para evitar erro no Agente --}}
                                            {{ $agente->nome ?? $agente->razao_social ?? '⚠️ Participante não encontrado' }}
                                        </div>
                                        <div class="text-muted fs-11">
                                            <i class="ri-fingerprint-line"></i> {{ $agente->cnpj ?? 'ID Participante: ' . $lance->participante_id }}
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="fw-bold {{ $isFirst ? 'text-success' : 'text-primary' }} fs-15">
                                            {{ $fmtMoney($lance->valor_proposto) }}
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        @if($lance->habilitada == 1)
                                            <span class="text-success bg-success bg-opacity-10 border border-success fs-11 fw-bold d-inline-block px-3 py-1 shadow-xs" style="border-radius: 30px; min-width: 110px;">
                                                <i class="ri-checkbox-circle-line me-1"></i> HABILITADA
                                            </span>
                                        @else
                                            <span class="text-danger bg-danger bg-opacity-10 border border-danger fs-11 fw-bold d-inline-block px-3 py-1 shadow-xs" style="border-radius: 30px; min-width: 110px;">
                                                <i class="ri-close-circle-line me-1"></i> INABILITADA
                                            </span>
                                        @endif
                                    </td>
                                    <td class="pe-4 text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            <a href="{{ route('licitacoes.lances.edit', [$licitacao->id, $lance->id]) }}"
                                               class="btn btn-sm btn-icon btn-light border"
                                               title="Editar Lance">
                                                <i class="ri-edit-line fs-16"></i>
                                            </a>

                                            <form action="{{ route('licitacoes.lances.destroy', $lance->id) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Tem certeza que deseja excluir este lance?')"
                                                  class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-icon btn-light border text-danger" title="Excluir Lance">
                                                    <i class="ri-delete-bin-line fs-16"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <i class="ri-auction-line fs-40 text-muted opacity-25 d-block mb-2"></i>
                                        <p class="text-muted fs-14 mb-0">Nenhum lance registrado para esta obra.</p>
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
