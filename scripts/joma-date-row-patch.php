<?php

/*
 * صف "تاريخ الاستلام" في ملخص jomacake.com:
 *   - نشيل إيموجي 📅 (يطلع "17" في الآيفون) ونحط أيقونة تقويم وردية داخل المربع مثل باقي الأيقونات
 *   - الضغط على الصف يفتح التقويم ويختار التاريخ من نفس المكان
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-date-row-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$file = '/home/jomawqgx/public_html/jomacake/special-order/index.php';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $file = $arg;
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-date-row';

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

// 1) سطر صف التاريخ في الملخص
$old = "/row\('تاريخ الاستلام',\\\$\('delivery-date'\)\?\.value\|\|'—',elem\('span','vis-icon','📅'\)\);/u";
if (preg_match_all($old, $source) !== 1) {
    stop('ما لقيت سطر صف تاريخ الاستلام في الملخص بالشكل المتوقع.');
}
$svg = '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4.5" width="18" height="16.5" rx="3"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/><path d="M8 14h.01M12 14h.01M16 14h.01M8 17.5h.01M12 17.5h.01"/></svg>';
$new = "{ /* a20-date-row: أيقونة تقويم داخل المربع، والضغط على الصف يفتح التقويم */ "
    ."const jomaDateIcon = elem('span','vis-icon joma-date-pick'); jomaDateIcon.innerHTML = '{$svg}'; jomaDateIcon.style.color = '#D4537E'; "
    ."const jomaDateRow = row('تاريخ الاستلام',\$('delivery-date')?.value||'—',jomaDateIcon); "
    ."const jomaDateBox = jomaDateRow instanceof Element ? jomaDateRow : jomaDateIcon.parentElement; "
    ."if (jomaDateBox) { jomaDateBox.classList.add('joma-date-row'); jomaDateBox.style.cursor = 'pointer'; } "
    ."if (!window.jomaDatePickOn) { window.jomaDatePickOn = true; document.addEventListener('click', event => { "
    ."if (!event.target.closest('.joma-date-row')) return; const input = document.getElementById('delivery-date'); if (!input) return; "
    ."try { input.showPicker(); } catch (error) { input.focus(); input.click(); } }); } }";

$patched = preg_replace_callback($old, fn () => $new, $source, 1);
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

$backup = $file.'.before-date-row-'.date('Ymd-His');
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
