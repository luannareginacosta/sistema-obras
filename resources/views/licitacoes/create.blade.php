@extends('layouts.template')

@section('content')
    @php
        use App\Models\Licitacao;

        $isEdit = isset($licitacao) && $licitacao instanceof Licitacao && $licitacao->exists;

        $action = $isEdit
            ? route('licitacoes.update', $licitacao)
            : route('licitacoes.store');

        $participantesSelecionados = old(
            'participantes_ids',
            $isEdit ? $licitacao->participantes->pluck('agente_id')->toArray() : []
        );

        /** * INICIALIZAÇÃO DOS LINKS (Correção do erro)
         * 1. Tenta pegar os dados do formulário caso haja erro de validação (old)
         * 2. Se for edição e não houver 'old', pega do banco de dados
         * 3. Se for novo ou vazio, cria um array com um campo em branco
         */
        $oldLinks = old('links', $isEdit ? $licitacao->links->sortBy('ordem')->values()->toArray() : []);

        if (empty($oldLinks)) {
            $oldLinks = [['descricao' => '', 'url' => '', 'ordem' => 1]];
        }
    @endphp

    <div class="main-content-container overflow-hidden">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0">{{ $isEdit ? 'Editar Licitação' : 'Nova Licitação' }}</h3>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('licitacoes.index') }}">Licitações</a></li>
                    <li class="breadcrumb-item active">
                        <span class="text-secondary">{{ $isEdit ? 'Editar' : 'Criar' }}</span>
                    </li>
                </ol>
            </nav>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="card bg-white p-20 rounded-10 border border-white mb-4">
            <h3 class="mb-20">Dados da Licitação</h3>

            <form action="{{ $action }}" method="POST">
                @csrf
                @if($isEdit) @method('PUT') @endif

                <div class="row">

                    <div class="col-lg-6 mb-2">
                        <label class="label fs-16 mb-2">Nº do Processo *</label>
                        <input type="text" name="numero_processo" class="form-control"
                               value="{{ old('numero_processo', $licitacao->numero_processo ?? '') }}" required>
                    </div>

                    <div class="col-lg-6 mb-2">
                        <label class="label fs-16 mb-2">Modalidade *</label>
                        <select name="modalidade" class="form-select" required>
                            <option value="">Selecione</option>
                            @foreach($modalidades as $m)
                                <option value="{{ $m }}" @selected(old('modalidade', $licitacao->modalidade ?? '') == $m)>{{ $m }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-6 mb-2">
                        <label class="label fs-16 mb-2">Tipo de Licitação *</label>
                        <select name="tipo_licitacao" class="form-select" required>
                            <option value="menor_preco">Menor Preço</option>
                            <option value="maior_desconto">Maior Desconto</option>
                            <option value="melhor_tecnica">Melhor Técnica</option>
                            <option value="tecnica_e_preco">Técnica e Preço</option>
                        </select>
                    </div>

                    <div class="col-lg-6 mb-2">
                        <label class="label fs-16 mb-2">Forma de Execução *</label>
                        <select name="forma_execucao" class="form-select" required>
                            <option value="empreitada_preco_global">Empreitada Preço Global</option>
                            <option value="empreitada_preco_unitario">Empreitada Preço Unitário</option>
                            <option value="contratacao_integrada">Contratação Integrada</option>
                        </select>
                    </div>

                    <div class="col-lg-12 mb-2">
                        <label class="label fs-16 mb-2">Objeto *</label>
                        <input type="text" name="objeto" class="form-control"
                               value="{{ old('objeto', $licitacao->objeto ?? '') }}" required>
                    </div>

                    <div class="col-lg-3 mb-2">
                        <label class="label fs-16 mb-2">Data Abertura</label>
                        <input type="date" name="data_abertura" class="form-control"
                               value="{{ old('data_abertura', optional($licitacao->data_abertura)->format('Y-m-d')) }}">
                    </div>

                    <div class="col-lg-3 mb-2">
                        <label class="label fs-16 mb-2">Data Homologação</label>
                        <input type="date" name="data_homologacao" class="form-control"
                               value="{{ old('data_homologacao', optional($licitacao->data_homologacao)->format('Y-m-d')) }}">
                    </div>

                    <div class="col-lg-3 mb-2">
                        <label class="label fs-16 mb-2">Valor Estimado</label>
                        <input type="number" step="0.01" name="valor_estimado" class="form-control"
                               value="{{ old('valor_estimado', $licitacao->valor_estimado ?? '') }}">
                    </div>

                    <div class="col-lg-3 mb-2">
                        <label class="label fs-16 mb-2">Valor Homologado</label>
                        <input type="number" step="0.01" name="valor_homologado" class="form-control"
                               value="{{ old('valor_homologado', $licitacao->valor_homologado ?? '') }}">
                    </div>

                    <div class="col-lg-3 mb-2">
                        <label class="label fs-16 mb-2">Status *</label>
                        <select name="status" class="form-select">
                            <option value="aberta">Aberta</option>
                            <option value="fechada">Fechada</option>
                        </select>
                    </div>
                    <div class="col-lg-3 mb-2">
                        <label class="label fs-16 mb-2">Situação *</label>
                        <select name="situacao" class="form-select" required>
                            <option value="em_andamento" @selected(old('situacao', $licitacao->situacao) == 'em_andamento')>
                                Em Andamento
                            </option>
                            <option value="homologada" @selected(old('situacao', $licitacao->situacao) == 'homologada')>
                                Homologada
                            </option>
                            <option value="fracassada" @selected(old('situacao', $licitacao->situacao) == 'fracassada')>
                                Fracassada
                            </option>
                            <option value="deserta" @selected(old('situacao', $licitacao->situacao) == 'deserta')>
                                Deserta
                            </option>
                        </select>
                    </div>

                    <div class="col-lg-12 mb-2">
                        <label class="label fs-16 mb-2">Objeto Detalhado</label>
                        <textarea name="observacao" class="form-control" rows="3">{{ old('observacao', $licitacao->observacao ?? '') }}</textarea>
                    </div>
                    {{-- LINKS DINÂMICOS (PADRÃO CONVÊNIOS) --}}
                    <div class="col-lg-12 mt-3 mb-4">
                        <div class="p-3 border rounded-10 bg-light bg-opacity-50">
                            <label class="label text-secondary fs-14 fw-bold mb-3 d-block text-uppercase">
                                <i class="ti ti-link me-1"></i> Links de Acesso (Plataforma, Edital, Portal da Transparência)
                            </label>

                            <div id="links-licitacao-repeater" class="d-flex flex-column gap-2">
                                @foreach($oldLinks as $i => $lnk)
                                    <div class="link-item bg-white p-2 border rounded shadow-sm">
                                        <div class="row g-2 align-items-center">
                                            <div class="col-md-4">
                                                <input type="text" name="links[{{ $i }}][descricao]" class="form-control form-control-sm"
                                                       value="{{ $lnk['descricao'] ?? '' }}" placeholder="Descrição (ex: Edital)">
                                            </div>
                                            <div class="col-md-7">
                                                <input type="url" name="links[{{ $i }}][url]" class="form-control form-control-sm"
                                                       value="{{ $lnk['url'] ?? '' }}" placeholder="https://...">
                                            </div>
                                            <div class="col-md-1">
                                                <input type="hidden" name="links[{{ $i }}][ordem]" value="{{ $lnk['ordem'] ?? $i+1 }}">
                                                <button type="button" class="btn btn-sm btn-outline-danger w-100 btn-remover-link" title="Remover Link">
                                                    <i class="ti ti-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <button type="button" id="btn-add-link" class="btn btn-sm btn-primary text-white mt-2">
                                <i class="ti ti-plus"></i> Adicionar Link
                            </button>
                        </div>
                    </div>

                    {{-- PARTICIPANTES --}}
                    <div class="col-lg-12 mb-2 mt-3">
                        <h5 class="section-header py-2 border-bottom mb-3">
                            <i class="ti ti-users me-2"></i>Empresas Participantes
                        </h5>

                        <div class="d-flex gap-2 mb-3">
                            <select id="empresa_select" class="form-select select2">
                                <option value="">Selecione uma empresa para adicionar...</option>
                                @foreach($empresas as $e)
                                    <option value="{{ $e->id }}">{{ $e->nome ?? $e->razao_social }} ({{ $e->cnpj }})</option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-primary text-white d-flex align-items-center" id="addEmpresa">
                                <i class="ti ti-plus me-1"></i> Adicionar
                            </button>
                        </div>

                        {{-- Container onde as empresas aparecem --}}
                        <div id="listaEmpresas" class="d-flex flex-wrap gap-2 p-3 bg-light rounded-10 border shadow-sm min-vh-10">
                            @if($isEdit)
                                @foreach($licitacao->participantes as $part)
                                    <span class="badge bg-primary p-2 d-flex align-items-center fs-14 shadow-sm">
                    <i class="ti ti-businessplan me-2"></i>
                    {{ $part->agente->nome ?? $part->agente->razao_social }}
                    <button type="button" class="btn-close btn-close-white ms-2 remove-empresa" title="Remover"></button>
                    <input type="hidden" name="participantes_ids[]" value="{{ $part->agente_id }}">
                </span>
                                @endforeach
                            @endif

                            {{-- Mensagem caso esteja vazio --}}
                            <div id="msgVazio" class="text-muted w-100 text-center py-2 {{ count($participantesSelecionados) > 0 ? 'd-none' : '' }}">
                                Nenhuma empresa selecionada para este certame.
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-12 mt-3">
                        <button type="submit" class="btn btn-primary text-white">{{ $isEdit ? 'Atualizar' : 'Salvar' }}</button>
                        <a href="{{ route('licitacoes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                    </div>

                </div>
            </form>
        </div>
    </div>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <script>
        // --- LÓGICA DOS LINKS DINÂMICOS ---
        document.addEventListener('DOMContentLoaded', function() {
            const container = document.getElementById('links-licitacao-repeater');
            const btnAdd = document.getElementById('btn-add-link');

            btnAdd.addEventListener('click', function() {
                // Conta quantos itens já existem para definir o índice [i]
                const index = container.querySelectorAll('.link-item').length;

                // Dentro da variável 'const html', altere a classe do botão:
                const html = `
<div class="link-item bg-white p-2 border rounded shadow-sm">
    <div class="row g-2 align-items-center">
        <div class="col-md-4">
            <input type="text" name="links[${index}][descricao]" class="form-control form-control-sm"
                   placeholder="Descrição (ex: Edital)">
        </div>
        <div class="col-md-7">
            <input type="url" name="links[${index}][url]" class="form-control form-control-sm"
                   placeholder="https://...">
        </div>
        <div class="col-md-1">
            <input type="hidden" name="links[${index}][ordem]" value="${index + 1}">
       <button type="button"
        class="btn btn-sm btn-danger btn-remover-link d-flex align-items-center justify-content-center"
        title="Remover Link"
        style="width: 100%; min-height: 32px; background-color: #dc3545 !important; border: none;">
    <i class="ti ti-trash text-white" style="font-size: 1.2rem; color: #fff !important;"></i>
</button>
        </div>
    </div>
</div>
`;

                container.insertAdjacentHTML('beforeend', html);
            });

            // Remover Link (Delegacia de eventos)
            container.addEventListener('click', function(e) {
                if (e.target.closest('.btn-remover-link')) {
                    const itens = container.querySelectorAll('.link-item');
                    // Evita remover se for o único link (opcional)
                    if (itens.length > 1) {
                        e.target.closest('.link-item').remove();
                    } else {
                        // Se for o último, apenas limpa os campos
                        const inputs = e.target.closest('.link-item').querySelectorAll('input');
                        inputs.forEach(i => i.value = '');
                    }
                }
            });
        });

        // --- LÓGICA DAS EMPRESAS (MANTIDA) ---
        document.getElementById('addEmpresa').addEventListener('click', function () {
            const select = document.getElementById('empresa_select');
            const id = select.value;
            const nome = select.options[select.selectedIndex].text;
            const lista = document.getElementById('listaEmpresas');
            const msgVazio = document.getElementById('msgVazio');

            if (!id) return;

            if (document.querySelector('input[value="'+id+'"][name="participantes_ids[]"]')) {
                alert('Esta empresa já foi adicionada.');
                return;
            }

            const span = document.createElement('span');
            span.className = "badge bg-primary p-2 d-flex align-items-center fs-14 shadow-sm";
            span.innerHTML = `
            <i class="ti ti-businessplan me-2"></i>
            ${nome}
            <button type="button" class="btn-close btn-close-white ms-2 remove-empresa"></button>
            <input type="hidden" name="participantes_ids[]" value="${id}">
        `;

            lista.appendChild(span);
            msgVazio.classList.add('d-none');
            select.value = '';
        });

        document.addEventListener('click', function(e){
            if(e.target.classList.contains('remove-empresa')){
                const lista = document.getElementById('listaEmpresas');
                e.target.parentElement.remove();
                if (lista.querySelectorAll('input[name="participantes_ids[]"]').length === 0) {
                    document.getElementById('msgVazio').classList.remove('d-none');
                }
            }
        });
    </script>
@endsection
