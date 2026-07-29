@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Str;
        use Carbon\Carbon;

        $fmtMoney   = fn($v) => 'R$ ' . number_format((float)$v, 2, ',', '.');
        $fmtDate    = fn($d) => $d ? Carbon::parse($d)->format('d/m/Y') : '—';
        $cleanLabel = fn($s) => preg_replace('/^[\p{So}\p{Sk}\p{Sm}\p{Sc}\p{Cn}]+\s*/u', '', (string)$s);
    @endphp

    <div class="main-content-container overflow-hidden">
        {{-- HEADER E BREADCRUMB --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0 fw-bold">Gestão Estratégica de Obras</h3>

            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item">
                        <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                            <span class="text-body fs-14 hover">Dashboard</span>
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <span class="text-secondary fs-14">Obras</span>
                    </li>
                </ol>
            </nav>
        </div>

        {{-- CARDS DE RESUMO (KPIs) --}}
        <div class="row g-3 mb-4">
            @php
                $cards = [
                    ['label'=>'Total Geral',      'key'=>'total', 'bg'=>'primary', 'icon'=>'ri-folders-line'],
                    ['label'=>'Em Planejamento',  'key'=>'elab',  'bg'=>'warning', 'icon'=>'ri-edit-box-line'],
                    ['label'=>'Em Execução',      'key'=>'exec',  'bg'=>'success', 'icon'=>'ri-hammer-line'],
                    ['label'=>'Concluídas',       'key'=>'conc',  'bg'=>'info',    'icon'=>'ri-checkbox-circle-line'],
                ];
            @endphp
            @foreach($cards as $card)
                <div class="col-12 col-md-6 col-xl-3">
                    <div class="card bg-white rounded-10 border border-white h-100 shadow-sm">
                        <div class="card-body p-20 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-secondary fs-14 fw-medium text-uppercase">{{ $card['label'] }}</div>
                                <h2 class="fs-24 fw-bold my-1 text-dark">{{ $stats[$card['key']]['qtd'] ?? 0 }}</h2>
                                <div class="fs-13 text-muted">{{ $fmtMoney($stats[$card['key']]['valor'] ?? 0) }}</div>
                            </div>
                            <div class="rounded-circle d-flex align-items-center justify-content-center bg-{{ $card['bg'] }} bg-opacity-10" style="width:50px;height:50px;">
                                <i class="{{ $card['icon'] }} fs-24 text-{{ $card['bg'] }}"></i>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        {{-- FILTROS AVANÇADOS --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="p-20">
                <form method="GET" action="{{ route('obras.index') }}">
                    <div class="row g-3 align-items-end">
                        {{-- Primeira Linha --}}
                        <div class="col-md-3">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Busca Rápida</label>
                            <input type="text" name="q" class="form-control shadow-none" placeholder="Objeto, local..." value="{{ $q }}">
                        </div>

                        <div class="col-md-3">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Secretaria Responsável</label>
                            <select name="secretaria_id" class="form-select shadow-none">
                                <option value="">Todas</option>
                                @foreach($secretarias as $sec)
                                    <option value="{{ $sec->id }}" @selected(request('secretaria_id') == $sec->id)>
                                        {{ $sec->nome }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Fonte de Recurso</label>
                            <select name="fonte_recurso_id" id="fonte" class="form-select shadow-none">
                                <option value="">Todas</option>
                                <option value="1" @selected(request('fonte_recurso_id') == "1")>Convênio</option>
                                <option value="2" @selected(request('fonte_recurso_id') == "2")>Recurso Próprio</option>
                                <option value="3" @selected(request('fonte_recurso_id') == "3")>À definir</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Situação</label>
                            <select name="situacao" class="form-select shadow-none">
                                <option value="">Todas</option>
                                @foreach($situacoesMap as $key => $dados)
                                    <option value="{{ $key }}" @selected(request('situacao') == $key)>
                                        {{ $dados['label'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Segunda Linha --}}
                        <div class="col-md-3">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase">Tipo</label>
                            <select name="VProjeto" class="form-select shadow-none">
                                <option value="">Todos</option>
                                <option value="S" @selected(request('VProjeto') == 'S')>Apenas Projetos</option>
                                <option value="N" @selected(request('VProjeto') == 'N')>Obras Físicas</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="label text-secondary fs-13 fw-bold mb-2 d-block text-uppercase"> Vínculos</label>
                            <select name="filtro_documento" class="form-select shadow-none">
                                <option value="">Todos</option>
                                <option value="com_convenio" @selected(request('filtro_documento') == 'com_convenio')>Com Convênio</option>
                                <option value="com_licitacao" @selected(request('filtro_documento') == 'com_licitacao')>Com Licitação</option>
                                <option value="completo" @selected(request('filtro_documento') == 'completo')>Ambos (Convênio e Licitação)</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary w-100 fw-bold py-2 text-white" style="height: 44px; border-radius: 8px;">
                                    <i class="ri-filter-fill me-1"></i> Filtrar Resultados
                                </button>
                                <a href="{{ route('obras.index') }}" class="btn btn-light border d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px; border-radius: 8px;" title="Limpar Filtros">
                                    <i class="ri-refresh-line"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        {{-- Mensagens de Alerta --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-left: 5px solid #00C57B;">
                <i class="fas fa-check-circle me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-left: 5px solid #DC3545;">
                <i class="fas fa-exclamation-triangle me-2"></i>
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        {{-- LISTAGEM --}}
        {{-- LISTAGEM - PADRÃO ESTRATÉGICO --}}
        <div class="card bg-white rounded-10 border border-white mb-4 shadow-sm">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 p-20">
                <h4 class="mb-0 fs-18 fw-bold text-dark">Relação de Obras e Projetos</h4>

                <div class="d-flex align-items-center gap-3">
                    {{-- Botão Nova Obra --}}
                    <a href="{{ route('obras.create') }}" class="bg-transparent text-primary fs-14 border-0 p-0 text-decoration-none fw-medium d-flex align-items-center gap-1">
                        <span class="material-symbols-outlined fs-20">add</span> Nova Obra
                    </a>
                </div>
            </div>

            <div class="default-table-area mx-minus-1">
                <div class="table-responsive">
                    <table class="table align-middle w-100 mb-0">
                        <thead>
                        <tr>
                            <th scope="col" class="fw-medium ps-20 text-secondary fs-12 text-uppercase">Objeto / Detalhes</th>
                            <th scope="col" class="fw-medium text-secondary fs-12 text-uppercase">Data Inicio</th>
                            <th scope="col" class="fw-medium text-center text-secondary fs-12 text-uppercase">Tipo</th>
                            <th scope="col" class="fw-medium text-end text-secondary fs-12 text-uppercase">Financeiro / Progresso</th>
                            <th scope="col" class="fw-medium text-end pe-20 text-secondary fs-12 text-uppercase">Ações</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($obras as $obra)
                            @php
                                $isProjeto = ($obra->VProjeto == 'S');
                                $valContrato = (float)($obra->valor_contrato ?? 0);
                                $valExec = (float)($obra->valor_executado ?? 0);
                                $percent = $valContrato > 0 ? (($valExec / $valContrato) * 100) : 0;
                            @endphp
                            <tr>
                                <td class="ps-20">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="text-dark fw-bold fs-12">{{ $obra->secretaria->sigla ?? 'SEC' }}</span>
                                    </div>
                                    <div class="text-primary fw-bold fs-14">{{ Str::limit($obra->objeto, 70) }}</div>
                                    @if($obra->enderecoPrincipal)
                                        <div class="fs-11 text-muted mt-1 text-truncate" style="max-width: 300px;">
                                            <i class="ri-map-pin-2-line"></i> {{ $obra->enderecoPrincipal->logradouro }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <div class="text-dark fs-12 fw-medium mb-1">
                                        <i class="ri-calendar-line text-primary"></i>
                                        {{ $obra->data_inicio ? $obra->data_inicio->format('d/m/Y') : '--/--/----' }}                                    </div>
                                    <div class="text-muted fs-11">
                                        <i class="ri-time-line"></i>
                                        {{ $obra->created_at ? $obra->created_at->format('H:i') : '00:00' }}
                                    </div>
                                </td>
                                <td class="text-center">
                                    @if($isProjeto)
                                        <span class="bg-primary bg-opacity-10 text-primary fs-12 fw-medium d-inline-block px-3 py-1 border-0 shadow-none" style="border-radius: 20px;">
                                    Projeto
                                </span>
                                    @else
                                        <span class="bg-success bg-opacity-10 text-success fs-12 fw-medium d-inline-block px-3 py-1 border-0 shadow-none" style="border-radius: 20px;">
                                    Obra Física
                                </span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-flex flex-column align-items-end">
                                        <div class="fs-13 fw-bold text-dark">{{ $fmtMoney($valContrato) }}</div>
                                        <div class="progress mt-1 mb-1" style="height: 5px; width: 100px; background: #eee; border-radius: 10px;">
                                            <div class="progress-bar {{ $isProjeto ? 'bg-primary' : 'bg-success' }}" style="width: {{ $percent }}%; border-radius: 10px;"></div>
                                        </div>
                                        <div class="fs-11 text-muted">{{ number_format($percent, 1) }}% concluído</div>
                                    </div>
                                </td>
                                <td class="pe-20 text-end">
                                    <div class="d-flex justify-content-end" style="gap: 12px;">
                                        <a href="{{ route('obras.show', $obra) }}" title="Visualizar"><i class="material-symbols-outlined fs-18 text-primary">visibility</i></a>
                                        <a href="{{ route('obras.edit', $obra) }}" title="Editar"><i class="material-symbols-outlined fs-18 text-body">edit</i></a>
                                        <form action="{{ route('obras.destroy', $obra) }}" method="POST" class="d-inline" onsubmit="return confirm('Excluir esta obra?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="bg-transparent border-0 p-0"><i class="material-symbols-outlined fs-18 text-body">delete</i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-5 text-muted">Nenhuma obra encontrada.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- RODAPÉ --}}
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-20 border-top bg-light bg-opacity-25">
                @if($obras->total() > 0)
                    <span class="fs-14 text-body">
                Exibindo <b>{{ $obras->firstItem() }}</b> a <b>{{ $obras->lastItem() }}</b> de <b>{{ $obras->total() }}</b> registros
            </span>
                    <div class="pagination-area">
                        {{ $obras->appends(request()->query())->links() }}
                    </div>
                @else
                    <span class="fs-14 text-muted">Nenhum registro para exibir.</span>
                @endif
            </div>
        </div>
    </div>



    {{-- SCRIPTS --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const btn = document.getElementById('btnIniciarImportacao');
            const inputUrl = document.getElementById('url_import_input');

            // Função Auxiliar: Converte 31/12/2025 para 2025-12-31 (formato do input date)
            function formatarDataParaInput(dataBr) {
                if (!dataBr) return '';
                // Remove espaços e caracteres estranhos
                const limpa = dataBr.replace(/[^\d\/]/g, '').trim();
                const partes = limpa.split('/');
                if (partes.length === 3) {
                    return `${partes[2]}-${partes[1].padStart(2, '0')}-${partes[0].padStart(2, '0')}`;
                }
                return '';
            }

            if (btn) {
                btn.addEventListener('click', function () {
                    const urlTarget = inputUrl.value;

                    if (!urlTarget) {
                        alert('Por favor, cole uma URL válida.');
                        return;
                    }

                    const originalHtml = btn.innerHTML;
                    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Lendo página completa...';
                    btn.disabled = true;

                    fetch("{{ route('obras.importar-url') }}", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json",
                            "Accept": "application/json",
                            "X-CSRF-TOKEN": "{{ csrf_token() }}"
                        },
                        body: JSON.stringify({ url: urlTarget })
                    })
                        .then(async response => {
                            const data = await response.json();
                            if (!response.ok) throw new Error(data.message || 'Erro no servidor');
                            return data;
                        })
                        .then(data => {
                            console.log("DADOS BRUTOS EXTRAÍDOS:", data);

                            // No Controller, usamos 'campos' para trazer todos os textos (div, p, li, tr)
                            const itens = data.dados_extraidos.campos || data.dados_extraidos.obras;

                            if (!itens || itens.length === 0) {
                                alert("Não foi possível extrair textos desta página.");
                                return;
                            }

                            // Varredura Inteligente
                            itens.forEach((item, index) => {
                                // Tenta pegar o texto de 'texto' ou das 'colunas' caso venha de tabela
                                let txt = (item.texto || item.coluna_1 || "").trim();
                                let txtUpper = txt.toUpperCase();

                                // 1. DATA INÍCIO
                                if (txtUpper.includes('DATA INÍCIO:')) {
                                    let valor = txt.split(':')[1].trim();
                                    let campo = document.getElementsByName('data_inicio')[0];
                                    if (campo) campo.value = formatarDataParaInput(valor);
                                }

                                // 2. DATA PREVISTA (DATA FIM)
                                if (txtUpper.includes('DATA PREVISTA:')) {
                                    let valor = txt.split(':')[1].trim();
                                    let campo = document.getElementsByName('data_fim')[0];
                                    if (campo) campo.value = formatarDataParaInput(valor);
                                }

                                // 3. FONTE DE RECURSO
                                if (txtUpper.includes('FONTE:')) {
                                    let valor = txt.split(':')[1].trim();
                                    const selectFonte = document.getElementById('fonte');
                                    if (selectFonte) {
                                        selectFonte.value = valor.toUpperCase().includes('CONVÊNIO') ? "1" : "2";
                                        selectFonte.dispatchEvent(new Event('change'));
                                    }
                                }

                                // 4. LOCALIZAÇÃO E ENDEREÇO
                                if (txtUpper.includes('LOCAL:')) {
                                    let valor = txt.split(':')[1].trim();

                                    // Cria card de endereço se não houver
                                    if (document.querySelectorAll('.endereco-card').length === 0) {
                                        document.getElementById('addEndereco').click();
                                    }

                                    setTimeout(() => {
                                        let card = document.querySelector('.endereco-card');
                                        if (card) {
                                            // Ex: RUA PLÁCIDO ADERALDO CASTELO, 181 - CENTRO...
                                            let partes = valor.split('-');
                                            let ruaNum = partes[0].split(',');

                                            card.querySelector('.js-logradouro').value = ruaNum[0].trim();
                                            if (ruaNum[1]) card.querySelector('.js-numero').value = ruaNum[1].trim();
                                            if (partes[1]) card.querySelector('.js-bairro').value = partes[1].trim();
                                            if (partes[2]) card.querySelector('.js-cep').value = partes[2].replace(/[^\d-]/g, '').trim();

                                            if (typeof atualizarResumo === "function") atualizarResumo(card);
                                        }
                                    }, 400);
                                }

                                // 5. OBJETO (Geralmente é o texto em destaque ou o primeiro parágrafo longo)
                                if (txt.length > 60 && !txt.includes(':') && index < 15) {
                                    let campoObjeto = document.getElementsByName('objeto')[0];
                                    if (campoObjeto && !campoObjeto.value) {
                                        campoObjeto.value = txt;
                                    }
                                }

                                // 6. VALOR ESTIMADO (Caso apareça na varredura de texto)
                                if (txtUpper.includes('VALOR PREVISTO') || txtUpper.includes('VALOR ESTIMADO')) {
                                    let valor = txt.split('R$')[1] ? txt.split('R$')[1].trim() : txt.split(':')[1].trim();
                                    let campoValor = document.getElementById('obra_valor_estimado');
                                    if(campoValor) campoValor.value = valor;
                                }
                            });

                            alert("Página processada! Revise as informações capturadas.");

                            const modalEl = document.getElementById('modalImportar');
                            const modal = bootstrap.Modal.getInstance(modalEl);
                            if (modal) modal.hide();

                        })
                        .catch(error => {
                            console.error("Erro:", error);
                            alert("Erro na extração: " + error.message);
                        })
                        .finally(() => {
                            btn.innerHTML = originalHtml;
                            btn.disabled = false;
                        });
                });
            }
        });
    </script>
@endsection
