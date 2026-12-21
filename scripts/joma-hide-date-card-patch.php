<?php

/*
 * مربع "تاريخ الاستلام" المنفصل تحت الملخص في jomacake.com: نخفيه (التاريخ صار ينختار من صف الملخص)
 * الخانة نفسها تظل موجودة (مخفية عن العين) عشان التقويم يفتح منها والطلب ياخذ التاريخ منها.
 * يحتاج قبله: joma-date-row-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-hide-date-card-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$file = '/home/jomawqgx/public_html/jomacake/special-order/index.php';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $file = $arg;
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-hide-date-card';

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي في الملف.\n");
    exit(1);
}

if (! is_file($file) || ! is_readable($file)) {
    stop("ما لقيت الملف: {$file}");
}
$source = file_get_contents($file);
if (str_contains($source, $marker)) {
    echo "✅ التعديل موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}
$patched = $source;
$notes = [];

// 1) لازم التاريخ يكون ينفتح من الملخص قبل ما نخفي المربع
if (! str_contains($patched, 'a20-date-row')) {
    stop('شغّلي أول سكربت صف التاريخ: joma-date-row-patch.php');
}
if (! str_contains($patched, 'id="joma-a1328-delivery"')) {
    stop('ما لقيت مربع التاريخ (joma-a1328-delivery).');
}
// 2) بعد سطر كروت الأشكال (لازم سكربت قسم الشكل يكون انطبق)
$anchor = '/(html body #shape-cards \.shape-card\.active\{[^}\n]*\}\n)/';
if (preg_match_all($anchor, $patched) !== 1) {
    stop('شغّلي أول سكربت قسم الشكل: joma-shape-step-patch.php');
}
// مخفي عن العين بس مو display:none، عشان التقويم يقدر ينفتح من الخانة
$css = '/* a20-hide-date-card: التاريخ ينختار من صف الملخص، فنخفي المربع المنفصل تحت */'."\n"
    .'html body #joma-a1328-delivery{position:fixed!important;bottom:0!important;left:50%!important;width:1px!important;height:1px!important;margin:0!important;padding:0!important;border:0!important;overflow:hidden!important;opacity:0!important;pointer-events:none!important;clip-path:inset(50%)!important}'."\n"
    .'html body .joma-date-row .joma-date-pick{box-shadow:inset 0 0 0 1.5px #F4C0D1}'."\n";
$patched = preg_replace($anchor, '$1'.str_replace(['\\', '$'], ['\\\\', '\\$'], $css), $patched, 1);

if (! is_string($patched) || substr_count($patched, $marker) !== 1) {
    stop('صار خطأ وقت تجهيز التعديل.');
}

// 3) لو فيه CSP hash ثابت لسكربت أو ستايل تغيّر، نحدّثه عشان المتصفح ما يوقفه
foreach (['script', 'style'] as $tag) {
    $re = "#<{$tag}\\b[^>]*>(.*?)</{$tag}>#s";
    if (preg_match_all($re, $source, $old) && preg_match_all($re, $patched, $new) && count($old[1]) === count($new[1])) {
        foreach ($old[1] as $k => $body) {
            if ($body === $new[1][$k]) {
                continue;
            }
            $oldHash = 'sha256-'.base64_encode(hash('sha256', $body, true));
            $newHash = 'sha256-'.base64_encode(hash('sha256', $new[1][$k], true));
            $count = substr_count($patched, $oldHash);
            if ($count > 0) {
                $patched = str_replace($oldHash, $newHash, $patched);
                $notes[] = "حدّثت CSP hash ({$tag}، {$count} مكان).";
            }
        }
    }
}

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق على الملف، وما تغيّر شي.\n";
    foreach ($notes as $note) {
        echo "   {$note}\n";
    }
    exit(0);
}

$backup = $file.'.before-hide-date-card-'.date('Ymd-His');
if (! copy($file, $backup)) {
    stop('ما قدرت أسوي نسخة احتياطية.');
}
if (file_put_contents($file, $patched, LOCK_EX) === false) {
    copy($backup, $file);
    stop('ما قدرت أكتب الملف، ورجّعت النسخة الأصلية.');
}

$lint = shell_exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file).' 2>&1');
if (! is_string($lint) || ! str_contains($lint, 'No syntax errors')) {
    copy($backup, $file);
    stop("فحص PHP فشل، ورجّعت النسخة الأصلية:\n".trim((string) $lint));
}

echo "✅ تم التعديل.\n";
foreach ($notes as $note) {
    echo "   {$note}\n";
}
echo "النسخة الاحتياطية: {$backup}\n";
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  cp ".escapeshellarg($backup).' '.escapeshellarg($file)."\n";
