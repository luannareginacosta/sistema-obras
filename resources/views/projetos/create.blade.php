@extends('layouts.template')

@section('content')
@php
    /** @var \App\Models\Projeto|null $projeto */
    $isEdit = isset($projeto);
    $title  = $isEdit ? 'Editar Projeto' : 'Novo Projeto';
    $action = $isEdit ? route('projetos.update', $projeto) : route('projetos.store');

    // $agentes: lista unificada (servidores + contratados) vinda do controller
    // $fontes:  fonte de recurso (id, codigo, descricao)
    // $tiposResponsabilidade (opcional): id, descricao

    // preset de responsáveis (para edição ou old())
    $respPreset = old('responsaveis') ?? (
        isset($projeto) ? $projeto->responsaveis->map(function($r){
            return [
                'agente_id'                => $r->agente_id,
                'tipo_responsabilidade_id' => $r->tipo_responsabilidade_id,
                'principal'                => (bool)$r->principal,
                'inicio'                   => optional($r->inicio)->format('Y-m-d'),
                'fim'                      => optional($r->fim)->format('Y-m-d'),
                'tipo_liberacao'           => $r->tipo_liberacao,
                'numero_liberacao'         => $r->numero_liberacao,
                'observacao'               => $r->observacao,
            ];
        })->values()->all() : []
    );

    // endereços preset se vierem do controller ou old()
    $enderecosPreset = old('enderecos', $enderecosPreset ?? []);

    // sua Google Maps API Key
    $gmapsKey = config('services.google.maps_key', 'AIzaSyCuw9jda3BpCq6VkCUqaJySLQq_TYGPsjQ');
@endphp

<div class="main-content-container overflow-hidden">
    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
        <h3 class="mb-0">{{ $title }}</h3>

        <nav aria-label="breadcrumb">
            <ol class="breadcrumb align-items-center mb-0 lh-1">
                <li class="breadcrumb-item">
                    <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
                        <i class="ri-home-8-line fs-15 text-primary me-1"></i>
                        <span class="text-body fs-14 hover">Dashboard</span>
                    </a>
                </li>
                <li class="breadcrumb-item">
                    <a href="{{ route('projetos.index') }}" class="text-decoration-none">Projetos</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">
                    <span class="text-secondary">{{ $isEdit ? 'Editar' : 'Criar' }}</span>
                </li>
            </ol>
        </nav>
    </div>

    {{-- Stepper / Progresso --}}
    <div class="card bg-white p-20 rounded-10 border border-white mb-3">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        @php
          $steps = [
            ['id' => 'step-1', 'label' => 'Dados do Projeto'],
            ['id' => 'step-2', 'label' => 'Responsáveis'],
            ['id' => 'step-3', 'label' => 'Endereços'],
            ['id' => 'step-4', 'label' => 'Transparência & Status'],
            ['id' => 'step-5', 'label' => 'Revisão & Enviar'],
          ];
        @endphp

        <ol class="d-flex align-items-center m-0 p-0" style="list-style:none; gap: 14px;">
          @foreach($steps as $i => $s)
            <li data-step="{{ $i+1 }}" class="wizard-step d-flex align-items-center">
              <span class="rounded-circle d-inline-flex justify-content-center align-items-center me-2"
                    style="width:28px;height:28px;border:1px solid var(--bs-primary);">
                <strong class="fs-14 text-primary">{{ $i+1 }}</strong>
              </span>
              <span class="fs-14">{{ $s['label'] }}</span>
              @if(!$loop->last)
                <i class="material-symbols-outlined text-secondary ms-3">chevron_right</i>
              @endif
            </li>
          @endforeach
        </ol>

        <div class="flex-grow-1 ms-0 ms-xl-4">
          <div class="progress" style="height:8px;">
            <div id="wizardProgress" class="progress-bar" role="progressbar" style="width: 20%;"></div>
          </div>
        </div>
      </div>
    </div>

    {{-- WIZARD + FORM --}}
    <div class="card bg-white p-20 rounded-10 border border-white mb-4">
      <form id="formProjeto" method="POST" action="{{ $action }}" novalidate enctype="multipart/form-data">
        @csrf
        @if($isEdit) @method('PUT') @endif

        {{-- ALERTS --}}
        @if ($errors->any())
          <div class="alert alert-danger mb-3">
            <ul class="mb-0">
              @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
            </ul>
          </div>
        @endif

        <div class="row">
          {{-- LADO ESQUERDO --}}
          <div class="col-lg-8">

            {{-- STEP 1: Dados do Projeto --}}
            <div class="wizard-pane" data-step="1">
              <h3 class="mb-20">Dados do Projeto</h3>

              <div class="row">
                <div class="col-lg-4">
                  <div class="mb-20">
                    <label class="label fs-16 mb-2">Data do Cadastro</label>
                    <div class="form-floating">
                      <input type="date" class="form-control" id="dtCadastro"
                             name="data_cadastro"
                             value="{{ old('data_cadastro', optional($projeto->data_cadastro ?? null)->format('Y-m-d')) }}">
                      <label for="dtCadastro">Data do Cadastro</label>
                    </div>
                  </div>
                </div>

                <div class="col-lg-4">
                  <div class="mb-20">
                    <label class="label fs-16 mb-2">Previsão de Conclusão</label>
                    <div class="form-floating">
                      <input type="date" class="form-control" id="dtPrev"
                             name="previsao_conclusao"
                             value="{{ old('previsao_conclusao', optional($projeto->previsao_conclusao ?? null)->format('Y-m-d')) }}">
                      <label for="dtPrev">Previsão de Conclusão</label>
                    </div>
                  </div>
                </div>

                <div class="col-lg-4">
                  <div class="mb-20">
                    <label class="label fs-16 mb-2">Data de Término</label>
                    <div class="form-floating">
                      <input type="date" class="form-control" id="dtFim"
                             name="data_fim"
                             value="{{ old('data_fim', optional($projeto->data_fim ?? null)->format('Y-m-d')) }}">
                      <label for="dtFim">Data de Término</label>
                    </div>
                  </div>
                </div>

                <div class="col-12">
                  <div class="mb-3">
                    <label class="form-label d-block">Possui convênio?</label>
                    <input type="hidden" name="VConvenio" value="0">
                    <div class="form-check form-switch">
                      <input
                        class="form-check-input @error('VConvenio') is-invalid @enderror"
                        type="checkbox"
                        role="switch"
                        id="VConvenio"
                        name="VConvenio"
                        value="1"
                        {{ old('VConvenio', $projeto->VConvenio ?? false) ? 'checked' : '' }}
                      >
                      <label class="form-check-label" for="VConvenio">
                        {{ old('VConvenio', $projeto->VConvenio ?? false) ? 'Sim' : 'Não' }}
                      </label>
                      @error('VConvenio')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                      @enderror
                    </div>
                    <small class="text-muted">Marque “Sim” se o projeto tiver convênio vinculado.</small>
                  </div>
                </div>

                <div class="col-lg-8">
                  <div class="mb-20">
                    <label class="label fs-16 mb-2">Objeto *</label>
                    <div class="form-floating">
                      <input type="text" class="form-control" id="objeto"
                             name="objeto" required
                             value="{{ old('objeto', $projeto->objeto ?? '') }}"
                             placeholder="Descrição resumida do projeto">
                      <label for="objeto">Descrição resumida do projeto</label>
                    </div>
                  </div>
                </div>

                <div class="col-lg-4">
                  <div class="mb-20">
                    <label class="label fs-16 mb-2">Valor Previsto</label>
                    <div class="form-floating">
                      <input type="number" step="0.01" class="form-control" id="valorPrev"
                             name="valor_previsto"
                             value="{{ old('valor_previsto', $projeto->valor_previsto ?? '') }}"
                             placeholder="0,00">
                      <label for="valorPrev">Valor Previsto</label>
                    </div>
                  </div>
                </div>
              </div>

              {{-- Fonte do Recurso --}}
              <div class="mb-20">
                <label class="label fs-16 mb-2">Fonte do Recurso</label>
                <div class="form-floating">
                  <select class="form-select form-control" id="fonteRecurso" name="fonte_recurso_id">
                    <option value="">-- Selecionar --</option>
                    @foreach($fontes as $f)
                      <option value="{{ $f->id }}"
                        {{ (string)old('fonte_recurso_id', (string)($projeto->fonte_recurso_id ?? '')) === (string)$f->id ? 'selected' : '' }}>
                        {{ $f->codigo }} - {{ $f->descricao }}
                      </option>
                    @endforeach
                  </select>
                  <label for="fonteRecurso">Selecione</label>
                </div>
              </div>
            </div>

            {{-- STEP 2: Responsáveis Técnicos --}}
            <div class="wizard-pane d-none" data-step="2">
              <h3 class="mb-20">Responsáveis Técnicos</h3>
              <div class="d-flex justify-content-between align-items-center mb-2">
                <button type="button" class="btn btn-outline-primary" id="btnAddResp">+ Adicionar Responsável</button>
              </div>

              <div id="respList" class="d-flex flex-column gap-2"></div>
              <div id="respHidden" class="d-none"></div>

              {{-- Template inline (evita include externo) --}}
              <template id="respRowTpl">
                <div class="card bg-white rounded-10 border border-white p-15">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong>Responsável</strong>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-remove-resp">Remover</button>
                  </div>

                  <div class="row g-2">
                    <div class="col-md-6">
                      <div class="form-floating">
                        <select class="form-select in-agente" placeholder="Agente"></select>
                        <label>Agente *</label>
                      </div>
                    </div>

                    <div class="col-md-6">
                      <div class="form-floating">
                        <select class="form-select in-tipo" placeholder="Tipo de Responsabilidade"></select>
                        <label>Tipo de Responsabilidade</label>
                      </div>
                    </div>

                    <div class="col-md-2">
                      <div class="form-check mt-3">
                        <input class="form-check-input in-principal" type="checkbox" value="1" id="">
                        <label class="form-check-label">Principal</label>
                      </div>
                    </div>

                    <div class="col-md-5">
                      <div class="form-floating">
                        <input type="date" class="form-control in-inicio" placeholder="Início">
                        <label>Início</label>
                      </div>
                    </div>

                    <div class="col-md-5">
                      <div class="form-floating">
                        <input type="date" class="form-control in-fim" placeholder="Fim">
                        <label>Fim</label>
                      </div>
                    </div>

                    <div class="col-md-6">
                      <div class="form-floating">
                        <input type="text" class="form-control in-tipo-lib" placeholder="Tipo de Liberação">
                        <label>Tipo de Liberação</label>
                      </div>
                    </div>

                    <div class="col-md-6">
                      <div class="form-floating">
                        <input type="text" class="form-control in-num-lib" placeholder="Nº da Liberação">
                        <label>Nº da Liberação</label>
                      </div>
                    </div>

                    <div class="col-12">
                      <div class="form-floating">
                        <textarea class="form-control in-obs" style="height: 90px" placeholder="Observação"></textarea>
                        <label>Observação</label>
                      </div>
                    </div>
                  </div>
                </div>
              </template>

              @php $respPresetJson = json_encode($respPreset, JSON_UNESCAPED_UNICODE); @endphp
            </div>

            {{-- STEP 3: Endereços --}}
            <div class="wizard-pane d-none" data-step="3">
              <h3 class="mb-20">Endereços do Projeto</h3>
              <div class="d-flex justify-content-between align-items-center mb-2">
                <button type="button" class="btn btn-outline-primary" id="btnAddEndereco">+ Adicionar Endereço</button>
              </div>

              <div id="enderecosList"></div>
              <small class="text-secondary d-block mt-2">
                Clique no mapa para definir a localização; os campos serão preenchidos automaticamente.
              </small>
            </div>

            {{-- STEP 4: Transparência & Status --}}
            <div class="wizard-pane d-none" data-step="4">
              <h3 class="mb-20">Transparência &amp; Status</h3>

              <div class="mb-20">
                @php $vtOld = old('VTransparencia', $projeto->VTransparencia ?? $projeto->Vtransparencia ?? 'N'); @endphp
                <label class="label fs-16 mb-2">Ver na Transparência</label>
                <div class="form-floating">
                  <select class="form-select form-control" id="selectTransp" name="VTransparencia">
                    <option value="N" {{ $vtOld === 'N' ? 'selected' : '' }}>Não</option>
                    <option value="S" {{ $vtOld === 'S' ? 'selected' : '' }}>Sim</option>
                  </select>
                  <label for="selectTransp">Selecione</label>
                </div>
              </div>

              <div class="mb-20">
                @php $stOld = old('Status', $projeto->Status ?? $projeto->status ?? 'rascunho'); @endphp
                <label class="label fs-16 mb-2">Status</label>
                <div class="form-floating">
                  <select class="form-select form-control" id="selectStatus" name="Status">
                    <option value="cadastrado"   {{ $stOld === 'cadastrado' ? 'selected' : '' }}>Cadastrado</option>
                    <option value="pendente"     {{ $stOld === 'pendente' ? 'selected' : '' }}>Pendente</option>
                    <option value="em_andamento" {{ $stOld === 'em_andamento' ? 'selected' : '' }}>Em andamento</option>
                    <option value="atrasado"     {{ $stOld === 'atrasado' ? 'selected' : '' }}>Atrasado</option>
                    <option value="concluido"    {{ $stOld === 'concluido' ? 'selected' : '' }}>Concluído</option>
                    <option value="cancelado"    {{ $stOld === 'cancelado' ? 'selected' : '' }}>Cancelado</option>
                  </select>
                  <label for="selectStatus">Selecione</label>
                </div>
              </div>

              <div class="mb-20">
                @php $faseOld = old('fase', $projeto->fase ?? 'elaboracao'); @endphp
                <label class="label fs-16 mb-2">Fases</label>
                <div class="form-floating">
                  <select class="form-select form-control" id="selectFase" name="fase">
                    <option value="elaboracao" {{ $faseOld==='elaboracao' ? 'selected' : '' }}>Elaboração de Projeto</option>
                    <option value="convenio"   {{ $faseOld==='convenio'   ? 'selected' : '' }}>Formalização do Convênio</option>
                    <option value="licitacao"  {{ $faseOld==='licitacao'  ? 'selected' : '' }}>Em licitação</option>
                    <option value="execucao"   {{ $faseOld==='execucao'   ? 'selected' : '' }}>Em Execução</option>
                    <option value="conclusao"  {{ $faseOld==='conclusao'  ? 'selected' : '' }}>Concluído</option>
                  </select>
                  <label for="selectFase">Selecione</label>
                </div>
              </div>

              <div class="mb-20">
                <label class="label fs-16 mb-2">Notas internas</label>
                <div class="form-floating">
                  <textarea class="form-control" id="notasInternas" style="height: 140px"
                            placeholder="Anotações" name="notas_internas"></textarea>
                  <label for="notasInternas">Anotações (não obrigatório)</label>
                </div>
              </div>
            </div>

            {{-- STEP 5: Revisão --}}
            <div class="wizard-pane d-none" data-step="5">
              <h3 class="mb-20">Revisão & Envio</h3>
              <div class="alert alert-secondary">
                Revise os principais campos antes de enviar.
              </div>
              <div id="wizardResumo" class="row g-3">
                {{-- preenchido via JS --}}
              </div>

              {{-- Observação final (opcional) --}}
              <div class="mb-20 mt-3">
                <label class="label fs-16 mb-2">Observação</label>
                <div class="form-floating">
                  <textarea class="form-control" id="obsProjeto" name="observacao" style="height: 140px"
                            placeholder="Observações do projeto">{{ old('observacao', $projeto->observacao ?? '') }}</textarea>
                  <label for="obsProjeto">Observações do projeto</label>
                </div>
              </div>
            </div>
          </div>

          {{-- LADO DIREITO: Navegação do Wizard --}}
          <div class="col-lg-4">
            <div class="card bg-white rounded-10 border border-white p-15">
              <div class="d-grid gap-2">
                <button id="btnPrev" type="button" class="btn btn-outline-secondary" disabled>← Anterior</button>
                <button id="btnNext" type="button" class="btn btn-primary text-white">Próximo →</button>
                <button id="btnSubmit" type="submit" class="btn btn-success text-white d-none">
                  {{ $isEdit ? 'Atualizar Projeto' : 'Criar Projeto' }}
                </button>
                <a href="{{ route('projetos.index') }}" class="btn btn-light">Cancelar</a>
              </div>
              <hr>
              <div class="small text-secondary">
                <strong>Dica:</strong> você pode voltar e editar qualquer etapa sem perder os dados.
              </div>
            </div>
          </div>
        </div>
      </form>
    </div>
</div>

{{-- Google Maps Web Components --}}
<script type="module" src="https://ajax.googleapis.com/ajax/libs/@googlemaps/extended-component-library/0.6.11/index.min.js"></script>
<gmpx-api-loader key="{{ $gmapsKey }}" solution-channel="GMP_GE_mapsandplacesautocomplete_v2"></gmpx-api-loader>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){

  /* =========================
     WIZARD: navegação + validação
     ========================= */
  const panes = [...document.querySelectorAll('.wizard-pane')];
  const total = panes.length;
  let step   = 1;

  const btnPrev    = document.getElementById('btnPrev');
  const btnNext    = document.getElementById('btnNext');
  const btnSubmit  = document.getElementById('btnSubmit');
  const progressEl = document.getElementById('wizardProgress');

  function showStep(n) {
    step = Math.max(1, Math.min(total, n));
    panes.forEach(p => p.classList.toggle('d-none', Number(p.dataset.step)!==step));

    // botões
    btnPrev.disabled = (step === 1);
    btnNext.classList.toggle('d-none', step === total);
    btnSubmit.classList.toggle('d-none', step !== total);

    // progresso
    const pct = (step/total)*100;
    progressEl.style.width = pct + '%';

    // realça stepper
    document.querySelectorAll('.wizard-step').forEach((li, i) => {
      const active = (i+1) <= step;
      li.querySelector('span.rounded-circle').style.background = active ? 'var(--bs-primary)' : 'transparent';
      li.querySelector('strong').classList.toggle('text-white', active);
      li.querySelector('strong').classList.toggle('text-primary', !active);
    });

    if (step === total) montarResumo();
  }

  function validateStep(n) {
    // Step 1: requer "objeto"
    if (n === 1) {
      const obj = document.querySelector('[name="objeto"]');
      if (!obj || !obj.value.trim()) {
        obj?.focus();
        obj?.classList.add('is-invalid');
        setTimeout(() => obj?.classList.remove('is-invalid'), 1500);
        return false;
      }
    }
    // Exemplo adicional:
    // if (n === 2) {
    //   const temResp = document.querySelectorAll('#respList .card').length > 0;
    //   if (!temResp) { alert('Adicione ao menos um responsável.'); return false; }
    // }
    return true;
  }

  btnPrev.addEventListener('click', () => showStep(step-1));
  btnNext.addEventListener('click', () => {
    if (validateStep(step)) showStep(step+1);
  });

  function montarResumo() {
    const resumo = document.getElementById('wizardResumo');
    if (!resumo) return;

    const get = sel => (document.querySelector(sel)?.value ?? '').trim();
    const objeto   = get('[name="objeto"]');
    const valor    = get('[name="valor_previsto"]');
    const dtPrev   = get('[name="previsao_conclusao"]');
    const status   = get('[name="Status"]');
    const fase     = get('[name="fase"]') || get('#selectFase');
    const transp   = get('[name="VTransparencia"]');
    const qtdResp  = document.querySelectorAll('#respList .card').length;
    const qtdEnd   = document.querySelectorAll('#enderecosList .endereco-card').length;

    resumo.innerHTML = `
      <div class="col-md-6">
        <div class="p-3 rounded-3 border">
          <div class="fw-semibold">Objeto</div>
          <div class="text-secondary">${objeto || '—'}</div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 rounded-3 border">
          <div class="fw-semibold">Valor Previsto</div>
          <div class="text-secondary">${valor ? ('R$ ' + Number(valor).toLocaleString('pt-BR',{minimumFractionDigits:2})) : '—'}</div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="p-3 rounded-3 border">
          <div class="fw-semibold">Prev. Conclusão</div>
          <div class="text-secondary">${dtPrev || '—'}</div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="p-3 rounded-3 border">
          <div class="fw-semibold">Status</div>
          <div class="text-secondary text-capitalize">${status || '—'}</div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="p-3 rounded-3 border">
          <div class="fw-semibold">Fase</div>
          <div class="text-secondary text-capitalize">${fase || '—'}</div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 rounded-3 border">
          <div class="fw-semibold">Transparência</div>
          <div class="text-secondary">${transp==='S'?'Sim':'Não'}</div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="p-3 rounded-3 border">
          <div class="fw-semibold">Responsáveis / Endereços</div>
          <div class="text-secondary">${qtdResp} responsável(is), ${qtdEnd} endereço(s)</div>
        </div>
      </div>
    `;
  }

  // Inicializa Step 1
  showStep(1);


  /* =========================
     RESPONSÁVEIS (REPEATER)
     ========================= */
  const respList   = document.getElementById('respList');
  const respHidden = document.getElementById('respHidden');
  const btnAddResp = document.getElementById('btnAddResp');
  const tplResp    = document.getElementById('respRowTpl');

  const agentes = @json($agentes->map(fn($a)=>['id'=>$a->id,'nome'=>$a->nome,'rotulo'=>($a->tipo ?? ($a->categoria ?? '?')).' - '.$a->nome]));
  const tipos   = @json(($tiposResponsabilidade ?? collect())->map(fn($t)=>['id'=>$t->id,'nome'=>$t->descricao ?? ($t->nome ?? '')]));
  const respPreset = {!! json_encode($respPreset, JSON_UNESCAPED_UNICODE) !!} ?? [];

  function newIdx() {
      return respList.querySelectorAll('.card').length;
  }

  function fillSelect(selectEl, list, placeholder) {
      selectEl.innerHTML = '';
      const opt0 = document.createElement('option');
      opt0.value = '';
      opt0.textContent = placeholder || '-- Selecionar --';
      selectEl.appendChild(opt0);
      list.forEach(o => {
          const opt = document.createElement('option');
          opt.value = o.id;
          opt.textContent = o.rotulo || o.nome || ('ID '+o.id);
          selectEl.appendChild(opt);
      });
  }

  function writeHidden(idx, payload) {
      respHidden.querySelectorAll(`[data-idx="${idx}"]`).forEach(el => el.remove());
      const add = (name, val) => {
          const input = document.createElement('input');
          input.type  = 'hidden';
          input.name  = `responsaveis[${idx}][${name}]`;
          input.value = (val ?? '');
          input.setAttribute('data-idx', idx);
          respHidden.appendChild(input);
      };
      add('agente_id',                payload.agente_id || '');
      add('tipo_responsabilidade_id', payload.tipo_responsabilidade_id || '');
      add('principal',                payload.principal ? '1' : '0');
      add('inicio',                   payload.inicio || '');
      add('fim',                      payload.fim || '');
      add('tipo_liberacao',           payload.tipo_liberacao || '');
      add('numero_liberacao',         payload.numero_liberacao || '');
      add('observacao',               payload.observacao || '');
  }

  function addRespRow(data) {
      data = data || {};
      const idx = newIdx();
      const node = tplResp.content.cloneNode(true);
      respList.appendChild(node);
      const card = respList.lastElementChild;

      const inAg   = card.querySelector('.in-agente');
      const inTp   = card.querySelector('.in-tipo');
      const inPr   = card.querySelector('.in-principal');
      const inIni  = card.querySelector('.in-inicio');
      const inFim  = card.querySelector('.in-fim');
      const inTL   = card.querySelector('.in-tipo-lib');
      const inNL   = card.querySelector('.in-num-lib');
      const inObs  = card.querySelector('.in-obs');

      fillSelect(inAg, agentes, '-- Selecionar Agente --');
      fillSelect(inTp, tipos,   '-- Selecionar Tipo --');

      // preset
      if (data.agente_id) inAg.value = String(data.agente_id);
      if (data.tipo_responsabilidade_id) inTp.value = String(data.tipo_responsabilidade_id);
      inPr.checked = !!data.principal;
      inIni.value  = data.inicio  || '';
      inFim.value  = data.fim     || '';
      inTL.value   = data.tipo_liberacao   || '';
      inNL.value   = data.numero_liberacao || '';
      inObs.value  = data.observacao       || '';

      function syncHidden() {
          writeHidden(idx, {
              agente_id:                inAg.value || '',
              tipo_responsabilidade_id: inTp.value || '',
              principal:                inPr.checked,
              inicio:                   inIni.value || '',
              fim:                      inFim.value || '',
              tipo_liberacao:           inTL.value || '',
              numero_liberacao:         inNL.value || '',
              observacao:               inObs.value || '',
          });
      }

      [inAg, inTp, inPr, inIni, inFim, inTL, inNL, inObs].forEach(el => {
          el.addEventListener(el.type === 'checkbox' ? 'change' : 'input', syncHidden);
      });

      syncHidden();

      card.querySelector('.btn-remove-resp')?.addEventListener('click', function(){
          card.remove();
          respHidden.querySelectorAll(`[data-idx="${idx}"]`).forEach(el => el.remove());
      });
  }

  btnAddResp?.addEventListener('click', function(){ addRespRow({}); });

  if (Array.isArray(respPreset) && respPreset.length) {
      respPreset.forEach(r => addRespRow(r || {}));
  } // Senão, começa vazio (sem responsável)

  /* =========================
     ENDEREÇOS (dinâmicos + mapa)
     ========================= */
  const list   = document.getElementById('enderecosList');
  const btnAdd = document.getElementById('btnAddEndereco');

  const DEFAULT_CENTER = {lat: -3.7319, lng: -38.5267}; // Fortaleza
  const DEFAULT_ZOOM   = 12;

  function enderecoTemplate(idx, data) {
      data = data || {};
      function v(k, d){ return (data[k] != null ? data[k] : (d || '')); }

      return ''+
      '<div class="card bg-white rounded-10 border border-white p-3 mb-3 endereco-card">'+
        '<div class="d-flex justify-content-between align-items-center mb-2">'+
          '<strong>Endereço #'+(idx+1)+'</strong>'+
          '<div class="d-flex align-items-center" style="gap:8px;">'+
            '<button type="button" class="btn btn-sm btn-outline-secondary btn-street">Ver rua</button>'+
            '<button type="button" class="btn btn-sm btn-outline-danger btn-remove">Remover</button>'+
          '</div>'+
        '</div>'+

        '<input type="hidden" name="enderecos['+idx+'][id]" value="'+v('id','')+'">'+

        '<div class="row g-2">'+
          '<div class="col-md-6"><div class="form-floating">'+
            '<input class="form-control" name="enderecos['+idx+'][descricao]" value="'+v('descricao')+'" placeholder="Descrição">'+
            '<label>Descrição</label></div></div>'+

          '<div class="col-md-6"><div class="form-floating">'+
            '<input class="form-control" name="enderecos['+idx+'][logradouro]" value="'+v('logradouro')+'" placeholder="Logradouro">'+
            '<label>Logradouro</label></div></div>'+

          '<div class="col-md-4"><div class="form-floating">'+
            '<input class="form-control" name="enderecos['+idx+'][bairro]" value="'+v('bairro')+'" placeholder="Bairro">'+
            '<label>Bairro</label></div></div>'+

          '<div class="col-md-2"><div class="form-floating">'+
            '<input class="form-control" name="enderecos['+idx+'][numero]" value="'+v('numero')+'" placeholder="Número">'+
            '<label>Número</label></div></div>'+

          '<div class="col-md-3"><div class="form-floating">'+
            '<input class="form-control" name="enderecos['+idx+'][cidade]" value="'+v('cidade')+'" placeholder="Cidade">'+
            '<label>Cidade</label></div></div>'+

          '<div class="col-md-1"><div class="form-floating">'+
            '<input class="form-control" name="enderecos['+idx+'][uf]" value="'+v('uf')+'" maxlength="2" placeholder="UF">'+
            '<label>UF</label></div></div>'+

          '<div class="col-md-2"><div class="form-floating">'+
            '<input class="form-control" name="enderecos['+idx+'][cep]" value="'+v('cep')+'" placeholder="CEP">'+
            '<label>CEP</label></div></div>'+

          '<div class="col-md-6"><div class="form-floating">'+
            '<input class="form-control" name="enderecos['+idx+'][complemento]" value="'+v('complemento')+'" placeholder="Complemento">'+
            '<label>Complemento</label></div></div>'+

          '<div class="col-md-3"><div class="form-floating">'+
            '<input class="form-control lat" name="enderecos['+idx+'][latitude]" value="'+v('latitude','')+'" placeholder="Latitude" readonly>'+
            '<label>Latitude</label></div></div>'+

          '<div class="col-md-3"><div class="form-floating">'+
            '<input class="form-control lng" name="enderecos['+idx+'][longitude]" value="'+v('longitude','')+'" placeholder="Longitude" readonly>'+
            '<label>Longitude</label></div></div>'+
        '</div>'+

        '<div class="rounded-3 overflow-hidden mt-2" style="height:250px;">'+
          '<gmp-map id="gmap-'+idx+'" center="'+DEFAULT_CENTER.lat+','+DEFAULT_CENTER.lng+'" zoom="'+DEFAULT_ZOOM+'" map-id="DEMO_MAP_ID"></gmp-map>'+
        '</div>'+
      '</div>';
  }

  function waitForInnerMap(el, cb) {
      let tries = 0;
      const iv = setInterval(function(){
          if (el && el.innerMap) { clearInterval(iv); cb(el.innerMap); }
          else if (++tries > 60) { clearInterval(iv); }
      }, 50);
  }

  function attachEnderecoHandlers(card, idx) {
      const btnRemove = card.querySelector('.btn-remove');
      btnRemove && btnRemove.addEventListener('click', function(){ card.remove(); });

      const btnStreet = card.querySelector('.btn-street');
      const latInput  = card.querySelector('.lat');
      const lngInput  = card.querySelector('.lng');
      btnStreet && btnStreet.addEventListener('click', function(){
          const la = latInput?.value || '';
          const ln = lngInput?.value || '';
          if (la && ln) {
              window.open('https://www.google.com/maps/@?api=1&map_action=pano&viewpoint='+la+','+ln, '_blank');
          } else {
              alert('Clique no mapa para definir a localização primeiro.');
          }
      });

      const mapEl = card.querySelector('#gmap-'+idx);

      if ('customElements' in window && customElements.whenDefined) {
          customElements.whenDefined('gmp-map').then(function(){
              waitForInnerMap(mapEl, function(map){
                  const geocoder = new google.maps.Geocoder();
                  let marker   = null;

                  function setMarker(lat, lng, zoomTo) {
                      const pos = {lat: Number(lat), lng: Number(lng)};
                      if (marker) marker.setMap(null);
                      marker = new google.maps.Marker({ position: pos, map: map, title: 'Endereço' });
                      if (latInput) latInput.value = Number(lat).toFixed(7);
                      if (lngInput) lngInput.value = Number(lng).toFixed(7);
                      if (zoomTo) { map.setZoom(16); map.setCenter(pos); }
                  }

                  // preset coords
                  const la0 = latInput && latInput.value ? parseFloat(latInput.value) : NaN;
                  const ln0 = lngInput && lngInput.value ? parseFloat(lngInput.value) : NaN;
                  if (!isNaN(la0) && !isNaN(ln0)) {
                      setMarker(la0, ln0, true);
                  } else {
                      map.setCenter(DEFAULT_CENTER);
                      map.setZoom(DEFAULT_ZOOM);
                  }

                  function pick(comp, type) {
                      for (let i=0;i<comp.length;i++) {
                          const c = comp[i];
                          if (c.types && c.types.indexOf(type) !== -1) return c;
                      }
                      return null;
                  }
                  function fillAddressFromResult(result) {
                      if (!result) return;
                      const comp = result.address_components || [];
                      const route   = pick(comp, 'route');
                      const number  = pick(comp, 'street_number');
                      const neigh   = pick(comp, 'neighborhood') || pick(comp, 'sublocality') || pick(comp, 'sublocality_level_1');
                      const city    = pick(comp, 'locality') || pick(comp, 'administrative_area_level_2');
                      const state   = pick(comp, 'administrative_area_level_1');
                      const zip     = pick(comp, 'postal_code');

                      const logInput = card.querySelector('input[name="enderecos['+idx+'][logradouro]"]');
                      const numInput = card.querySelector('input[name="enderecos['+idx+'][numero]"]');
                      const baiInput = card.querySelector('input[name="enderecos['+idx+'][bairro]"]');
                      const cidInput = card.querySelector('input[name="enderecos['+idx+'][cidade]"]');
                      const ufInput  = card.querySelector('input[name="enderecos['+idx+'][uf]"]');
                      const cepInput = card.querySelector('input[name="enderecos['+idx+'][cep]"]');
                      const dscInput = card.querySelector('input[name="enderecos['+idx+'][descricao]"]');

                      if (logInput) logInput.value = route ? route.long_name : (logInput.value || '');
                      if (numInput && !numInput.value) numInput.value = number ? number.long_name : '';
                      if (baiInput) baiInput.value = neigh ? neigh.long_name : (baiInput.value || '');
                      if (cidInput) cidInput.value = city ? city.long_name : (cidInput.value || '');
                      if (ufInput)  ufInput.value  = state ? (state.short_name || state.long_name) : (ufInput.value || '');
                      if (cepInput) cepInput.value = zip ? zip.long_name : (cepInput.value || '');
                      if (dscInput && !dscInput.value) dscInput.value = result.formatted_address || '';
                  }

                  google.maps.event.addListener(map, 'click', function(ev){
                      const la = ev.latLng.lat();
                      const ln = ev.latLng.lng();
                      setMarker(la, ln, true);

                      geocoder.geocode({ location: {lat: la, lng: ln} }, function(res, status){
                          if (status === 'OK' && res && res.length) fillAddressFromResult(res[0]);
                          else console.warn('Geocoder status:', status);
                      });
                  });
              });
          });
      }
  }

  function addEndereco(data) {
      data = data || {};
      const idx = list.querySelectorAll('.endereco-card').length;
      list.insertAdjacentHTML('beforeend', enderecoTemplate(idx, data));
      const card = list.lastElementChild;
      attachEnderecoHandlers(card, idx);
  }

  const endPreset = @json($enderecosPreset);
  if (Array.isArray(endPreset) && endPreset.length) {
      endPreset.forEach(function(e){ addEndereco(e || {}); });
  } else {
      addEndereco(); // ao menos 1
  }

  btnAdd?.addEventListener('click', function(){ addEndereco(); });

});
</script>
@endpush
