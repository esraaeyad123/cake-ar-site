<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * موجز طلبات المطبخ ليوم واحد: من cheif-order-summary/{date} في API لوحة تحكم جوماكيك.
 * كل سطر من الـ API = مجموعة كيكات (مقاس + نكهة + حشوة + طبقات) وأرقام طلباتها.
 * الكيكة اللي لها أكثر من دور تطلع سطر لكل دور بمقاسه، فكل دور يروح لعمود مقاسه.
 * الأسماء (المقاس بالإنش، النكهة، الحشوة) من الـ API العام نفسه حق صفحة الطلب الخاص.
 */
class KitchenSummary
{
    public const VANILLA = 'vanilla';

    public const CHOCOLATE = 'chocolate';

    public const OTHER = 'other';

    /** ألوان الكيك بأدوار (واضحة ومختلفة عن بعض، وتنطبع) */
    public const TIER_COLORS = ['#D4537E', '#2F7D6D', '#C07A12', '#4C5FB5', '#8E44AD', '#B23A3A', '#2C8BB5', '#6B7A1F'];

    /** ألوان الكريمة اللي تجي في اسم الحشوة: النمط => [اللون، الاسم بالعربي والإنجليزي] */
    public const CREAM_COLORS = [
        'سماوي|light ?blue|sky' => ['hex' => '#8FD3F4', 'ar' => 'سماوي', 'en' => 'Sky blue'],
        'ازرق|أزرق|blue' => ['hex' => '#3A7BD5', 'ar' => 'أزرق', 'en' => 'Blue'],
        'وردي|زهري|بينك|pink' => ['hex' => '#F2A7C3', 'ar' => 'وردي', 'en' => 'Pink'],
        'احمر|أحمر|red' => ['hex' => '#D0313D', 'ar' => 'أحمر', 'en' => 'Red'],
        'اخضر|أخضر|green' => ['hex' => '#4CAF6A', 'ar' => 'أخضر', 'en' => 'Green'],
        'اصفر|أصفر|yellow' => ['hex' => '#F5D33D', 'ar' => 'أصفر', 'en' => 'Yellow'],
        'بنفسجي|موف|ليلكي|purple|lilac' => ['hex' => '#9B6FD0', 'ar' => 'بنفسجي', 'en' => 'Purple'],
        'برتقالي|orange' => ['hex' => '#F08A2C', 'ar' => 'برتقالي', 'en' => 'Orange'],
        'ذهبي|gold' => ['hex' => '#D4AF37', 'ar' => 'ذهبي', 'en' => 'Gold'],
        'فضي|silver' => ['hex' => '#B8BEC6', 'ar' => 'فضي', 'en' => 'Silver'],
        'اسود|أسود|black' => ['hex' => '#222222', 'ar' => 'أسود', 'en' => 'Black'],
        'بيج|beige' => ['hex' => '#E8D5B5', 'ar' => 'بيج', 'en' => 'Beige'],
        'بني|brown' => ['hex' => '#7B4A2D', 'ar' => 'بني', 'en' => 'Brown'],
        'ابيض|أبيض|white' => ['hex' => '#FFFFFF', 'ar' => 'أبيض', 'en' => 'White'],
    ];

    /**
     * الجدول جاهز للعرض: الحشوات صفوف، والمقاسات (كل مقاس فانيلا وشوكولاتة) أعمدة
     */
    public function forDate(string $date): array
    {
        $rows = $this->summary($date);
        $names = $this->names();
        $layerCounts = array_flip(config('cake_ar.pricing.layer_ids')); // layer_id => عدد الطبقات
        $locale = app()->getLocale();

        $items = [];
        foreach ($rows as $row) {
            $orders = array_values(array_unique(array_map('intval', (array) ($row['order_ids'] ?? []))));
            $size = (string) ($row['size_id'] ?? '');
            $flavorId = $this->id($row['flavor_id'] ?? null);
            $stuffingId = $this->id($row['stuffing_id'] ?? null);
            $layerId = $this->id($row['layer_id'] ?? null);

            $items[] = [
                'inch' => $names['sizes'][$size] ?? null,
                'size_id' => $size,
                'flavor_id' => $flavorId,
                'stuffing_id' => $stuffingId,
                'layers' => $layerId === null ? null : ($layerCounts[(int) $layerId] ?? null),
                'shape' => $row['shape'] ?? $row['shape_name'] ?? null,
                'quantity' => max((int) ($row['quantity'] ?? count($orders)), count($orders), 1),
                'orders' => $orders,
                // سطر الكيكة كاملة (بدون نكهة ولا حشوة ولا طبقات): يتكرر مع أسطر أدوارها
                'whole' => $flavorId === null && $stuffingId === null && $layerId === null,
            ];
        }

        // سطر "الكيكة كاملة" نتجاهله للطلبات اللي لها أسطر تفصيلية، وإلا ينحسب مرتين
        $detailed = [];
        foreach ($items as $item) {
            if (! $item['whole']) {
                foreach ($item['orders'] as $id) {
                    $detailed[$id] = true;
                }
            }
        }
        $items = array_values(array_filter(array_map(function ($item) use ($detailed) {
            if ($item['whole']) {
                $item['orders'] = array_values(array_filter($item['orders'], fn ($id) => ! isset($detailed[$id])));
                if (! $item['orders']) {
                    return null;
                }
                $item['quantity'] = count($item['orders']);
            }

            return $item;
        }, $items)));

        // الأدوار: الطلب اللي طالع في أكثر من مقاس، الأكبر تحت (دور 1)
        $orderInches = [];
        foreach ($items as $item) {
            foreach ($item['orders'] as $id) {
                $orderInches[$id][] = (int) ($item['inch'] ?? 0);
            }
        }
        $tiers = [];
        foreach ($orderInches as $id => $inches) {
            $inches = array_values(array_unique($inches));
            rsort($inches);
            if (count($inches) > 1) {
                $tiers[$id] = $inches;
            }
        }

        // كل كيكة بأدوار لها لون: نفس اللون في كل الأعمدة = نفس الكيكة
        $tierColors = [];
        $ids = array_keys($tiers);
        sort($ids);
        foreach ($ids as $i => $id) {
            $tierColors[$id] = $i % count(self::TIER_COLORS);
        }

        $sizes = config('cake_ar.kitchen.sizes');
        $flavors = [self::VANILLA, self::CHOCOLATE];
        $table = [];
        foreach ($items as $item) {
            $inch = $item['inch'] ?? '?';
            if (! in_array($inch, $sizes, true)) {
                $sizes[] = $inch;
            }
            $flavorName = $item['flavor_id'] === null ? null : ($names['flavors'][$item['flavor_id']][$locale] ?? null);
            $group = $this->flavorGroup($item['flavor_id'] === null ? null : ($names['flavors'][$item['flavor_id']] ?? null));
            if ($group === self::OTHER && ! in_array(self::OTHER, $flavors, true)) {
                $flavors[] = self::OTHER;
            }
            $filling = $item['stuffing_id'] === null ? null : ($names['stuffings'][$item['stuffing_id']][$locale] ?? '#'.$item['stuffing_id']);
            $rowKey = $filling ?? '';

            $orders = array_map(fn ($id) => [
                'id' => $id,
                'tier' => isset($tiers[$id]) ? (array_search((int) ($item['inch'] ?? 0), $tiers[$id], true) + 1).'/'.count($tiers[$id]) : null,
                'color' => isset($tierColors[$id]) ? self::TIER_COLORS[$tierColors[$id]] : null,
            ], $item['orders']);

            $table[$rowKey]['filling'] = $filling;
            $table[$rowKey]['cream'] = $this->creamColor($filling);
            $table[$rowKey]['cells'][$inch][$group][] = [
                'layers' => $item['layers'],
                'shape' => $item['shape'],
                // اسم النكهة يبان بس لو مو فانيلا أو شوكولاتة عادية
                'flavor' => $group === self::OTHER ? ($flavorName ?? ($item['flavor_id'] === null ? null : '#'.$item['flavor_id'])) : null,
                'quantity' => $item['quantity'],
                'extra' => $item['quantity'] > count($orders) ? $item['quantity'] : null,
                'orders' => $orders,
            ];
        }

        usort($sizes, fn ($a, $b) => (int) $a <=> (int) $b);

        // نفس النوع في نفس الخانة (طبقات + شكل + نكهة) يتجمع: أيقونة وحدة وتحتها أرقام الطلبات
        $columnTotals = [];
        $sizeTotals = array_fill_keys($sizes, 0);
        $grand = 0;
        foreach ($table as &$row) {
            $row['total'] = 0;
            foreach ($row['cells'] as $inch => &$groups) {
                foreach ($groups as $group => &$entries) {
                    $merged = [];
                    foreach ($entries as $entry) {
                        $key = $entry['layers'].'|'.$entry['shape'].'|'.$entry['flavor'];
                        if (! isset($merged[$key])) {
                            $merged[$key] = $entry + ['ids' => []];
                            $merged[$key]['orders'] = [];
                            $merged[$key]['quantity'] = 0;
                            $merged[$key]['extra'] = null;
                        }
                        $merged[$key]['quantity'] += $entry['quantity'];
                        foreach ($entry['orders'] as $order) {
                            $merged[$key]['orders'][$order['id']] = $order;
                        }
                    }
                    foreach ($merged as &$m) {
                        ksort($m['orders']);
                        $m['orders'] = array_values($m['orders']);
                        $m['extra'] = $m['quantity'] > count($m['orders']) ? $m['quantity'] : null;
                        unset($m['ids']);
                    }
                    unset($m);
                    ksort($merged);
                    $entries = array_values($merged);

                    $count = array_sum(array_column($entries, 'quantity'));
                    $columnTotals[$inch][$group] = ($columnTotals[$inch][$group] ?? 0) + $count;
                    $sizeTotals[$inch] = ($sizeTotals[$inch] ?? 0) + $count;
                    $row['total'] += $count;
                    $grand += $count;
                }
                unset($entries);
            }
            unset($groups);
        }
        unset($row);

        // الحشوات بالترتيب الأبجدي، و"بدون حشوة" آخر شي
        uksort($table, fn ($a, $b) => ($a === '') <=> ($b === '') ?: strcmp($a, $b));

        return [
            'date' => $date,
            'sizes' => $sizes,
            'flavors' => $flavors,
            'rows' => array_values($table),
            'column_totals' => $columnTotals,
            'size_totals' => $sizeTotals,
            'total' => $grand,
            'orders' => count($orderInches),
            'tiered' => count($tiers),
        ];
    }

    /**
     * لون الكريمة من اسم الحشوة، مثل "ويب كريم ساده (ازرق)": نقطة بلونه جنب الحشوة وطبقات بنفس اللون
     */
    private function creamColor(?string $filling): ?array
    {
        if (! $filling) {
            return null;
        }
        foreach (self::CREAM_COLORS as $pattern => $color) {
            if (preg_match('/'.$pattern.'/iu', $filling)) {
                return $color;
            }
        }

        return null;
    }

    /**
     * فانيلا / شوكولاتة من اسم النكهة (عربي وإنجليزي)، وغيرها "أخرى"
     */
    private function flavorGroup(?array $names): string
    {
        $text = mb_strtolower(implode(' ', $names ?? []));
        if (preg_match('/شوكول|شكول|كاكاو|choc|cocoa/u', $text)) {
            return self::CHOCOLATE;
        }
        if (preg_match('/فانيل|فانل|vanil/u', $text)) {
            return self::VANILLA;
        }

        return self::OTHER;
    }

    private function id(mixed $value): ?string
    {
        return $value === null || $value === '' ? null : (string) $value;
    }

    /**
     * أسطر cheif-order-summary لليوم (تنحفظ دقيقة وحدة عشان التحديث يكون سريع)
     */
    private function summary(string $date): array
    {
        return Cache::remember("kitchen.summary.{$date}", now()->addMinute(), function () use ($date) {
            $api = rtrim(config('cake_ar.kitchen.api_url'), '/');
            $send = fn (string $token) => Http::acceptJson()->timeout(15)->withToken($token)->get("{$api}/cheif-order-summary/{$date}");

            $response = $send($this->token());
            // التوكن انتهى: لو عندنا إيميل وكلمة سر نسجل دخول من جديد مرة وحدة
            if ($response->status() === 401 && $this->canLogin()) {
                Cache::forget('kitchen.token');
                $response = $send($this->token());
            }
            if (in_array($response->status(), [401, 403], true)) {
                throw new RuntimeException('unauthorized');
            }

            try {
                $json = $response->throw()->json();
            } catch (RequestException $e) {
                throw new RuntimeException('unavailable', 0, $e);
            }

            $rows = is_array($json) && array_key_exists('data', $json) ? $json['data'] : $json;
            if (! is_array($rows)) {
                throw new RuntimeException('unavailable');
            }

            return array_values(array_filter($rows, 'is_array'));
        });
    }

    private function canLogin(): bool
    {
        return filled(config('cake_ar.kitchen.email')) && filled(config('cake_ar.kitchen.password'));
    }

    private function token(): string
    {
        if (filled($token = config('cake_ar.kitchen.token')) && ! $this->canLogin()) {
            return $token;
        }
        if (! $this->canLogin()) {
            throw new RuntimeException('no_credentials');
        }

        return Cache::remember('kitchen.token', now()->addHours(12), function () {
            $api = rtrim(config('cake_ar.kitchen.api_url'), '/');
            $response = Http::acceptJson()->asForm()->timeout(15)->post("{$api}/login", [
                'email' => config('cake_ar.kitchen.email'),
                'password' => config('cake_ar.kitchen.password'),
            ]);
            $json = $response->json() ?? [];
            $token = data_get($json, 'token') ?? data_get($json, 'data.token')
                ?? data_get($json, 'access_token') ?? data_get($json, 'data.access_token');
            if (! $response->successful() || ! is_string($token) || $token === '') {
                throw new RuntimeException('unauthorized');
            }

            return $token;
        });
    }

    /**
     * المقاس بالإنش والنكهات والحشوات بالعربي والإنجليزي (ساعة)
     */
    private function names(): array
    {
        if ($cached = Cache::get('kitchen.names')) {
            return $cached;
        }

        $api = rtrim(config('cake_ar.pricing.api_url'), '/');
        $client = Http::acceptJson()->timeout(10);
        $names = ['sizes' => [], 'flavors' => [], 'stuffings' => []];
        $ok = true;

        try {
            foreach ($client->get("{$api}/special-request/sizes")->throw()->json('data') ?? [] as $size) {
                if (preg_match('/^(\d+)/', (string) ($size['name'] ?? ''), $m)) {
                    $names['sizes'][(string) $size['id']] = $m[1];
                }
            }
            foreach (['flavors' => 'flavor', 'stuffings' => 'stuffing'] as $key => $type) {
                foreach ($client->get("{$api}/cake-items/{$type}", ['type' => $type])->throw()->json() ?? [] as $item) {
                    $ar = $item['title_ar'] ?? null;
                    $en = $item['title_en'] ?? null;
                    $names[$key][(string) $item['id']] = ['ar' => $ar ?: $en, 'en' => $en ?: $ar];
                }
            }
        } catch (\Throwable $e) {
            $ok = false;
        }

        // لو الأسماء ما وصلت: المقاسات المعروفة على الأقل، ونعيد المحاولة بعد 5 دقائق
        $names['sizes'] += config('special_order.fallback.sizes')
            ? collect(config('special_order.fallback.sizes'))->mapWithKeys(fn ($s, $inch) => [(string) $s['id'] => (string) $inch])->all()
            : [];

        Cache::put('kitchen.names', $names, now()->addMinutes($ok ? 60 : 5));

        return $names;
    }
}
