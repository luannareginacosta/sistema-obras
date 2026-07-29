@extends('layouts.template')

@section('content')
    <div class="main-content-container p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-0">{{ isset($medicao) ? 'Editar Medição' : 'Nova Medição' }}</h3>
                <span class="text-muted">Contrato: <strong>{{ $contrato->numero }}</strong></span>
            </div>
            <a href="{{ route('contratos.show', $contrato->id) }}" class="btn btn-light border">Voltar</a>
        </div>

        {{-- CARDS DE SALDO POR TRECHO (OS) - SEU LAYOUT ORIGINAL --}}
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm p-3 bg-white">
                    <div class="text-secondary small fw-bold text-uppercase">Valor</div>
                    <div id="card_valor_destinado" class="fs-4 fw-bold text-dark">R$ 0,00</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm p-3 bg-white border-start border-4 border-warning">
                    <div class="text-warning small fw-bold text-uppercase">Já Medido</div>
                    <div id="card_ja_medido" class="fs-4 fw-bold text-warning">R$ 0,00</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm p-3 bg-white border-start border-4 border-success">
                    <div class="text-success small fw-bold text-uppercase">Saldo Disponível</div>
                    <div id="card_saldo_os" class="fs-4 fw-bold text-success">R$ 0,00</div>
                </div>
            </div>
        </div>

        <div class="card bg-white p-4 rounded-12 border-0 shadow-sm">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ isset($medicao) ? route('medicoes.update', $medicao->id) : route('medicoes.store') }}" method="POST">
                @csrf
                @if(isset($medicao)) @method('PUT') @endif

                <input type="hidden" name="contrato_id" value="{{ $contrato->id }}">

                <div class="row g-4">
                    {{-- SELEÇÃO DA OBRA --}}
                    <div class="col-lg-6">
                        <label class="form-label fw-bold small text-uppercase">1. Selecione a Obra *</label>
                        <select name="obra_id" id="obra_id" class="form-select form-select-lg" required>
                            <option value="">-- Selecione a Obra --</option>
                            @foreach($obrasDados as $obra)
                                <option value="{{ $obra['id'] }}" @selected(old('obra_id', $medicao->obra_id ?? $obraIdPre) == $obra['id'])>
                                    {{ $obra['objeto'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- SELEÇÃO DA ORDEM DE SERVIÇO --}}
                    <div class="col-lg-6">
                        <label class="form-label fw-bold small text-uppercase text-primary"> Ordem de Serviço *</label>
                        <select name="ordem_servico_id" id="ordem_servico_id" class="form-select form-select-lg border-primary" required disabled>
                            <option value="">-- Selecione a Obra Primeiro --</option>
                        </select>
                    </div>

                    <div class="col-lg-3">
                        <label class="form-label fw-bold small text-uppercase">Nº da Medição</label>
                        <input type="text" name="numero" class="form-control shadow-sm fw-bold" value="{{ old('numero', $medicao->numero ?? $proximoNumero) }}" required>
                    </div>
                    <div class="col-lg-3">
                        <label class="form-label fw-bold small text-uppercase">Competência</label>
                        <input type="month" name="competencia" class="form-control" value="{{ old('competencia', $medicao->competencia ?? '') }}" required>
                    </div>

                    <div class="col-lg-3">
                        <label class="form-label fw-bold small text-uppercase">Data Início</label>
                        <input type="date" name="data_inicio" class="form-control" value="{{ old('data_inicio', isset($medicao) && $medicao->data_inicio ? \Carbon\Carbon::parse($medicao->data_inicio)->format('Y-m-d') : '') }}" required>
                    </div>

                    <div class="col-lg-3">
                        <label class="form-label fw-bold small text-uppercase">Data Fim</label>
                        <input type="date" name="data_fim" class="form-control" value="{{ old('data_fim', isset($medicao) && $medicao->data_fim ? \Carbon\Carbon::parse($medicao->data_fim)->format('Y-m-d') : '') }}" required>
                    </div>

                    <div class="col-lg-4">
                        <label class="form-label fw-bold small text-uppercase text-primary">Valor a Medir (R$)</label>
                        <input type="number" step="0.01" name="valor_medicao" id="valor_medicao" class="form-control form-control-lg border-primary" value="{{ old('valor_medicao', $medicao->valor_medicao ?? '') }}" required>
                    </div>

                    <div class="col-lg-4">
                        <label class="form-label fw-bold small text-uppercase">Origem do Recurso</label>
                        <select name="vimpactoconvenio" class="form-select">
                            <option value="S" @selected(old('vimpactoconvenio', $medicao->vimpactoconvenio ?? 'S') == 'S')>CONVÊNIO</option>
                            <option value="N" @selected(old('vimpactoconvenio', $medicao->vimpactoconvenio ?? '') == 'N')>PRÓPRIO</option>
                        </select>
                    </div>

                    <div class="col-lg-4">
                        <label class="form-label fw-bold small text-uppercase">Status</label>
                        <select name="status_medicao" class="form-select">
                            <option value="rascunho" @selected(old('status_medicao', $medicao->status_medicao ?? 'rascunho') == 'rascunho')>Rascunho</option>

                            <option value="analise_engenharia" @selected(old('status_medicao', $medicao->status_medicao ?? '') == 'analise_engenharia')>Análise Engenharia</option>

                            <option value="aguardando" @selected(old('status_medicao', $medicao->status_medicao ?? '') == 'aguardando')>Aguardando</option>

                            <option value="em_analise_concedente" @selected(old('status_medicao', $medicao->status_medicao ?? '') == 'em_analise_concedente')>Em Análise Concedente</option>

                            <option value="fiscalizacao" @selected(old('status_medicao', $medicao->status_medicao ?? '') == 'fiscalizacao')>Fiscalização</option>

                            <option value="aprovada" @selected(old('status_medicao', $medicao->status_medicao ?? '') == 'aprovada')>Aprovada</option>
                        </select>
                    </div>

                    <div class="col-lg-12">
                        <label class="form-label fw-bold small text-uppercase">Observação</label>
                        <textarea name="observacao" class="form-control" rows="2">{{ old('observacao', $medicao->observacao ?? '') }}</textarea>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary btn-lg px-5 text-white fw-bold shadow-sm">
                        <i class="ti ti-device-floppy me-1"></i> SALVAR MEDIÇÃO
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const listaObras = @json($obrasDados);

        const selectObra = document.getElementById('obra_id');
        const selectOS = document.getElementById('ordem_servico_id');

        // Função para atualizar os cards de saldo superiores
        function atualizarSaldosCards(os) {
            if (os) {
                document.getElementById('card_valor_destinado').innerText = formatarMoeda(os.valor_teto);
                document.getElementById('card_ja_medido').innerText = formatarMoeda(os.medido);
                document.getElementById('card_saldo_os').innerText = formatarMoeda(os.saldo);
                document.getElementById('valor_medicao').setAttribute('max', os.saldo);
            } else {
                resetCards();
            }
        }

        function resetCards() {
            document.getElementById('card_valor_destinado').innerText = "R$ 0,00";
            document.getElementById('card_ja_medido').innerText = "R$ 0,00";
            document.getElementById('card_saldo_os').innerText = "R$ 0,00";
            document.getElementById('valor_medicao').removeAttribute('max');
        }

        function formatarMoeda(valor) {
            return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(valor);
        }

        // Listener para troca de Obra
        selectObra.addEventListener('change', function() {
            const obraId = this.value;
            selectOS.innerHTML = '<option value="">-- Selecione o Trecho --</option>';
            selectOS.disabled = true;
            resetCards();

            if (!obraId) return;

            const obraEncontrada = listaObras.find(item => item.id == obraId);

            if (obraEncontrada && obraEncontrada.ordens_servico.length > 0) {
                obraEncontrada.ordens_servico.forEach(os => {
                    const opt = document.createElement('option');
                    opt.value = os.id;
                    opt.text = os.descricao + " (Saldo: " + formatarMoeda(os.saldo) + ")";
                    // Guardamos os dados da OS no dataset do option para facilitar a atualização dos cards
                    opt.dataset.osData = JSON.stringify(os);

                    // Se estivermos editando, seleciona a OS correta
                    const osIDSelecionada = "{{ old('ordem_servico_id', $medicao->ordem_servico_id ?? '') }}";
                    if(osIDSelecionada == os.id) opt.selected = true;

                    selectOS.appendChild(opt);
                });
                selectOS.disabled = false;

                // Se o select já tiver uma opção selecionada (no load por exemplo), atualiza os cards
                if(selectOS.value) {
                    const data = JSON.parse(selectOS.options[selectOS.selectedIndex].dataset.osData);
                    atualizarSaldosCards(data);
                }
            } else {
                selectOS.innerHTML = '<option value="">Nenhuma OS vinculada a esta obra</option>';
            }
        });

        // Listener para troca de OS (Atualiza os cards quando o usuário escolhe a OS)
        selectOS.addEventListener('change', function() {
            if (this.selectedIndex > 0) {
                const data = JSON.parse(this.options[this.selectedIndex].dataset.osData);
                atualizarSaldosCards(data);
            } else {
                resetCards();
            }
        });

        // Disparo inicial
        document.addEventListener('DOMContentLoaded', () => {
            if(selectObra.value) {
                selectObra.dispatchEvent(new Event('change'));
            }
        });
    </script>
@endsection
