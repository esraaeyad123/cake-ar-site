<?php

/*
 * زر AR في كل الخطوات في jomacake.com/special-order (special-order/index.php عند عوض) مثل ar.jomacake.com:
 *   كان يطلع في خطوة الشكل بس. الحين يطلع في الخطوات كلها، والضغط عليه يفتح الكيكة على الطاولة (AR)
 *   لو الجوال يدعم، وإلا يطلع شرح "استخدمي جوال يدعم الواقع المعزز" مثل قبل.
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ar-patch.php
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
$marker = 'a20-ar-all-steps';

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

// 1) زر المساعدة (نسخة زر AR) كان مخفي إلا في خطوة المجسم
$oldHidden = 'help.hidden = !onModelStep || nativeReady;';
if (substr_count($patched, $oldHidden) !== 1) {
    stop('ما لقيت شرط إخفاء زر AR بالشكل المتوقع.');
}
$patched = str_replace($oldHidden, 'help.hidden = nativeReady; // a20-ar-all-steps: يطلع في كل الخطوات مثل ar.jomacake.com', $patched);

// 2) الضغط عليه يفتح AR مباشرة لو الجوال يدعم (قبل الشرح)
$oldClick = "/\n([ \t]*)help\.addEventListener\('click', \(\) => \{/";
if (preg_match_all($oldClick, $patched, $m) !== 1) {
    stop('ما لقيت ضغط زر AR بالشكل المتوقع.');
}
$i = $m[1][0];
$open = "\n{$i}// a20-ar-all-steps: لو الجوال يدعم الواقع المعزز نفتح الكيكة على الطاولة على طول\n"
    ."{$i}help.addEventListener('click', event => {\n"
    ."{$i}  const viewer = document.getElementById('viewer');\n"
    ."{$i}  if (viewer && viewer.canActivateAR) { event.stopImmediatePropagation(); viewer.activateAR(); }\n"
    ."{$i}}, true);";
$patched = preg_replace($oldClick, str_replace(['\\', '$'], ['\\\\', '\\$'], $open)."\n\$1help.addEventListener('click', () => {", $patched, 1);

if (! is_string($patched) || substr_count($patched, $marker) !== 2) {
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

$backup = $file.'.before-ar-'.date('Ymd-His');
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
