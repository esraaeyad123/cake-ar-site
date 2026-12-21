<?php

/*
 * تكملة 2 (القياس: 200 مقابل 264 بكسل): jomacake.com: صف الأقسام كان ينط (لسا ~30 بكسل في الآيفون بسبب vh و svh) لتحت في أقسام الوصف والنكهة والتاريخ،
 * لأن مربع "أرفقي الصورة المطلوبة" أطول من مجسم الكيكة. الحين الاثنين بنفس الطول (مثل ar.jomacake.com).
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-top-height3-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$file = '/home/jomawqgx/public_html/jomacake/special-order/index.php';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $file = $arg;
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-top-height3';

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

// القياس: المجسم 200 بكسل، ومربع الصورة 264 بكسل لأن فيه قاعدة أقوى (min-height).
// هنا بقاعدة أقوى منها: نفس الطول، وأقل طول وأكبر طول كلها نفس الرقم.
$anchor = '/(\/\* a20-top-height2:[^\n]*\n[^\n]*\n)/';
if (preg_match_all($anchor, $patched) !== 1) {
    stop('شغّلي أول سكربت: joma-top-height2-patch.php');
}
$h = 'clamp(200px,30svh,300px)';
$sel = 'html body #top-fixed#top-fixed#top-fixed .viewer-wrap.viewer-wrap,html body #top-fixed#top-fixed#top-fixed #attach-view#attach-view#attach-view:not([hidden])';
$css = '/* a20-top-height3: المجسم ومربع الصورة نفس الطول بالضبط (قاعدة أقوى) */'."\n"
    .$sel.'{height:clamp(200px,30vh,300px)!important;min-height:clamp(200px,30vh,300px)!important;max-height:clamp(200px,30vh,300px)!important;'
    .'height:'.$h.'!important;min-height:'.$h.'!important;max-height:'.$h.'!important;box-sizing:border-box!important}'."\n";
$patched = preg_replace($anchor, '$1'.str_replace(['\\', '$'], ['\\\\', '\\$'], $css), $patched, 1);
if (! is_string($patched) || substr_count($patched, 'a20-top-height3') !== 1) {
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

$backup = $file.'.before-top-height3-'.date('Ymd-His');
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
