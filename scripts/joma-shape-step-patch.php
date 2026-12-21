<?php

/*
 * قسم الشكل في jomacake.com مثل ar.jomacake.com:
 *   - شريط المواصفات (الطبقات، الحجم، الأشخاص، الأدوار) يطلع من أول قسم (كان مخفي في قسم الشكل)
 *   - الشريط مسطّح بعرض الصفحة بدون ظل (مثل صفحتنا)
 *   - كروت الأشكال حولها إطار وردي خفيف
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-shape-step-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$file = '/home/jomawqgx/public_html/jomacake/special-order/index.php';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $file = $arg;
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-shape-step';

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

// 1) بعد سطر خانة التاريخ (لازم سكربت التاريخ يكون انطبق)
$anchor = '/(body input\[type="date"\]::-webkit-date-and-time-value\{text-align:center\}\n)/';
if (preg_match_all($anchor, $patched) !== 1) {
    stop('شغّلي أول سكربت خانة التاريخ: joma-date-box-patch.php');
}
$css = '/* a20-shape-step: قسم الشكل مثل ar.jomacake.com (شريط المواصفات ظاهر، مسطّح، وكروت بإطار وردي) */'."\n"
    .'html body.step-shape #top-fixed .spec-bar{display:flex!important}'."\n"
    .'html body #top-fixed .spec-bar{margin:0!important;border-radius:0!important;box-shadow:none!important;border:0!important;border-top:1px solid #F3E3E9!important;background:#FCF5F7!important}'."\n"
    .'html body #top-fixed .spec-bar .specs{box-shadow:none!important;border:0!important;background:#FAF5F7!important;border-radius:14px!important}'."\n"
    .'html body #shape-cards .shape-card{border:1.5px solid #F1DDE5!important;background:#FCF5F7!important;box-shadow:none!important}'."\n"
    .'html body #shape-cards .shape-card.active{border-color:#F4C0D1!important;background:#FBEAF0!important}'."\n";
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

$backup = $file.'.before-shape-step-'.date('Ymd-His');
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
