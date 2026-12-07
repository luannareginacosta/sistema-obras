@extends('layouts.template')

@section('content')

    @php
        /**
         * Lógica de Duplicação vs Edição:
         */
        $isEdit = isset($obra) && $obra->exists && $obra->id;

        // Carrega endereços da obra
        $enderecos = old('enderecos', isset($obra) ? $obra->enderecos : [['principal' => 1]]);
        $principalIdx = old('endereco_principal', $isEdit ? ($obra->endereco_principal ?? 0) : 0);
    @endphp

    <style>
        #map { height: 450px; border-radius: 12px; border: 1px solid #ddd; }
        .endereco-card { border: 1px solid #dee2e6; border-radius: 10px; transition: 0.3s; background: #fff; }
        .endereco-card.active { border: 2px solid #0d6efd; background: #f8fbff; box-shadow: 0 4px 12px rgba(13, 110, 253, 0.1); }
        .section-header { border-bottom: 2px solid #f0f0f0; padding-bottom: 8px; margin-bottom: 20px; margin-top: 35px; font-weight: 700; color: #333; text-transform: uppercase; font-size: 0.85rem; }
        .modal-header { background-color: #f8f9fa; }
        .bg-light-input { background-color: #f8f9fa !important; cursor: not-allowed; }

        /* Estilização para o Select de Recursos */
        .select-recurso-vinculado { border-radius: 8px; border: 1.5px solid #dcfce7; background-color: #f0fdf4; color: #166534; }
        .select-recurso-vinculado:focus { border-color: #22c55e; box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.1); }
        optgroup { font-weight: 700; color: #064e3b; background: #f8fafc; }
    </style>

    <div class="main-content-container">
        <div class="card bg-white p-4 rounded-10 border shadow-sm">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="mb-0 fw-bold" style="color: #1e293b;">
                    @if($isEdit) Editar Registro @elseif(isset($obra->objeto)) Duplicar Registro @else Novo Registro @endif
                </h3>
                <a href="{{ route('obras.index') }}" class="btn btn-light border btn-sm text-secondary">Voltar</a>
            </div>

            @if($errors->any())
                <div class="alert alert-danger" id="erros-form-obra">
                    @foreach($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach
                </div>
            @endif
            <form id="formObra" method="POST" enctype="multipart/form-data"
                  action="{{ $isEdit ? route('obras.update', $obra->id) : route('obras.store') }}">
                @csrf
                @if($isEdit) @method('PUT') @endif

                {{-- --- DADOS IDENTIFICADORES --- --}}
                <h5 class="section-header">Informações Gerais</h5>

                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label fw-bold text-dark">Objeto da Obra *</label>
                        <input name="objeto" class="form-control" value="{{ old('objeto', $obra->objeto ?? '') }}" placeholder="Ex: Reforma e Ampliação da Escola..." required>
                    </div>
                    {{-- --- ORDENS DE SERVIÇO (PEQUENAS EXECUÇÕES) --- --}}
                    <h5 class="section-header">Ordem de Serviços</h5>
                    <div class="card p-3 mb-4" style="background-color: #f1f5f9; border: 1px dashed #cbd5e1;">
                        <p class="text-muted small">Cadastro rápido</p>

                        <div id="wrapOS">
                        </div>

                        <button type="button" id="addOS" class="btn btn-outline-primary btn-sm mt-2">
                            <i class="ri-add-line"></i> Criar ordem de serviço
                        </button>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-bold text-dark">Tipo de Registro</label>
                        <select name="VProjeto" id="VProjeto" class="form-select border-2">
                            <option value="S" @selected(old('VProjeto', $obra->VProjeto ?? '') == 'S')>PROJETO</option>
                            <option value="N" @selected(old('VProjeto', $obra->VProjeto ?? 'N') == 'N')>OBRA</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Secretaria *</label>
                        <select name="secretaria_id" class="form-select" required>
                            <option value="">-- Selecione --</option>
                            @foreach($secretarias as $s)
                                <option value="{{ $s->id }}" @selected(old('secretaria_id', $obra->secretaria_id ?? '') == $s->id)>{{ $s->nome }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Tipo de Obra</label>
                        <select name="tipo_obra_id" class="form-select">
                            <option value="">-- Selecione --</option>
                            @foreach($tipos as $t)
                                <option value="{{ $t->id }}" @selected(old('tipo_obra_id', $obra->tipo_obra_id ?? '') == $t->id)>{{ $t->nome }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Situação/Fase</label>
                        <select name="situacao" id="selectSituacao" class="form-select fw-bold">
                            @foreach(['Projeto', 'Aguardando Licitação', 'Projeto Licitação', 'Obra em Execução', 'Concluída', 'Paralisada'] as $sit)
                                <option value="{{ $sit }}" @selected(old('situacao', $obra->situacao ?? 'Projeto') == $sit)>{{ $sit }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Valor Estimado</label>
                        <input name="valor_estimado" id="obra_valor_estimado" class="form-control" value="{{ old('valor_estimado', $obra->valor_estimado ?? '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Data Início</label>
                        <input type="date" name="data_inicio" class="form-control"
                               value="{{ old('data_inicio', isset($obra->data_inicio) ? \Carbon\Carbon::parse($obra->data_inicio)->format('Y-m-d') : '') }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Data Fim</label>
                        <input type="date" name="data_fim" class="form-control"
                               value="{{ old('data_fim', isset($obra->data_fim) ? \Carbon\Carbon::parse($obra->data_fim)->format('Y-m-d') : '') }}">
                    </div>
                    <div class="col-lg-12 mb-4">
                        <label class="label fs-16 mb-2 fw-bold text-dark">Observações Adicionais</label>
                        <textarea name="observacao" class="form-control" rows="3" placeholder="Outras informações relevantes sobre esta obra...">{{ old('observacao', $obra->observacao ?? '') }}</textarea>
                    </div>
                </div>

                {{-- --- RECURSOS E LICITAÇÃO --- --}}
                <h5 class="section-header">Recursos e Licitação</h5>
                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label fw-bold text-dark">Fonte Recurso *</label>
                        <select name="fonte_recurso_id" id="fonte" class="form-select" required>
                            <option value="">-- Selecione --</option>
                            <option value="1" @selected(old('fonte_recurso_id', $obra->fonte_recurso_id ?? '') == 1)>Convênio</option>
                            <option value="2" @selected(old('fonte_recurso_id', $obra->fonte_recurso_id ?? '') == 2)>Recurso Próprio</option>
                                <option value="3" @selected(old('fonte_recurso_id', $obra->fonte_recurso_id ?? '') == 3)>Á definir</option>

                        </select>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label fw-bold text-primary fs-13 mb-2" style="letter-spacing: 0.5px;">
                           VINCULAR LICITAÇÃO
                        </label>
                        <div class="input-group">
                            <select name="licitacao_id" id="selectLicitacao" class="form-select border-end-0"
                                    style="border-radius: 12px 0 0 12px; height: 48px; background-color: #f8fafc;">
                                <option value="">-- Vincule uma Obra --</option>
                                @foreach($licitacoes as $id => $n)
                                    <option value="{{ $id }}" @selected(old('licitacao_id', $obra->licitacao_id ?? '') == $id)>{{ $n }}</option>
                                @endforeach
                            </select>

                            {{-- Botão com ícone Branco e Background Azul Moderno --}}
                            <a href="{{ route('licitacoes.create') }}"
                               class="btn d-flex align-items-center justify-content-center"
                               style="border-radius: 0 12px 12px 0; width: 50px; background: #2563eb; border: none; transition: 0.3s;"
                               onmouseover="this.style.background='#1d4ed8'"
                               onmouseout="this.style.background='#2563eb'">
                                <i class="ri-add-line fw-bold" style="color: #ffffff; font-size: 20px;"></i>
                            </a>
                        </div>
                        <small id="avisoLicitacao" class="text-danger d-none fw-bold mt-1">
                            <i class="ri-error-warning-line"></i> Somente Obras podem ser licitadas.
                        </small>
                    </div>
                    <div class="col-md-12" id="boxRecurso" style="display:none;">
                        <label class="form-label fw-bold text-success">Descrição do Recurso Próprio</label>
                        <select name="descricaorecurso" class="form-select select-recurso-vinculado">
                            <option value="" disabled {{ old('descricaorecurso', $obra->descricaorecurso ?? '') == '' ? 'selected' : '' }}>Selecione a fonte de recurso...</option>

                            <optgroup label="Recursos Próprios e Ordinários">
                                <option value="Recursos Próprios do Município" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Recursos Próprios do Município')>Recursos Próprios do Município</option>
                                <option value="Recursos Ordinários" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Recursos Ordinários')>Recursos Ordinários</option>
                                <option value="Superávit Financeiro de Exercícios Anteriores" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Superávit Financeiro de Exercícios Anteriores')>Superávit Financeiro de Exercícios Anteriores</option>
                                <option value="Alienação de Bens" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Alienação de Bens')>Alienação de Bens</option>
                                <option value="Receitas Patrimoniais" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Receitas Patrimoniais')>Receitas Patrimoniais</option>
                                <option value="Outras Receitas Correntes" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Outras Receitas Correntes')>Outras Receitas Correntes</option>
                                <option value="Outras Receitas de Capital" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Outras Receitas de Capital')>Outras Receitas de Capital</option>
                                <option value="Restituições e Estornos" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Restituições e Estornos')>Restituições e Estornos</option>
                                <option value="Indenizações e Restituições" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Indenizações e Restituições')>Indenizações e Restituições</option>
                            </optgroup>

                            <optgroup label="Taxas e Contribuições">
                                <option value="Taxas Vinculadas" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Taxas Vinculadas')>Taxas Vinculadas</option>
                                <option value="Multas de Trânsito" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Multas de Trânsito')>Multas de Trânsito</option>
                                <option value="Contribuição de Intervenção do Domínio Econômico – CIDE" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Contribuição de Intervenção do Domínio Econômico – CIDE')>CIDE (Domínio Econômico)</option>
                                <option value="Contribuição para o Custeio dos Serviços de Iluminação Pública – COSIP" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Contribuição para o Custeio dos Serviços de Iluminação Pública – COSIP')>COSIP (Iluminação Pública)</option>
                            </optgroup>

                            <optgroup label="Regime de Previdência (RPPS)">
                                <option value="Contribuição para o Regime Próprio de Previdência Social – RPPS (Compensação Financeira)" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Contribuição para o Regime Próprio de Previdência Social – RPPS (Compensação Financeira)')>RPPS (Compensação Financeira)</option>
                                <option value="Contribuição para o Regime Próprio de Previdência Social – RPPS (Plano Financeiro)" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Contribuição para o Regime Próprio de Previdência Social – RPPS (Plano Financeiro)')>RPPS (Plano Financeiro)</option>
                                <option value="Contribuição para o Regime Próprio de Previdência Social – RPPS (Plano Previdenciário)" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Contribuição para o Regime Próprio de Previdência Social – RPPS (Plano Previdenciário)')>RPPS (Plano Previdenciário)</option>
                                <option value="Taxa de Administração – RPPS" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Taxa de Administração – RPPS')>Taxa de Administração – RPPS</option>
                            </optgroup>

                            <optgroup label="Educação e FUNDEB">
                                <option value="Receitas de Impostos e de Transferência de Impostos – Educação (25%)" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Receitas de Impostos e de Transferência de Impostos – Educação (25%)')>Educação (25%)</option>
                                <option value="Transferências do FUNDEB – 40%" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Transferências do FUNDEB – 40%')>FUNDEB – 40%</option>
                                <option value="Transferências do FUNDEB – 60%" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Transferências do FUNDEB – 60%')>FUNDEB – 60%</option>
                                <option value="Transferência de Recursos do Fundo Nacional do Desenvolvimento da Educação – FNDE" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Transferência de Recursos do Fundo Nacional do Desenvolvimento da Educação – FNDE')>FNDE</option>
                                <option value="Transferências de Convênios – Estado/Educação" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Transferências de Convênios – Estado/Educação')>Convênios Estado/Educação</option>
                                <option value="Transferências de Convênios – União/Educação" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Transferências de Convênios – União/Educação')>Convênios União/Educação</option>
                                <option value="Outros Recursos Vinculados à Educação" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Outros Recursos Vinculados à Educação')>Outros Recursos Vinculados à Educação</option>
                            </optgroup>

                            <optgroup label="Saúde e SUS">
                                <option value="Receitas de Impostos e de Transferência de Impostos – Saúde (15%)" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Receitas de Impostos e de Transferência de Impostos – Saúde (15%)')>Saúde (15%)</option>
                                <option value="Transferência de Recursos do Sistema Único de Saúde – SUS" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Transferência de Recursos do Sistema Único de Saúde – SUS')>SUS</option>
                                <option value="Transferências de Convênios – Estado/Saúde" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Transferências de Convênios – Estado/Saúde')>Convênios Estado/Saúde</option>
                                <option value="Transferências de Convênios – União/Saúde" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Transferências de Convênios – União/Saúde')>Convênios União/Saúde</option>
                                <option value="Outros Recursos Vinculados à Saúde" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Outros Recursos Vinculados à Saúde')>Outros Recursos Vinculados à Saúde</option>
                            </optgroup>

                            <optgroup label="Assistência Social e Habitação">
                                <option value="Transferência de Recursos do Fundo Estadual de Assistência Social – FEAS" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Transferência de Recursos do Fundo Estadual de Assistência Social – FEAS')>FEAS (Assistência Estadual)</option>
                                <option value="Transferência de Recursos do Fundo Nacional de Assistência Social – FNAS" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Transferência de Recursos do Fundo Nacional de Assistência Social – FNAS')>FNAS (Assistência Nacional)</option>
                                <option value="Transferências de Convênios – Estado/Assistência Social" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Transferências de Convênios – Estado/Assistência Social')>Convênios Estado/Assistência Social</option>
                                <option value="Transferências de Convênios – União/Assistência Social" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Transferências de Convênios – União/Assistência Social')>Convênios União/Assistência Social</option>
                                <option value="Transferência de Recursos do Fundo Nacional de Habitação de Interesse Social – FNHIS" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Transferência de Recursos do Fundo Nacional de Habitação de Interesse Social – FNHIS')>FNHIS (Habitação)</option>
                                <option value="Transferências de Convênios – União/Habitação" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Transferências de Convênios – União/Habitação')>Convênios União/Habitação</option>
                                <option value="Transferências de Convênios – Estado/Habitação" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Transferências de Convênios – Estado/Habitação')>Convênios Estado/Habitação</option>
                            </optgroup>

                            <optgroup label="Meio Ambiente e Outros">
                                <option value="Recursos Destinados ao Meio Ambiente" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Recursos Destinados ao Meio Ambiente')>Recursos Meio Ambiente</option>
                                <option value="Transferências de Convênios – União/Meio Ambiente" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Transferências de Convênios – União/Meio Ambiente')>Convênios União/Meio Ambiente</option>
                                <option value="Transferências de Convênios – Estado/Meio Ambiente" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Transferências de Convênios – Estado/Meio Ambiente')>Convênios Estado/Meio Ambiente</option>
                                <option value="Recursos Destinados aos Direitos da Criança e do Adolescente" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Recursos Destinados aos Direitos da Criança e do Adolescente')>Direitos da Criança e Adolescente</option>
                                <option value="Recursos Vinculados de Royalties" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Recursos Vinculados de Royalties')>Royalties</option>
                                <option value="Operações de Crédito" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Operações de Crédito')>Operações de Crédito</option>
                                <option value="Outras Operações Financeiras Autorizadas em Lei" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Outras Operações Financeiras Autorizadas em Lei')>Outras Operações Financeiras</option>
                                <option value="Recursos Vinculados que não se enquadram nas demais especificações" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Recursos Vinculados que não se enquadram nas demais especificações')>Recursos Vinculados Diversos</option>
                                <option value="Outros Recursos Não Especificados" @selected(old('descricaorecurso', $obra->descricaorecurso ?? '') == 'Outros Recursos Não Especificados')>Outros Recursos Não Especificados</option>
                            </optgroup>
                        </select>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label fw-bold text-dark">Valor Homologado</label>
                        <input name="valor_contrato" id="valor_contrato" class="form-control bg-light-input"
                               value="{{ old('valor_contrato', $obra->valor_contrato ?? '') }}" readonly>
                        <small class="text-muted">
                            <i class="ri-information-line"></i> Valor preenchido automaticamente via contrato da licitação.
                        </small>
                    </div>
                    <div class="col-md-12" id="boxConvenio" style="display:none;">
                        <label class="form-label fw-bold text-primary fs-13 mb-2" style="letter-spacing: 0.5px;">
                            VINCULAR CONVÊNIO
                        </label>
                        <div class="input-group">
                            <select name="convenio_id" id="selectConvenio" class="form-select border-primary border-end-0"
                                    style="border-radius: 12px 0 0 12px; height: 48px; background-color: #f0f7ff;">
                                <option value="">-- Selecione na lista --</option>
                                @foreach($convenioFull as $c)
                                    <option value="{{ $c->id }}" @selected(old('convenio_id', $obra->convenio_id ?? '') == $c->id)>
                                        {{ $c->numero }} - {{ $c->objeto_resumido }}
                                    </option>
                                @endforeach
                            </select>

                            {{-- Botão Moderno com Ícone Branco e Direcionamento para Create --}}
                            <a href="{{ route('convenios.create') }}"
                               class="btn d-flex align-items-center justify-content-center shadow-sm"
                               title="Cadastrar Novo Convênio"
                               style="border-radius: 0 12px 12px 0; width: 50px; background: #0d6efd; border: none; transition: 0.3s;"
                               onmouseover="this.style.background='#0a58ca'"
                               onmouseout="this.style.background='#0d6efd'">
                                <i class="ri-add-line fw-bold" style="color: #ffffff; font-size: 20px;"></i>
                            </a>
                        </div>
                        <small class="text-muted mt-1 d-block fs-12">
                            <i class="ri-information-line"></i> Caso o convênio não esteja na lista, clique no botão azul para cadastrar.
                        </small>
                    </div>

                    {{-- BOX RECURSO PRÓPRIO COM O SELECT CATEGORIZADO --}}



                </div>

                {{-- --- ENDEREÇOS --- --}}
                <div class="d-flex justify-content-between align-items-end mt-5 mb-3 pb-2 border-bottom">
                    <div>
                        <h5 class="mb-0 fw-bold" style="color: #334155; letter-spacing: -0.02em;">
                            <i class="ri-map-pin-2-line me-1 text-primary"></i> Localização da Obra
                        </h5>
                        <p class="text-muted small mb-0">Gerencie os endereços e pontos geográficos vinculados</p>
                    </div>

                    <button type="button" id="addEndereco"
                            class="btn btn-sm d-flex align-items-center gap-2 px-3"
                            style="background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; border-radius: 8px; transition: all 0.2s;">
                        <i class="ri-add-circle-line fs-6"></i>
                        <span class="fw-semibold">Novo Endereço</span>
                    </button>
                </div>
                <input type="hidden" name="endereco_principal" id="endereco_principal" value="{{ $principalIdx }}">
                <div id="wrapEnderecos"></div>

                <div class="mt-4">
                    <label class="fw-bold text-dark mb-2">Ponto no Mapa (Satélite)</label>
                    <input id="buscaEndereco" class="form-control mb-2 shadow-sm" placeholder="Pesquisar endereço para marcar no mapa...">
                    <div id="map" class="shadow-sm"></div>
                </div>

                <div class="text-end mt-5 pt-4 border-top">
                    <button type="submit" class="btn btn-success btn-lg px-5 shadow fw-bold">SALVAR REGISTRO</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL CONVÊNIO --}}
    <div class="modal fade" id="modalConvenio" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Novo Convênio</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="formModalConvenio">
                        <div class="row g-3">
                            <div class="col-md-4"><label class="fw-bold">Número</label><input name="numero" class="form-control" required></div>
                            <div class="col-md-8"><label class="fw-bold">Objeto Resumido</label><input name="objeto_resumido" class="form-control" required></div>
                            <div class="col-md-4"><label class="fw-bold">Valor Global</label><input name="valor_global" id="m_conv_global" class="form-control"></div>
                            <div class="col-md-4"><label class="fw-bold">Contrapartida</label><input name="contrapartida" id="m_conv_contra" class="form-control" value="0"></div>
                            <div class="col-md-4"><label class="fw-bold">Valor Repasse</label><input name="valor_repasse" id="m_conv_repasse" class="form-control" readonly></div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-primary px-4" onclick="salvarConvenioAjax()">Salvar Convênio</button></div>
            </div>
        </div>
    </div>

    {{-- MODAL LICITAÇÃO --}}
    <div class="modal fade" id="modalLicitacao" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-dark text-white"><h5>Nova Licitação</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <form id="formModalLicitacao">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="fw-bold">Processo Nº</label><input name="numero_processo" class="form-control" required></div>
                            <div class="col-md-6"><label class="fw-bold">Modalidade</label><select name="modalidade" class="form-select"><option value="Concorrência">Concorrência</option><option value="Pregão">Pregão</option></select></div>
                            <div class="col-md-12"><label class="fw-bold">Objeto</label><textarea name="objeto" class="form-control"></textarea></div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-primary px-4" onclick="salvarLicitacaoAjax()">Salvar e Vincular</button></div>
            </div>
        </div>
    </div>
    <script async src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.key') }}&libraries=places&callback=initMap"></script>

    <script>
        let idx = 0;
        let activeCard = null;
        let map, marker, geocoder;
        const wrapEnderecos = document.getElementById('wrapEnderecos');
        const inputPrincipal = document.getElementById('endereco_principal');

        const googleMapRef = {
            route: '.js-logradouro',
            street_number: '.js-numero',
            sublocality_level_1: '.js-bairro',
            neighborhood: '.js-bairro',
            administrative_area_level_2: '.js-cidade',
            administrative_area_level_1: '.js-uf',
            postal_code: '.js-cep'
        };

        // --- LOGICA DE ENDEREÇO PRINCIPAL ---
        function validarPrincipal() {
            const radios = document.querySelectorAll('.principal');
            if (radios.length > 0) {
                // Se nenhum estiver marcado, marca o primeiro
                const algumMarcado = Array.from(radios).some(r => r.checked);
                if (!algumMarcado) {
                    radios[0].checked = true;
                    inputPrincipal.value = radios[0].value;
                }
            }
        }

        // --- INTERFACE ---
        function atualizarResumo(card) {
            const rua = card.querySelector('.js-logradouro').value || 'Novo Endereço';
            const num = card.querySelector('.js-numero').value ? ', ' + card.querySelector('.js-numero').value : '';
            const bairro = card.querySelector('.js-bairro').value ? ' - ' + card.querySelector('.js-bairro').value : '';
            card.querySelector('.resumo-texto').innerText = `${rua}${num}${bairro}`;
        }

        function toggleCard(card) {
            document.querySelectorAll('.endereco-card').forEach(c => {
                c.querySelector('.card-body').classList.add('d-none');
                c.querySelector('.card-header').classList.replace('bg-primary', 'bg-dark');
                atualizarResumo(c);
            });
            card.querySelector('.card-body').classList.remove('d-none');
            card.querySelector('.card-header').classList.replace('bg-dark', 'bg-primary');
            activeCard = card;
        }

        function removerEndereco(btn) {
            if(confirm('Remover este endereço?')) {
                const card = btn.closest('.endereco-card');
                card.remove();
                validarPrincipal(); // Garante que sempre haja um principal após remover
                activeCard = null;
            }
        }

        function templateEndereco(i, data = {}) {
            const principalId = inputPrincipal.value;
            const checked = (i == principalId || (idx === 0 && !principalId)) ? 'checked' : '';
            if(checked) inputPrincipal.value = i;

            // Lógica do resumo: Prioriza endereço, se não houver, mostra as coordenadas
            const resumo = data.logradouro
                ? `${data.logradouro}${data.numero ? ', '+data.numero : ''}`
                : (data.latitude ? `Coord: ${data.latitude}, ${data.longitude}` : 'Clique para marcar no mapa');

            return `
<div class="card mb-2 endereco-card border-0" data-index="${i}">
    <div class="card-header bg-dark d-flex justify-content-between align-items-center py-2" style="cursor:pointer; border-radius: 8px;">
        <div class="d-flex align-items-center gap-2 flex-grow-1 overflow-hidden">
            <input type="radio" name="principal_radio" class="principal form-check-input m-0 border-white"
                   value="${i}" ${checked} title="Marcar como Principal">
            <span class="resumo-texto text-white small fw-bold text-truncate">${resumo}</span>
        </div>
        <div class="d-flex align-items-center gap-1">
            <button type="button" class="btn btn-sm text-white p-1 btn-remover" onclick="removerEndereco(this)">
                <i class="ri-delete-bin-line"></i>
            </button>
            <button type="button" class="btn btn-sm btn-primary text-white usar py-0 px-2" style="font-size: 0.65rem; height: 22px; border: 1px solid rgba(255,255,255,0.3)">
                EDITAR
            </button>
        </div>
    </div>

    <div class="card-body p-3 d-none shadow-sm" style="background: #fdfdfd; border-radius: 0 0 8px 8px;">

        <p class="small fw-bold text-primary mb-2 border-bottom pb-1" style="font-size: 10px; letter-spacing: 0.5px;">LOCALIZAÇÃO GEOGRÁFICA</p>
        <div class="row g-2 mb-3">
            <div class="col-6">
                <label class="small text-muted mb-0" style="font-size: 9px;">LATITUDE</label>
                <input type="text" name="enderecos[${i}][latitude]" class="form-control form-control-sm lat-field fw-bold"
                       value="${data.latitude || ''}" placeholder="Ex: -3.8322..." oninput="atualizarResumo(this.closest('.endereco-card'))">
            </div>
            <div class="col-6">
                <label class="small text-muted mb-0" style="font-size: 9px;">LONGITUDE</label>
                <input type="text" name="enderecos[${i}][longitude]" class="form-control form-control-sm lng-field fw-bold"
                       value="${data.longitude || ''}" placeholder="Ex: -38.4811..." oninput="atualizarResumo(this.closest('.endereco-card'))">
            </div>
        </div>

        <p class="small fw-bold text-secondary mb-2 border-bottom pb-1" style="font-size: 10px; letter-spacing: 0.5px;">DADOS DO LOGRADOURO (OPCIONAL)</p>
        <div class="row g-2">
            <div class="col-8"><input name="enderecos[${i}][logradouro]" placeholder="Rua/Logradouro" class="form-control form-control-sm js-logradouro border-0 bg-light" value="${data.logradouro || ''}" oninput="atualizarResumo(this.closest('.endereco-card'))"></div>
            <div class="col-4"><input name="enderecos[${i}][numero]" placeholder="Nº" class="form-control form-control-sm js-numero border-0 bg-light" value="${data.numero || ''}" oninput="atualizarResumo(this.closest('.endereco-card'))"></div>
            <div class="col-6"><input name="enderecos[${i}][bairro]" placeholder="Bairro" class="form-control form-control-sm js-bairro border-0 bg-light" value="${data.bairro || ''}" oninput="atualizarResumo(this.closest('.endereco-card'))"></div>
            <div class="col-4"><input name="enderecos[${i}][cidade]" placeholder="Cidade" class="form-control form-control-sm js-cidade border-0 bg-light" value="${data.cidade || ''}"></div>
            <div class="col-2"><input name="enderecos[${i}][uf]" placeholder="UF" class="form-control form-control-sm js-uf text-center border-0 bg-light" value="${data.uf || ''}"></div>
            <div class="col-12"><input name="enderecos[${i}][cep]" placeholder="CEP" class="form-control form-control-sm js-cep border-0 bg-light" value="${data.cep || ''}"></div>
        </div>
    </div>
</div>`;
        }
        // --- LÓGICA DE EXIBIÇÃO DE FONTES DE RECURSO ---
        function monitorarFonteRecurso() {
            const selectFonte = document.getElementById('fonte');
            const boxRecurso = document.getElementById('boxRecurso');
            const boxConvenio = document.getElementById('boxConvenio');

            function atualizarVisibilidade() {
                const valor = selectFonte.value;

                // Valor "1" é Convênio, Valor "2" é Recurso Próprio
                if (valor == '1') {
                    boxConvenio.style.display = 'block';
                    boxRecurso.style.display = 'none';
                } else if (valor == '2') {
                    boxRecurso.style.display = 'block';
                    boxConvenio.style.display = 'none';
                } else {
                    boxConvenio.style.display = 'none';
                    boxRecurso.style.display = 'none';
                }
            }

            selectFonte.addEventListener('change', atualizarVisibilidade);

            // Executa ao carregar a página para manter o estado em caso de erro de validação (old) ou edição
            atualizarVisibilidade();
        }

        // Chame a função quando o DOM estiver pronto
        document.addEventListener('DOMContentLoaded', function() {
            monitorarFonteRecurso();
        });
        // --- MAPS & EVENTS ---
        function bindEvents() {
            document.querySelectorAll('.endereco-card').forEach(card => {
                const header = card.querySelector('.card-header');
                const radio = card.querySelector('.principal');

                header.onclick = (e) => {
                    if(e.target.closest('.btn-remover') || e.target.closest('.principal')) return;
                    toggleCard(card);
                    const lat = card.querySelector('.lat-field').value;
                    const lng = card.querySelector('.lng-field').value;
                    if(lat && lng) {
                        const pos = { lat: parseFloat(lat), lng: parseFloat(lng) };
                        map.setCenter(pos);
                        marker.setPosition(pos);
                    }
                };

                radio.onclick = (e) => {
                    e.stopPropagation();
                    inputPrincipal.value = radio.value;
                };
            });
        }
        function updateFields(p = null) {
            if (!activeCard) return;

            // SEMPRE captura e salva a posição atual do marker (independente de ter endereço ou não)
            const lat = marker.getPosition().lat();
            const lng = marker.getPosition().lng();

            activeCard.querySelector('.lat-field').value = lat;
            activeCard.querySelector('.lng-field').value = lng;

            // Se o Google enviou dados de endereço válidos, preenchemos os campos de texto
            if (p && p.address_components) {
                // Limpa campos de texto antes de re-preencher para evitar misturar endereços
                Object.values(googleMapRef).forEach(sel => {
                    const el = activeCard.querySelector(sel);
                    if(el) el.value = '';
                });

                p.address_components.forEach(comp => {
                    comp.types.forEach(type => {
                        const selector = googleMapRef[type];
                        if (selector) {
                            const el = activeCard.querySelector(selector);
                            if (el && !el.value) {
                                el.value = (type === 'administrative_area_level_1') ? comp.short_name : comp.long_name;
                            }
                        }
                    });
                });

                // Atualiza o resumo com o nome da rua/bairro encontrado
                atualizarResumo(activeCard);
            } else {
                // CASO "MEIO DO NADA": Apenas atualiza o resumo visual com as coordenadas
                activeCard.querySelector('.resumo-texto').innerText = `Coord: ${lat.toFixed(6)}, ${lng.toFixed(6)}`;
            }
        }

        function initMap() {
            const center = {lat: -3.73, lng: -38.52};
            map = new google.maps.Map(document.getElementById("map"), {
                zoom: 14, center, mapTypeId: "satellite", disableDefaultUI: true, zoomControl: true
            });
            marker = new google.maps.Marker({ map, position: center, draggable: true });
            geocoder = new google.maps.Geocoder();

            map.addListener("click", (e) => {
                if (!activeCard) return;
                marker.setPosition(e.latLng);

                // Tenta descobrir o endereço
                geocoder.geocode({ location: e.latLng }, (res, stat) => {
                    if (stat === "OK" && res[0]) {
                        // Encontrou endereço: passa os dados completos
                        updateFields(res[0]);
                    } else {
                        // Não encontrou endereço (clique no meio do nada): passa null
                        updateFields(null);
                    }
                });
            });

            // Evento de arrastar o marcador
            marker.addListener("dragend", () => {
                const pos = marker.getPosition();
                geocoder.geocode({ location: pos }, (res, stat) => {
                    updateFields(stat === "OK" ? res[0] : null);
                });
            });

            const auto = new google.maps.places.Autocomplete(document.getElementById('buscaEndereco'));
            auto.addListener("place_changed", () => {
                const p = auto.getPlace();
                if (!p.geometry) return;
                map.setCenter(p.geometry.location);
                marker.setPosition(p.geometry.location);
                updateFields(p);
            });
        }

        document.getElementById('addEndereco').onclick = () => {
            wrapEnderecos.insertAdjacentHTML('beforeend', templateEndereco(idx));
            const novo = wrapEnderecos.lastElementChild;
            bindEvents();
            toggleCard(novo);
            validarPrincipal();
            idx++;
        };

        @foreach($enderecos as $end)
        wrapEnderecos.insertAdjacentHTML('beforeend', templateEndereco(idx, @json($end)));
        idx++;
        @endforeach
        bindEvents();
        validarPrincipal();

        let osIdx = 0;
        const wrapOS = document.getElementById('wrapOS');

        function templateOS(i, data = {}) {
            return `
    <div class="row g-2 mb-2 align-items-center os-item" id="os_row_${i}">
        <div class="col-md-7">
            <input type="text" name="ordens_servico[${i}][descricao]"
                   class="form-control form-control-sm"
                   placeholder="Ex: Pavimentação da Av. B"
                   value="${data.descricao || ''}" required>
        </div>
        <div class="col-md-4">
            <div class="input-group input-group-sm">
                <span class="input-group-text">R$</span>
                <input type="number" step="0.01" name="ordens_servico[${i}][valor_estimado]"
                       class="form-control valor-os"
                       placeholder="0,00"
                       value="${data.valor_estimado || ''}" required>
            </div>
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-sm btn-danger w-100" onclick="document.getElementById('os_row_${i}').remove()">
                <i class="ri-delete-bin-line"></i>
            </button>
        </div>
    </div>`;
        }

        // Botão Adicionar OS
        document.getElementById('addOS').onclick = () => {
            wrapOS.insertAdjacentHTML('beforeend', templateOS(osIdx));
            osIdx++;
        };

        // Se estiver editando, carregar as OSs existentes (opcional)
        @if(isset($obra) && $obra->ordensServico)
        @foreach($obra->ordensServico as $os)
        wrapOS.insertAdjacentHTML('beforeend', templateOS(osIdx, @json($os)));
        osIdx++;
        @endforeach
        @endif
    </script>

@endsection
