{{-- موجز طلبات المطبخ: المقاسات أعمدة (كل مقاس فانيلا وشوكولاتة)، والحشوات صفوف.
     في كل خانة: أيقونة الشكل (لو موجود) وأيقونة الطبقات، وتحتها أرقام الطلبات. الكيكة بأدوار: كل دور في عمود مقاسه --}}
@php
    $t = fn ($key, $replace = []) => __('cake_ar.kitchen.'.$key, $replace);
    $dateStr = $date->toDateString();
    $link = fn ($d) => request()->fullUrlWithQuery(['date' => $d->toDateString(), 'key' => null]);
    $isAr = app()->getLocale() === 'ar';
    $dayName = $date->locale(app()->getLocale())->translatedFormat('l j F Y');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isAr ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $t('title') }} · {{ $dateStr }}</title>
    <style>
        :root {
            --pink: #D4537E; --pink-dark: #993556; --pink-soft: #FBEAF0; --pink-line: #F4C0D1;
            --ink: #4B1528; --muted: #8A6B76; --line: #EAD7DF;
            --van: #FFF8E6; --van-ink: #8A6A12; --choc: #F3E6DF; --choc-ink: #5B3420; --oth: #EEF2FA; --oth-ink: #3B4F7A;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, 'Segoe UI', Tahoma, sans-serif; background: #FCF5F7; color: var(--ink); }
        button, input { font-family: inherit; }

        .bar { position: sticky; top: 0; z-index: 5; display: flex; flex-wrap: wrap; align-items: center; gap: 10px;
            padding: 10px 16px; background: #fff; border-bottom: 1px solid var(--line); }
        .bar h1 { margin: 0; font-size: 18px; font-weight: 900; margin-inline-end: auto; }
        .bar form { display: flex; align-items: center; gap: 6px; }
        .bar input[type=date] { height: 34px; border: 1.5px solid var(--pink-line); border-radius: 10px; padding: 0 8px; color: var(--ink); font-weight: 700; }
        .btn { display: inline-flex; align-items: center; gap: 6px; height: 34px; padding: 0 12px; border-radius: 10px; border: 1.5px solid var(--pink-line);
            background: #fff; color: var(--pink-dark); font-size: 13px; font-weight: 800; text-decoration: none; cursor: pointer; white-space: nowrap; }
        .btn:hover { background: var(--pink-soft); }
        .btn.primary { background: var(--pink); border-color: var(--pink); color: #fff; }
        .btn.primary:hover { background: var(--pink-dark); }
        .btn svg { width: 16px; height: 16px; }
        .lang-switch { display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 30px; padding: 0 8px; border-radius: 15px;
            border: 1.5px solid var(--pink-line); color: var(--pink-dark); background: #fff; font-size: 13px; font-weight: 800; text-decoration: none; }

        main { padding: 14px 16px 30px; }
        .head { display: flex; flex-wrap: wrap; align-items: baseline; gap: 8px 14px; margin-bottom: 12px; }
        .head .day { font-size: 20px; font-weight: 900; }
        .chip { background: var(--pink-soft); color: var(--pink-dark); border-radius: 20px; padding: 3px 10px; font-size: 12px; font-weight: 800; }
        .print-title { display: none; }

        .msg { background: #fff; border: 1.5px dashed var(--pink-line); border-radius: 14px; padding: 28px 16px; text-align: center; font-weight: 700; color: var(--muted); }
        .msg.err { border-style: solid; border-color: #F1B5B5; color: #9B2C2C; background: #FFF6F6; }

        .scroll { overflow-x: auto; background: #fff; border: 1px solid var(--line); border-radius: 14px; }
        table { border-collapse: collapse; width: 100%; min-width: 720px; }
        th, td { border: 1px solid var(--line); padding: 6px; vertical-align: top; text-align: center; }
        thead th { background: #fff; font-size: 13px; font-weight: 900; }
        thead .size th { font-size: 15px; background: var(--pink-soft); }
        th.fill { text-align: start; min-width: 130px; position: sticky; inset-inline-start: 0; background: #fff; z-index: 1; font-size: 13px; }
        tbody th.fill { font-weight: 800; }
        .vanilla { background: var(--van); color: var(--van-ink); }
        .chocolate { background: var(--choc); color: var(--choc-ink); }
        .other { background: var(--oth); color: var(--oth-ink); }
        td.vanilla { background: #FFFDF6; } td.chocolate { background: #FBF6F3; } td.other { background: #F8FAFD; }
        td.empty { color: #D9C6CE; }
        .size-start { border-inline-start: 2.5px solid var(--pink-line); }
        td.total, th.total { background: var(--pink-soft); font-weight: 900; color: var(--pink-dark); }
        tfoot td, tfoot th { font-weight: 900; }

        .entry { display: flex; flex-direction: column; align-items: center; gap: 3px; padding: 4px 2px; }
        .entry + .entry { border-top: 1px dashed var(--line); }
        .icons { display: flex; align-items: center; gap: 4px; color: var(--ink); }
        .icons svg { display: block; }
        .icons .x { font-size: 11px; font-weight: 900; color: var(--pink-dark); }
        .flv { font-size: 10px; font-weight: 800; }
        .shape-txt { font-size: 10px; font-weight: 800; border: 1px solid currentColor; border-radius: 6px; padding: 0 4px; }
        .ords { display: flex; flex-wrap: wrap; justify-content: center; gap: 3px 6px; }
        .ord { font-size: 13px; font-weight: 900; color: var(--ink); white-space: nowrap; font-variant-numeric: tabular-nums; }
        .ord small { display: inline-block; margin-inline-start: 2px; font-size: 9px; font-weight: 800; color: #fff; background: var(--tc, var(--pink)); border-radius: 5px; padding: 0 3px; vertical-align: 2px; }
        /* الكيكة بأدوار: الرقم داخل إطار بلونها، نفس اللون في كل أعمدة أدوارها */
        .ord.tiered { color: var(--tc); border: 2px solid var(--tc); border-radius: 8px; padding: 0 4px 0 3px; background: #fff; }
        .cream { display: inline-flex; align-items: center; gap: 4px; margin-top: 3px; font-size: 11px; font-weight: 800; color: var(--muted); }
        .cream i { display: inline-block; width: 12px; height: 12px; border-radius: 50%; border: 1.5px solid var(--ink); }
        tbody th.fill .cream { display: flex; }

        .legend { display: flex; flex-wrap: wrap; gap: 6px 18px; margin-top: 10px; font-size: 12px; color: var(--muted); font-weight: 600; }
        .legend span { display: inline-flex; align-items: center; gap: 6px; }

        @media print {
            @page { size: A4 landscape; margin: 8mm; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            body { background: #fff; }
            .bar { display: none; }
            main { padding: 0; }
            .print-title { display: block; font-size: 16px; font-weight: 900; }
            .scroll { overflow: visible; border: 0; border-radius: 0; }
            table { min-width: 0; font-size: 11px; }
            th, td { padding: 3px; border-color: #C9B4BD; }
            th.fill { position: static; }
            tr { break-inside: avoid; }
            .ord { font-size: 12px; }
        }
    </style>
</head>
<body>
@php
    // أيقونة الطبقات: خط لكل طبقة (مثل ≡ في الورقة القديمة)
    $layersIcon = function ($n, $cream = null) {
        if (! $n) {
            return '<svg width="22" height="18" viewBox="0 0 22 18" aria-hidden="true"><rect x="2" y="3" width="18" height="12" rx="3" fill="none" stroke="currentColor" stroke-width="1.6" stroke-dasharray="3 2"/></svg>';
        }
        $n = min($n, 7);
        // لون الكريمة (لو في اسم الحشوة): الطبقات تتلون فيه بحد غامق عشان تبان حتى الأبيض
        $gap = $cream ? 4.4 : 3.2;
        $h = $n * $gap + 4;
        $bars = '';
        for ($i = 0; $i < $n; $i++) {
            $y = 2 + $i * $gap;
            $bars .= $cream
                ? '<rect x="2" y="'.$y.'" width="18" height="3.2" rx="1.2" fill="'.e($cream).'" stroke="#4B1528" stroke-width=".8"/>'
                : '<rect x="2" y="'.$y.'" width="18" height="2" rx="1" fill="currentColor"/>';
        }

        return '<svg width="22" height="'.$h.'" viewBox="0 0 22 '.$h.'" aria-hidden="true">'.$bars.'</svg>';
    };
    // أيقونة الشكل: لما عوض يضيف shape للـ API
    $shapeIcon = function ($shape) {
        if (! $shape) {
            return '';
        }
        $s = mb_strtolower((string) $shape);
        $svg = fn ($inner) => '<svg width="18" height="18" viewBox="0 0 20 20" aria-hidden="true">'.$inner.'</svg>';
        $stroke = 'fill="none" stroke="currentColor" stroke-width="1.8"';
        return match (true) {
            (bool) preg_match('/heart|قلب/u', $s) => $svg('<path d="M10 17s-7-4.3-7-9.2A3.8 3.8 0 0 1 10 5.5a3.8 3.8 0 0 1 7 2.3C17 12.7 10 17 10 17z" '.$stroke.'/>'),
            (bool) preg_match('/square|مربع/u', $s) => $svg('<rect x="3" y="3" width="14" height="14" rx="1.5" '.$stroke.'/>'),
            (bool) preg_match('/rect|مستطيل/u', $s) => $svg('<rect x="1.5" y="5" width="17" height="10" rx="1.5" '.$stroke.'/>'),
            (bool) preg_match('/round|circle|دائر|مدور/u', $s) => $svg('<circle cx="10" cy="10" r="7.5" '.$stroke.'/>'),
            default => '<span class="shape-txt">'.e($shape).'</span>',
        };
    };
@endphp

<div class="bar">
    <h1>{{ $t('title') }}</h1>
    <form method="get" action="{{ url()->current() }}">
        <a class="btn" href="{{ $link($date->subDay()) }}" title="{{ $t('prev') }}" aria-label="{{ $t('prev') }}">{{ $isAr ? '→' : '←' }}</a>
        <input type="date" name="date" value="{{ $dateStr }}" aria-label="{{ $t('date') }}" onchange="this.form.submit()">
        <a class="btn" href="{{ $link($date->addDay()) }}" title="{{ $t('next') }}" aria-label="{{ $t('next') }}">{{ $isAr ? '←' : '→' }}</a>
        @unless ($date->equalTo($today))
            <a class="btn" href="{{ $link($today) }}">{{ $t('today') }}</a>
        @endunless
    </form>
    <a class="btn" href="{{ $link($date) }}">{{ $t('refresh') }}</a>
    <button type="button" class="btn primary" onclick="window.print()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7"/></svg>
        {{ $t('print') }}
    </button>
    @include('partials.lang-switch')
</div>

<main>
    <div class="print-title">{{ $t('title') }}</div>
    <div class="head">
        <span class="day">{{ $t('date') }}: {{ $dayName }}</span>
        @if ($summary)
            <span class="chip">{{ $t('cakes_n', ['n' => $summary['total']]) }}</span>
            <span class="chip">{{ $t('orders_n', ['n' => $summary['orders']]) }}</span>
            @if ($summary['tiered'])
                <span class="chip">{{ $t('tiered_n', ['n' => $summary['tiered']]) }}</span>
            @endif
        @endif
        <span class="chip" style="background:#fff;border:1px solid var(--line);color:var(--muted)">{{ $t('updated', ['time' => now(config('cake_ar.kitchen.timezone'))->format('H:i')]) }}</span>
    </div>

    @if ($error)
        <div class="msg err" role="alert">{{ $t('err_'.$error) }}</div>
    @elseif (! $summary['rows'])
        <div class="msg">{{ $t('empty') }}</div>
    @else
        @php($span = count($summary['flavors']))
        <div class="scroll">
            <table>
                <thead>
                    <tr class="size">
                        <th class="fill" rowspan="2">{{ $t('filling') }}</th>
                        @foreach ($summary['sizes'] as $size)
                            <th colspan="{{ $span }}" class="size-start">{{ is_numeric($size) ? $t('inch', ['n' => $size]) : $t('unknown_size') }}</th>
                        @endforeach
                        <th class="total" rowspan="2">{{ $t('total') }}</th>
                    </tr>
                    <tr>
                        @foreach ($summary['sizes'] as $size)
                            @foreach ($summary['flavors'] as $i => $flavor)
                                <th class="{{ $flavor }} {{ $i === 0 ? 'size-start' : '' }}">{{ $t($flavor) }}</th>
                            @endforeach
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($summary['rows'] as $row)
                        <tr>
                            <th class="fill" scope="row">
                                {{ $row['filling'] ?? $t('no_filling') }}
                                @if ($row['cream'])
                                    <span class="cream" title="{{ $t('cream') }}"><i style="background: {{ $row['cream']['hex'] }}"></i>{{ $row['cream'][app()->getLocale()] }}</span>
                                @endif
                            </th>
                            @foreach ($summary['sizes'] as $size)
                                @foreach ($summary['flavors'] as $i => $flavor)
                                    @php($entries = $row['cells'][$size][$flavor] ?? [])
                                    <td class="{{ $flavor }} {{ $i === 0 ? 'size-start' : '' }} {{ $entries ? '' : 'empty' }}">
                                        @forelse ($entries as $entry)
                                            <div class="entry">
                                                <div class="icons" title="{{ $entry['layers'] ? ($entry['layers'] == 1 ? $t('layer', ['n' => 1]) : $t('layers', ['n' => $entry['layers']])) : $t('layers_unknown') }}">
                                                    {!! $shapeIcon($entry['shape']) !!}
                                                    {!! $layersIcon($entry['layers'], $row['cream']['hex'] ?? null) !!}
                                                    @if ($entry['extra'])
                                                        <span class="x">×{{ $entry['extra'] }}</span>
                                                    @endif
                                                </div>
                                                @if ($entry['flavor'])
                                                    <div class="flv">{{ $entry['flavor'] }}</div>
                                                @endif
                                                <div class="ords">
                                                    @foreach ($entry['orders'] as $order)
                                                        <span class="ord {{ $order['color'] ? 'tiered' : '' }}" @if ($order['color']) style="--tc: {{ $order['color'] }}" @endif @if ($order['tier']) title="{{ $t('tier', ['tier' => $order['tier']]) }}" @endif>{{ $order['id'] }}@if ($order['tier'])<small>{{ $order['tier'] }}</small>@endif</span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @empty
                                            ·
                                        @endforelse
                                    </td>
                                @endforeach
                            @endforeach
                            <td class="total">{{ $row['total'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th class="fill total">{{ $t('total') }}</th>
                        @foreach ($summary['sizes'] as $size)
                            @foreach ($summary['flavors'] as $i => $flavor)
                                <td class="total {{ $i === 0 ? 'size-start' : '' }}">{{ $summary['column_totals'][$size][$flavor] ?? 0 }}</td>
                            @endforeach
                        @endforeach
                        <td class="total" rowspan="2">{{ $summary['total'] }}</td>
                    </tr>
                    <tr>
                        <th class="fill total">{{ $t('size_total') }}</th>
                        @foreach ($summary['sizes'] as $size)
                            <td class="total size-start" colspan="{{ $span }}">{{ $summary['size_totals'][$size] ?? 0 }}</td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="legend">
            <span>{!! $layersIcon(3) !!} {{ $t('legend_layers') }}</span>
            @if ($summary['tiered'])
                <span><span class="ord tiered" style="--tc: {{ \App\Services\KitchenSummary::TIER_COLORS[0] }}">3133<small>1/3</small></span> {{ $t('legend_tier') }}</span>
                <span>{{ $t('legend_tier_color') }}</span>
            @endif
            @if (collect($summary['rows'])->pluck('cream')->filter()->isNotEmpty())
                <span><span class="cream"><i style="background: #3A7BD5"></i></span> {{ $t('legend_cream') }}</span>
            @endif
        </div>
    @endif
</main>
</body>
</html>
