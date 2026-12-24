<?php

/*
 * فرز المنتجات: يطلع ملف Excel (CSV) فيه كل منتجات المتجر، وكل منتج في سطر:
 * الرقم، الاسم، رابط الصفحة، رابط الصورة، الأحجام، أكثر عدد أدوار، هل هو على الصفحة الجديدة، وشكله الحين.
 * وآخر عمود "الشكل" فاضي: تعبّينه (round / heart / cone / sunset / star / dome) وتخلين اللي ما تبينه فاضي.
 * بعدها: joma-ready-products-apply.php يشغّل كل المنتجات اللي عبّيتي شكلها.
 * يقرأ بس، ما يغيّر أي شي في الموقع.
 *
 * التشغيل:   cd /home/jomawqgx/apps/jomacake-ar && php scripts/joma-ready-products-list.php
 * الملف يطلع هنا:   /home/jomawqgx/joma-products.csv
 */

$out = getenv('HOME').'/joma-products.csv';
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

$config = is_file($configFile) ? json_decode((string) file_get_contents($configFile), true) : [];
$selected = $config['selected'] ?? [];
$profiles = $config['profiles'] ?? [];
$eligible = $config['eligible'] ?? [];

$f = fopen($out, 'w');
if (! $f) {
    stop("ما قدرت أكتب الملف: {$out}");
}
fwrite($f, "\xEF\xBB\xBF"); // عشان Excel يقرأ العربي
fputcsv($f, ['الرقم', 'الاسم', 'رابط الصفحة', 'رابط الصورة', 'الأحجام', 'أكثر عدد أدوار', 'مسموح عند عوض', 'على الصفحة الجديدة', 'الشكل الحين', 'الشكل']);
$seen = [];
$multi = 0;
foreach ($rows as $row) {
    $id = (int) ($row['id'] ?? 0);
    if (! $id || isset($seen[$id]) || ($row['is_active'] ?? '1') != '1' || ($row['enabled'] ?? '1') != '1') {
        continue;
    }
    $seen[$id] = true;
    $sizes = [];
    $tiers = 1;
    foreach ($row['variations'] ?? [] as $v) {
        if (! ($v['is_active'] ?? true)) {
            continue;
        }
        $inch = number($v['size']['name'] ?? '');
        if ($inch) {
            $sizes[$inch] = $inch;
        }
        $tiers = max($tiers, number($v['max_tier']['name'] ?? ''), number($v['min_tier']['name'] ?? ''));
    }
    ksort($sizes);
    $multi += $tiers > 1 ? 1 : 0;
    $profile = $profiles[$id] ?? $profiles[(string) $id] ?? null;
    fputcsv($f, [
        $id,
        $row['name_ar'] ?? '' ?: ($row['name_en'] ?? ''),
        "https://jomacake.com/ar/shop/{$id}",
        $row['image_url'] ?? $row['image'] ?? '',
        $sizes ? implode(' / ', $sizes).' انش' : '',
        $tiers,
        in_array($id, $eligible, true) ? 'نعم' : 'لا',
        in_array($id, $selected, true) ? 'نعم' : 'لا',
        $profile ? implode(' + ', $profile['shapes'] ?? []) : '',
        '',
    ]);
}
fclose($f);

echo '✅ تم: '.count($seen)." منتج في الملف ({$multi} منهم أكثر من دور).\n";
echo "الملف: {$out}\n";
echo "نزّليه من File Manager، افتحيه في Excel، وعبّي عمود \"الشكل\" (round / heart / cone / sunset / star / dome).\n";
