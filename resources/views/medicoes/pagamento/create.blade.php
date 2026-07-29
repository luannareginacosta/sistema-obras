@extends('layouts.template')

@section('content')
    @php
        use App\Models\MedicaoPagamento;

        $isEdit = isset($pagamento) && $pagamento instanceof MedicaoPagamento && $pagamento->exists;

        $action = $isEdit
            ? route('medicoes.pagamentos.update', [$medicao, $pagamento])
            : route('medicoes.pagamentos.store',  $medicao);

        $fmtDate = fn($v) => $v instanceof \Carbon\Carbon ? $v->format('Y-m-d') : (is_string($v) ? substr($v,0,10) : '');

        $statusOptions = [
            'aguardando' => 'Aguardando',
            'parcial'    => 'Parcial',
            'pago'       => 'Pago',
        ];
$tipoPagamentoOptions = [
    1  => 'Pagamento de Fornecedor',
    2  => 'Pagamento de Fornecedor e Tributos',
    3  => 'Pagamento de Tributos - INSS',
    4  => 'Pagamento de Tributos - ISS',
    5  => 'Pagamento de Tributos - IRRF',
    6  => 'Pagamento de Tributos - PIS',
    7  => 'Pagamento de Tributos - COFINS',
    8  => 'Pagamento de Tributos - CSLL',
    9  => 'Pagamento de Tributos - Outros',
    10 => 'Outro',
];

$tipoSelecionado = old('tipo_pagamento', $isEdit ? $pagamento->tipo_pagamento : 1);

$tipoAtivo = old('tipo_pagamento', $isEdit ? ($pagamento->tipo_pagamento ?? 1) : 1);
        $st = old('status_pagamento', $isEdit ? ($pagamento->status_pagamento ?? 'aguardando') : 'aguardando');

        $pagamentoArquivos = $pagamentoArquivos ?? [];
    @endphp

    <div class="main-content-container overflow-hidden">

        {{-- Header + Breadcrumb --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h3 class="mb-0">{{ $isEdit ? 'Editar Pagamento' : 'Novo Pagamento' }}</h3>

                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                    Medição #{{ $medicao->id }}
                    @if(!empty($medicao->numero)) — Nº {{ $medicao->numero }} @endif
                    @if(!empty($medicao->competencia)) • {{ $medicao->competencia }} @endif
                </span>
            </div>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('medicoes.index') }}" class="text-decoration-none">Medições</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('medicoes.pagamentos.index', $medicao) }}" class="text-decoration-none">Pagamentos</a>
                    </li>
                    <li class="breadcrumb-item active">
                        <span class="text-secondary">{{ $isEdit ? 'Editar' : 'Criar' }}</span>
                    </li>
                </ol>
            </nav>
        </div>

        {{-- Alerts --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                <i class="ri-check-line me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                <i class="ri-error-warning-line me-2"></i>
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                <strong>Ocorreram alguns erros:</strong>
                <ul class="mt-2 mb-0 ps-3">
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="card bg-white p-20 rounded-10 border border-white mb-4">
            <h3 class="mb-20">{{ $isEdit ? 'Atualização do Pagamento' : 'Cadastro de Pagamento' }}</h3>

            <form action="{{ $action }}" method="POST" enctype="multipart/form-data" novalidate>
                @csrf
                @if($isEdit) @method('PUT') @endif

                <div class="row">

                    <div class="col-lg-3">
                        <div class="mb-20">
                            <label class="label fs-16 mb-2">Data do Pagamento</label>
                            <input type="date" name="data_pagamento"
                                   class="form-control @error('data_pagamento') is-invalid @enderror"
                                   value="{{ old('data_pagamento', $isEdit ? $fmtDate($pagamento->data_pagamento ?? null) : '') }}">
                            @error('data_pagamento') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>
                    </div>
                    {{-- Adicione este bloco ao lado do select de Status --}}


                    <div class="col-lg-3">
                        <div class="mb-20">
                            <label class="label fs-16 mb-2">Valor Pago (R$) *</label>
                            <input type="number" step="0.01" min="0" name="valor_pago"
                                   class="form-control @error('valor_pago') is-invalid @enderror"
                                   value="{{ old('valor_pago', $isEdit ? ($pagamento->valor_pago ?? '') : '') }}"
                                   required>
                            @error('valor_pago') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>
                    </div>
                    <div class="col-lg-3">
                        <div class="mb-20">
                            <label class="label fs-16 mb-2">Tipo de Pagamento *</label>
                            <select name="tipo_pagamento" class="form-select @error('tipo_pagamento') is-invalid @enderror" required>
                                @foreach($tipoPagamentoOptions as $id => $label)
                                    <option value="{{ $id }}" @selected((int)$tipoSelecionado === $id)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('tipo_pagamento') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>
                    </div>
                    <div class="col-lg-3">
                        <div class="mb-20">
                            <label class="label fs-16 mb-2">Status *</label>
                            <select name="status_pagamento" id="status_pagamento"
                                    class="form-select @error('status_pagamento') is-invalid @enderror" required>
                                @foreach($statusOptions as $val => $label)
                                    <option value="{{ $val }}" @selected($st === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status_pagamento') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>
                    </div>

                    <div class="col-lg-12">
                        <div class="mb-20">
                            <label class="label fs-16 mb-2">Descrição / Observação</label>
                            <textarea name="observacao" rows="3"
                                      class="form-control @error('observacao') is-invalid @enderror"
                                      placeholder="Digite uma observação (opcional)">{{ old('observacao', $isEdit ? ($pagamento->observacao ?? '') : '') }}</textarea>
                            @error('observacao') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>
                    </div>

                    {{-- COMPROVANTES (só quando status = pago) --}}
                    <div class="col-lg-12">
                        <div id="box-comprovantes" class="{{ $st === 'pago' ? '' : 'd-none' }}">
                            <div class="mb-20">
                                <label class="label fs-16 mb-2">Comprovante(s) de Pagamento</label>
                                <input type="file" name="comprovantes[]" multiple
                                       class="form-control @error('comprovantes') is-invalid @enderror @error('comprovantes.*') is-invalid @enderror"
                                       accept=".pdf,.jpg,.jpeg,.png">
                                <small class="text-secondary d-block mt-2">
                                    Aceita PDF/JPG/PNG. Você pode anexar mais de um arquivo.
                                </small>
                                @error('comprovantes') <small class="text-danger">{{ $message }}</small> @enderror
                                @error('comprovantes.*') <small class="text-danger">{{ $message }}</small> @enderror
                            </div>

                            {{-- Lista de comprovantes já anexados (edição) --}}
                            @if($isEdit && count($pagamentoArquivos))
                                <div class="mb-20">
                                    <div class="fw-semibold mb-2">Comprovantes anexados</div>

                                    <div class="list-group">
                                        @foreach($pagamentoArquivos as $arq)
                                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                                <div class="d-flex flex-column">
                                                    <div class="fw-medium">
                                                        {{ $arq->nome_original ?? $arq->nome_arquivo ?? ('Arquivo #'.$arq->id) }}
                                                    </div>
                                                    <div class="small text-secondary">
                                                        Enviado em {{ $arq->created_at ? $arq->created_at->format('d/m/Y H:i') : '—' }}
                                                    </div>
                                                </div>

                                                <div class="d-flex gap-2">
                                                    @php
                                                        $url = null;
                                                        if (!empty($arq->arquivo)) {
                                                            $url = Storage::disk('public')->url($arq->arquivo);
                                                        } elseif (!empty($arq->url)) {
                                                            $url = $arq->url;
                                                        }
                                                    @endphp

                                                    @if($url)
                                                        <a class="btn btn-outline-secondary btn-sm"
                                                           href="{{ $url }}" target="_blank" title="Abrir">
                                                            <i class="material-symbols-outlined" style="font-size:18px;line-height:1;">open_in_new</i>
                                                        </a>
                                                    @endif

                                                    <form method="POST"
                                                          action="{{ route('medicoes.pagamentos.arquivos.destroy', [$medicao, $pagamento, $arq]) }}"
                                                          onsubmit="return confirm('Remover este comprovante?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="btn btn-outline-danger btn-sm" type="submit" title="Excluir">
                                                            <i class="material-symbols-outlined" style="font-size:18px;line-height:1;">delete</i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                        </div>
                    </div>

                    <div class="col-lg-12">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary text-white">
                                {{ $isEdit ? 'Atualizar' : 'Salvar' }}
                            </button>

                            <a href="{{ route('medicoes.pagamentos.index', $medicao) }}"
                               class="btn btn-outline-secondary">
                                Cancelar
                            </a>
                        </div>
                    </div>

                </div>
            </form>
        </div>

    </div>

    <script>
        (function(){
            const sel = document.getElementById('status_pagamento');
            const box = document.getElementById('box-comprovantes');
            if(!sel || !box) return;

            function toggle(){
                const v = (sel.value || '').toLowerCase();
                if(v === 'pago'){
                    box.classList.remove('d-none');
                }else{
                    box.classList.add('d-none');
                }
            }

            sel.addEventListener('change', toggle);
            toggle();
        })();
    </script>
@endsection
