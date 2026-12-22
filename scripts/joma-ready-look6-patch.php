<?php

/*
 * صفحة المنتج الجديدة في jomacake.com (نفس منتجات joma-ready-look-patch.php، الحين 312): تكملة خامسة
 * في الجوال بنفس مقاسات ar.jomacake.com:
 * - التبويبات: شريط بعرض الصفحة بدون إطار، كلام أصغر ورمادي (المختار غامق)، وأيقونات أكبر
 * - المواصفات تحت الصورة: نفس حجم وسماكة صفحتنا، وأيقوناتها أكبر
 * - الرقم التسلسلي: صغير ولونه وردي غامق مثل صفحتنا
 * تعديل تصميم بس (ملف joma-a20-ready-v1.css)، والهيدر والفوتر ما ينلمسون.
 * يحتاج قبله: joma-ready-look5-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-look6-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-look6';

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
if (str_contains($css, $marker) && str_contains($html, 'joma-a20-ready-v1.css?v=6"')) {
    echo "✅ التعديل موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}
if (! str_contains($css, 'a20-ready-look5') || ! preg_match('~joma-a20-ready-v1\.css\?v=([a-z0-9]+)"~', $html, $v)) {
    stop('التعديل الخامس مو موجود. شغّلي أول: joma-ready-look5-patch.php');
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
    $rules .= "  {$s} .jr-tabs { border-radius: 0; border-left: 0; border-right: 0; margin-inline: -10px; }\n"
        ."  {$s} .jr-tabs > button { font-size: 11px; font-weight: 700; color: var(--jr-muted); line-height: 1.35; gap: 4px; min-height: 0; padding: 9px 2px 8px; }\n"
        ."  {$s} .jr-tabs > button[aria-current=\"step\"] { color: var(--jr-ink, #4B1528); font-weight: 800; }\n"
        ."  {$s} .jr-tabs .jr-reference-icon svg { width: 30px; height: 30px; }\n"
        ."  {$s} .jr-specs li { font-size: 13px; font-weight: 800; }\n"
        ."  {$s} .jr-specs .jr-reference-icon svg { width: 20px; height: 20px; }\n"
        ."  {$s} .jr-heading h1 { font-size: 13px; font-weight: 600; color: #9A3556; }\n";
}
$newCss = $css."/* {$marker}: التبويبات والمواصفات والرقم التسلسلي مثل صفحتنا */\n@media (max-width: 759px) {\n{$rules}}\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v=6"', $html);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق (المنتجات: {$p[1]})، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-ready-look6-'.$stamp;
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
