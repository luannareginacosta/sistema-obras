<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <!-- Meta -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Title -->
    <title>@yield('title', 'SG-Obras')</title>

    <!-- CSS (core do template) -->
    <link rel="stylesheet" href="{{ asset('assets/css/sidebar-menu.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/simplebar.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/prism.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/quill.snow.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/remixicon.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/swiper-bundle.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/jsvectormap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght@200..700" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- Favicon -->
@php
    $municipio = \App\Models\Municipio::first();
@endphp

@include('partials.favicon')

    <!-- CSS extra por página -->
    @stack('styles')
    @stack('head')
</head>

<body class="bg-body-bg">
    <!-- Preloader -->
    <div class="preloader" id="preloader">
        <div class="preloader">
            <div class="waviy position-relative">
                <span class="d-inline-block">O</span>
                <span class="d-inline-block">b</span>
                <span class="d-inline-block">r</span>
                <span class="d-inline-block">a</span>
            </div>
        </div>
    </div>

    <div class="sidebar-area" id="sidebar-area">

        <div class="sidebar-area" id="sidebar-area">
            {{-- Container da Logo com padding controlado --}}
            <div class="logo position-relative d-flex align-items-center justify-content-between px-3 py-4" style="min-height: 90px;">

                <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none" style="flex: 1; min-width: 0; overflow: hidden;">
                    {{-- ÍCONE (Capacete): Mantém 45px para não encostar nas bordas quando fechado --}}
                    <div class="logo-icon-wrapper" style="width: 45px; min-width: 45px; flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
                        <img src="{{ asset('assets/images/capacete-obras.png') }}"
                             alt="SGO"
                             style="height: 50px; width: auto; object-fit: contain;">
                    </div>

                    {{-- TEXTO (SGO OBRAS): Com a classe para controle de visibilidade --}}
                    <div class="logo-text-group ms-3" style="border-left: 2px solid #e2e8f0; padding-left: 12px;">
                        <h1 class="mb-0 fw-black" style="font-size: 32px; line-height: 0.8; color: #1e293b; letter-spacing: -1.5px; font-weight: 900;">
                            SGO
                        </h1>
                        <span class="text-uppercase fw-bold" style="font-size: 11px; letter-spacing: 2px; color: #f59e0b; display: block; margin-top: 2px;">
                    OBRAS
                </span>
                    </div>
                </a>

                {{-- Botão Burger --}}
                <button class="sidebar-burger-menu bg-transparent p-0 border-0 ms-2" id="sidebar-burger-menu" style="flex-shrink: 0;">
                    <span class="border-1 d-block for-dark-burger" style="border-bottom: 1px solid #475569; height: 1px; width: 22px;"></span>
                    <span class="border-1 d-block for-dark-burger" style="border-bottom: 1px solid #475569; height: 1px; width: 22px; margin: 5px 0;"></span>
                    <span class="border-1 d-block for-dark-burger" style="border-bottom: 1px solid #475569; height: 1px; width: 22px;"></span>
                </button>
            </div>

            <aside id="layout-menu" class="layout-menu menu-vertical menu active" data-simplebar>
                <ul class="menu-inner">
                    {{-- DASHBOARD --}}

                    <li class="menu-item {{ Route::is('home') ? 'active' : '' }}">
                        <a href="{{ route('home') }}" class="menu-link">
                            <span class="material-symbols-outlined menu-icon">home</span>
                            <span class="title">Inicio</span>
                        </a>
                    </li>
                    <li class="menu-item {{ Route::is('obras.mapa') ? 'active' : '' }}">
                        <a href="{{ route('obras.mapa') }}" class="menu-link">
                            <span class="material-symbols-outlined menu-icon">construction</span>
                            <span class="title">Mapa de Obras</span>
                        </a>
                    </li>
                    <li class="menu-item {{ Route::is('consulta-geral.*') ? 'active' : '' }}">
                        <a href="{{ route('consulta-geral.index') }}" class="menu-link">
                            <span class="material-symbols-outlined menu-icon">account_tree</span>
                            <span class="title">Consulta geral</span>
                        </a>
                    </li>
                    <li class="menu-item {{ Route::is('dashboard.index') ? 'active' : '' }}">
                        <a href="{{ route('dashboard.index') }}" class="menu-link">
                            <span class="material-symbols-outlined menu-icon">dashboard</span>
                            <span class="title">Dashboard</span>
                        </a>
                    </li>


                    {{-- GRUPO: PLANEJAMENTO --}}
                    <li class="menu-title small text-uppercase">
                        <span class="menu-title-text">Planejamento</span>
                    </li>

                    {{-- Licitações --}}
                    <li class="menu-item {{ Route::is('licitacoes.*') ? 'active' : '' }}">
                        <a href="{{ route('licitacoes.index') }}" class="menu-link">
                            <span class="material-symbols-outlined menu-icon">gavel</span>
                            <span class="title">Licitações</span>
                        </a>
                    </li>

                    {{-- Convênios --}}
                    <li class="menu-item {{ Route::is('convenios.*') ? 'active open' : '' }}">
                        <a href="javascript:void(0);" class="menu-link menu-toggle">
                            <span class="material-symbols-outlined menu-icon">handshake</span>
                            <span class="title">Convênios</span>
                        </a>
                        <ul class="menu-sub">
                            <li class="menu-item {{ Route::is('convenios.index') ? 'active' : '' }}">
                                <a href="{{ route('convenios.index') }}" class="menu-link">Lista de Convênios</a>
                            </li>
                            <li class="menu-item {{ Route::is('convenios.create') ? 'active' : '' }}">
                                <a href="{{ route('convenios.create') }}" class="menu-link">Novo Convênio</a>
                            </li>
                        </ul>
                    </li>

                    {{-- GRUPO: EXECUÇÃO E FISCALIZAÇÃO --}}
                    <li class="menu-title small text-uppercase">
                        <span class="menu-title-text">Execução de Obras</span>
                    </li>

                    {{-- Obras --}}
                    <li class="menu-item {{ Route::is('obras.*') ? 'active open' : '' }}">
                        <a href="javascript:void(0);" class="menu-link menu-toggle">
                            <span class="material-symbols-outlined menu-icon">engineering</span>
                            <span class="title">Obras</span>
                        </a>
                        <ul class="menu-sub">
                            <li class="menu-item {{ Route::is('obras.index') ? 'active' : '' }}">
                                <a href="{{ route('obras.index') }}" class="menu-link">Lista de Obras</a>
                            </li>
                            <li class="menu-item {{ Route::is('obras.create') ? 'active' : '' }}">
                                <a href="{{ route('obras.create') }}" class="menu-link">Cadastrar Obra</a>
                            </li>
                        </ul>
                    </li>

                    {{-- Contratos --}}
                    <li class="menu-item {{ Route::is('contratos.*') ? 'active' : '' }}">
                        <a href="{{ route('contratos.index') }}" class="menu-link">
                            <span class="material-symbols-outlined menu-icon">article</span>
                            <span class="title">Contratos</span>
                        </a>
                    </li>

                    {{-- Medições --}}
                    <li class="menu-item {{ Route::is('medicoes.*') ? 'active' : '' }}">
                        <a href="{{ route('medicoes.index') }}" class="menu-link">
                            <span class="material-symbols-outlined menu-icon">straighten</span>
                            <span class="title">Medições</span>
                        </a>
                    </li>
                    <li class="menu-item {{ Route::is('demandas.*') ? 'active' : '' }}">

                        <a href="{{ route('demandas.index') }}" class="menu-link">

                            <span class="material-symbols-outlined menu-icon">assignment</span>

                            <span class="title">Demandas</span>

                        </a>

                    </li>

                    <li class="menu-item {{ Route::is('relatorios.*') ? 'active' : '' }}">
                        <a href="{{ route('relatorios.index') }}" class="menu-link">
                            <span class="material-symbols-outlined menu-icon">description</span>
                            <span class="title">Relatórios</span>
                        </a>
                    </li>


                    {{-- GRUPO: ADMINISTRATIVO --}}
                    <li class="menu-title small text-uppercase">
                        <span class="menu-title-text">Administrativo</span>
                    </li>
                    <li class="menu-item {{ Route::is('agentes.*') ? 'open active' : '' }}">
                        <a href="javascript:void(0);" class="menu-link menu-toggle">
                            <i class="ri-community-line me-2"></i>
                            <div>Agentes</div>
                        </a>
                        <ul class="menu-sub">
                            <li class="menu-item {{ request('categoria') == 'juridica' ? 'active' : '' }}">
                                <a href="{{ route('agentes.create', ['categoria' => 'juridica']) }}" class="menu-link">
                                    <div>Empresas (PJ)</div>
                                </a>
                            </li>
                            <li class="menu-item {{ request('categoria') == 'fisica' ? 'active' : '' }}">
                                <a href="{{ route('agentes.create', ['categoria' => 'fisica']) }}" class="menu-link">
                                    <div>Pessoas (PF)</div>
                                </a>
                            </li>
                            <li class="menu-item {{ Route::is('agentes.index') ? 'active' : '' }}">
                                <a href="{{ route('agentes.index') }}" class="menu-link">
                                    <div>Todos</div>
                                </a>
                            </li>
                        </ul>
                    </li>
                    {{-- Cadastros Auxiliares --}}
                    <li class="menu-item {{ Route::is('agentes.*') || Route::is('secretaria.*') || Route::is('municipios.*') || Route::is('fontes.*') ? 'active open' : '' }}">
                        <a href="javascript:void(0);" class="menu-link menu-toggle">
                            <span class="material-symbols-outlined menu-icon">settings</span>
                            <span class="title">Cadastros Base</span>
                        </a>

                        <ul class="menu-sub">

                            <li class="menu-item {{ Route::is('secretaria.*') ? 'active' : '' }}">
                                <a href="{{ route('secretaria.index') }}" class="menu-link">Secretarias</a>
                            </li>
                            <li class="menu-item {{ Route::is('fontes.*') ? 'active' : '' }}">
                                <a href="{{ route('fontes.index') }}" class="menu-link">Fontes de Recurso</a>
                            </li>

                            <li class="menu-item {{ Route::is('concedentes.*') ? 'active' : '' }}">
                                <a href="{{ route('concedentes.index') }}" class="menu-link">Concedentes</a>
                            </li>
                            <li class="menu-item {{ Route::is('ocupacao.*') ? 'active' : '' }}">
                                <a href="{{ route('ocupacao.index') }}" class="menu-link">Ocupações</a>
                            </li>

                        </ul>

                    </li>
                    <li class="menu-item {{ Route::is('arquivos.*') ? 'active' : '' }}">
                        <a href="{{ route('arquivos.index') }}" class="menu-link">
                            <span class="material-symbols-outlined menu-icon">folder_open</span>
                            <span class="title">Arquivos</span>
                        </a>
                    </li>
                    {{-- Usuários --}}
                    <li class="menu-item {{ Route::is('users.*') ? 'active open' : '' }}">
                        <a href="javascript:void(0);" class="menu-link menu-toggle">
                            <span class="material-symbols-outlined menu-icon">manage_accounts</span>
                            <span class="title">Controle de Acesso</span>
                        </a>
                        <ul class="menu-sub">
                            <li class="menu-item {{ Route::is('users.index') ? 'active' : '' }}">
                                <a href="{{ route('users.index') }}" class="menu-link">Usuários</a>
                            </li>
                            <li class="menu-item {{ Route::is('users.logados') ? 'active' : '' }}">
                                <a href="{{ route('users.logados') }}" class="menu-link">Sessões Ativas</a>
                            </li>
                        </ul>
                    </li>
                </ul>

            </aside>
        </div>

        <style>
            /* Transição suave para o texto */
            .logo-text-group {
                transition: all 0.3s ease-in-out;
                opacity: 1;
                visibility: visible;
                display: block;
                white-space: nowrap;
            }

            /* Regra fundamental: Esconde o texto quando o #sidebar-area estiver fechado */
            /* Se o seu template usar a classe 'active' para o estado fechado: */
            #sidebar-area.active .logo-text-group {
                opacity: 0;
                visibility: hidden;
                width: 0;
                margin-left: 0 !important;
                padding-left: 0 !important;
                border-left: 0px solid transparent !important;
            }

            /* Centraliza o capacete e remove o burger no modo fechado para não apertar a logo */
            #sidebar-area.active .logo {
                justify-content: center !important;
                padding-left: 0 !important;
                padding-right: 0 !important;
            }

            #sidebar-area.active .sidebar-burger-menu {
                display: none !important;
            }
        </style>


    </div>
    <!-- /Sidebar -->

    <!-- Main -->
        <div class="container-fluid">
            <div class="main-content d-flex flex-column">
                <!-- Start Header Area -->
                <header class="header-area bg-white mb-4 rounded-10 border border-white" id="header-area">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <div class="left-header-content">
                                <ul class="d-flex align-items-center ps-0 mb-0 list-unstyled justify-content-center justify-content-md-start">
                                    <li class="d-xl-none">
                                        <button class="header-burger-menu bg-transparent p-0 border-0 position-relative top-3" id="header-burger-menu">
                                            <span class="border-1 d-block for-dark-burger" style="border-bottom: 1px solid #475569; height: 1px; width: 25px;"></span>
                                            <span class="border-1 d-block for-dark-burger" style="border-bottom: 1px solid #475569; height: 1px; width: 25px; margin: 6px 0;"></span>
                                            <span class="border-1 d-block for-dark-burger" style="border-bottom: 1px solid #475569; height: 1px; width: 25px;"></span>
                                        </button>
                                    </li>
                                    <li>
                                        <form class="src-form position-relative">
                                            <input type="text" class="form-control" placeholder="Search here...">
                                            <div class="src-btn position-absolute top-50 start-0 translate-middle-y bg-transparent p-0 border-0">
                                                <span class="material-symbols-outlined">search</span>
                                            </div>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="right-header-content mt-3 mt-md-0">
                                <ul class="d-flex align-items-center justify-content-center justify-content-md-end ps-0 mb-0 list-unstyled">
                                    {{-- Item para exibir a Base/Município Atual (Nome Completo) --}}
                                    <li class="header-right-item ms-2 me-2 d-none d-lg-inline-block">
                                        <div class="d-flex align-items-center bg-primary bg-opacity-10 px-3 py-1 rounded-pill border border-primary border-opacity-25 shadow-sm">
                                            <div class="d-flex flex-column">
                                                <span class="text-uppercase fw-bold text-primary" style="font-size: 9px; letter-spacing: 0.5px; line-height: 1.2;">Base Ativa</span>
                                                <span class="fw-bold text-dark fs-13" style="white-space: nowrap;">
                {{ session('cliente_nome', 'Nenhuma Selecionada') }}
            </span>
                                            </div>
                                        </div>
                                    </li>
                                    <li class="header-right-item light-dark-item">
                                        <div class="light-dark">
                                            <button class="switch-toggle dark-btn p-0 bg-transparent lh-0 border-0" id="switch-toggle">
                                                <span class="dark"><i class="material-symbols-outlined">dark_mode</i></span>
                                                <span class="light"><i class="material-symbols-outlined">light_mode</i></span>
                                            </button>
                                        </div>
                                    </li>

                                    <li class="header-right-item">
                                        <div class="dropdown notifications noti">
                                            <button class="btn btn-secondary border-0 p-0 position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                <span class="material-symbols-outlined">notifications</span>
                                                <span class="count">3</span>
                                            </button>
                                            <div class="dropdown-menu dropdown-lg p-0 border-0 p-0 dropdown-menu-end">
                                                <div class="d-flex justify-content-between align-items-center title">
                                                    <span class="fw-medium fs-16 text-secondary">Notificações <span class="fw-normal text-body fs-16"></span></span>
                                                    <button class="p-0 m-0 bg-transparent border-0 fs-15 text-primary fw-medium">Limpar tudo</button>
                                                </div>

                                                <div style="max-height: 300px;" data-simplebar>
                                                    <div class="notification-menu unseen">
                                                        <a href="notifications.html" class="dropdown-item">
                                                            <div class="d-flex align-items-center">
                                                                <div class="flex-shrink-0">
                                                                    <i class="material-symbols-outlined text-primary">sms</i>
                                                                </div>
                                                                <div class="flex-grow-1 ms-3">
                                                                    <p class="fs-16 fw-medium text-secondary">EM BREVE!</p>
                                                                    <span class="fs-14 fw-medium">Aguarde novas atualizações</span>
                                                                </div>
                                                            </div>
                                                        </a>
                                                    </div>

                                                </div>

                                                <a href="notifications.html" class="dropdown-item text-center text-primary d-block view-all fw-medium rounded-bottom-3">
                                                    <span>Ver todas </span>
                                                </a>
                                            </div>
                                        </div>
                                    </li>
                                    <li class="header-right-item">
                                        <div class="dropdown admin-profile">
                                            <div class="d-xxl-flex align-items-center bg-transparent border-0 text-start p-0 cursor dropdown-toggle" data-bs-toggle="dropdown">
                                                <div class="flex-shrink-0 position-relative">
@php $me = auth()->user(); @endphp
<img
  class="rounded-circle admin-img-width-for-mobile"
  style="width:40px;height:40px;object-fit:cover;"
  src="{{ ($me && $me->photo) ? Storage::url($me->photo) : asset('assets/images/admin.png') }}"
  alt="{{ $me->name ?? 'admin' }}">                                                    <span class="d-block bg-success-60 border border-2 border-white rounded-circle position-absolute end-0 bottom-0" style="width: 11px; height: 11px;"></span>
                                                </div>
                                            </div>

                                            <div class="dropdown-menu border-0 bg-white dropdown-menu-end">
                                                <div class="d-flex align-items-center info">
                                                    <div class="flex-shrink-0">
@php $me = auth()->user(); @endphp
<img
  class="rounded-circle admin-img-width-for-mobile"
  style="width:40px;height:40px;object-fit:cover;"
  src="{{ ($me && $me->photo) ? Storage::url($me->photo) : asset('assets/images/admin.png') }}"
  alt="{{ $me->name ?? 'admin' }}">                                                    </div>
                                                    <div class="flex-grow-1 ms-10">
                                                        <h3 class="fw-medium fs-17 mb-0">{{ Auth::user()->name }}</h3>
                                                    </div>
                                                </div>
                                                <ul class="admin-link mb-0 list-unstyled">
                                                    <li>
                                                        <a class="dropdown-item admin-item-link d-flex align-items-center text-body py-2" href="{{ route('users.edit', auth()->id()) }}">
                                                            <i class="material-symbols-outlined fs-20">person</i>
                                                            <span class="ms-2">Meu perfil</span>
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item admin-item-link d-flex align-items-center text-body py-2" href="{{ route('users.index') }}">
                                                            <i class="material-symbols-outlined fs-20">settings</i>
                                                            <span class="ms-2">Configurações</span>
                                                        </a>
                                                    </li>

                                                    {{-- BOTÃO TROCAR DE BASE --}}
                                                    <li class="px-3 mt-2 mb-2">
                                                        <a href="{{ route('municipio.escolher') }}"
                                                           class="btn btn-primary w-100 d-flex align-items-center justify-content-center py-2 rounded-10 shadow-sm border-0 text-white"
                                                           style="font-size: 13px; font-weight: 600; color: #ffffff !important;">
                                                            <i class="ri-refresh-line me-2 text-white"></i>
                                                            <span class="text-white">Trocar de Base</span>
                                                        </a>
                                                    </li>

                                                    <style>
                                                        /* Estilo para garantir o visual moderno e o texto branco no hover */
                                                        .btn-primary.text-white:hover {
                                                            color: #ffffff !important;
                                                            transform: translateY(-1px);
                                                            filter: brightness(1.1);
                                                        }
                                                    </style>
                                                    <li><hr class="dropdown-divider opacity-50"></li>

                                                    <li>
                                                        <a class="dropdown-item admin-item-link d-flex align-items-center text-body py-2" href="tickets.html">
                                                            <i class="material-symbols-outlined fs-20">info</i>
                                                            <span class="ms-2">Suporte</span>
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <form method="POST" action="{{ route('logout') }}" id="logout-form-header">
                                                            @csrf
                                                            <a class="dropdown-item admin-item-link d-flex align-items-center text-danger py-2"
                                                               href="#" onclick="event.preventDefault(); document.getElementById('logout-form-header').submit();">
                                                                <i class="material-symbols-outlined fs-20">logout</i>
                                                                <span class="ms-2">Sair</span>
                                                            </a>
                                                        </form>
                                                    </li>
                                                </ul>

                                                <style>
                                                    /* Garante que o dropdown tenha uma largura confortável para o botão */
                                                    .admin-link {
                                                        min-width: 220px;
                                                    }

                                                    .admin-link .btn-primary {
                                                        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
                                                        transition: all 0.3s ease;
                                                    }

                                                    .admin-link .btn-primary:hover {
                                                        transform: translateY(-1px);
                                                        filter: brightness(1.1);
                                                        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
                                                    }
                                                </style>                                            </div>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </header>
            <!-- /Header -->

            <div class="main-content-container overflow-hidden">
                @yield('content')
            </div>

            <div class="flex-grow-1"></div>

                <footer class="footer-area bg-white rounded-10 rounded-bottom-0 p-4">
                    <div class="d-flex align-items-center justify-content-between">

                        {{-- Lado Esquerdo: Logo e Nome da Base Selecionada --}}
                        <div class="d-flex align-items-center">
                            @php
                                // 1. Pegamos o ID da base que o usuário escolheu (salvo na sessão)
                                $clienteIdAtivo = session('cliente_id');

                                // 2. Buscamos os dados dessa base específica (Logo e Nome)
                                // Se não houver nada na sessão, ele pega a primeira do banco como segurança
                                $baseDoc = \App\Models\Cliente::find($clienteIdAtivo) ?? \App\Models\Cliente::first();
                            @endphp

                            {{-- Verifica se a base existe e se tem logo gravada --}}
                            @if($baseDoc && $baseDoc->logo && \Illuminate\Support\Facades\Storage::disk('public')->exists($baseDoc->logo))
                                <img src="{{ asset('storage/' . $baseDoc->logo) }}"
                                     alt="Logotipo {{ $baseDoc->nome }}"
                                     style="max-height: 45px; width: auto; object-fit: contain;">

                                <div class="ms-3 border-start ps-3 d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 14px; line-height: 1.2;">
                        {{ $baseDoc->nome }}
                    </span>
                                    <span class="text-muted" style="font-size: 12px;">Gestão Municipal</span>
                                </div>
                            @else
                                {{-- Caso esteja sem logo ou a imagem sumiu do disco, mostra o nome da sessão --}}
                                <div class="ms-2 d-none d-sm-block">
                    <span class="d-block fw-bold text-dark" style="font-size: 14px;">
                        {{ session('cliente_nome', 'SgObras Gestão') }}
                    </span>
                                    <span class="text-muted d-block" style="font-size: 11px;">Sistema de Gestão de Obras</span>
                                </div>
                            @endif
                        </div>

                        {{-- Lado Direito: Créditos --}}
                        <div class="text-end">
                            <p class="mb-0" style="font-size: 13px;">
                                Mantido por
                                <a href="https://cmg.net.br/" target="_blank" class="text-decoration-none text-primary fw-medium">
                                    CMG Assessoria
                                </a>
                            </p>
                        </div>

                    </div>
                </footer>        </div>
    </div>
    <!-- /Main -->


    <!-- Offcanvas de config -->
    <div class="offcanvas offcanvas-end bg-white border-0" data-bs-scroll="true" data-bs-backdrop="true"
         tabindex="-1" id="offcanvasScrolling" aria-labelledby="offcanvasScrollingLabel"
         style="box-shadow:0 4px 20px #2f8fe812 !important; max-width:300px;">
        <div class="offcanvas-header bg-light p-20">
            <h5 class="offcanvas-title fs-18 fw-medium" id="offcanvasScrollingLabel">Painel de configuração</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fechar"></button>
        </div>
        <div class="offcanvas-body p-0 overflow-hidden">
            <div class="last-child-none" style="max-height:858px;" data-simplebar>
                <!-- switches -->
                {{-- Conteúdo do painel... --}}
            </div>
        </div>
    </div>
 <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/sidebar-menu.js') }}"></script>
    <script src="{{ asset('assets/js/quill.min.js') }}"></script>
    <script src="{{ asset('assets/js/data-table.js') }}"></script>
    <script src="{{ asset('assets/js/prism.js') }}"></script>
    <script src="{{ asset('assets/js/clipboard.min.js') }}"></script>
    <script src="{{ asset('assets/js/simplebar.min.js') }}"></script>
    <script src="{{ asset('assets/js/apexcharts.min.js') }}"></script>
    <script src="{{ asset('assets/js/echarts.min.js') }}"></script>
    <script src="{{ asset('assets/js/swiper-bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/fullcalendar.main.js') }}"></script>
    <script src="{{ asset('assets/js/jsvectormap.min.js') }}"></script>
    <script src="{{ asset('assets/js/world-merc.js') }}"></script>
    <script src="{{ asset('assets/js/custom/apexcharts.js') }}"></script>
    <script src="{{ asset('assets/js/custom/echarts.js') }}"></script>
    <script src="{{ asset('assets/js/custom/maps.js') }}"></script>
    <script src="{{ asset('assets/js/custom/custom.js') }}"></script>
        <!-- Scripts por página -->
    @stack('scripts')
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Seleciona todos os menus principais que possuem submenu
    document.querySelectorAll(".menu-item").forEach(function(menu) {
        const submenu = menu.querySelector(".menu-sub");
        const countEl = menu.querySelector(".count");

        if (submenu && countEl) {
            // Conta quantos itens existem dentro do submenu
            const count = submenu.querySelectorAll(".menu-item").length;
            countEl.textContent = count > 0 ? count : "";
        }
    });
});
</script>

</body>

</html>
