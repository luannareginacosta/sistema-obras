@extends('layouts.auththeme')
@section('content')
    <div class="container d-flex justify-content-center align-items-center vh-100">
        <div class="card p-4 rounded-10 shadow-sm border-0 bg-white" style="width: 100%; max-width: 450px;">
            <div class="text-center mb-4">
                <h4 class="fw-bold text-dark">Selecione a Unidade</h4>
                <p class="text-muted fs-14">Sua conta possui múltiplos acessos. Escolha o município que deseja gerenciar agora:</p>
            </div>

            <div class="d-grid gap-3">
                @foreach($municipios as $m)
                    <a href="{{ route('municipio.selecionar', $m->id) }}"
                       class="btn btn-outline-light border text-dark py-3 px-4 d-flex justify-content-between align-items-center rounded-10 hover-select">
                        <div class="d-flex align-items-center">
                            <div class="bg-primary bg-opacity-10 p-2 rounded-8 me-3">
                                <i class="ri-government-line text-primary fs-20"></i>
                            </div>
                            <span class="fw-bold">{{ $m->nome }}</span>
                        </div>
                        <i class="ri-arrow-right-s-line text-muted fs-20"></i>
                    </a>
                @endforeach
            </div>

            <div class="text-center mt-5">
                <a href="{{ route('logout') }}" class="text-danger text-decoration-none fs-13 fw-medium"
                   onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="ri-logout-box-r-line me-1"></i> Sair do Sistema
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </div>
        </div>
    </div>

    <style>
        .hover-select:hover {
            background-color: #f8f9fa !important;
            border-color: #0d6efd !important;
            transform: translateY(-2px);
            transition: all 0.2s;
        }
        .rounded-8 { border-radius: 8px; }
    </style>
@endsection
