<?php

/*
 * صفحة المنتج الجديدة في jomacake.com (نفس منتجات joma-ready-look-patch.php، الحين 312):
 * كروت المقاسات والطبقات أصغر عشان الأربع مقاسات (لين 10 انش) تبان على شاشة الجوال بدون سحب، مثل الطلب الخاص.
 * تعديل تصميم بس (ملف joma-a20-ready-v1.css).
 * يحتاج قبله: joma-ready-look10-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-look11-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-look11';

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

$htmlFile = $root.'/index-spa-legacy.html';
$cssFile = $root.'/assets/joma-a20-ready-v1.css';
if (! is_file($htmlFile) || ! is_file($cssFile)) {
    stop('شغّلي أول: joma-ready-look-patch.php');
}
$html = file_get_contents($htmlFile);
$css = file_get_contents($cssFile);
if (str_contains($css, $marker) && str_contains($html, 'joma-a20-ready-v1.css?v=13"')) {
    echo "✅ التعديل موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}
if (! str_contains($css, 'a20-ready-look10') || ! preg_match('~joma-a20-ready-v1\.css\?v=([a-z0-9]+)"~', $html, $v)) {
    stop('التعديل اللي قبله مو موجود. شغّلي أول: joma-ready-look10-patch.php');
}
if (str_contains($css, $marker)) {
    stop('التعديل منطبق نص نص. رجّعي من النسخ الاحتياطية وشغّلي من جديد.');
}
if (! preg_match('~\(المنتجات: ([0-9,]+)\)~', $css, $p)) {
    stop('ما لقيت أرقام المنتجات في ملف التصميم.');
}

$rules = '';
foreach (explode(',', $p[1]) as $id) {
    $s = ".jr-layout[data-jr-product=\"{$id}\"]";
    $rules .= "  {$s} .jr-options.jr-illustrated { gap: 8px; }\n"
        ."  {$s} .jr-options.jr-illustrated > .jr-option { width: calc((100% - 24px) / 4); min-width: 76px; padding: 10px 3px; border-radius: 14px; }\n"
        ."  {$s} .jr-options.jr-illustrated .jr-size-art { width: auto; height: 46px; display: flex; align-items: flex-end; justify-content: center; zoom: .8; }\n"
        ."  {$s} .jr-options.jr-illustrated > .jr-option strong { font-size: 13px; }\n"
        ."  {$s} .jr-options.jr-illustrated .a20-people { font-size: 11px; }\n"
        ."  {$s} .jr-options.jr-illustrated > .jr-option > span { font-size: 12.5px; }\n"
        ."  {$s} .jr-options.jr-illustrated .jr-option-price { font-size: 12px; }\n";
}
$newCss = $css."/* {$marker}: كروت المقاسات أصغر عشان الأربع تبان */\n@media (max-width: 759px) {\n{$rules}}\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v=13"', $html);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق (المنتجات: {$p[1]})، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-ready-look11-'.$stamp;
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

echo "✅ تم التعديل (المنتجات: {$p[1]}).\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
