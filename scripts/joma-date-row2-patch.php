<?php

/*
 * تصليح صف تاريخ الاستلام في الآيفون: سفاري ما يفتح التقويم من كود، لازم الضغطة تكون على خانة التاريخ نفسها.
 * فنحط خانة تاريخ شفافة فوق الصف كامل: الضغطة تفتح التقويم مباشرة، والتاريخ ينسخ للخانة الأصلية (اللي يقراها الطلب).
 * يحتاج قبله: joma-date-row-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-date-row2-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$file = '/home/jomawqgx/public_html/jomacake/special-order/index.php';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $file = $arg;
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-date-row2';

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

// 1) الجزء اللي يفتح التقويم بالكود (ما يشتغل في الآيفون)
$old = "if (!window.jomaDatePickOn) { window.jomaDatePickOn = true; document.addEventListener('click', event => { "
    ."if (!event.target.closest('.joma-date-row')) return; const input = document.getElementById('delivery-date'); if (!input) return; "
    ."try { input.showPicker(); } catch (error) { input.focus(); input.click(); } }); } }";
if (substr_count($source, $old) !== 1) {
    stop('ما لقيت كود صف التاريخ (شغّلي أول joma-date-row-patch.php).');
}
$new = "/* a20-date-row2: خانة تاريخ شفافة فوق الصف (الآيفون يفتح التقويم بس لو الضغطة على الخانة نفسها) */ "
    ."const jomaRealDate = document.getElementById('delivery-date'); "
    ."if (jomaDateBox && jomaRealDate) { jomaDateBox.style.position = 'relative'; "
    ."const pick = document.createElement('input'); pick.type = 'date'; pick.className = 'joma-date-overlay'; pick.setAttribute('aria-label','تاريخ الاستلام'); "
    ."pick.min = jomaRealDate.min; pick.max = jomaRealDate.max; pick.value = jomaRealDate.value; "
    ."pick.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;opacity:0;z-index:3;cursor:pointer;font-size:16px;border:0;margin:0;padding:0;-webkit-appearance:none;appearance:none;background:transparent;color:transparent'; "
    ."const copy = () => { jomaRealDate.value = pick.value; }; "
    ."const done = () => { copy(); jomaRealDate.dispatchEvent(new Event('input',{bubbles:true})); jomaRealDate.dispatchEvent(new Event('change',{bubbles:true})); }; "
    ."pick.addEventListener('input', copy); pick.addEventListener('change', () => { copy(); if (document.activeElement !== pick) done(); }); pick.addEventListener('blur', done); "
    ."jomaDateBox.append(pick); } }";
$patched = str_replace($old, $new, $source);
if (! str_contains($patched, $marker)) {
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

$backup = $file.'.before-date-row2-'.date('Ymd-His');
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
