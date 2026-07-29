@extends('layouts.template')

@section('content')
    @php
        use App\Models\Demanda;

        $isEdit = isset($demanda) && $demanda instanceof Demanda && $demanda->exists;

        $action = $isEdit
            ? route('demandas.update', $demanda)
            : route('demandas.store');

        $vinculoTipo = old('vinculo_tipo', $isEdit ? $demanda->vinculo_tipo : request('vinculo_tipo'));
        $vinculoId   = old('vinculo_id',   $isEdit ? $demanda->vinculo_id   : request('vinculo_id'));

        $initialChecklist = [];
        if (old('checklist_payload')) {
            $initialChecklist = json_decode(old('checklist_payload'), true) ?? [];
        } elseif ($isEdit) {
            $initialChecklist = $demanda->itens->map(fn($i) => [
                'titulo' => $i->titulo,
                'feito' => (bool)$i->feito
            ])->all();
        }

        // Função auxiliar para formatar datas para o input
        $fmtDate = function($date) {
            if (!$date) return '';
            return is_string($date) ? explode(' ', $date)[0] : $date->format('Y-m-d');
        };
    @endphp

    <div class="main-content-container overflow-hidden">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0">{{ $isEdit ? 'Editar Demanda' : 'Nova Demanda' }}</h3>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('demandas.index') }}">Demandas</a></li>
                    <li class="breadcrumb-item active">
                        <span class="text-secondary">{{ $isEdit ? 'Editar' : 'Criar' }}</span>
                    </li>
                </ol>
            </nav>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger shadow-sm">
                <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="card bg-white p-20 rounded-10 border border-white mb-4 shadow-sm">
            <div class="d-flex justify-content-between align-items-center mb-20">
                <h3 class="mb-0">Informações da Atividade</h3>
                @if($vinculoTipo)
                    <span class="badge bg-primary bg-opacity-10 text-primary p-2 px-3 border border-primary border-opacity-25 rounded-pill">
                        <i class="ti ti-link me-1"></i> Vínculo: {{ ucfirst($vinculoTipo) }} #{{ $vinculoId }}
                    </span>
                @endif
            </div>

            <form action="{{ $action }}" method="POST" id="formDemanda" onsubmit="prepararPayload()">
                @csrf
                @if($isEdit) @method('PUT') @endif

                <input type="hidden" name="vinculo_tipo" value="{{ $vinculoTipo }}">
                <input type="hidden" name="vinculo_id" value="{{ $vinculoId }}">
                <input type="hidden" name="checklist_payload" id="checklist_payload">

                <div class="row">
                    <div class="col-lg-12 mb-3">
                        <label class="label fs-16 mb-2">Objeto / Título da Demanda *</label>
                        <input type="text" name="objeto" class="form-control shadow-none"
                               value="{{ old('objeto', $demanda->objeto ?? '') }}" placeholder="Descreva a atividade..." required>
                    </div>

                    <div class="col-lg-4 mb-3">
                        <label class="label fs-16 mb-2">Responsável Técnico *</label>
                        <select name="id_responsavel" class="form-select shadow-none" required>
                            <option value="">Selecione um Agente</option>
                            @foreach($responsaveis as $r)
                                <option value="{{ $r->id }}" @selected(old('id_responsavel', $demanda->id_responsavel ?? '') == $r->id)>
                                    {{ $r->nome }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-4 mb-3">
                        <label class="label fs-16 mb-2">Status do Processo *</label>
                        <select name="status" id="select_status" class="form-select shadow-none" required>
                            @foreach(['cadastrado' => 'Cadastrado', 'em_andamento' => 'Em Andamento', 'pausado' => 'Pausado', 'concluido' => 'Concluído'] as $key => $label)
                                <option value="{{ $key }}" @selected(old('status', $demanda->status ?? 'cadastrado') == $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-4 mb-3">
                        <label class="label fs-16 mb-2">Aceite do Responsável</label>
                        <select name="vaceite" class="form-select shadow-none">
                            <option value="N" @selected(old('vaceite', $demanda->vaceite ?? 'N') == 'N')>Pendente de Ciência</option>
                            <option value="S" @selected(old('vaceite', $demanda->vaceite ?? 'N') == 'S')>Ciente / Aceito</option>
                        </select>
                    </div>

                    {{-- FILA DE DATAS --}}
                    <div class="col-lg-2 mb-3">
                        <label class="label fs-14 mb-2 text-muted">Data Cadastro</label>
                        <input type="date" name="data_cadastro" class="form-control shadow-none"
                               value="{{ old('data_cadastro', $fmtDate($demanda->data_cadastro ?? now())) }}">
                    </div>

                    <div class="col-lg-2 mb-3">
                        <label class="label fs-14 mb-2 text-muted">Início Execução</label>
                        <input type="date" name="data_inicio" id="data_inicio" class="form-control shadow-none"
                               value="{{ old('data_inicio', $fmtDate($demanda->data_inicio ?? '')) }}">
                    </div>

                    <div class="col-lg-2 mb-3">
                        <label class="label fs-14 mb-2 text-muted">Prazo (Dias)</label>
                        <input type="number" name="sistematico" id="sistematico" class="form-control shadow-none"
                               value="{{ old('sistematico', $demanda->sistematico ?? '') }}" placeholder="Ex: 5">
                    </div>

                    <div class="col-lg-3 mb-3">
                        <label class="label fs-14 mb-2 text-muted">Fim Previsto</label>
                        <input type="date" name="data_fim" id="data_fim" class="form-control bg-light border-0"
                               value="{{ old('data_fim', $fmtDate($demanda->data_fim ?? '')) }}" readonly>
                    </div>

                    <div class="col-lg-3 mb-3">
                        <label class="label fs-14 mb-2 fw-bold text-success">Conclusão Real</label>
                        <input type="date" name="data_conclusao" id="data_conclusao" class="form-control shadow-none border-success border-opacity-25"
                               value="{{ old('data_conclusao', $fmtDate($demanda->data_conclusao ?? '')) }}">
                    </div>

                    <div class="col-lg-12 mb-4">
                        <label class="label fs-16 mb-2">Comentários / Observações</label>
                        <textarea name="comentario" class="form-control shadow-none" rows="3" placeholder="Instruções internas...">{{ old('comentario', $demanda->comentario ?? '') }}</textarea>
                    </div>

                    {{-- CHECKLIST --}}
                    <div class="col-lg-12 mb-4 mt-2">
                        <h5 class="section-header py-2 border-bottom mb-3 d-flex align-items-center justify-content-between">
                            <span><i class="ti ti-list-check me-2"></i>Etapas do Checklist</span>
                            <button type="button" class="btn btn-sm btn-outline-primary shadow-none" id="addChecklistItem">
                                <i class="ti ti-plus me-1"></i> Adicionar Item
                            </button>
                        </h5>

                        <div id="listaChecklist" class="d-flex flex-column gap-2 p-3 bg-light rounded-10 border shadow-sm min-vh-10">
                            <div id="msgVazioChecklist" class="text-muted w-100 text-center py-2 d-none">
                                Nenhum item de checklist definido.
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-12 mt-3">
                        <button type="submit" class="btn btn-primary text-white px-4 py-2 fw-bold shadow-none">
                            {{ $isEdit ? 'Atualizar Demanda' : 'Salvar Demanda' }}
                        </button>
                        <a href="{{ route('demandas.index', ['vinculo_tipo' => $vinculoTipo, 'vinculo_id' => $vinculoId]) }}" class="btn btn-outline-secondary px-4 py-2 shadow-none ms-2">Cancelar</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const lista = document.getElementById('listaChecklist');
            const msgVazio = document.getElementById('msgVazioChecklist');
            const initialData = @json($initialChecklist);

            function criarLinha(titulo = '', feito = false) {
                const div = document.createElement('div');
                div.className = "input-group mb-2 shadow-sm item-checklist";
                div.innerHTML = `
        <div class="input-group-text bg-white">
            <input class="form-check-input mt-0 row-feito" type="checkbox" ${feito ? 'checked' : ''} title="Marcar como concluído">
        </div>
        <input type="text" class="form-control row-titulo shadow-none" placeholder="Descrição da etapa..." value="${titulo}">

        <button class="btn btn-remove-item" type="button" style="border: none; background: transparent; color: #dc3545; padding: 0 15px; cursor: pointer;">
            <span style="font-size: 20px; font-weight: bold;">&times;</span>
        </button>
    `;
                lista.appendChild(div);
                msgVazio.classList.add('d-none');
            }

            if (initialData.length > 0) {
                initialData.forEach(item => criarLinha(item.titulo, item.feito));
            } else {
                msgVazio.classList.remove('d-none');
                if(!@json($isEdit)) criarLinha();
            }

            document.getElementById('addChecklistItem').addEventListener('click', () => criarLinha());

            lista.addEventListener('click', function(e) {
                const btnRemover = e.target.closest('.btn-remove-item');
                if (btnRemover) {
                    const item = btnRemover.closest('.item-checklist');
                    item.remove();
                    if (lista.querySelectorAll('.item-checklist').length === 0) {
                        msgVazio.classList.remove('d-none');
                    }
                }
            });

            // Cálculo de datas (mantido original)
            const inputInicio = document.getElementById('data_inicio');
            const inputPrazo  = document.getElementById('sistematico');
            const inputFim    = document.getElementById('data_fim');

            function calcularFim() {
                if (inputInicio.value && inputPrazo.value) {
                    let data = new Date(inputInicio.value + 'T00:00:00');
                    data.setDate(data.getDate() + parseInt(inputPrazo.value));
                    inputFim.value = data.toISOString().split('T')[0];
                }
            }
            inputInicio.addEventListener('change', calcularFim);
            inputPrazo.addEventListener('input', calcularFim);
        });

        // Automação: Data de Conclusão -> Status Concluído
        const inputConclusao = document.getElementById('data_conclusao');
        const selectStatus = document.getElementById('select_status');

        inputConclusao.addEventListener('change', function() {
            if (this.value) {
                selectStatus.value = 'concluido';
                // Opcional: Feedback visual para o usuário
                selectStatus.classList.add('border-success');
            } else {
                // Se apagar a data e o status for concluído, talvez queira voltar para em_andamento
                if (selectStatus.value === 'concluido') {
                    selectStatus.value = 'em_andamento';
                    selectStatus.classList.remove('border-success');
                }
            }
        });

        // O inverso: Se mudar o status para Concluído manualmente, coloca a data de hoje
        selectStatus.addEventListener('change', function() {
            if (this.value === 'concluido' && !inputConclusao.value) {
                inputConclusao.value = new Date().toISOString().split('T')[0];
            }
        });

        function prepararPayload() {
            const itens = [];
            document.querySelectorAll('.item-checklist').forEach(row => {
                const titulo = row.querySelector('.row-titulo').value.trim();
                const feito = row.querySelector('.row-feito').checked;
                if (titulo !== '') {
                    itens.push({ titulo, feito });
                }
            });
            const payloadInput = document.getElementById('checklist_payload');
            if(payloadInput) payloadInput.value = JSON.stringify(itens);
        }
    </script>
@endsection
