<?php

/*
 * ألوان صفحة الطلب الخاص في jomacake.com (special-order/index.php عند عوض) مثل ar.jomacake.com:
 *   خلفية وردي فاتح جدًا (#FCF5F7) بدل الأبيض/البيج، ولون الكتابة الأساسي نفس صفحتنا.
 *   ألوان جوماكيك في الهيدر والقائمة ما تتغيّر (التغيير على محتوى الطلب الخاص بس).
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-colors-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 * الرجوع:   السكربت يطبع أمر الرجوع (نسخة احتياطية قبل أي تعديل).
 */

$file = '/home/jomawqgx/public_html/jomacake/special-order/index.php';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $file = $arg;
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-look-colors';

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

// 1) بعد تصميم التبويبات عند عوض (CSS يجي بعده فيغلبه)
$anchor = '/(#tabs \.tab\.done:not\(\.active\) svg\{opacity:\.72\}\n)/';
if (preg_match_all($anchor, $patched) !== 1) {
    stop('ما لقيت تصميم التبويبات بالشكل المتوقع (#tabs .tab.done).');
}
$css = '/* a20-look-colors: ألوان ar.jomacake.com لمحتوى الطلب الخاص (هيدر جوماكيك وقائمته ما تتغيّر) */'."\n"
    .'#top-fixed .viewer-wrap,#top-fixed .spec-bar,#tabs,main,.nav-buttons{--bg:#FCF5F7;--ink:#4B1528;--muted:#8A6B76;--pink:#D4537E;--pink-dark:#993556;--pink-soft:#FBEAF0;--pink-line:#F4C0D1}'."\n"
    .'body:has(#top-fixed .viewer-wrap){background:#FCF5F7!important}'."\n"
    .'#top-fixed .viewer-wrap,#top-fixed .viewer-wrap model-viewer{background-color:#FCF5F7!important}'."\n";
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

$backup = $file.'.before-colors-'.date('Ymd-His');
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
