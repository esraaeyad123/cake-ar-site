<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>{{ $cake->name }} - {{ __('cake_ar.common.site') }}</title>

    <script type="module" src="https://unpkg.com/@google/model-viewer@4.0.0/dist/model-viewer.min.js"></script>
    <script type="importmap">
    {
        "imports": {
            "three": "https://unpkg.com/three@0.172.0/build/three.module.js",
            "three/addons/": "https://unpkg.com/three@0.172.0/examples/jsm/"
        }
    }
    </script>

    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, 'Segoe UI', Tahoma, sans-serif;
            background: #FFFFFF;
            text-align: center;
        }

        header { padding: 20px 16px 4px; display: flex; align-items: center; justify-content: space-between; }
        .logo { max-width: 150px; margin: 0 auto; display: block; }

        model-viewer {
            width: 100%;
            height: 46vh;
            background-color: #FFFFFF;
        }

        .viewer-wrap { position: relative; }
        .serves-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            background: #fff;
            border: 1.5px solid #F4C0D1;
            border-radius: 14px;
            padding: 10px 14px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        }
        .serves-icon { width: 24px; height: 24px; color: #D4537E; }
        .serves-badge span {
            font-size: 13px;
            font-weight: 700;
            color: #4B1528;
            white-space: nowrap;
        }

        /* سادة / فنتج */
        .style-switch {
            position: absolute;
            right: 12px;
            bottom: 74px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .style-option {
            background: #fff;
            border: 1.5px solid #F4C0D1;
            border-radius: 12px;
            padding: 7px 16px;
            font-size: 14px;
            font-weight: 700;
            color: #993556;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(0,0,0,0.08);
            transition: background 0.15s ease, color 0.15s ease, transform 0.1s ease;
        }
        .style-option.active { background: #D4537E; border-color: #D4537E; color: #fff; }
        .style-option:active { transform: scale(0.95); }

        .viewer-loading {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 700;
            color: #993556;
            pointer-events: none;
        }
        .viewer-loading[hidden] { display: none; }

        #ar-button-el {
            background: #D4537E;
            color: #fff;
            border: none;
            border-radius: 30px;
            padding: 12px 26px;
            font-size: 15px;
            font-weight: 700;
            position: absolute;
            bottom: 16px;
            left: 50%;
            transform: translateX(-50%);
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        #ar-button-el:active { transform: translateX(-50%) scale(0.94); }

        .section-title {
            font-size: 13px;
            font-weight: 700;
            color: #4B1528;
            text-align: start;
            padding: 16px 16px 8px;
            max-width: 480px;
            margin: 0 auto;
        }

        .options-panel {
            display: none;
            animation: slideDown 0.2s ease;
        }
        .options-panel.open { display: block; }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* مفتاح الأدوار */
        .tier-switch {
            display: flex;
            background: #FBEAF0;
            border-radius: 12px;
            padding: 3px;
            max-width: 480px;
            margin: 0 auto 4px;
            padding-inline: 16px;
        }
        .tier-option {
            flex: 1;
            text-align: center;
            padding: 9px 4px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            color: #993556;
            cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease, transform 0.1s ease;
        }
        .tier-option.active {
            background: #D4537E;
            color: #fff;
        }
        .tier-option:active { transform: scale(0.96); }
        /* الشكل: أيقونات بدون كلمات، والاسم يظهر في بادج الشكل فوق */
        .shape-option { display: flex; align-items: center; justify-content: center; padding: 7px 4px; }
        .shape-svg { width: 26px; height: 26px; }
        .tier-option.disabled, .style-option.disabled { opacity: 0.35; cursor: not-allowed; }
        .tier-note {
            font-size: 11px;
            color: #993556;
            padding: 6px 16px 4px;
            max-width: 480px;
            margin: 0 auto;
            text-align: start;
        }

        /* بطاقات المقاس */
        .cards-row {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            padding: 8px 16px 6px;
            max-width: 480px;
            margin: 0 auto;
            scroll-snap-type: x mandatory;
        }
        .size-card {
            flex: 0 0 92px;
            scroll-snap-align: start;
            background: #fff;
            border: 1.5px solid #F4C0D1;
            border-radius: 14px;
            padding: 14px 6px 10px;
            text-align: center;
            position: relative;
            cursor: pointer;
            transition: border-color 0.15s ease, background 0.15s ease, transform 0.12s ease, box-shadow 0.15s ease;
        }
        .size-card:active { transform: scale(0.95); }
        .size-card.active {
            border: 2px solid #D4537E;
            background: #FBEAF0;
            box-shadow: 0 4px 10px rgba(212, 83, 126, 0.18);
        }
        .size-card .check {
            position: absolute;
            top: 6px;
            left: 6px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #D4537E;
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            display: none;
            align-items: center;
            justify-content: center;
        }
        .size-card.active .check { display: flex; }
        .size-card .badge {
            position: absolute;
            top: -9px;
            left: 50%;
            transform: translateX(-50%);
            background: #D4537E;
            color: #fff;
            font-size: 9px;
            font-weight: 700;
            padding: 2px 9px;
            border-radius: 8px;
            white-space: nowrap;
        }
        .size-card .circle {
            border-radius: 50%;
            background: #F4C0D1;
            margin: 4px auto 8px;
            transition: background 0.15s ease;
        }
        .size-card.active .circle { background: #D4537E; }
        .size-card .num {
            font-size: 16px;
            font-weight: 700;
            color: #4B1528;
            white-space: nowrap;
        }
        .size-card .serves {
            font-size: 10px;
            font-weight: 700;
            color: #993556;
            margin-top: 2px;
        }

        /* عدد الطبقات */
        .layers-row {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding: 6px 16px 14px;
            max-width: 480px;
            margin: 0 auto;
            scroll-snap-type: x mandatory;
        }
        .layer-chip {
            flex: 0 0 52px;
            scroll-snap-align: start;
            background: #fff;
            border: 1.5px solid #F4C0D1;
            border-radius: 12px;
            padding: 8px 4px;
            text-align: center;
            cursor: pointer;
            position: relative;
            transition: border-color 0.15s ease, background 0.15s ease, transform 0.12s ease;
        }
        .layer-chip:active { transform: scale(0.94); }
        .layer-chip.active {
            background: #FBEAF0;
            border: 2px solid #D4537E;
        }
        .layer-chip .check {
            position: absolute;
            top: 4px;
            left: 4px;
            width: 13px;
            height: 13px;
            border-radius: 50%;
            background: #D4537E;
            color: #fff;
            font-size: 8px;
            display: none;
            align-items: center;
            justify-content: center;
        }
        .layer-chip.active .check { display: flex; }
        .layer-chip .bars {
            height: 24px;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            gap: 1.5px;
            margin-bottom: 6px;
        }
        .layer-chip .bars div { border-radius: 2px; }
        .layer-chip .lnum {
            font-size: 14px;
            font-weight: 700;
            color: #4B1528;
        }

        /* الدلالات البصرية */
        .cake-spec-badges {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 10px;
            padding: 16px 8px;
            border-top: 1px solid #F4C0D1;
            max-width: 480px;
            margin: 8px auto 0;
        }
        .spec-badge { display: flex; flex-direction: column; align-items: center; gap: 4px; min-width: 60px; }
        .spec-icon, .spec-icon-mdi { width: 26px; height: 26px; color: #D4537E; }
        .spec-label { font-size: 12px; font-weight: 700; color: #4B1528; }
    </style>
</head>
<body>

    <header>
        <img src="{{ asset('images/icons/logo.png') }}" alt="JOMACAKE" class="logo">
        @include('partials.lang-switch')
    </header>

    <div class="viewer-wrap">
        <model-viewer
            id="viewer"
            alt="{{ $cake->name }}"
            ar
            ar-modes="webxr scene-viewer quick-look"
            ar-scale="fixed"
            ar-placement="floor"
            camera-controls
            auto-rotate
            camera-orbit="0deg 78deg 105%"
            min-camera-orbit="auto 65deg auto"
            max-camera-orbit="auto 85deg auto"
            shadow-intensity="0.1"
            shadow-softness="1"
            exposure="1"
            environment-image="neutral"
        >
            <button id="ar-button-el" slot="ar-button">{{ __('cake_ar.preview.ar_button') }}</button>
        </model-viewer>

        <div class="viewer-loading" id="viewer-loading">{{ __('cake_ar.common.preparing') }}</div>

        <div class="style-switch" id="style-switch">
            <div class="style-option" data-style="vintage">{{ __('cake_ar.preview.vintage') }}</div>
            <div class="style-option active" data-style="plain">{{ __('cake_ar.preview.plain') }}</div>
        </div>

        <div class="serves-badge" id="serves-badge">
            <x-mdi-account-group class="serves-icon" />
            <span id="serves-text">{{ $defaultVariant->serves_label }}</span>
        </div>
    </div>

    <x-cake-spec-badges
        :tier-count="1"
        :size-label="$defaultVariant->size_label"
        :layers-count="2"
        :with-shape="true"
        id="spec-badges-el"
    />

    <div id="panel-shape" class="options-panel">
        <div class="section-title">{{ __('cake_ar.preview.shape_title') }}</div>
        <div class="tier-switch" id="shape-switch">
            <div class="tier-option shape-option active" data-shape="round" role="button" aria-label="{{ __('cake_ar.so.shape_round') }}" title="{{ __('cake_ar.so.shape_round') }}"><svg class="shape-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M5 7.5c0-1.7 3.1-3 7-3s7 1.3 7 3-3.1 3-7 3-7-1.3-7-3zM5 7.5v9c0 1.7 3.1 3 7 3s7-1.3 7-3v-9"/></svg></div>
            <div class="tier-option shape-option" data-shape="heart" role="button" aria-label="{{ __('cake_ar.so.shape_heart') }}" title="{{ __('cake_ar.so.shape_heart') }}"><svg class="shape-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20.5s-7.5-4.6-7.5-10.1A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.5 2.8c0 5.5-7.5 10.1-7.5 10.1z"/></svg></div>
            <div class="tier-option shape-option" data-shape="cone" role="button" aria-label="{{ __('cake_ar.so.shape_cone') }}" title="{{ __('cake_ar.so.shape_cone') }}"><svg class="shape-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.5c-.8 0-1.3.6-1.6 1.4L5.5 19.5h13L13.6 4.9c-.3-.8-.8-1.4-1.6-1.4z"/></svg></div>
            <div class="tier-option shape-option" data-shape="sunset" role="button" aria-label="{{ __('cake_ar.so.shape_sunset') }}" title="{{ __('cake_ar.so.shape_sunset') }}"><svg class="shape-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 18.5h18M4.5 18.5a7.5 7.5 0 0 1 15 0"/></svg></div>
            <div class="tier-option shape-option" data-shape="wall" role="button" aria-label="{{ __('cake_ar.so.shape_wall') }}" title="{{ __('cake_ar.so.shape_wall') }}"><svg class="shape-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5h16v-7H4zM7 12.5h10V7H7z"/></svg></div>
            <div class="tier-option shape-option" data-shape="dome" role="button" aria-label="{{ __('cake_ar.so.shape_dome') }}" title="{{ __('cake_ar.so.shape_dome') }}"><svg class="shape-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 17.5c0 1.4 3.4 2.5 7.5 2.5s7.5-1.1 7.5-2.5M4.5 17.5a7.5 8 0 0 1 15 0"/></svg></div>
            <div class="tier-option shape-option" data-shape="star" role="button" aria-label="{{ __('cake_ar.so.shape_star') }}" title="{{ __('cake_ar.so.shape_star') }}"><svg class="shape-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.2l2.6 5.4 5.9.8-4.3 4.1 1.1 5.8L12 16.5l-5.3 2.8 1.1-5.8-4.3-4.1 5.9-.8z"/></svg></div>
            <div class="tier-option shape-option" data-shape="wings" role="button" aria-label="{{ __('cake_ar.so.shape_wings') }}" title="{{ __('cake_ar.so.shape_wings') }}"><svg class="shape-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 7.6C10 5 7.5 4.2 5.6 5.4 3.4 6.8 3 10 3.6 13c.6 2.9 1.8 5.4 2.6 6.6l.4-.2c.7-3.2 1.7-6.6 3-8.6.7-1 1.5-1.6 2.4-1.6s1.7.6 2.4 1.6c1.3 2 2.3 5.4 3 8.6l.4.2c.8-1.2 2-3.7 2.6-6.6.6-3 .2-6.2-2-7.6-1.9-1.2-4.4-.4-6.4 2.2z"/></svg></div>
            <div class="tier-option shape-option" data-shape="oval" role="button" aria-label="{{ __('cake_ar.so.shape_oval') }}" title="{{ __('cake_ar.so.shape_oval') }}"><svg class="shape-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 6.5 0 1 0 18 0a9 6.5 0 1 0-18 0z"/></svg></div>
            <div class="tier-option shape-option" data-shape="oval2" role="button" aria-label="{{ __('cake_ar.so.shape_oval2') }}" title="{{ __('cake_ar.so.shape_oval2') }}"><svg class="shape-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 6.5 0 1 0 18 0a9 6.5 0 1 0-18 0zM7.5 12a4.5 3.2 0 1 0 9 0a4.5 3.2 0 1 0-9 0z"/></svg></div>
            <div class="tier-option shape-option" data-shape="slice" role="button" aria-label="{{ __('cake_ar.so.shape_slice') }}" title="{{ __('cake_ar.so.shape_slice') }}"><svg class="shape-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20.5 4.4 6.3Q12 2.2 19.6 6.3z"/></svg></div>
            <div class="tier-option shape-option" data-shape="book" role="button" aria-label="{{ __('cake_ar.so.shape_book') }}" title="{{ __('cake_ar.so.shape_book') }}"><svg class="shape-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 6.5C9.5 4.8 6.5 4.5 3.5 5v13c3-.5 6-.2 8.5 1.5 2.5-1.7 5.5-2 8.5-1.5V5c-3-.5-6-.2-8.5 1.5zM12 6.5v13"/></svg></div>
            <div class="tier-option shape-option" data-shape="square" role="button" aria-label="{{ __('cake_ar.so.shape_square') }}" title="{{ __('cake_ar.so.shape_square') }}"><svg class="shape-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M5 5h14v14H5z"/></svg></div>
            <div class="tier-option shape-option" data-shape="rectangle" role="button" aria-label="{{ __('cake_ar.so.shape_rectangle') }}" title="{{ __('cake_ar.so.shape_rectangle') }}"><svg class="shape-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h18v10H3z"/></svg></div>
        </div>
    </div>

    <div id="panel-tier" class="options-panel">
        <div class="section-title">{{ __('cake_ar.preview.tiers_title') }}</div>
        <div class="tier-switch" id="tier-switch">
            <div class="tier-option active" data-tier="1">{{ __('cake_ar.common.tier1') }}</div>
            <div class="tier-option" data-tier="2">{{ __('cake_ar.common.tier2') }}</div>
            <div class="tier-option" data-tier="3">{{ __('cake_ar.common.tier3') }}</div>
        </div>
    </div>

    <div id="panel-size" class="options-panel">
        <div class="section-title">{{ __('cake_ar.preview.size_title') }}</div>
        <div class="cards-row" id="size-cards">
            {{-- يتم تعبيتها بالجافاسكريبت حسب الدور المختار --}}
        </div>
    </div>

    <div id="panel-layers" class="options-panel">
        <div class="section-title">{{ __('cake_ar.preview.layers_title') }}</div>
        <div class="layers-row" id="layers-row">
            {{-- يتم تعبيتها بالجافاسكريبت حسب الحجم المختار (لكل مقاس مدى مختلف مسموح) --}}
        </div>
    </div>

    <script type="module">
        // رقم النسخة = وقت آخر تعديل للملف، حتى ما يستخدم المتصفح (أو كاش الاستضافة) نسخة قديمة بعد التحديث
        import { composeCake } from "{{ asset('js/cake-composer.js') }}?v={{ filemtime(public_path('js/cake-composer.js')) }}";

        // فتح/قفل لوحة الخيارات حسب البادج المضغوط (وحدة مفتوحة بنفس الوقت)
        document.querySelectorAll('.spec-badge.clickable').forEach(badge => {
            badge.addEventListener('click', () => {
                const targetId = badge.dataset.target;
                const targetPanel = document.getElementById(targetId);
                const isOpen = targetPanel.classList.contains('open');

                document.querySelectorAll('.options-panel').forEach(p => p.classList.remove('open'));
                document.querySelectorAll('.spec-badge.clickable').forEach(b => b.classList.remove('open'));

                if (!isOpen) {
                    targetPanel.classList.add('open');
                    badge.classList.add('open');
                }
            });
        });
        // فتح لوحة "الشكل" افتراضيًا عند تحميل الصفحة (أول اختيار)
        (function openShapePanelByDefault() {
            const defaultPanel = document.getElementById('panel-shape');
            const defaultBadge = document.querySelector('.spec-badge.clickable[data-target="panel-shape"]');
            if (defaultPanel) defaultPanel.classList.add('open');
            if (defaultBadge) defaultBadge.classList.add('open');
        })();

        const viewer = document.getElementById('viewer');
        const modelsBaseUrl = "{{ asset('storage/models') }}";
        // الترجمة: نصوص الصفحة من lang/{ar,en}/cake_ar.php حسب لغة الموقع
        const TR = { ...@json(__('cake_ar.common')), ...@json(__('cake_ar.so')), ...@json(__('cake_ar.preview')) };
        const t = (k, r = {}) => String(TR[k] ?? k).replace(/:(\w+)/g, (m, n) => (n in r ? r[n] : m));
        const MODEL_VERSION = "v45"; // غيّر هذا الرقم كل مرة تحدّث ملفات النماذج — جزء من اسم الملف نفسه

        let currentSizeKey = "4in";  // مطابق لاسم الملف: 4in/6in/8in/10in
        let currentLayers = 2;
        let currentStyle = "plain";  // plain = سادة، vintage = فنتج
        let currentShape = "round";  // round = دائري، heart = قلب، cone = مخروطي

        // المدى المسموح بعدد الطبقات لكل مقاس/كومبو (من config/cake_ar.php)
        const layerLimits = @json($layerLimits);
        const CAKE_COLOR = @json(config('cake_ar.cake_color'));
        const LAYER_HEIGHT = @json(config('cake_ar.layer_height'));
        const BOARD_COLORS = @json(config('cake_ar.board_colors'));
        // النماذج الجاهزة فيها طبقتين و3 طبقات — أكثر من ذلك يُبنى من نموذج 3 طبقات + ارتفاع إضافي
        const MAX_MODEL_LAYERS = 3;

        // صفحة معاينة فقط (بدون أسعار). أشكال خاصة (السن ست، الوال كيك…) من config/cake_ar.php:
        // مقاساتها وطبقاتها وأدوارها ثابتة
        const SHAPES = @json(config('cake_ar.shapes'));
        const special = () => SHAPES[currentShape];
        const allowedLayers = sizeKey => special() ? [].concat(special().layers) : (layerLimits[sizeKey] || [1,2,3,4,5,6,7]);
        // المربع والمستطيل: العرض والعمق بالسنتيمتر من config → متر
        const footprintOf = (shape, sizeKey) => {
            const d = SHAPES[shape]?.dims?.[sizeKey];
            return d ? { w: d[0] / 100, d: d[1] / 100 } : null;
        };
        const isPlainOnly = () => currentShape === 'cone' || (!!special() && !special().vintage);

        const layerColors = ['#F4C0D1','#ED93B1','#D4537E','#993556','#72243E','#4B1528','#2C1018'];

        function renderLayerChips(sizeKey) {
            const container = document.getElementById('layers-row');
            container.innerHTML = '';
            const allowed = allowedLayers(sizeKey);

            if (!allowed.includes(currentLayers)) {
                currentLayers = allowed[0];
            }

            allowed.forEach(n => {
                const chip = document.createElement('div');
                chip.className = 'layer-chip' + (n === currentLayers ? ' active' : '');
                chip.dataset.layers = n;

                let barsHtml = '';
                for (let b = 1; b <= n; b++) {
                    const h = Math.max(2.5, 6 - n * 0.4);
                    barsHtml += `<div style="height:${h}px;background:${layerColors[(b-1) % layerColors.length]};"></div>`;
                }

                chip.innerHTML = `
                    <div class="check">✓</div>
                    <div class="bars">${barsHtml}</div>
                    <div class="lnum">${n}</div>
                `;

                chip.addEventListener('click', () => {
                    container.querySelectorAll('.layer-chip').forEach(c => c.classList.remove('active'));
                    chip.classList.add('active');
                    currentLayers = n;
                    updateModel();
                    document.querySelectorAll('.spec-label')[2].textContent = (n == 1 ? t('layer_one', { n }) : t('layers_n', { n }));
                });

                container.appendChild(chip);
            });
        }

        // كل تغيير يركّب الكيكة من جديد؛ نتجاهل النتيجة إذا اختار الزبون شي ثاني قبل ما تخلص
        let composeToken = 0;
        let currentBlob = null;
        const loadingEl = document.getElementById('viewer-loading');

        async function updateModel() {
            const token = ++composeToken;
            const modelLayers = Math.min(currentLayers, MAX_MODEL_LAYERS);
            const base = `${modelsBaseUrl}/cake_${currentSizeKey}_layers${modelLayers}_${MODEL_VERSION}.glb`;

            loadingEl.hidden = !!currentBlob;
            try {
                const url = await composeCake(base, {
                    color: CAKE_COLOR,
                    boardColor: BOARD_COLORS[currentSizeKey] || BOARD_COLORS.default,
                    shape: currentShape,
                    style: isPlainOnly() ? 'plain' : currentStyle,
                    extraHeight: (currentLayers - modelLayers) * LAYER_HEIGHT,
                    footprint: footprintOf(currentShape, currentSizeKey),
                });
                if (token !== composeToken) { URL.revokeObjectURL(url); return; }
                if (currentBlob) URL.revokeObjectURL(currentBlob);
                currentBlob = url;
                viewer.src = url;
            } catch (e) {
                console.error(e);
                if (token === composeToken) loadingEl.textContent = t('viewer_failed');
                return;
            }
            loadingEl.hidden = true;
        }

        document.querySelectorAll('.style-option').forEach(opt => {
            opt.addEventListener('click', () => {
                if (opt.dataset.style === currentStyle || opt.classList.contains('disabled')) return;
                document.querySelectorAll('.style-option').forEach(o => o.classList.remove('active'));
                opt.classList.add('active');
                currentStyle = opt.dataset.style;
                updateModel();
            });
        });

        // بيانات المقاسات لكل خيار "دور" — دور واحد شغال بالكامل (نماذج حقيقية)
        const sizesData = {
            1: [
                @foreach($variants as $v)
                {
                    label: "{{ $v->size_label }}",
                    sizeKey: "{{ $v->size_label }}in",
                    serves: "{{ $v->serves_label }}",
                    badge: {{ $v->is_default ? 'true' : 'false' }},
                },
                @endforeach
            ],
            2: [
                { label: "6/4",  sizeKey: "tier2_6-4",  serves: t('people', { n: 6 }),  badge: false },
                { label: "8/6",  sizeKey: "tier2_8-6",  serves: t('people', { n: 14 }),  badge: false },
                { label: "10/8", sizeKey: "tier2_10-8", serves: t('people', { n: 23 }),  badge: false },
            ],
            3: [
                { label: "8/6/4",  sizeKey: "tier3_8-6-4",  serves: t('people', { n: 15 }), badge: false },
                { label: "10/8/6", sizeKey: "tier3_10-8-6", serves: t('people', { n: 28 }), badge: false },
            ],
        };

        // الأشكال الخاصة: مقاساتها فقط
        const sizesFor = tier => special() ? Object.values(sizesData).flat().filter(s => special().sizes.includes(s.sizeKey)) : sizesData[tier];

        function renderSizeCards(tier) {
            const container = document.getElementById('size-cards');
            container.innerHTML = '';
            sizesFor(tier).forEach((s, i) => {
                const isActive = s.sizeKey === currentSizeKey;
                const card = document.createElement('div');
                card.className = 'size-card' + (isActive ? ' active' : '');
                card.dataset.sizeKey = s.sizeKey || '';
                card.dataset.size = s.label;
                card.dataset.serves = s.serves;

                const circleSize = 26 + i * 8;
                card.innerHTML = `
                    ${s.badge ? `<div class="badge">${t('best_seller')}</div>` : ''}
                    <div class="check">✓</div>
                    <div class="circle" style="width:${circleSize}px;height:${circleSize}px;"></div>
                    <div class="num">${t('inch', { n: s.label })}</div>
                `;

                card.addEventListener('click', () => {
                    container.querySelectorAll('.size-card').forEach(c => c.classList.remove('active'));
                    card.classList.add('active');

                    currentSizeKey = s.sizeKey;
                    renderLayerChips(currentSizeKey);
                    updateModel();
                    document.querySelectorAll('.spec-label')[2].textContent =
                        (currentLayers == 1 ? t('layer_one', { n: currentLayers }) : t('layers_n', { n: currentLayers }));

                    document.querySelectorAll('.spec-label')[1].textContent = t('inch', { n: s.label });
                    document.getElementById('serves-text').textContent = s.serves;
                });

                container.appendChild(card);
            });
        }

        document.querySelectorAll('#tier-switch .tier-option').forEach(opt => {
            opt.addEventListener('click', () => {
                if (opt.classList.contains('disabled')) return;
                document.querySelectorAll('#tier-switch .tier-option').forEach(o => o.classList.remove('active'));
                opt.classList.add('active');

                const tier = parseInt(opt.dataset.tier);

                // نخلي المقاس الحالي إذا موجود في هذا الدور، وإلا أول مقاس
                const list = sizesFor(tier);
                const firstOption = list.find(s => s.sizeKey === currentSizeKey) || list[0];
                currentSizeKey = firstOption.sizeKey;

                renderSizeCards(tier);
                renderLayerChips(currentSizeKey);
                updateModel();

                const tierLabel = t('tier' + tier);
                document.querySelectorAll('.spec-label')[0].textContent = tierLabel;
                document.querySelectorAll('.spec-label')[1].textContent = t('inch', { n: firstOption.label });
                document.getElementById('serves-text').textContent = firstOption.serves;
                document.querySelectorAll('.spec-label')[2].textContent =
                    (currentLayers == 1 ? t('layer_one', { n: currentLayers }) : t('layers_n', { n: currentLayers }));
            });
        });

        // الشكل: الدائري كل الأدوار، القلب والمخروطي دور واحد، والأشكال الخاصة حسب إعداداتها.
        // المخروطي ارتفاعه ثابت (بدون طبقات)، والمخروطي والسن ست بدون فنتج
        const SHAPE_LABELS = { round: t('shape_round'), heart: t('shape_heart'), cone: t('shape_cone'), sunset: t('shape_sunset'), wall: t('shape_wall'), dome: t('shape_dome'), star: t('shape_star'), wings: t('shape_wings'), oval: t('shape_oval'), oval2: t('shape_oval2'), slice: t('shape_slice'), book: t('shape_book'), square: t('shape_square'), rectangle: t('shape_rectangle') };
        const SHAPE_ICONS = Object.fromEntries([...document.querySelectorAll('.shape-option')]
            .map(o => [o.dataset.shape, o.querySelector('path').getAttribute('d')]));
        document.querySelectorAll('.shape-option').forEach(opt => {
            opt.addEventListener('click', () => {
                if (opt.dataset.shape === currentShape) return;
                document.querySelectorAll('.shape-option').forEach(o => o.classList.remove('active'));
                opt.classList.add('active');
                const wasSpecial = !!special();
                currentShape = opt.dataset.shape;
                document.getElementById('shape-label').textContent = SHAPE_LABELS[currentShape];
                document.getElementById('shape-icon').setAttribute('d', SHAPE_ICONS[currentShape]);

                const tiers = currentShape === 'round' ? null : (special()?.tiers ?? 1);
                document.querySelectorAll('#tier-switch .tier-option')
                    .forEach(o => o.classList.toggle('disabled', tiers !== null && Number(o.dataset.tier) !== tiers));

                const isCone = currentShape === 'cone';
                document.querySelector('.spec-badge[data-target="panel-layers"]').style.display = isCone ? 'none' : '';
                const vintageOpt = document.querySelector('.style-option[data-style="vintage"]');
                vintageOpt.classList.toggle('disabled', isPlainOnly());
                if (isPlainOnly() && currentStyle === 'vintage') {
                    vintageOpt.classList.remove('active');
                    document.querySelector('.style-option[data-style="plain"]').classList.add('active');
                    currentStyle = 'plain';
                }
                if (isCone) currentLayers = allowedLayers(currentSizeKey)[0];

                // نعيد عرض المقاسات والطبقات للدور المناسب (ويركّب الكيكة من جديد)
                // من شكل خاص (مثل الوال كيك دورين) للدائري نرجع لدور واحد
                const tierOpt = tiers === null
                    ? document.querySelector(wasSpecial ? '#tier-switch .tier-option[data-tier="1"]' : '#tier-switch .tier-option.active')
                    : document.querySelector(`#tier-switch .tier-option[data-tier="${tiers}"]`);
                tierOpt.click();
            });
        });

        renderSizeCards(1);
        renderLayerChips(currentSizeKey);
        updateModel();
    </script>

</body>
</html>
