<?php

/*
 * تصليح لـ joma-ready-chat-files-patch.php: الصور الصغيرة ما كانت تطلع بعد ما تختارين صورة،
 * لأن دالة الرسم (C) موجودة بس داخل رسم الصفحة. الحين تنرسل لها.
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-chat-files2-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

$htmlFile = $root.'/index-spa-legacy.html';
$html = is_file($htmlFile) ? file_get_contents($htmlFile) : '';
if (! preg_match('~src="/assets/(joma-interactive[^"?]*\.js)[^"]*a20-ready=(\d+)"~', $html, $m)) {
    stop('ما لقيت رابط ملف المتجر في الصفحة.');
}
$jsFile = $root.'/assets/'.$m[1];
$js = file_get_contents($jsFile);
$fixes = ['function a20FilesRow() {' => 'function a20FilesRow(C) {', 'a20FilesRow() : null' => 'a20FilesRow(C) : null'];
if (substr_count($js, 'function a20FilesRow(C) {') === 1 && substr_count($js, 'a20FilesRow(C) : null') === 1) {
    echo "✅ التصليح موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}
foreach ($fixes as $old => $new) {
    if (substr_count($js, $old) !== 1) {
        stop('ما لقيت مكان التصليح. لازم joma-ready-chat-files-patch.php يكون منطبق.');
    }
}
$newJs = strtr($js, $fixes);
$newHtml = str_replace('a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', $html);

if ($dryRun) {
    echo "✅ تجربة بس: التصليح جاهز وينطبق، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [$jsFile => $jsFile.'.before-chat-files2-'.$stamp, $htmlFile => $htmlFile.'.before-chat-files2-'.$stamp];
foreach ($backups as $file => $backup) {
    if (! copy($file, $backup)) {
        stop('ما قدرت أسوي نسخة احتياطية.');
    }
}
if (file_put_contents($jsFile, $newJs) === false || file_put_contents($htmlFile, $newHtml) === false) {
    foreach ($backups as $file => $backup) {
        copy($backup, $file);
    }
    stop('ما قدرت أكتب الملفات، ورجّعت كل شي مثل ما كان.');
}

echo "✅ تم التصليح.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
