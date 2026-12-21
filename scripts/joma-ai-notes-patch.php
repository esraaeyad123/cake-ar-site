<?php

/*
 * jomacake.com، قسم الوصف بالذكاء: نشيل اللي تحت المحادثة ومو موجود في ar.jomacake.com:
 * 1) رسائل المعلومات مثل "تم توليد الصورة وستُرفق مع الطلب…" (رسائل الخطأ تظل تطلع).
 * 2) قسم "الصور المرجعية" وزر "اختاري صور" (الصور من المربع اللي فوق أو زر + في المحادثة).
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ai-notes-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$file = '/home/jomawqgx/public_html/jomacake/special-order/index.php';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $file = $arg;
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ai-notes';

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

// 1) رسائل "معلومة" تحت المحادثة (مثل: تم توليد الصورة وستُرفق مع الطلب) ما تطلع. رسائل الخطأ تظل تطلع
$old = "  function notifyAi(text, kind = 'info') {\n    aiMessage.textContent = text;";
if (substr_count($patched, $old) !== 1) {
    stop('ما لقيت function notifyAi بالشكل المتوقع.');
}
$patched = str_replace($old, "  function notifyAi(text, kind = 'info') {\n"
    ."    if (kind === 'info') { aiMessage.textContent = ''; aiMessage.className = 'message'; return; } // a20-ai-notes: رسائل المعلومات ما تطلع، الأخطاء بس\n"
    ."    aiMessage.textContent = text;", $patched);

// 2) قسم "الصور المرجعية" وزر "اختاري صور" مخفي (الصور ترفق من المربع اللي فوق أو زر + في المحادثة).
//    مخفي بالشكل بس، عشان زر "إضافة صورة" اللي فوق يقدر يفتح نفس خانة الصور
$anchor = '/(body input\[type="date"\]::-webkit-date-and-time-value\{text-align:center\}\n)/';
if (preg_match_all($anchor, $patched) !== 1) {
    stop('شغّلي أول سكربت خانة التاريخ: joma-date-box-patch.php');
}
if (! str_contains($patched, 'id="ai-thumb"') || ! str_contains($patched, 'id="joma-flow-image"')) {
    stop('ما لقيت قسم الصور المرجعية بالشكل المتوقع.');
}
$hide = '{position:absolute!important;width:1px!important;height:1px!important;margin:-1px!important;padding:0!important;border:0!important;overflow:hidden!important;clip-path:inset(50%)!important;opacity:0!important;pointer-events:none!important;white-space:nowrap!important}';
$css = '/* a20-ai-notes: قسم الصور المرجعية مخفي مثل ar.jomacake.com */'."\n"
    .'html body #joma1195-ai details:has(#ai-thumb),html body #joma1195-ai label.upload:has(#joma-flow-image),html body #joma1195-ai #ai-thumb,html body #joma1195-ai #ai-thumb + .hint'.$hide."\n";
$patched = preg_replace($anchor, '$1'.str_replace(['\\', '$'], ['\\\\', '\\$'], $css), $patched, 1);

if (! is_string($patched) || substr_count($patched, 'a20-ai-notes') !== 2) {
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

$backup = $file.'.before-ai-notes-'.date('Ymd-His');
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
