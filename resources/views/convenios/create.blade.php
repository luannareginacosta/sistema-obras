{{-- resources/views/convenios/create-edit.blade.php --}}
@extends('layouts.template')

@section('content')
    @php
        use Illuminate\Support\Str;

        $isEdit = $convenio->exists ?? false;

        // IDs e Objetos de contexto
        $obraIdFinal = old('obra_id', $obraId ?? ($convenio->obra_id ?? null));
        $obraObj = $obraContexto->objeto ?? null;

        // Numerações (pré-carga)
        $rowsNumer    = old('numeracoes', $isEdit ? ($convenio->numeracoes?->toArray() ?? []) : []);
        $temNumeracao = (int) old('tem_numeracao_complementar', count($rowsNumer) > 0 ? 1 : 0);

        // Links (pré-carga)
        $oldLinksConv = old('links', $isEdit ? $convenio->links->sortBy('ordem')->values()->toArray() : []);
        if (empty($oldLinksConv)) { $oldLinksConv = [['descricao'=>'','url'=>'','ordem'=>1]]; }
    @endphp

    <div class="main-content-container overflow-hidden">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0 fw-bold text-dark">{{ $isEdit ? 'Editar Convênio' : 'Novo Convênio' }}</h3>

            @if($obraIdFinal)
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
                    Vínculo com Obra: #{{ $obraIdFinal }}
                </span>
            @endif
        </div>

        {{-- Alertas de Feedback --}}
        @if(session('success')) <div class="alert alert-success border-0 shadow-sm">{{ session('success') }}</div> @endif
        @if($errors->any())
            <div class="alert alert-danger border-0 shadow-sm">
                <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="card bg-white p-4 rounded-10 border-0 shadow-sm mb-4">
            <form method="POST" action="{{ $isEdit ? route('convenios.update', $convenio) : route('convenios.store') }}">
                @csrf
                @if($isEdit) @method('PUT') @endif

                <input type="hidden" name="obra_id" value="{{ $obraIdFinal }}">

                <div class="row g-3">
                    {{-- 1. IDENTIFICAÇÃO --}}
                    <div class="col-md-3">
                        <label class="label text-secondary fs-14 fw-bold mb-2 text-uppercase">Número do Convênio</label>
                        <input type="text" name="numero" class="form-control shadow-none"
                               value="{{ old('numero', $convenio->numero ?? '') }}" required placeholder="000000/2026">
                    </div>

                    <div class="col-md-3">
                        <label class="label text-secondary fs-14 fw-bold mb-2 text-uppercase">Esfera</label>
                        <select id="filtro_esfera" class="form-select shadow-none">
                            <option value="">Todas as esferas</option>
                            <option value="Federal">Federal</option>
                            <option value="Estadual">Estadual</option>
                            <option value="Municipal">Municipal</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="label text-secondary fs-14 fw-bold mb-2 text-uppercase">Concedente (Órgão)</label>
                        <select name="concedente_id" id="concedente_id" class="form-select shadow-none select2-search" required>
                            <option value="">Digite para buscar o órgão...</option>
                            @foreach($concedentes as $c)
                                @php $esferaValor = ucfirst($c->esfera); @endphp
                                <option value="{{ $c->id }}"
                                        data-esfera="{{ $esferaValor }}"
                                    {{ old('concedente_id', $convenio->concedente_id ?? '') == $c->id ? 'selected' : '' }}>
                                    [{{ $esferaValor }}] {{ trim(($c->sigla ? "{$c->sigla} – " : '') . $c->descricao) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <script>
                        $(document).ready(function() {
                            $('.select2-search').select2({
                                theme: 'bootstrap-5', // Usa o tema do Bootstrap 5
                                placeholder: 'Selecione ou digite...',
                                allowClear: true,
                                width: '100%',
                                language: {
                                    noResults: function() {
                                        return "Nenhum órgão encontrado";
                                    }
                                }
                            });
                        });
                    </script>
                    <div class="col-md-12">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="label text-secondary fs-14 fw-bold text-uppercase">Objeto do Convênio</label>
                            @if($obraIdFinal && $obraObj)
                                <button type="button" id="btn-sync-obra" class="btn btn-link btn-sm p-0 text-decoration-none fw-bold">
                                    <i class="ri-refresh-line"></i> Copiar objeto da obra
                                </button>
                            @endif
                        </div>
                        <input type="text" id="objeto_resumido" name="objeto_resumido" class="form-control shadow-none"
                               value="{{ old('objeto_resumido', $convenio->objeto_resumido ?? '') }}"
                               placeholder="Ex: Pavimentação asfáltica em diversas ruas...">
                        @if($obraObj)
                            <small class="text-muted d-block mt-1 italic">
                                <strong>Obra vinculada:</strong> {{ Str::limit($obraObj, 120) }}
                            </small>
                        @endif
                    </div>

                    <div class="col-md-4">
                        <label class="label text-secondary fs-14 fw-bold mb-2 text-uppercase">Situação</label>
                        <select name="situacao" class="form-select shadow-none">
                            @php
                                $sit = old('situacao', $convenio->situacao ?? 'proposta');
                                $situacoes = [
                                  'proposta' => '📄 Proposta', 'em_analise' => '🔍 Em Análise', 'aprovado_analise' => '✔️ Aprovado',
                                  'assinado' => '✍️ Assinado', 'empenhado' => '💰 Empenhado', 'em_execucao' => '🏗️ Em Execução',
                                  'em_acompanhamento' => '📊 Em Acompanhamento', 'com_pendencias' => '⚠️ Com Pendências',
                                  'pcp' => '📑 PCP (Parcial)', 'pcf' => '📑 PCF (Final)', 'aprovado_final' => '🟢 Aprovado Final',
                                  'paralisado' => '🟡 Paralisado', 'reprovado' => '🔴 Reprovado', 'cancelado' => '⛔ Cancelado',
                                ];
                            @endphp
                            @foreach($situacoes as $value => $label)
                                <option value="{{ $value }}" @selected($sit === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- 2. VALORES --}}
                    <div class="col-md-3">
                        <label class="label text-secondary fs-14 fw-bold mb-2 text-uppercase">Valor Repasse</label>
                        <input type="number" step="0.01" name="valor_repasse" class="form-control shadow-none fw-bold text-primary"
                               value="{{ old('valor_repasse', $convenio->valor_repasse ?? 0) }}" required>
                    </div>

                    <div class="col-md-2">
                        <label class="label text-secondary fs-14 fw-bold mb-2 text-uppercase">Contrapartida</label>
                        <input type="number" step="0.01" name="contrapartida" class="form-control shadow-none fw-bold text-danger"
                               value="{{ old('contrapartida', $convenio->contrapartida ?? 0) }}" required>
                    </div>

                    <div class="col-md-3">
                        <label class="label text-secondary fs-14 fw-bold mb-2 text-uppercase">Valor Global</label>
                        <input type="number" step="0.01" name="valor_global" class="form-control shadow-none bg-light fw-bold"
                               value="{{ old('valor_global', $convenio->valor_global ?? 0) }}" readonly>
                    </div>

                    {{-- 3. DATAS --}}
                    <div class="col-md-6">
                        <label class="label text-secondary fs-14 fw-bold mb-2 text-uppercase">Vigência Início</label>
                        <input type="date" name="vigencia_inicio" class="form-control shadow-none"
                               value="{{ old('vigencia_inicio', $convenio->vigencia_inicio?->format('Y-m-d')) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="label text-secondary fs-14 fw-bold mb-2 text-uppercase">Vigência Fim</label>
                        <input type="date" name="vigencia_fim" class="form-control shadow-none"
                               value="{{ old('vigencia_fim', $convenio->vigencia_fim?->format('Y-m-d')) }}">
                    </div>

                    {{-- 4. LINKS DINÂMICOS --}}
                    <div class="col-12 mt-3">
                        <div class="p-3 border rounded-3 bg-light bg-opacity-50">
                            <label class="label text-secondary fs-14 fw-bold mb-3 d-block text-uppercase">Links de Acesso (Plataforma + Edital)</label>
                            <div id="links-convenio-repeater" class="d-flex flex-column gap-2">
                                @foreach($oldLinksConv as $i => $lnk)
                                    <div class="link-conv-item bg-white p-2 border rounded shadow-xs">
                                        <div class="row g-2 align-items-center">
                                            <div class="col-md-4">
                                                <input type="text" name="links[{{ $i }}][descricao]" class="form-control form-control-sm" value="{{ $lnk['descricao'] ?? '' }}" placeholder="Descrição">
                                            </div>
                                            <div class="col-md-7">
                                                <input type="url" name="links[{{ $i }}][url]" class="form-control form-control-sm" value="{{ $lnk['url'] ?? '' }}" placeholder="https://...">
                                            </div>
                                            <div class="col-md-1">
                                                <input type="hidden" name="links[{{ $i }}][ordem]" value="{{ $lnk['ordem'] ?? $i+1 }}">
                                                <button type="button" class="btn btn-sm btn-outline-danger w-100 btn-remover-link-conv"><i class="ri-delete-bin-line"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <button type="button" id="btn-add-link-convenio" class="btn btn-sm btn-primary mt-2">+ Adicionar Link</button>
                        </div>
                    </div>

                    {{-- 5. NUMERAÇÕES COMPLEMENTARES --}}
                    <div class="col-12 mt-3">
                        <div class="card bg-white border rounded-3 p-3">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0 fw-bold">Numerações Complementares (SICONV, etc)</h6>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="tem_numeracao_complementar" name="tem_numeracao_complementar" value="1" {{ $temNumeracao ? 'checked' : '' }}>
                                    <label class="form-check-label fs-12 fw-bold text-muted" for="tem_numeracao_complementar">Ativar painel</label>
                                </div>
                            </div>

                            <div id="wrap-numeracoes" style="{{ $temNumeracao ? '' : 'display:none;' }}">
                                <div id="lista-numeracoes">
                                    @foreach($rowsNumer as $i => $n)
                                        <div class="row g-2 align-items-center mb-2 numeracao-row">
                                            <div class="col-md-5">
                                                <input type="text" data-name="numeracoes[{{ $i }}][numero]" class="form-control form-control-sm js-num-numero" placeholder="Número" value="{{ $n['numero'] ?? '' }}" {{ $temNumeracao ? 'name=numeracoes['.$i.'][numero] required' : '' }}>
                                            </div>
                                            <div class="col-md-6">
                                                <input type="text" data-name="numeracoes[{{ $i }}][descricao]" class="form-control form-control-sm js-num-desc" placeholder="Descrição (ex: Proposta)" value="{{ $n['descricao'] ?? '' }}" {{ $temNumeracao ? 'name=numeracoes['.$i.'][descricao]' : '' }}>
                                            </div>
                                            <div class="col-md-1">
                                                <button type="button" class="btn btn-sm btn-outline-danger w-100 btn-remover-numeracao">—</button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <button type="button" id="btn-add-numeracao" class="btn btn-sm btn-outline-primary">+ Adicionar Campo</button>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 text-end mt-4">
                        <hr>
                        <button type="submit" class="btn btn-primary px-5 fw-bold">
                            {{ $isEdit ? '💾 Salvar Alterações' : '🚀 Criar Convênio' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function(){
            // ====== FILTRO DE CONCEDENTE POR ESFERA (INVERSÃO) ======
            const selEsfera = document.getElementById('filtro_esfera');
            const selConcedente = document.getElementById('concedente_id');
            const originalOptions = Array.from(selConcedente.options);

            function filtrarConcedentes() {
                const esferaSelecionada = selEsfera.value;
                const valorAtual = selConcedente.value; // Para manter selecionado na edição

                selConcedente.innerHTML = ''; // Limpa o dropdown

                const filtradas = originalOptions.filter(opt => {
                    if (esferaSelecionada === "" || opt.value === "") return true;
                    return opt.getAttribute('data-esfera') === esferaSelecionada;
                });

                filtradas.forEach(opt => selConcedente.appendChild(opt));
                selConcedente.value = valorAtual; // Restaura valor se ainda existir no filtro
            }

            if(selEsfera && selConcedente) {
                selEsfera.addEventListener('change', filtrarConcedentes);

                // Inicialização para Edição
                const currentEsfera = selConcedente.options[selConcedente.selectedIndex]?.getAttribute('data-esfera');
                if(currentEsfera) {
                    selEsfera.value = currentEsfera;
                    filtrarConcedentes();
                }
            }

            // ====== Valor Global (repasse + contrapartida) ======
            const rep = document.querySelector('input[name="valor_repasse"]');
            const con = document.querySelector('input[name="contrapartida"]');
            const glob = document.querySelector('input[name="valor_global"]');
            function recalc(){
                const r = parseFloat(rep?.value || 0) || 0;
                const c = parseFloat(con?.value || 0) || 0;
                if(glob) glob.value = (r + c).toFixed(2);
            }
            rep && rep.addEventListener('input', recalc);
            con && con.addEventListener('input', recalc);
            recalc();

            // ====== Sync Objeto ======
            const btnSync = document.getElementById('btn-sync-obra');
            const inpObj  = document.getElementById('objeto_resumido');
            const obraObjeto = @json($obraObj);
            btnSync && btnSync.addEventListener('click', () => {
                if(inpObj && obraObjeto) {
                    inpObj.value = obraObjeto;
                    inpObj.classList.add('is-valid');
                    setTimeout(() => inpObj.classList.remove('is-valid'), 800);
                }
            });

            // ====== Links Repeater ======
            const repeater = document.getElementById('links-convenio-repeater');
            const btnAdd = document.getElementById('btn-add-link-convenio');
            if(repeater && btnAdd){
                btnAdd.addEventListener('click', () => {
                    const idx = repeater.querySelectorAll('.link-conv-item').length;
                    const html = `
                        <div class="link-conv-item bg-white p-2 border rounded shadow-xs mt-2">
                            <div class="row g-2 align-items-center">
                                <div class="col-md-4"><input type="text" name="links[${idx}][descricao]" class="form-control form-control-sm" placeholder="Descrição"></div>
                                <div class="col-md-7"><input type="url" name="links[${idx}][url]" class="form-control form-control-sm" placeholder="https://..."></div>
                                <div class="col-md-1"><input type="hidden" name="links[${idx}][ordem]" value="${idx+1}"><button type="button" class="btn btn-sm btn-outline-danger w-100 btn-remover-link-conv"><i class="ri-delete-bin-line"></i></button></div>
                            </div>
                        </div>`;
                    repeater.insertAdjacentHTML('beforeend', html);
                });
                repeater.addEventListener('click', (e) => {
                    if(e.target.closest('.btn-remover-link-conv')) e.target.closest('.link-conv-item').remove();
                });
            }

            // ====== Numerações ======
            const swNumer = document.getElementById('tem_numeracao_complementar');
            const wrapNumer = document.getElementById('wrap-numeracoes');
            const listaNum = document.getElementById('lista-numeracoes');
            const btnAddNum = document.getElementById('btn-add-numeracao');

            function toggleNumeracoes(on){
                wrapNumer.style.display = on ? '' : 'none';
                listaNum.querySelectorAll('input').forEach(inp => {
                    const name = inp.getAttribute('data-name');
                    if(on){
                        inp.setAttribute('name', name);
                        if(inp.classList.contains('js-num-numero')) inp.required = true;
                    } else {
                        inp.removeAttribute('name'); inp.required = false;
                    }
                });
            }
            swNumer && swNumer.addEventListener('change', () => toggleNumeracoes(swNumer.checked));

            btnAddNum && btnAddNum.addEventListener('click', () => {
                const idx = listaNum.querySelectorAll('.numeracao-row').length;
                const row = document.createElement('div');
                row.className = 'row g-2 align-items-center mb-2 numeracao-row';
                row.innerHTML = `
                    <div class="col-md-5"><input type="text" data-name="numeracoes[${idx}][numero]" name="numeracoes[${idx}][numero]" class="form-control form-control-sm js-num-numero" placeholder="Número" required></div>
                    <div class="col-md-6"><input type="text" data-name="numeracoes[${idx}][descricao]" name="numeracoes[${idx}][descricao]" class="form-control form-control-sm" placeholder="Descrição"></div>
                    <div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger w-100 btn-remover-numeracao">—</button></div>`;
                listaNum.appendChild(row);
            });
            listaNum && listaNum.addEventListener('click', e => {
                if(e.target.closest('.btn-remover-numeracao')) e.target.closest('.numeracao-row').remove();
            });
        })();
    </script>
@endpush
