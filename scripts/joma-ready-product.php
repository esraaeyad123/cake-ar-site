<?php

/*
 * يشغّل صفحة المنتج الجديدة (مثل 312) على منتج، وبشكله هو بس.
 * - في ملف إعداد عوض (joma-interactive-mode-v10.json): شكل المنتج هو الشكل الوحيد اللي يطلع،
 *   والمنتج ينضاف لقائمة "selected"
 * - في ملف الصفحة: المنتج ينضاف لقائمة A20_PRODUCTS (التصميم والذكاء و AR)
 * يحتاج قبله مرة وحدة: joma-ready-multi-patch.php
 *
 * الأشكال: round (دائري)، heart (قلب)، cone (مخروطي)، sunset (سن ست)، star (نجمة)، dome (قبة)
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-product.php 312 round
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 * منتج جديد مو في قائمة عوض المسموحة (eligible):   نفس الأمر وفي آخره --new
 */

$root = '/home/jomawqgx/public_html/jomacake';
$id = null;
$shape = null;
$shapes = ['round' => 'دائري', 'heart' => 'قلب', 'cone' => 'مخروطي', 'sunset' => 'سن ست', 'star' => 'نجمة', 'dome' => 'قبة'];
foreach (array_slice($argv, 1) as $arg) {
    if (ctype_digit($arg)) {
        $id = (int) $arg;
    } elseif (isset($shapes[$arg])) {
        $shape = $arg;
    } elseif (! str_starts_with($arg, '--')) {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

if (! $id || ! $shape) {
    stop('اكتبي رقم المنتج وشكله، مثل: ... joma-ready-product.php 312 round'."\n".'الأشكال: round دائري، heart قلب، cone مخروطي، sunset سن ست، star نجمة، dome قبة');
}

$configFile = $root.'/joma-interactive-mode-v10.json';
$htmlFile = $root.'/index-spa-legacy.html';
foreach ([$configFile, $htmlFile] as $file) {
    if (! is_file($file)) {
        stop("ما لقيت الملف: {$file}");
    }
}
$html = file_get_contents($htmlFile);
if (! preg_match('~src="/assets/(joma-interactive[^"?]*\.js)[^"]*a20-ready=(\d+)"~', $html, $m)) {
    stop('ما لقيت ملف الصفحة الجديدة في index-spa-legacy.html.');
}
$jsFile = $root.'/assets/'.$m[1];
$js = file_get_contents($jsFile);
$all = str_contains($js, "const A20_PRODUCTS = 'all';");
if (! $all && ! preg_match('~const A20_PRODUCTS = \[([0-9, ]*)\];~', $js, $list)) {
    stop('شغّلي أول (مرة وحدة بس): joma-ready-multi-patch.php');
}

$config = json_decode(file_get_contents($configFile), true);
if (! is_array($config) || ($config['version'] ?? null) !== 1 || ! is_array($config['eligible'] ?? null)) {
    stop('ملف الإعداد مو بالشكل المتوقع (version 1 و eligible).');
}
$addEligible = in_array('--new', $argv, true);
$eligibleAdded = false;
if (! in_array($id, $config['eligible'], true)) {
    if (! $addEligible) {
        stop("المنتج {$id} مو في قائمة المنتجات المسموحة (eligible). لو هو منتج كيك جديد، أضيفي في آخر الأمر: --new");
    }
    $config['eligible'][] = $id;
    $eligibleAdded = true;
}
if (! in_array($config['mode'] ?? '', ['selected', 'all'], true)) {
    stop('الوضع في ملف الإعداد مو "selected"، كلّميني قبل لا نكمل.');
}

$products = $all ? [] : array_values(array_filter(array_map('intval', explode(',', $list[1]))));
$selected = is_array($config['selected'] ?? null) ? $config['selected'] : [];
$profile = is_array($config['profiles'][$id] ?? null) ? $config['profiles'][$id] : [];
$profile = array_merge(['ai' => true, 'references' => true, 'description' => true, 'gallery' => true, 'specs' => true, 'writing' => false], $profile);
$profile['original'] = $shape;
$profile['shapes'] = [$shape];

$sameProfile = ($config['profiles'][$id] ?? null) == $profile && ! $eligibleAdded;
if ($sameProfile && in_array($id, $selected, true) && ($all || in_array($id, $products, true))) {
    echo "✅ المنتج {$id} شغال من قبل بشكل {$shapes[$shape]} بس، ما يحتاج شي.\n";
    exit(0);
}

$config['profiles'] = is_array($config['profiles'] ?? null) ? $config['profiles'] : [];
$config['profiles'][$id] = $profile;
if (! in_array($id, $selected, true)) {
    $config['selected'] = [...$selected, $id];
}
$config['revision'] = (int) ($config['revision'] ?? 0) + 1;
$newConfig = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($newConfig === false || json_decode($newConfig, true) === null) {
    stop('تعذّر تجهيز ملف الإعداد الجديد.');
}

$newJs = $js;
$newHtml = $html;
if (! $all && ! in_array($id, $products, true)) {
    $products[] = $id;
    $newJs = str_replace($list[0], 'const A20_PRODUCTS = ['.implode(', ', $products).'];', $js);
    $newHtml = str_replace('a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', $html);
}

if ($dryRun) {
    echo "✅ تجربة بس: المنتج {$id} بيصير على الصفحة الجديدة بشكل {$shapes[$shape]} بس ".($all ? "" : "(المنتجات: ".implode(',', $products).")")." ما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ($newJs === $js ? [$configFile] : [$configFile, $jsFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-product-'.$id.'-'.$stamp;
    if (! copy($file, $backups[$file])) {
        stop('ما قدرت أسوي نسخة احتياطية.');
    }
}
if (($newJs !== $js && file_put_contents($jsFile, $newJs) === false) || ($newHtml !== $html && file_put_contents($htmlFile, $newHtml) === false) || file_put_contents($configFile, $newConfig) === false) {
    foreach ($backups as $file => $backup) {
        copy($backup, $file);
    }
    stop('ما قدرت أكتب الملفات، ورجّعت كل شي مثل ما كان.');
}

echo "✅ تم: المنتج {$id} على الصفحة الجديدة بشكل {$shapes[$shape]} بس ".($all ? "" : "(المنتجات: ".implode(',', $products).")")."\n";
echo "النسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو احتجتي):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
