@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Carbon;
        use Illuminate\Support\Str;

        Carbon::setLocale('pt_BR');

        $fmtDateTime = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y H:i') : '—';
    @endphp

    <div id="timeline-print-area" class="main-content-container overflow-hidden">

        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0">Timeline Geral</h3>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item active text-secondary">Timeline</li>
                </ol>
            </nav>
        </div>

        {{-- FILTROS (minimalistas) --}}
        <div class="card bg-white rounded-10 border border-white mb-4">
            <div class="p-20">
                <form method="GET" action="{{ route('timeline.index') }}">
                    <div class="row g-3 align-items-end">

                        {{-- Tipo --}}
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small text-muted mb-1">Tipo de vínculo</label>
                            <select name="f_tipo" class="form-select form-select-sm">
                                <option value="">Todos</option>
                                @foreach($tipos as $tipo)
                                    @php $labelTipo = $tipo ? Str::afterLast($tipo, '\\') : '—'; @endphp
                                    <option value="{{ $tipo }}" @selected($fTipo === $tipo)>
                                        {{ $labelTipo }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- ID vínculo --}}
                        <div class="col-lg-2 col-md-3">
                            <label class="form-label small text-muted mb-1">ID vínculo</label>
                            <input type="number" name="f_vinculo_id" class="form-control form-control-sm"
                                   value="{{ $fVinculoId }}" placeholder="#ID">
                        </div>

                        {{-- Usuário --}}
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label small text-muted mb-1">Usuário</label>
                            <select name="f_usuario_id" class="form-select form-select-sm">
                                <option value="">Todos</option>
                                @foreach($usuarios as $u)
                                    <option value="{{ $u->id }}" @selected($fUsuarioId == $u->id)>
                                        {{ $u->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Ação --}}
                        <div class="col-lg-2 col-md-4">
                            <label class="form-label small text-muted mb-1">Ação</label>
                            <select name="f_acao" class="form-select form-select-sm">
                                <option value="">Todas</option>
                                @foreach($acoes as $acao)
                                    <option value="{{ $acao }}" @selected($fAcao === $acao)>
                                        {{ $acao }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- De / Até --}}
                        <div class="col-lg-2 col-md-4">
                            <label class="form-label small text-muted mb-1">De</label>
                            <input type="date" name="f_data_ini" class="form-control form-control-sm"
                                   value="{{ $fDataIni }}">
                        </div>
                        <div class="col-lg-2 col-md-4">
                            <label class="form-label small text-muted mb-1">Até</label>
                            <input type="date" name="f_data_fim" class="form-control form-control-sm"
                                   value="{{ $fDataFim }}">
                        </div>

                        {{-- Busca + botões (alinhados à direita) --}}
                        <div class="col-lg-10">
                            <label class="form-label small text-muted mb-1">Buscar na descrição</label>
                            <div class="d-flex gap-2 flex-wrap">
                                <div class="flex-grow-1 position-relative">
                                    <span class="position-absolute top-50 start-0 translate-middle-y ps-2">
                                        <i class="material-symbols-outlined" style="font-size:18px;">search</i>
                                    </span>
                                    <input type="text" name="q" class="form-control form-control-sm ps-5"
                                           placeholder="Digite parte da descrição..."
                                           value="{{ $q }}">
                                </div>

                                <div class="d-flex gap-2 ms-auto">
                                    <button type="submit"
                                            class="btn btn-outline-primary btn-sm d-flex align-items-center no-print">
                                        <i class="material-symbols-outlined me-1" style="font-size:18px;">tune</i>
                                        Filtrar
                                    </button>

                                    <a href="{{ route('timeline.index') }}"
                                       class="btn btn-outline-secondary btn-sm d-flex align-items-center no-print">
                                        <i class="material-symbols-outlined me-1" style="font-size:18px;">refresh</i>
                                        Limpar
                                    </a>
                                    <a href="{{ route('timeline.relatorio') }}"
                                       class="btn btn-light btn-sm d-flex align-items-center no-print">
                                        <i class="material-symbols-outlined me-1" style="font-size:18px;">print</i>
                                        Relatório
                                    </a>

                                </div>
                            </div>
                        </div>

                    </div>
                </form>
            </div>
        </div>

        {{-- CARD TIMELINE --}}
        <div class="card bg-white border-0 rounded-3 mb-4">
            <div class="card-body p-4">

                <div class="mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h3 class="mb-0">Timeline</h3>
                    <span class="text-muted small">
                        @if($timeline->total())
                            Exibindo <strong>{{ $timeline->firstItem() }}</strong> a
                            <strong>{{ $timeline->lastItem() }}</strong> de
                            <strong>{{ $timeline->total() }}</strong> registros
                        @else
                            Nenhum registro encontrado.
                        @endif
                    </span>
                </div>

                @forelse($timeline as $item)
                    @php
                        $user      = $item->usuario;
                        $foto      = $user?->photo
                            ? \Storage::url($user->photo)
                            : asset('assets/images/admin.png');
                        $tipoLabel = $item->vinculo_tipo
                            ? Str::afterLast($item->vinculo_tipo, '\\')
                            : '—';

                        $dotClass = 'dot-1';
                        if ($item->acao === 'criado')          $dotClass = 'dot-2';
                        elseif ($item->acao === 'atualizado')  $dotClass = 'dot-3';
                        elseif ($item->acao === 'excluido')    $dotClass = 'dot-4';
                    @endphp

                    <div class="position-relative timeline-item mb-4">
                        <span class="time-line-date">
                            {{ $item->created_at?->diffForHumans() ?? $fmtDateTime($item->created_at) }}
                        </span>

                        <div class="border-style-for-timeline {{ $dotClass }}">
                            {{-- Título: Tipo + ID + Ação --}}
                            <h4 class="fs-18 fw-medium mb-2">
                                {{ $tipoLabel }} #{{ $item->vinculo_id }}
                                <span class="text-muted fs-14">– {{ str_replace('_',' ', $item->acao) }}</span>
                            </h4>

                            {{-- Descrição --}}
                            <p class="fs-16 lh-1-8 mb-3">
                                {{ $item->descricao ?? 'Atualização registrada.' }}
                            </p>

                            {{-- Usuário / avatar --}}
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ $foto }}" class="rounded-circle border border-1 border-color-white"
                                         style="width: 34px; height: 34px; object-fit: cover;" alt="user">
                                    <div class="small">
                                        <div>Por: <span class="text-primary">
                                            {{ $user?->name ?? 'Usuário não identificado' }}
                                        </span></div>
                                        <div class="text-muted">
                                            {{ $fmtDateTime($item->created_at) }}
                                        </div>
                                    </div>
                                </div>

                                {{-- Detalhes técnicos (se tiver) --}}
                                @if(!empty($item->dados_anteriores) || !empty($item->dados_novos) || !empty($item->meta))
                                    <details class="small mt-1 w-100 w-md-auto">
                                        <summary class="text-muted cursor-pointer">
                                            Ver detalhes técnicos
                                        </summary>
                                        <pre class="mt-1 small text-muted bg-light p-2 rounded-2">
{{ json_encode([
    'antes'  => $item->dados_anteriores,
    'depois' => $item->dados_novos,
    'meta'   => $item->meta ?? null,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}
                                        </pre>
                                    </details>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-secondary mb-0">Nenhum registro na timeline com os filtros atuais.</p>
                @endforelse

                {{-- Paginação --}}
                @if($timeline->hasPages())
                    <div class="d-flex justify-content-center justify-content-sm-between align-items-center text-center flex-wrap gap-2 pt-3 mt-2 border-top">
                        <span class="fs-15 text-muted">
                            Exibindo <strong>{{ $timeline->firstItem() }}</strong> a
                            <strong>{{ $timeline->lastItem() }}</strong> de
                            <strong>{{ $timeline->total() }}</strong> registros
                        </span>

                        <nav class="custom-pagination no-print" aria-label="Paginação timeline">
                            {{ $timeline->links() }}
                        </nav>
                    </div>
                @endif

            </div>
        </div>

    </div>

    <style>
        @media print {
            /* Esconde tudo */
            body * {
                visibility: hidden !important;
            }

            /* Mostra só a área da timeline */
            #timeline-print-area,
            #timeline-print-area * {
                visibility: visible !important;
            }

            /* Remove completamente qualquer sidebar / header / footer do layout */
            .sidebar,
            .sidebar-area,
            .side-menu,
            .navbar,
            .header,
            .footer,
            header,
            nav {
                display: none !important;
            }

            /* Tira a timeline do layout e coloca em página cheia */
            #timeline-print-area {
                position: absolute !important;
                inset: 0 !important;   /* top:0; right:0; bottom:0; left:0 */
                margin: 0 !important;
                padding: 1cm !important;
                width: auto !important;
            }

            /* Garante que nenhum container externo limite a largura */
            .main-content-container,
            .page-wrapper,
            .main-content {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
            }

            /* Some com botões, filtros, paginação etc */
            .no-print,
            #timeline-print-area .btn,
            #timeline-print-area .btn-group,
            #timeline-print-area form,
            #timeline-print-area .breadcrumb,
            #timeline-print-area .custom-pagination {
                display: none !important;
            }

            .card {
                border: none !important;
                box-shadow: none !important;
            }

            .card-body {
                padding: 0 !important;
            }
        }
    </style>

@endsection
