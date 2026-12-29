<?php

/*
 * بدل الدمج (طلع باهت وبهالة بيضاء): صورة المنتج تعبّي المربع كامل بنفس الارتفاع الثابت (زوم خفيف
 * يشيل الأطراف الزايدة)، بدون دمج الحواف. الجوال يعبّي المربع، والكمبيوتر بس يشيل الدمج.
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-image-cover';

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

$htmlFile = $root.'/index-spa-legacy.html';
$cssFile = $root.'/assets/joma-a20-ready-v1.css';
$html = is_file($htmlFile) ? file_get_contents($htmlFile) : '';
if (! is_file($cssFile) || ! preg_match('~joma-a20-ready-v1\.css\?v=(\d+)"~', $html, $v)) {
    stop('ما لقيت ملف التصميم joma-a20-ready-v1.css أو رقم نسخته.');
}
$css = file_get_contents($cssFile);
if (str_contains($css, $marker)) {
    echo "✅ التصليح موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}
if (! str_contains($css, 'a20-ready-image-height')) {
    stop('لازم joma-ready-image-height-patch.php يكون منطبق أول.');
}

$newCss = $css."/* {$marker}: صورة المنتج تعبّي المربع كامل، بدون دمج الحواف */\n"
    .'.jr-layout[data-a20="1"] .jr-main-image { -webkit-mask-image: none; mask-image: none; }'."\n"
    ."@media (max-width: 759px) {\n"
    .'  .jr-layout[data-a20="1"] .jr-main-image { width: 100%; max-width: none; margin-inline: 0; transform: none; object-fit: cover; object-position: center; border-radius: 16px; }'."\n"
    .'  .jr-layout[data-a20="1"] .a20-ar { left: 10px; bottom: 10px; }'."\n"
    ."}\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v='.($v[1] + 1).'"', $html);

if ($dryRun) {
    echo "✅ تجربة بس: التصليح جاهز وينطبق، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-image-cover-'.$stamp;
    if (! copy($file, $backups[$file])) {
        stop('ما قدرت أسوي نسخة احتياطية.');
    }
}
if (file_put_contents($cssFile, $newCss) === false || file_put_contents($htmlFile, $newHtml) === false) {
    foreach ($backups as $file => $backup) {
        copy($backup, $file);
    }
    stop('ما قدرت أكتب الملفات، ورجّعت كل شي مثل ما كان.');
}

echo "✅ تم: صورة المنتج تعبّي المربع كامل.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
