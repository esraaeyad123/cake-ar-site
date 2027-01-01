<?php

/*
 * طلب المدير: لما العميل يكتب للذكاء الاصطناعي (الكيبورد مفتوح)، أزرار السابق/التالي وأزرار المشاركة
 * تطلع فوق الكيبورد وتزحم. وقت الكتابة في خانة المحادثة نخفيها، وترجع أول ما يطلع من الخانة.
 * الجوال بس، وصفحة المنتج الجديدة بس. CSS بس.
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-typing-hide';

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
if (! str_contains($css, '.jr-layout[data-a20="1"] .jr-nav')) {
    stop('ما لقيت تصميم صفحة المنتج الجديدة في الملف.');
}

$typing = 'body:has(.jr-layout[data-a20="1"] .jr-ai textarea:focus)';
$newCss = $css."/* {$marker}: وقت الكتابة للذكاء الاصطناعي نخفي السابق/التالي والمشاركة */\n"
    ."@media (max-width: 759px) {\n"
    ."  {$typing} .jr-layout[data-a20=\"1\"] .jr-nav, {$typing} .share-title, {$typing} .share-buttons { display: none !important; }\n"
    ."}\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v='.($v[1] + 1).'"', $html);

if ($dryRun) {
    echo "✅ تجربة بس: التصليح جاهز وينطبق، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-typing-hide-'.$stamp;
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

echo "✅ تم: وقت الكتابة للذكاء تختفي أزرار السابق/التالي والمشاركة، وترجع بعدها.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
