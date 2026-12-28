<?php

/*
 * أي منتجات لسا على الصفحة القديمة؟ يطبع عددها وأرقامها وسبب كل واحد، ويطلع ملف Excel (CSV) فيه
 * الرقم، الاسم، الرابط، الأحجام، والسبب. المنتج يطلع على الصفحة الجديدة لو هو في قائمة عوض (eligible)
 * والوضع "كل المنتجات"، أو الوضع "مختارة" وهو من المختارة.
 * يقرأ بس، ما يغيّر أي شي في الموقع.
 *
 * التشغيل:   cd /home/jomawqgx/apps/jomacake-ar && php scripts/joma-ready-old-products.php
 * الملف يطلع هنا:   /home/jomawqgx/joma-old-products.csv
 */

$out = getenv('HOME').'/joma-old-products.csv';
$configFile = '/home/jomawqgx/public_html/jomacake/joma-interactive-mode-v10.json';
$from = null; // للتجربة: --from=ملف.json بدل الـ API
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--from=')) {
        $from = substr($arg, 7);
    } elseif (str_starts_with($arg, '--config=')) {
        $configFile = substr($arg, 9);
    } elseif (str_starts_with($arg, '--out=')) {
        $out = substr($arg, 6);
    }
}

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\n");
    exit(1);
}

function getJson(string $url): ?array
{
    $context = stream_context_create(['http' => ['timeout' => 30, 'header' => "Accept: application/json\r\n", 'ignore_errors' => true]]);
    $body = @file_get_contents($url, false, $context);

    return $body === false ? null : json_decode($body, true);
}

function number(?string $text): int
{
    return preg_match('/(\d+)/', (string) $text, $m) ? (int) $m[1] : 0;
}

$rows = [];
if ($from) {
    $data = json_decode((string) file_get_contents($from), true);
    $rows = $data['cakes']['data'] ?? [];
} else {
    $app = dirname(__DIR__);
    require $app.'/vendor/autoload.php';
    $laravel = require $app.'/bootstrap/app.php';
    $laravel->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $api = rtrim((string) config('cake_ar.pricing.api_url'), '/');
    $store = (int) config('shop.store_id', 1);
    if ($api === '') {
        stop('ما لقيت رابط الـ API في الإعدادات.');
    }
    for ($page = 1; $page <= 60; $page++) {
        $data = getJson("{$api}/shop?store_id={$store}&page={$page}&per_page=60");
        $chunk = $data['cakes']['data'] ?? null;
        if (! is_array($chunk)) {
            stop("ما قدرت أقرأ المنتجات من الـ API (صفحة {$page}).");
        }
        $rows = [...$rows, ...$chunk];
        $last = (int) ($data['cakes']['last_page'] ?? 0);
        if (! $chunk || ($last && $page >= $last)) {
            break;
        }
    }
}
if (! $rows) {
    stop('ما لقيت ولا منتج.');
}
$config = is_file($configFile) ? json_decode((string) file_get_contents($configFile), true) : null;
if (! is_array($config)) {
    stop("ما قدرت أقرأ ملف إعداد عوض: {$configFile}");
}
$mode = $config['mode'] ?? '';
$eligible = array_map('intval', $config['eligible'] ?? []);
$selected = array_map('intval', $config['selected'] ?? []);

$f = fopen($out, 'w');
if (! $f) {
    stop("ما قدرت أكتب الملف: {$out}");
}
fwrite($f, "\xEF\xBB\xBF"); // عشان Excel يقرأ العربي
fputcsv($f, ['الرقم', 'الاسم', 'رابط الصفحة', 'الأحجام', 'السبب']);
$seen = [];
$old = [];
foreach ($rows as $row) {
    $id = (int) ($row['id'] ?? 0);
    if (! $id || isset($seen[$id]) || ($row['is_active'] ?? '1') != '1' || ($row['enabled'] ?? '1') != '1') {
        continue;
    }
    $seen[$id] = true;
    $sizes = [];
    foreach ($row['variations'] ?? [] as $v) {
        if (($v['is_active'] ?? true) && ($inch = number($v['size']['name'] ?? ''))) {
            $sizes[$inch] = $inch;
        }
    }
    ksort($sizes);
    if (in_array($id, $eligible, true) && ($mode === 'all' || ($mode === 'selected' && in_array($id, $selected, true)))) {
        continue;
    }
    $reason = match (true) {
        ! in_array($id, $eligible, true) && ! $sizes => 'مو في قائمة عوض، وما له أحجام بالإنش (غالبًا مو كيكة: هدية، توبر، شمع…)',
        ! in_array($id, $eligible, true) => 'مو في قائمة عوض (منتج جديد أو انوقف من لوحة التحكم)',
        default => 'في قائمة عوض بس الوضع "مختارة" وهو مو منها',
    };
    $old[$reason][] = $id;
    fputcsv($f, [$id, $row['name_ar'] ?? '' ?: ($row['name_en'] ?? ''), "https://jomacake.com/ar/shop/{$id}", $sizes ? implode(' / ', $sizes).' انش' : '', $reason]);
}
fclose($f);

$count = array_sum(array_map('count', $old));
echo "الوضع عند عوض: {$mode} | كل المنتجات: ".count($seen)." | على الصفحة القديمة: {$count}\n";
foreach ($old as $reason => $ids) {
    echo "\n== {$reason} (".count($ids).")\n".implode(',', $ids)."\n";
}
echo "\nالملف: {$out}\n";
