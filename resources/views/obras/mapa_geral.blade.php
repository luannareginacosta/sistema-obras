@extends('layouts.template')

@section('content')
    {{-- CDN dos Ícones --}}
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet" />

    <div class="main-content-container overflow-hidden">
        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
            <h3 class="mb-0">📍 Mapa Geral de Obras</h3>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb align-items-center mb-0 lh-1">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none"><span class="text-body fs-14">Dashboard</span></a></li>
                    <li class="breadcrumb-item active text-secondary">Mapa Interativo</li>
                </ol>
            </nav>
        </div>

        <div class="card bg-white border-0 rounded-3 mb-4 shadow-sm">
            <div class="card-body p-0 position-relative">

                {{-- LEGENDA FLUTUANTE --}}
                <div class="position-absolute top-0 start-0 m-3 z-3 bg-white p-2 rounded shadow-sm border no-print" style="min-width: 160px; margin-top: 100px !important;">
                    <h6 class="fs-10 fw-bold mb-2 border-bottom pb-1 text-uppercase text-muted">Status das Obras</h6>
                    <div id="legenda-container" class="d-flex flex-column gap-1 fs-10"></div>
                </div>

                {{-- CONTAINER DO MAPA --}}
                <div id="mapaObras" style="height: 750px; width: 100%; border-radius: 8px; z-index: 1;"></div>

                {{-- SIDEBAR LATERAL --}}
                <div id="sidebar" class="sidebar-dados">
                    <div class="p-0 h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center p-4 border-bottom bg-white shadow-sm z-3">
                            <h5 class="m-0 fw-bold text-primary fs-16">Informações da Obra</h5>
                            <button type="button" class="btn-close shadow-none" onclick="fecharSidebar()"></button>
                        </div>

                        <div id="conteudoSidebar" class="flex-grow-1 overflow-auto bg-white">
                            <div class="text-center py-5">
                                <i class="ri-map-pin-user-line fs-40 text-muted opacity-25"></i>
                                <p class="text-muted small mt-2">Clique em um capacete para ver os detalhes da obra.</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- Leaflet Library --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
        const statusConfig = {
            'Projeto':           { cor: '#FFC107', label: 'Projetos' },
            'Obra em Execução':  { cor: '#2E6AF7', label: 'Em Execução' },
            'Concluída':         { cor: '#00C57B', label: 'Concluídas' },
            'Paralisada':        { cor: '#DC3545', label: 'Paralisada' }
        };

        function normalizarStatus(statusBanco) {
            const s = String(statusBanco).trim().toLowerCase();
            if (s.includes('licitacao') || s.includes('licitação') || s === 'projeto') return 'Projeto';
            if (s.includes('execução') || s.includes('execucao') || s.includes('física') || s.includes('andamento')) return 'Obra em Execução';
            if (s.includes('concluída') || s.includes('concluida') || s.includes('finalizada')) return 'Concluída';
            if (s.includes('paralisada') || s.includes('suspensa') || s.includes('parada')) return 'Paralisada';
            return 'Projeto';
        }

        var mapaClaro = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 });
        var satelite = L.tileLayer('https://{s}.google.com/vt/lyrs=s&x={x}&y={y}&z={z}', { subdomains:['mt0','mt1','mt2','mt3'], maxZoom: 21 });

        var map = L.map('mapaObras', { layers: [mapaClaro], zoomControl: false }).setView([-3.73, -38.52], 10);
        L.control.layers({ "🗺️ Mapa": mapaClaro, "🛰️ Satélite": satelite }, null, { position: 'topright' }).addTo(map);
        L.control.zoom({ position: 'bottomleft' }).addTo(map);

        document.getElementById('legenda-container').innerHTML = Object.keys(statusConfig).map(key => `
            <div class="d-flex align-items-center">
                <span style="width:8px; height:8px; background:${statusConfig[key].cor}; border-radius:50%; display:inline-block; margin-right:8px;"></span>
                ${statusConfig[key].label}
            </div>
        `).join('');

        function criarIcone(statusOriginal) {
            const situacaoCorreta = normalizarStatus(statusOriginal);
            const config = statusConfig[situacaoCorreta];
            const htmlIcone = `<div class="pin-anchor"><div class="pin-drop" style="background-color: ${config.cor};"><i class="ri-hard-hat-fill"></i></div></div>`;
            return L.divIcon({ className: 'marker-container', html: htmlIcone, iconSize: [40, 40], iconAnchor: [20, 40] });
        }

        const enderecos = @json($enderecos);
        const bounds = [];
        const urlFotoPadrao = "{{ asset('storage/capa-mapa.jpeg') }}";

        enderecos.forEach(item => {
            // AJUSTE: Verifica apenas coordenadas e se o objeto obra existe
            if (item.latitude && item.longitude && item.obra) {
                const situacaoExibicao = normalizarStatus(item.obra.situacao);
                const marcador = L.marker([item.latitude, item.longitude], { icon: criarIcone(item.obra.situacao) }).addTo(map);

                marcador.on('click', function () {
                    const config = statusConfig[situacaoExibicao];
                    map.setView([item.latitude, item.longitude], 18);

                    let urlExibicao = item.obra_capa_url;
                    let legendaImg = "Capa da Obra";
                    let iconeImg = "ri-camera-fill";

                    if (!urlExibicao || urlExibicao === '' || urlExibicao.includes('null')) {
                        urlExibicao = urlFotoPadrao;
                        legendaImg = "Sem foto de capa";
                        iconeImg = "ri-image-off-line";
                    }

                    // Lógica para tratar endereço vazio
                    let htmlEndereco = "";
                    if (item.logradouro) {
                        htmlEndereco = `
                            <p class="mb-1 text-dark small fw-medium">${item.logradouro}, ${item.numero || 'S/N'}</p>
                            <p class="text-muted small mb-0">${item.bairro || ''} ${item.cidade ? ' - ' + item.cidade : ''}</p>
                        `;
                    } else {
                        // Exibe coordenadas caso não haja rua cadastrada
                        htmlEndereco = `
                            <p class="mb-1 text-dark small fw-medium text-primary">Localização por Coordenadas</p>
                            <p class="text-muted small mb-0">Lat: ${parseFloat(item.latitude).toFixed(6)}</p>
                            <p class="text-muted small mb-0">Long: ${parseFloat(item.longitude).toFixed(6)}</p>
                        `;
                    }

                    document.getElementById('conteudoSidebar').innerHTML = `
                        <div class="position-relative overflow-hidden bg-dark" style="height: 220px; border-bottom: 3px solid ${config.cor};">
                            <img src="${urlExibicao}" class="img-fluid w-100 h-100" style="object-fit: cover;" onerror="this.src='${urlFotoPadrao}';">
                            <div class="position-absolute bottom-0 start-0 w-100 p-3 text-white" style="background: linear-gradient(transparent, rgba(0,0,0,0.8))">
                                <div class="d-flex align-items-center">
                                    <i class="${iconeImg} me-2 fs-18"></i>
                                    <span class="fw-bold small">${legendaImg}</span>
                                </div>
                            </div>
                        </div>
                        <div class="p-4">
                            <div class="mb-3 text-center">
                                <span class="badge" style="background:${config.cor}; color:#fff; padding:8px 15px; border-radius:50px; font-size: 11px;">
                                    ${config.label.toUpperCase()}
                                </span>
                            </div>
                            <div class="mb-4">
                                <label class="text-muted small d-block fw-bold mb-1 text-uppercase">Objeto da Obra</label>
                                <p class="fs-15 text-dark fw-bold lh-base mb-0">${item.obra.objeto || 'Não informado'}</p>
                            </div>
                            <div class="mb-4 bg-light p-3 rounded-3 border-start border-4" style="border-color:${config.cor} !important;">
                                <label class="text-muted small d-block fw-bold mb-1 text-uppercase">Localização</label>
                                ${htmlEndereco}
                            </div>
                            <div class="border-top pt-3">
                                <a href="/obras/${item.obra_id}" class="btn btn-primary text-white btn-sm w-100 py-2 shadow-sm fw-bold text-decoration-none text-center d-block">
                                    Ver Detalhes Completos
                                </a>
                            </div>
                        </div>
                    `;
                    abrirSidebar();
                });
                bounds.push([item.latitude, item.longitude]);
            }
        });

        if (bounds.length > 0) map.fitBounds(bounds, { padding: [80, 80], maxZoom: 16 });

        function abrirSidebar() {
            const sb = document.getElementById('sidebar');
            sb.style.display = 'block';
            setTimeout(() => sb.classList.add('active'), 10);
        }
        function fecharSidebar() {
            const sb = document.getElementById('sidebar');
            sb.classList.remove('active');
            setTimeout(() => sb.style.display = 'none', 300);
        }
    </script>

    <style>
        /* Estilos do Pin */
        .pin-anchor { display: flex; justify-content: center; align-items: center; width: 40px; height: 40px; }
        .pin-drop {
            width: 32px; height: 32px;
            border-radius: 50% 50% 50% 0;
            transform: rotate(-45deg);
            display: flex; align-items: center; justify-content: center;
            border: 2px solid #fff;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
        }
        .pin-drop i { transform: rotate(45deg); color: white !important; font-size: 16px !important; }

        /* Sidebar */
        .sidebar-dados {
            position: absolute; top: 0; right: 0; height: 100%; width: 360px;
            background: #fff; z-index: 1100; display: none;
            box-shadow: -10px 0 30px rgba(0,0,0,0.1);
            transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            transform: translateX(100%);
        }
        .sidebar-dados.active { transform: translateX(0); }

        .marker-container { background: transparent; border: none; }
    </style>
@endsection
