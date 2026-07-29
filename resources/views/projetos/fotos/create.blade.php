@extends('layouts.template')

@section('content')
@php
  $isEdit = isset($foto) && $foto;
@endphp

<div class="main-content-container overflow-hidden">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0">
      {{ $isEdit ? 'Editar Foto' : 'Nova Foto' }} — {{ $projeto->objeto }}
    </h3>
    <div class="d-flex gap-2">
      <a href="{{ route('projetos.fotos.index', $projeto->id) }}" class="btn btn-outline-secondary">
        Voltar
      </a>
    </div>
  </div>

  {{-- Mensagens de erro --}}
  @if($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0">
        @foreach($errors->all() as $e)
          <li>{{ $e }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="card bg-white p-20 rounded-10 border border-white mb-4">
    {{-- Formulário --}}
    @if($isEdit)
      {{-- Editar existente --}}
      <form action="{{ route('projetos.fotos.update', [$projeto->id, $foto->id]) }}"
            method="POST" enctype="multipart/form-data" class="row g-3">
        @csrf
        @method('PUT')

        <div class="col-md-8">
          <label class="label fs-16 mb-2">Substituir imagem (opcional)</label>
          <input type="file" name="arquivo" class="form-control" accept="image/*">
          <small class="text-secondary">Deixe em branco para manter a atual.</small>
        </div>

        <div class="col-md-4">
          <label class="label fs-16 mb-2">Legenda</label>
          <input type="text" name="legenda" class="form-control"
                 value="{{ old('legenda', $foto->legenda) }}"
                 placeholder="Ex.: Vistoria de 24/09/2025">
        </div>

      <div class="col-md-4">
          <label class="label fs-16 mb-2">Tag (aplicada a todas)</label>
          <select name="tag" class="form-control">
            <option value="">Selecione...</option>
            <option value="Projeto"   {{ old('tag')==='Projeto' ? 'selected' : '' }}>Projeto</option>
            <option value="Obra"      {{ old('tag')==='Obra' ? 'selected' : '' }}>Obra</option>
            <option value="Convenio"  {{ old('tag')==='Convenio' ? 'selected' : '' }}>Convênio</option>
            <option value="Licitacao" {{ old('tag')==='Licitacao' ? 'selected' : '' }}>Licitação</option>
            <option value="Contrato"  {{ old('tag')==='Contrato' ? 'selected' : '' }}>Contrato</option>
          </select>
        </div>

        {{-- Vtransparencia (Sim/Não) --}}
        <div class="col-md-4">
          <label class="label fs-16 mb-2 d-block">Mostrar na transparência?</label>
          @php $vt = old('vtransparencia', (string) (data_get($foto, 'vtransparencia') ? 1 : 0)); @endphp
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="vtransparencia" id="vtSim" value="1" {{ $vt==='1' ? 'checked' : '' }}>
            <label class="form-check-label" for="vtSim">Sim</label>
          </div>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="vtransparencia" id="vtNao" value="0" {{ $vt==='0' ? 'checked' : '' }}>
            <label class="form-check-label" for="vtNao">Não</label>
          </div>
        </div>

        {{-- VFotoCapa (Sim/Não) --}}
        <div class="col-md-4">
          <label class="label fs-16 mb-2 d-block">Usar essa foto pra capa da obra?</label>
          @php $vc = old('vfotocapa', (string) (data_get($foto, 'vfotocapa') ? 1 : 0)); @endphp
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="vfotocapa" id="vcSim" value="1" {{ $vc==='1' ? 'checked' : '' }}>
            <label class="form-check-label" for="vcSim">Sim</label>
          </div>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="vfotocapa" id="vcNao" value="0" {{ $vc==='0' ? 'checked' : '' }}>
            <label class="form-check-label" for="vcNao">Não</label>
          </div>
          <small class="text-secondary d-block mt-1">Dica: apenas uma foto deve ser capa por obra.</small>
        </div>

        <div class="col-12">
          <button type="submit" class="btn btn-warning text-white">Salvar alterações</button>
        </div>
      </form>

    @else
      {{-- Criar nova(s) --}}
      <form action="{{ route('projetos.fotos.store', $projeto->id) }}"
            method="POST" enctype="multipart/form-data" class="row g-3">
        @csrf

        <div class="col-md-8">
          <label class="label fs-16 mb-2">Selecionar fotos</label>
          <input id="fileFotos" type="file" name="fotos[]" class="form-control"
                 multiple accept="image/*" required>
          <small class="text-secondary">Você pode selecionar várias imagens (até 5MB cada).</small>
        </div>

        {{-- Botão/área da câmera --}}
        <div class="col-12">
          <button type="button" id="abrirCamera" class="btn btn-outline-primary">
            Tirar foto pela câmera (com GPS)
          </button>
        </div>

        <div id="cameraBox" class="mt-3" style="display:none;">
          <div class="card p-3">
            <div class="row g-3">
              <div class="col-12 col-md-7">
                <video id="preview" playsinline autoplay muted
                       style="width:100%;border-radius:8px;background:#000;"></video>
              </div>
              <div class="col-12 col-md-5">
                <div class="d-flex align-items-center gap-2 mb-2">
                  <button type="button" id="capturar" class="btn btn-primary text-white">Capturar</button>
                  <button type="button" id="fecharCamera" class="btn btn-outline-secondary">Fechar</button>
                </div>

                {{-- Mostrar objeto do projeto na foto --}}
                <div class="form-check mb-2">
                  <input class="form-check-input" type="checkbox" id="showProjeto" checked>
                  <label class="form-check-label" for="showProjeto">Incluir objeto do projeto na foto</label>
                </div>
<div class="form-check mb-2">
  <input class="form-check-input" type="checkbox" id="showBg" checked>
  <label class="form-check-label" for="showBg">Fundo/sombra atrás das informações</label>
</div>

                {{-- Escolha do formato das coordenadas --}}
                <div class="mb-2">
                  <label class="form-label mb-1">Formato das coordenadas</label>
                  <select id="coordMode" class="form-control">
                    <option value="dms">Grau, minuto e segundo (DMS)</option>
                    <option value="utm">UTM</option>
                    <option value="both">Ambos</option>
                    <option value="none">Não mostrar</option>
                  </select>
                </div>

                <div class="small text-secondary">
                  GPS: <span id="gpsTxt">localizando…</span>
                </div>

                <div id="capturasPreview" class="mt-3 d-grid" style="grid-template-columns:repeat(3,1fr);gap:8px;"></div>
              </div>
            </div>
          </div>
        </div>

        {{-- Legenda/Tag --}}
        <div class="col-md-4">
          <label class="label fs-16 mb-2">Legenda (aplicada a todas)</label>
          <input type="text" name="legenda" class="form-control"
                 value="{{ old('legenda') }}"
                 placeholder="Ex.: Vistoria de 24/09/2025">
        </div>

        <div class="col-md-4">
          <label class="label fs-16 mb-2">Tag (aplicada a todas)</label>
          <select name="tag" class="form-control">
            <option value="">Selecione...</option>
            <option value="Projeto"   {{ old('tag')==='Projeto' ? 'selected' : '' }}>Projeto</option>
            <option value="Obra"      {{ old('tag')==='Obra' ? 'selected' : '' }}>Obra</option>
            <option value="Convenio"  {{ old('tag')==='Convenio' ? 'selected' : '' }}>Convênio</option>
            <option value="Licitacao" {{ old('tag')==='Licitacao' ? 'selected' : '' }}>Licitação</option>
            <option value="Contrato"  {{ old('tag')==='Contrato' ? 'selected' : '' }}>Contrato</option>
          </select>
        </div>

        {{-- Vtransparencia (aplicada a todas) --}}
        <div class="col-md-4">
          <label class="label fs-16 mb-2 d-block">Mostrar na transparência?</label>
          @php $vt = old('vtransparencia', '0'); @endphp
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="vtransparencia" id="vtSim" value="1" {{ $vt==='1' ? 'checked' : '' }}>
            <label class="form-check-label" for="vtSim">Sim</label>
          </div>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="vtransparencia" id="vtNao" value="0" {{ $vt==='0' ? 'checked' : '' }}>
            <label class="form-check-label" for="vtNao">Não</label>
          </div>
        </div>

        {{-- VFotoCapa (aplicada a todas) --}}
        <div class="col-md-4">
          <label class="label fs-16 mb-2 d-block">Usar essa foto pra capa da obra?</label>
          @php $vc = old('vfotocapa', '0'); @endphp
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="vfotocapa" id="vcSim" value="1" {{ $vc==='1' ? 'checked' : '' }}>
            <label class="form-check-label" for="vcSim">Sim</label>
          </div>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="vfotocapa" id="vcNao" value="0" {{ $vc==='0' ? 'checked' : '' }}>
            <label class="form-check-label" for="vcNao">Não</label>
          </div>
          <small class="text-secondary d-block mt-1">Se escolher “Sim”, considere definir apenas uma capa posteriormente.</small>
        </div>

        <div class="col-12">
          <button type="submit" class="btn btn-success text-white">Anexar Foto(s)</button>
        </div>
      </form>
    @endif
  </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/piexifjs@1.0.6/piexif.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/proj4@2.11.0/dist/proj4.js"></script>
<script>
(function(){
  // valor vindo do Blade
  const projetoObjeto = @json($projeto->objeto);

  const fileInput = document.getElementById('fileFotos');
  const btnOpen   = document.getElementById('abrirCamera');
  const btnClose  = document.getElementById('fecharCamera');
  const btnSnap   = document.getElementById('capturar');
  const box       = document.getElementById('cameraBox');
  const video     = document.getElementById('preview');
  const gpsTxt    = document.getElementById('gpsTxt');
  const galeria   = document.getElementById('capturasPreview');
  const legendaEl = document.querySelector('input[name="legenda"]');
  const coordMode = document.getElementById('coordMode');
  const showProjetoEl = document.getElementById('showProjeto');
const showBgEl = document.getElementById('showBg');

  // DataTransfer para mesclar arquivos escolhidos + capturas
  let dt = new DataTransfer();
  fileInput?.addEventListener('change', () => {
    dt = new DataTransfer();
    for (const f of fileInput.files) dt.items.add(f);
  });

  let stream = null, lat=null, lon=null, endereco='';

  const meses = ['jan','fev','mar','abr','mai','jun','jul','ago','set','out','nov','dez'];
  const fmtDataHora = (d=new Date()) => `${d.getDate()} de ${meses[d.getMonth()]}. de ${d.getFullYear()}, ${String(d.getHours()).padStart(2,'0')}:${String(d.getMinutes()).padStart(2,'0')}:${String(d.getSeconds()).padStart(2,'0')}`;

  function toDMS(dec, isLat=true){
    const dir = isLat ? (dec>=0?'N':'S') : (dec>=0?'E':'W');
    const abs = Math.abs(dec), deg = Math.floor(abs);
    const minFloat = (abs - deg) * 60, min = Math.floor(minFloat);
    const sec = ((minFloat - min) * 60).toFixed(2);
    return `${deg}° ${min}' ${sec}" ${dir}`;
  }
  function toUTM(lat, lon){
    try{
      const zone = Math.floor((lon + 180) / 6) + 1;
      const north = lat >= 0;
      const def = north ? `+proj=utm +zone=${zone} +datum=WGS84 +units=m +no_defs`
                        : `+proj=utm +zone=${zone} +south +datum=WGS84 +units=m +no_defs`;
      const [E,N] = proj4('WGS84', def, [lon, lat]);
      const bands = "CDEFGHJKLMNPQRSTUVWX";
      const band = bands[Math.max(0, Math.min(Math.floor((lat + 80)/8), bands.length-1))];
      return `${zone}${band} ${E.toFixed(2)} ${N.toFixed(2)}`;
    }catch(e){ return ''; }
  }
  function degToDmsRational(dec){
    const abs = Math.abs(dec);
    const deg = Math.floor(abs);
    const minFloat = (abs - deg) * 60, min = Math.floor(minFloat);
    const sec = (minFloat - min) * 60;
    const toRat = n => [Math.round(n*10000), 10000];
    return [[deg,1],[min,1],toRat(sec)];
  }

  // wrap por largura
  function wrapLines(ctx, text, maxWidth) {
    if (!text) return [];
    const words = (''+text).split(/\s+/);
    const lines = [];
    let line = '';
    for (const w of words) {
      const t = line ? (line + ' ' + w) : w;
      if (ctx.measureText(t).width <= maxWidth) {
        line = t;
      } else {
        if (line) lines.push(line);
        line = w;
      }
    }
    if (line) lines.push(line);
    return lines;
  }

  // Reverse geocode — rua/bairro + cidade + CEP (sem estado/país)
  async function reverseGeocode(lat, lon){
    try{
      const url = `https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=${lat}&longitude=${lon}&localityLanguage=pt`;
      const j = await (await fetch(url)).json();

      const ruaOuBairro = (j.localityInfo?.administrative?.[0]?.name) ||
                          (j.localityInfo?.informative?.[0]?.name) || '';
      const cidade = j.city || j.locality || '';
      const cep    = j.postcode || '';

      const linha = [ruaOuBairro, cidade, cep]
        .map(s => (s || '').toString().trim())
        .filter(Boolean)
        .join(' ')
        .replace(/\bbrasil\b/gi, '')
        .replace(/\s{2,}/g, ' ')
        .trim();

      endereco = linha;
      gpsTxt.textContent = `${toDMS(lat,true)} | ${toDMS(lon,false)}`;
    }catch(e){
      endereco = '';
      gpsTxt.textContent = 'Localização obtida; endereço indisponível.';
    }
  }

  async function pedirGPS(){
    if (!navigator.geolocation){ gpsTxt.textContent='Geolocalização indisponível.'; return; }
    gpsTxt.textContent='Solicitando localização…';
    return new Promise(resolve=>{
      navigator.geolocation.getCurrentPosition(async pos=>{
        lat = pos.coords.latitude; lon = pos.coords.longitude;
        await reverseGeocode(lat, lon);
        resolve();
      }, _=>{ gpsTxt.textContent='Sem permissão de localização.'; resolve(); }, {enableHighAccuracy:true, timeout:10000, maximumAge:0});
    });
  }
  async function startCamera(){
    try{
      stream = await navigator.mediaDevices.getUserMedia({ video:{ facingMode:{ ideal:'environment' }}, audio:false });
      video.srcObject = stream; await video.play();
    }catch(e){ alert('Não foi possível acessar a câmera: '+e.message); }
  }
  function stopCamera(){ if (stream){ stream.getTracks().forEach(t=>t.stop()); stream=null; } }

  btnOpen?.addEventListener('click', async ()=>{ box.style.display='block'; await startCamera(); await pedirGPS(); });
  btnClose?.addEventListener('click', ()=>{ stopCamera(); box.style.display='none'; });

  btnSnap?.addEventListener('click', async ()=>{
  if (!video.videoWidth){ alert('Câmera não está pronta ainda.'); return; }
  const w = video.videoWidth, h = video.videoHeight;

  const canvas = document.createElement('canvas');
  canvas.width = w; canvas.height = h;

  const ctx = canvas.getContext('2d');
  ctx.drawImage(video, 0, 0, w, h);
  // -------- Overlay no canto INFERIOR DIREITO (sem fundo) --------
const pad = Math.round(w * 0.02);
const fontPx = Math.max(12, Math.round(w * 0.018));
ctx.font = `bold ${fontPx}px Arial, sans-serif`;
ctx.textAlign = 'right';
ctx.textBaseline = 'bottom';

const linhas = [];

// incluir objeto do projeto?
if (showProjetoEl?.checked && projetoObjeto) linhas.push(String(projetoObjeto));

// legenda
const legendaTxt = (legendaEl?.value || '').trim();
if (legendaTxt) linhas.push(legendaTxt);

// coordenadas
const mode = (coordMode?.value || 'dms');
if (lat!=null && lon!=null) {
  if (mode === 'dms' || mode === 'both') linhas.push(`${toDMS(lat,true)} | ${toDMS(lon,false)}`);
  if (mode === 'utm' || mode === 'both') { const utm = toUTM(lat,lon); if (utm) linhas.push('UTM: ' + utm); }
}

// endereço + data/hora
if (endereco) linhas.push(endereco);
linhas.push(fmtDataHora(new Date()));

// quebras de linha
const maxBoxWidth = Math.min(w * 0.6, 600);
const wrapped = [];
for (const L of linhas) wrapped.push(...wrapLines(ctx, L, maxBoxWidth));

const lineH = Math.round(fontPx * 1.25);
const boxW  = Math.min(
  Math.max(...wrapped.map(t => ctx.measureText(t).width).concat([0])) + pad*1.5,
  maxBoxWidth + pad*1.5
);

const x2 = w - pad;
const y2 = h - pad;

// apenas contorno + sombra (sem fundo)
ctx.lineWidth   = Math.max(2, Math.round(fontPx * 0.22));      // espessura do contorno
ctx.strokeStyle = 'transparent';                           // contorno escuro
ctx.fillStyle   = '#ffffff';                                    // texto branco
ctx.shadowColor = 'transparent';
ctx.shadowBlur  = 1.0;
ctx.shadowOffsetX = 0;
ctx.shadowOffsetY = 1;

let y = y2 - Math.round(pad * 0.4);
for (let i = wrapped.length - 1; i >= 0; i--) {
  const tx = wrapped[i];
  const txX = x2 - Math.round(pad * 0.6);
  // desenha contorno e depois o preenchimento do texto
  ctx.strokeText(tx, txX, y);
  ctx.fillText(tx,   txX, y);
  y -= lineH;
}
// ---------------------------------------------------------------

    // Exporta JPEG com EXIF GPS
    let dataUrl = canvas.toDataURL('image/jpeg', 0.92);
    if (window.piexif && lat!=null && lon!=null){
      try{
        const gps = {};
        gps[piexif.GPSIFD.GPSLatitudeRef]  = lat>=0?'N':'S';
        gps[piexif.GPSIFD.GPSLatitude]     = degToDmsRational(lat);
        gps[piexif.GPSIFD.GPSLongitudeRef] = lon>=0?'E':'W';
        gps[piexif.GPSIFD.GPSLongitude]    = degToDmsRational(lon);
        gps[piexif.GPSIFD.GPSMapDatum]     = 'WGS-84';
        gps[piexif.GPSIFD.GPSVersionID]    = [2,3,0,0];
        const exifData  = { "0th": {}, "Exif": {}, "GPS": gps };
        const exifBytes = piexif.dump(exifData);
        dataUrl = piexif.insert(exifBytes, dataUrl);
      }catch(e){ console.warn('Falha ao inserir EXIF GPS:', e); }
    }

    // dataURL -> File -> adiciona no mesmo input
    const resp = await fetch(dataUrl);
    const blob = await resp.blob();
    const nome = 'captura-'+Date.now()+'.jpg';
    const file = new File([blob], nome, { type: 'image/jpeg', lastModified: Date.now() });

    dt.items.add(file);
    fileInput.files = dt.files;

    // prévia
    const img = document.createElement('img');
    img.src = dataUrl; img.style.width='100%'; img.style.borderRadius='6px';
    const slot = document.createElement('div'); slot.appendChild(img); galeria.appendChild(slot);
  });
})();
</script>
@endpush
