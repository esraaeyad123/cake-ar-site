@extends('shop.layout')
@php($ar = app()->getLocale() !== 'en')

@section('title', $ar ? 'البحث بالصورة' : 'Search by photo')

@section('styles')
        main { max-width: 900px; margin: 0 auto; padding: 8px 12px 40px; }
        h1 { font-size: 18px; margin: 12px 4px 2px; border-inline-start: 4px solid var(--pink); padding-inline-start: 8px; }
        .sub { font-size: 12px; color: var(--muted); margin: 0 16px 12px; }
        .drop { display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 22px 12px; border: 2px dashed var(--pink-line); border-radius: 18px; background: #fff; cursor: pointer; text-align: center; }
        .drop svg { width: 40px; height: 40px; color: var(--pink); }
        .drop b { font-size: 15px; }
        .drop span { font-size: 12px; color: var(--muted); }
        .drop img { max-width: 160px; max-height: 160px; border-radius: 12px; object-fit: cover; }
        .status { text-align: center; font-size: 13px; font-weight: 700; color: var(--muted); margin: 14px 0; min-height: 18px; }
        .status.error { color: #B3261E; }
        h2 { font-size: 15px; margin: 18px 4px 8px; }
        .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
        @media (min-width: 700px) { .grid { grid-template-columns: repeat(4, 1fr); } }
        .card { display: block; text-decoration: none; color: inherit; border-radius: 16px; overflow: hidden; background: #fff; border: 1px solid #F3E3E9; }
        .card.same { border: 2px solid var(--pink); }
        .card img { width: 100%; aspect-ratio: 1; object-fit: cover; display: block; background: #FAF3F5; }
        .card .body { padding: 8px 10px 10px; }
        .card .name { font-size: 13px; font-weight: 800; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .card .price { font-size: 14px; font-weight: 800; color: var(--pink-dark); margin-top: 3px; }
@endsection

@section('content')
    <main>
        <h1>{{ $ar ? 'البحث بالصورة' : 'Search by photo' }}</h1>
        <p class="sub">{{ $ar ? 'ارفع صورة كيكة عجبتك، ونطلع لك نفس المنتج لو عندنا، وأقرب الكيك له.' : "Upload a photo of a cake you like. We'll show the same product if we have it, and the closest cakes to it." }}</p>

        <label class="drop" id="drop">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
            <b>{{ $ar ? 'اختر صورة أو صوّر' : 'Choose or take a photo' }}</b>
            <span>JPG / PNG</span>
            <input type="file" id="photo" accept="image/*" hidden>
        </label>
        <div class="status" id="status" role="status" aria-live="polite"></div>
        <div id="results"></div>
    </main>
@endsection

@push('scripts')
<script>
(() => {
    const ar = @json($ar);
    const url = @json(route('image-search.search'));
    const input = document.getElementById('photo');
    const drop = document.getElementById('drop');
    const status = document.getElementById('status');
    const results = document.getElementById('results');
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const card = (p, same) => `<a class="card${same ? ' same' : ''}" href="${esc(p.url)}">`
        + `<img src="${esc(p.image)}" alt="${esc(p.name)}" loading="lazy">`
        + `<div class="body"><div class="name">${esc(p.name)}</div>`
        + (p.price !== null ? `<div class="price">${esc(p.price)} ${ar ? 'ر.س' : 'SAR'}</div>` : '') + `</div></a>`;

    input.addEventListener('change', async () => {
        const file = input.files[0];
        if (!file) return;
        const old = drop.querySelector('img'); if (old) old.remove();
        const preview = document.createElement('img'); preview.src = URL.createObjectURL(file); preview.alt = '';
        drop.prepend(preview);
        results.innerHTML = '';
        status.className = 'status';
        status.textContent = ar ? 'ندوّر على الكيك المشابه… ثواني' : 'Looking for similar cakes… a few seconds';
        const body = new FormData(); body.append('photo', file); body.append('lang', ar ? 'ar' : 'en');
        try {
            const res = await fetch(url, { method: 'POST', body, headers: { Accept: 'application/json' } });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.message || (data.errors && Object.values(data.errors)[0][0]) || '');
            status.textContent = '';
            let html = '';
            if (data.same.length) html += `<h2>${ar ? 'هذا المنتج عندنا 🎉' : 'We have this cake 🎉'}</h2><div class="grid">${data.same.map(p => card(p, true)).join('')}</div>`;
            if (data.similar.length) html += `<h2>${ar ? 'كيك مشابه' : 'Similar cakes'}</h2><div class="grid">${data.similar.map(p => card(p, false)).join('')}</div>`;
            results.innerHTML = html;
            if (!html) status.textContent = ar ? 'ما لقينا شي مشابه، جرّب صورة ثانية.' : 'Nothing similar found, try another photo.';
        } catch (e) {
            status.className = 'status error';
            status.textContent = e.message || (ar ? 'صار خطأ، جرّب مرة ثانية.' : 'Something went wrong, please try again.');
        }
        input.value = '';
    });
})();
</script>
@endpush
