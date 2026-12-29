<?php

/*
 * تصليح joma-ready-image-blend-patch.php (ملاحظات المدير):
 *  - الدمج كان على عرض المربع كامل، والصورة في النص، فحواف الصورة نفسها ما اندمجت.
 *    الحين عنصر الصورة بعرض الصورة نفسها، والحواف الأربع تختفي بالتدريج (جوال وكمبيوتر)
 *  - زر الـ AR كان فوق الصورة، فنوديه أقصى اليسار، والزوم أخف (1.08)
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-image-blend2';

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
if (! str_contains($css, 'a20-ready-image-blend')) {
    stop('لازم joma-ready-image-blend-patch.php يكون منطبق أول.');
}

$newCss = $css."/* {$marker}: حواف صورة المنتج نفسها تندمج مع الخلفية، وزر AR على اليسار */\n"
    .'.jr-layout[data-a20="1"] .jr-main-image { -webkit-mask-image: linear-gradient(to right, transparent 0, #000 12%, #000 88%, transparent 100%), linear-gradient(to bottom, transparent 0, #000 7%, #000 93%, transparent 100%); -webkit-mask-composite: source-in; mask-image: linear-gradient(to right, transparent 0, #000 12%, #000 88%, transparent 100%), linear-gradient(to bottom, transparent 0, #000 7%, #000 93%, transparent 100%); mask-composite: intersect; }'."\n"
    ."@media (max-width: 759px) {\n"
    .'  .jr-layout[data-a20="1"] .jr-main-image { width: auto; max-width: 100%; margin-inline: auto; transform: scale(1.08); }'."\n"
    .'  .jr-layout[data-a20="1"] :has(> .jr-main-image) { background: transparent; }'."\n"
    .'  .jr-layout[data-a20="1"] .a20-ar { left: 4px; bottom: 6px; }'."\n"
    ."}\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v='.($v[1] + 1).'"', $html);

if ($dryRun) {
    echo "✅ تجربة بس: التصليح جاهز وينطبق، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-image-blend2-'.$stamp;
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

echo "✅ تم: حواف صورة المنتج تندمج، وزر AR على اليسار.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
