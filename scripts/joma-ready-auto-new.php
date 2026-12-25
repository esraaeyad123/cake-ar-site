<?php

/*
 * المنتجات الجديدة تطلع على الصفحة الجديدة لحالها، بدون أوامر.
 * يقرأ منتجات المتجر، وأي منتج كيك جديد (له أحجام بالإنش) ورقمه أكبر من آخر رقم في قائمة عوض المسموحة، يضيفه للقائمة، ويطلع دائري لين المدير يحدد شكله.
 * ما يلمس المنتجات القديمة ولا الهدايا ولا أي قسم ثاني. ولو ما فيه جديد ما يكتب شي.
 * ينشغل كل ساعة من Cron Jobs في cPanel (الأمر تحت)، أو يدوي.
 *
 * التشغيل:   cd /home/jomawqgx/apps/jomacake-ar && php scripts/joma-ready-auto-new.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 * Cron (كل ساعة):   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-auto-new.php --quiet
 */

$root = '/home/jomawqgx/public_html/jomacake';
$from = null; // للتجربة: --from=ملف.json بدل الـ API
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--from=')) {
        $from = substr($arg, 7);
    } elseif (str_starts_with($arg, '--root=')) {
        $root = rtrim(substr($arg, 7), '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$quiet = in_array('--quiet', $argv, true);

function stop(string $message): void
{
    fwrite(STDERR, '['.date('Y-m-d H:i')."] ❌ {$message} ما تغيّر شي.\n");
    exit(1);
}

$file = $root.'/joma-interactive-mode-v10.json';
$config = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
if (! is_array($config) || ($config['version'] ?? null) !== 1 || ! is_array($config['eligible'] ?? null) || ! $config['eligible']
    || ! in_array($config['mode'] ?? '', ['selected', 'all'], true)) {
    stop('ملف إعداد عوض مو بالشكل المتوقع.');
}
$last = max($config['eligible']);

$rows = [];
if ($from) {
    $rows = json_decode((string) file_get_contents($from), true)['cakes']['data'] ?? [];
} else {
    $app = dirname(__DIR__);
    require $app.'/vendor/autoload.php';
    $laravel = require $app.'/bootstrap/app.php';
    $laravel->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $api = rtrim((string) config('cake_ar.pricing.api_url'), '/');
    $query = ['store_id' => (int) config('shop.store_id', 1), 'per_page' => 60];
    if ($api === '') {
        stop('ما لقيت رابط الـ API في الإعدادات.');
    }
    for ($page = 1; $page <= 60; $page++) {
        $context = stream_context_create(['http' => ['timeout' => 30, 'header' => "Accept: application/json\r\n", 'ignore_errors' => true]]);
        $data = json_decode((string) @file_get_contents($api.'/shop?'.http_build_query($query + ['page' => $page]), false, $context), true);
        $chunk = $data['cakes']['data'] ?? null;
        if (! is_array($chunk)) {
            stop("ما قدرت أقرأ المنتجات من الـ API (صفحة {$page}).");
        }
        $rows = [...$rows, ...$chunk];
        $lastPage = (int) ($data['cakes']['last_page'] ?? 0);
        if (! $chunk || ($lastPage && $page >= $lastPage)) {
            break;
        }
    }
}

$new = [];
foreach ($rows as $row) {
    $id = (int) ($row['id'] ?? 0);
    $active = ($row['is_active'] ?? '1') == '1' && ($row['enabled'] ?? '1') == '1';
    // كيك = له حجم بالإنش (الهدايا والمشروبات ما لها)
    $hasSizes = array_filter($row['variations'] ?? [], fn ($v) => ($v['is_active'] ?? true) && preg_match('/\d+\s*(inch|انش|إنش)/iu', (string) ($v['size']['name'] ?? ''))) !== [];
    if ($id > $last && $active && $hasSizes && ! in_array($id, $config['eligible'], true)) {
        $new[$id] = $id;
    }
}
sort($new);

if (! $new) {
    if (! $quiet) {
        echo "✅ ما فيه منتجات كيك جديدة (آخر رقم في القائمة: {$last}).\n";
    }
    exit(0);
}
$list = implode(',', $new);
if ($dryRun) {
    echo "✅ تجربة بس: بينضاف للصفحة الجديدة (دائري لين يتحدد شكله): {$list}. ما تغيّر شي.\n";
    exit(0);
}

$config['eligible'] = [...$config['eligible'], ...$new];
if (($config['mode'] ?? '') === 'selected') {
    $config['selected'] = [...($config['selected'] ?? []), ...$new];
}
$config['revision'] = (int) ($config['revision'] ?? 0) + 1;
$json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($json === false || json_decode($json, true) === null) {
    stop('تعذّر تجهيز ملف الإعداد الجديد.');
}

// نسخة احتياطية وحدة لكل مرة، ونخلي آخر 5 بس عشان المساحة
$backup = $file.'.before-auto-new-'.date('Ymd-His');
if (! copy($file, $backup)) {
    stop('ما قدرت أسوي نسخة احتياطية (يمكن المساحة مليانة).');
}
$tmp = $file.'.tmp-'.getmypid();
if (file_put_contents($tmp, $json) === false || ! rename($tmp, $file)) {
    @unlink($tmp);
    stop('ما قدرت أكتب ملف الإعداد (يمكن المساحة مليانة).');
}
@chmod($file, fileperms($backup) & 0777);
$old = glob($file.'.before-auto-new-*') ?: [];
sort($old);
foreach (array_slice($old, 0, max(0, count($old) - 5)) as $extra) {
    @unlink($extra);
}

echo '['.date('Y-m-d H:i')."] ✅ انضاف للصفحة الجديدة (دائري لين يتحدد شكله): {$list}\n";
echo "النسخة الاحتياطية: {$backup}\n";
