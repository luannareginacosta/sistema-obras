{{-- Favicon: logo do municipio selecionado; sem municipio escolhido (login, escolher), o capacete do SGO --}}
@php
    $favicon = asset('assets/images/capacete-obras.png');
    try {
        $logoBase = session('cliente_logo');
        if ($logoBase && \Illuminate\Support\Facades\Storage::disk('public')->exists($logoBase)) {
            $favicon = asset('storage/' . $logoBase);
        } elseif (session('cliente_id')) {
            // Dentro do sistema, base sem logo: a foto do municipio cadastrada (como era antes)
            $munFav = \App\Models\Municipio::first();
            if ($munFav && $munFav->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($munFav->foto)) {
                $favicon = asset('storage/' . $munFav->foto);
            }
        }
    } catch (\Throwable $e) {}
@endphp
<link rel="icon" href="{{ $favicon }}">
<link rel="apple-touch-icon" href="{{ $favicon }}">
