@extends('layouts.app')

@section('title', 'Peta Kurir')
@section('breadcrumb-items')
    <li class="breadcrumb-item active">Peta Kurir</li>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<style>
    #peta { height: 70vh; min-height: 420px; border-radius: .75rem; z-index: 0; }
</style>
@endpush

@section('content')
<div class="row g-3">
    <div class="col-lg-9">
        <div id="peta"></div>
    </div>
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">Kurir online <span class="badge bg-warning text-dark" id="jumlah">0</span></div>
            <ul class="list-group list-group-flush" id="daftar"></ul>
        </div>
        <p class="small text-body-secondary mt-2 mb-0">Posisi diperbarui otomatis tiap 10 detik. Titik abu-abu berarti kurir belum mengirim lokasi lebih dari 5 menit.</p>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
(() => {
    const peta = L.map('peta').setView([-7.848, 112.0178], 13); // Kota Kediri
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors',
    }).addTo(peta);
    new ResizeObserver(() => peta.invalidateSize()).observe(document.getElementById('peta'));

    const lapisan = L.layerGroup().addTo(peta);
    const daftar = document.getElementById('daftar');

    const teks = detik => detik < 60 ? 'baru saja' : detik < 3600 ? Math.floor(detik / 60) + ' menit lalu' : Math.floor(detik / 3600) + ' jam lalu';

    async function muat() {
        let data;
        try {
            data = await (await fetch(@json(route('kurir.peta.data')), {headers: {'Accept': 'application/json'}})).json();
        } catch (e) { return; }

        lapisan.clearLayers();
        daftar.replaceChildren();
        document.getElementById('jumlah').textContent = data.length;

        data.forEach(k => {
            const segar = k.detik < 300;
            const warna = segar ? '#e67e22' : '#8c959f';
            const label = document.createElement('div');
            label.textContent = k.nama;
            const info = document.createElement('div');
            info.textContent = k.nama + ' - ' + teks(k.detik);

            const titik = L.circleMarker([k.lat, k.lng], {radius: 10, color: '#fff', weight: 2, fillColor: warna, fillOpacity: 1})
                .bindTooltip(label, {permanent: true, direction: 'top', offset: [0, -8]})
                .bindPopup(info)
                .addTo(lapisan);

            const li = document.createElement('li');
            li.className = 'list-group-item list-group-item-action';
            li.style.cursor = 'pointer';
            li.innerHTML = '<div class="fw-semibold"></div><div class="small text-body-secondary"></div>';
            li.children[0].textContent = k.nama;
            li.children[1].textContent = teks(k.detik);
            li.addEventListener('click', () => { peta.flyTo([k.lat, k.lng], 16); titik.openPopup(); });
            daftar.appendChild(li);
        });

        if (!data.length) {
            const li = document.createElement('li');
            li.className = 'list-group-item text-body-secondary small';
            li.textContent = 'Belum ada kurir yang membagikan lokasi.';
            daftar.appendChild(li);
        }
    }

    muat();
    setInterval(muat, 10000);
})();
</script>
@endpush