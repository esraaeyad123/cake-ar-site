<?php

/*
 * طلب المدير: صورة المنتج في الجوال بارتفاع ثابت مثل الكعكة الخاصة (34% من الشاشة، بين 200 و320)،
 * والصورة كاملة في النص، وتبقى فوق وقت النزول. قبل كان ارتفاعها يتغيّر حسب الصورة (لين 80% من الشاشة).
 * في صفحة المنتج الجديدة بس، والكمبيوتر ما يتغيّر.
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-image-height-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-image-height';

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

$newCss = $css."/* {$marker}: الجوال: صورة المنتج بارتفاع ثابت مثل الكعكة الخاصة، وتبقى فوق وقت النزول */\n"
    ."@media (max-width: 759px) {\n"
    ."  .jr-layout[data-a20=\"1\"] .jr-visual { position: sticky; top: 0; z-index: 6; background: var(--jr-bg, #fff); box-shadow: 0 4px 8px -6px rgba(75,21,40,.18); }\n"
    ."  .jr-layout[data-a20=\"1\"] .jr-main-image { display: block; width: 100%; height: clamp(200px, 34vh, 320px); max-height: none; aspect-ratio: auto; object-fit: contain; background: #F7F2F4; border-radius: 16px; }\n"
    ."}\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v='.($v[1] + 1).'"', $html);

if ($dryRun) {
    echo "✅ تجربة بس: التصليح جاهز وينطبق، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-image-height-'.$stamp;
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

echo "✅ تم: صورة المنتج في الجوال بارتفاع ثابت مثل الكعكة الخاصة.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
