<?php

/*
 * صفحة المنتج الجديدة في jomacake.com: تجهيز لأكثر من منتج (مرة وحدة بس).
 * كل التعديلات (التصميم، الذكاء، AR) كانت مربوطة برقم 312 بالاسم. بعد هذا السكربت تصير مربوطة بقائمة
 * وحدة (A20_PRODUCTS)، فإضافة منتج جديد تصير بسكربت joma-ready-product.php بس.
 * ما يغيّر شكل 312 ولا أي شي في الصفحة.
 * يحتاج قبله: joma-ready-ar3d3-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-multi-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-multi';

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

$htmlFile = $root.'/index-spa-legacy.html';
$cssFile = $root.'/assets/joma-a20-ready-v1.css';
if (! is_file($htmlFile) || ! is_file($cssFile)) {
    stop('شغّلي أول: joma-ready-look-patch.php');
}
$html = file_get_contents($htmlFile);
$css = file_get_contents($cssFile);
if (! preg_match('~src="/assets/(joma-interactive[^"?]*\.js)[^"]*a20-ready=(\d+)"~', $html, $m)) {
    stop('ما لقيت ملف الصفحة الجديدة في index-spa-legacy.html.');
}
$jsFile = $root.'/assets/'.$m[1];
$js = file_get_contents($jsFile);

if (str_contains($css, $marker) && str_contains($js, $marker)) {
    echo "✅ التعديل موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}
if (! str_contains($css, 'a20-ready-ar3d3') || ! preg_match('~joma-a20-ready-v1\.css\?v=([a-z0-9]+)"~', $html, $v)) {
    stop('التعديل اللي قبله مو موجود. شغّلي أول: joma-ready-ar3d3-patch.php');
}
if (str_contains($css, $marker) || str_contains($js, $marker)) {
    stop('التعديل منطبق نص نص. رجّعي من النسخ الاحتياطية وشغّلي من جديد.');
}
if (! preg_match('~\(المنتجات: ([0-9,]+)\)~', $css, $p)) {
    stop('ما لقيت أرقام المنتجات في ملف التصميم.');
}

$edits = [
    "const a20On = () => [312].includes(Number(j.value?.id));"
        => "/* {$marker} */ const A20_PRODUCTS = [312];\nconst a20On = () => A20_PRODUCTS.includes(Number(j.value?.id));",
    "  const a20 = [312].includes(Number(product.id));"
        => "  const a20 = A20_PRODUCTS.includes(Number(product.id));",
    "'data-jr-product': String(product.id), class: 'jr-layout',"
        => "'data-jr-product': String(product.id), 'data-a20': a20 ? '1' : null, class: 'jr-layout',",
];
$newJs = $js;
foreach ($edits as $from => $to) {
    if (substr_count($newJs, $from) !== 1) {
        stop('كود الصفحة متغيّر عن اللي أعرفه (أكثر من منتج). ما عدّلت شي، كلّميني.');
    }
    $newJs = str_replace($from, $to, $newJs);
}

$count = substr_count($css, '.jr-layout[data-jr-product="312"]');
if ($count < 50) {
    stop('ملف التصميم متغيّر عن اللي أعرفه. ما عدّلت شي، كلّميني.');
}
$newCss = str_replace('.jr-layout[data-jr-product="312"]', '.jr-layout[data-a20="1"]', $css)."/* {$marker}: كل التصميم مربوط بقائمة المنتجات بدل 312 ({$count} قاعدة) */\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v=25"', $html);
$newHtml = str_replace('a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', $newHtml);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق (المنتجات: {$p[1]})، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-ready-multi-'.$stamp;
    if (! copy($file, $backups[$file])) {
        stop('ما قدرت أسوي نسخة احتياطية.');
    }
}
if (file_put_contents($jsFile, $newJs) === false || file_put_contents($cssFile, $newCss) === false || file_put_contents($htmlFile, $newHtml) === false) {
    foreach ($backups as $file => $backup) {
        copy($backup, $file);
    }
    stop('ما قدرت أكتب الملفات، ورجّعت كل شي مثل ما كان.');
}

echo "✅ تم التعديل (المنتجات: {$p[1]}).\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
