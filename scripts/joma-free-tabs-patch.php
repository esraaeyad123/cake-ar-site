<?php

/*
 * التنقل الحر بين أقسام الطلب الخاص في jomacake.com (طلب المدير):
 * الزبون يقدر يروح للنكهة والحشوة والتاريخ قبل ما يرفق صورة أو يولّد.
 * الشرط الوحيد يظل: ما ينرسل الطلب إلا بعد ما تكتمل التفاصيل (الصورة تنطلب وقت الإرسال).
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-free-tabs-patch.php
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
$marker = 'a20-free-tabs';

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
    echo "✅ التصليح موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}

// 1) القفل: go() يرجّع الزبون للوصف لو ما فيه صورة
$old = "/const photoMissing = requestedTab > descriptionTab &&\s*!window\.dispatchEvent\(new Event\('joma:validate-description-photo',\{cancelable:true\}\)\);/";
if (preg_match_all($old, $source) !== 1) {
    stop('ما لقيت قفل التنقل (photoMissing) بالشكل المتوقع.');
}
// 2) نتأكد إن الإرسال لسا يطلب الصورة قبل ما نشيل القفل
if (substr_count($source, 'showOrderPhotoError()') < 1) {
    stop('ما لقيت فحص الصورة وقت الإرسال (showOrderPhotoError)، فما شلت القفل.');
}

$patched = preg_replace($old, "const photoMissing = false; // a20-free-tabs: تنقل حر بين الأقسام، والصورة تنطلب وقت الإرسال", $source, 1);
if (! is_string($patched) || ! str_contains($patched, $marker)) {
    stop('صار خطأ وقت تجهيز التعديل.');
}

// 3) لو فيه CSP hash ثابت للسكربت، نحدّثه عشان المتصفح ما يوقف السكربت بعد التعديل
$hashNotes = [];
if (preg_match_all('#<script\b[^>]*>(.*?)</script>#s', $source, $oldScripts) && preg_match_all('#<script\b[^>]*>(.*?)</script>#s', $patched, $newScripts)
    && count($oldScripts[1]) === count($newScripts[1])) {
    foreach ($oldScripts[1] as $i => $body) {
        if ($body === $newScripts[1][$i]) {
            continue;
        }
        $oldHash = 'sha256-'.base64_encode(hash('sha256', $body, true));
        $newHash = 'sha256-'.base64_encode(hash('sha256', $newScripts[1][$i], true));
        $count = substr_count($patched, $oldHash);
        if ($count > 0) {
            $patched = str_replace($oldHash, $newHash, $patched);
            $hashNotes[] = "حدّثت CSP hash للسكربت ({$count} مكان).";
        }
    }
}

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق على الملف، وما تغيّر شي.\n";
    foreach ($hashNotes as $note) {
        echo "   {$note}\n";
    }
    exit(0);
}

$backup = $file.'.before-free-tabs-'.date('Ymd-His');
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
foreach ($hashNotes as $note) {
    echo "   {$note}\n";
}
echo "النسخة الاحتياطية: {$backup}\n";
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  cp ".escapeshellarg($backup).' '.escapeshellarg($file)."\n";
