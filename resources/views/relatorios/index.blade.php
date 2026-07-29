@extends('layouts.template')

@section('content')
    <style>
        /* Estilo Minimalista para Escolha de Relatório */
        .selection-wrapper {
            max-width: 1100px; /* Aumentado para caber 3 colunas de forma confortável */
            margin: 40px auto;
        }

        .select-card {
            transition: all 0.3s cubic-bezier(.25,.8,.25,1);
            cursor: pointer;
            border: 2px solid #f1f5f9 !important;
            border-radius: 16px !important;
            text-decoration: none !important;
            display: flex;
            flex-direction: column;
            background: #fff;
        }

        .select-card:hover {
            border-color: #1e40af !important;
            transform: translateY(-4px);
            box-shadow: 0 10px 20px rgba(30, 64, 175, 0.05) !important;
        }

        .select-card:hover .icon-wrapper {
            background-color: #1e40af !important;
            color: #fff !important;
        }

        .icon-wrapper {
            width: 70px;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background-color: #f8fafc;
            color: #64748b;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }

        .select-card h5 {
            color: #1e293b;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .select-card p {
            color: #64748b;
            font-size: 13px;
            margin-bottom: 20px;
            /* Garante que o texto tenha a mesma altura em todos os cards */
            min-height: 60px;
        }

        .badge-step {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #1e40af;
            font-weight: 800;
            margin-bottom: 10px;
            display: block;
        }

        .card-footer-custom {
            margin-top: auto; /* Empurra o link para o final do card */
        }
    </style>

    <div class="container-fluid py-5">
        <div class="text-center mb-5">
            <h3 class="fw-bold text-dark">O que você deseja gerar hoje?</h3>
            <p class="text-muted">Selecione o tipo de relatório para configurar os filtros e exportar os dados.</p>
        </div>

        <div class="selection-wrapper">
            <div class="row g-4 justify-content-center">

                {{-- Opção 01: Obras --}}
                <div class="col-md-4">
                    <a href="{{ route('relatorios.geral') }}" class="card select-card h-100 shadow-none">
                        <div class="card-body p-4 d-flex flex-column">
                            <span class="badge-step">Opção 01</span>
                            <div class="icon-wrapper">
                                <i class="material-symbols-outlined fs-1">engineering</i>
                            </div>
                            <h5>Relatório de Obras</h5>
                            <p>Visão técnica e financeira completa de todas as obras cadastradas no sistema.</p>

                            <div class="card-footer-custom d-flex align-items-center text-primary fw-bold small">
                                ACESSAR RELATÓRIO
                                <i class="material-symbols-outlined ms-2 fs-6">arrow_forward</i>
                            </div>
                        </div>
                    </a>
                </div>

                {{-- Opção 02: Convênios --}}
                <div class="col-md-4">
                    <a href="{{ route('relatorios.convenios') }}" class="card select-card h-100 shadow-none">
                        <div class="card-body p-4 d-flex flex-column">
                            <span class="badge-step">Opção 02</span>
                            <div class="icon-wrapper">
                                <i class="material-symbols-outlined fs-1">handshake</i>
                            </div>
                            <h5>Relatório de Convênios</h5>
                            <p>Acompanhamento de repasses, contrapartidas e saldos vinculados a convênios.</p>

                            <div class="card-footer-custom d-flex align-items-center text-primary fw-bold small">
                                ACESSAR RELATÓRIO
                                <i class="material-symbols-outlined ms-2 fs-6">arrow_forward</i>
                            </div>
                        </div>
                    </a>
                </div>


                {{-- Opção 03: Licitações --}}
                <div class="col-md-4">
                    <a href="{{ route('relatorios.licitacoes') }}" class="card select-card h-100 shadow-none">
                        <div class="card-body p-4 d-flex flex-column">
                            <span class="badge-step">Opção 03</span>
                            <div class="icon-wrapper">
                                <i class="material-symbols-outlined fs-1">gavel</i>
                            </div>
                            <h5>Relatório de Licitações</h5>
                            <p>Controle de processos licitatórios, modalidades e economia gerada nos certames.</p>

                            <div class="card-footer-custom d-flex align-items-center text-primary fw-bold small">
                                ACESSAR RELATÓRIO
                                <i class="material-symbols-outlined ms-2 fs-6">arrow_forward</i>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('relatorios.agentes') }}" class="card select-card h-100 shadow-none">
                        <div class="card-body p-4">
                            <span class="badge-step">Opção 07</span>
                            <div class="icon-wrapper">
                                <i class="material-symbols-outlined fs-1">groups</i>
                            </div>
                            <h5>Agentes (PF e PJ)</h5>
                            <p>Listagem completa de servidores, fiscais e empresas prestadoras de serviço.</p>
                            <div class="d-flex align-items-center text-primary fw-bold small">
                                ACESSAR RELATÓRIO <i class="material-symbols-outlined ms-2 fs-6">arrow_forward</i>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('relatorios.contratos') }}" class="card select-card h-100 shadow-none">
                        <div class="card-body p-4">
                            <span class="badge-step">Opção 04</span>
                            <div class="icon-wrapper">
                                <i class="material-symbols-outlined fs-1">description</i>
                            </div>
                            <h5>Relatório de Contratos</h5>
                            <p>Controle financeiro de contratos, aditivos, vigência e saldo a medir das empresas.</p>
                            <div class="d-flex align-items-center text-primary fw-bold small">
                                ACESSAR RELATÓRIO <i class="material-symbols-outlined ms-2 fs-6">arrow_forward</i>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('relatorios.medicoes') }}" class="card select-card h-100 shadow-none">
                        <div class="card-body p-4">
                            <span class="badge-step">Opção 06</span>
                            <div class="icon-wrapper">
                                <i class="material-symbols-outlined fs-1">payments</i>
                            </div>
                            <h5>Medições e Pagamentos</h5>
                            <p>Acompanhamento financeiro detalhado de cada medição atestada e seu status de pagamento.</p>
                            <div class="d-flex align-items-center text-primary fw-bold small">
                                ACESSAR RELATÓRIO <i class="material-symbols-outlined ms-2 fs-6">arrow_forward</i>
                            </div>
                        </div>
                    </a>
                </div>
                {{-- Opção 05: Demandas --}}
                <div class="col-md-4">
                    <a href="{{ route('relatorios.demandas') }}" class="card select-card h-100 shadow-none">
                        <div class="card-body p-4">
                            <span class="badge-step">Opção 05</span>
                            <div class="icon-wrapper">
                                <i class="material-symbols-outlined fs-1">assignment</i>
                            </div>
                            <h5>Relatório de Demandas</h5>
                            <p>Controle de produtividade, checklists concluídos e prazos de tarefas da equipe.</p>
                            <div class="d-flex align-items-center text-primary fw-bold small">
                                ACESSAR RELATÓRIO <i class="material-symbols-outlined ms-2 fs-6">arrow_forward</i>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            {{-- Rodapé discreto --}}
            <div class="text-center mt-5">
                <p class="text-muted small">
                    <i class="material-symbols-outlined fs-6 align-middle">info</i>
                    Todos os relatórios permitem exportação para Excel e impressão em PDF.
                </p>
            </div>
        </div>
    </div>
@endsection
