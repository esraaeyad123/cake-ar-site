<?php

/*
 * صفحة المنتج الجديدة في jomacake.com (نفس منتجات joma-ready-look-patch.php، الحين 312): تكملة ثانية
 * - في الجوال: الصورة الثابتة فوق أصغر، والمواصفات في سطر واحد، وزر المفضلة أصغر
 * تعديل تصميم بس (ملف joma-a20-ready-v1.css)، والهيدر والفوتر ما ينلمسون.
 * يحتاج قبله: joma-ready-look-patch.php و joma-ready-look2-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-look3-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-look3';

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
if (str_contains($css, $marker) && str_contains($html, 'joma-a20-ready-v1.css?v=3"')) {
    echo "✅ التعديل موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}
if (! str_contains($css, 'a20-ready-look2') || substr_count($html, 'joma-a20-ready-v1.css?v=2"') !== 1) {
    stop('التعديل الثاني مو موجود. شغّلي أول: joma-ready-look2-patch.php');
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
    $rules .= "  {$s} .jr-main-image { height: clamp(150px, 25vh, 230px); }\n"
        ."  {$s} .jr-specs { flex-wrap: nowrap; justify-content: space-around; gap: 6px; padding: 7px 6px; overflow-x: auto; scrollbar-width: none; }\n"
        ."  {$s} .jr-specs li { font-size: 12px; gap: 3px; }\n"
        ."  {$s} .jr-favorite { width: 36px; height: 36px; border-radius: 11px; bottom: 8px; left: 8px; }\n";
}
$newCss = $css."/* {$marker}: الجوال: صورة أصغر والمواصفات في سطر واحد */\n@media (max-width: 759px) {\n{$rules}}\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v=2"', 'joma-a20-ready-v1.css?v=3"', $html);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق (المنتجات: {$p[1]})، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-ready-look3-'.$stamp;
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
