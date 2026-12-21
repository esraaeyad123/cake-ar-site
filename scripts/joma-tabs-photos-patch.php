<?php

/*
 * فرقين بين jomacake.com و ar.jomacake.com:
 * 1) صف الأقسام (الشكل، الحجم، الوصف، النكهة، التاريخ) ما كان يطلع، الحين يطلع دايمًا.
 * 2) نفس الصورة كانت تنحسب مرتين (2/6) لو انرفعت فوق وبعدين من زر (+) في المحادثة.
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-tabs-photos-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$file = '/home/jomawqgx/public_html/jomacake/special-order/index.php';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $file = $arg;
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-tabs-photos';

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

// 1) صف الأقسام (الشكل، الحجم، الوصف، النكهة، التاريخ) يطلع دايمًا مثل ar.jomacake.com
$anchor = '/(body input\[type="date"\]::-webkit-date-and-time-value\{text-align:center\}\n)/';
if (preg_match_all($anchor, $patched) !== 1) {
    stop('شغّلي أول سكربت خانة التاريخ: joma-date-box-patch.php');
}
$css = '/* a20-tabs-photos: صف الأقسام ظاهر دايمًا مثل ar.jomacake.com */'."\n"
    .'html body #tabs,html body #tabs[hidden]{display:grid!important;visibility:visible!important;opacity:1!important;height:auto!important;max-height:none!important;overflow:visible!important;clip-path:none!important;transform:none!important}'."\n";
$patched = preg_replace($anchor, '$1'.str_replace(['\\', '$'], ['\\\\', '\\$'], $css), $patched, 1);

// 2) نفس الصورة ما تنحسب مرتين (لو انرفعت فوق وبعدين من زر + في المحادثة)
$push = '      list.push({file, url: URL.createObjectURL(file)});';
if (! is_string($patched) || substr_count($patched, $push) !== 1) {
    stop('ما لقيت سطر إضافة الصور (list.push) بالشكل المتوقع.');
}
$same = '      if ([...refs,...chatFiles].some(item=>item.file.name===file.name&&item.file.size===file.size&&item.file.type===file.type)) continue; // a20-tabs-photos: نفس الصورة ما تنحسب مرتين'."\n";
$patched = str_replace($push, $same.$push, $patched);

if (substr_count($patched, 'a20-tabs-photos') !== 2) {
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

$backup = $file.'.before-tabs-photos-'.date('Ymd-His');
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
