<?php

/*
 * صفحة المنتج الجديدة في jomacake.com (نفس منتجات joma-ready-look-patch.php، الحين 312): تكملة ثالثة
 * مثل ar.jomacake.com في الجوال:
 * - زر السابق والتالي داخل الصفحة (مو ثابتين تحت ويغطون المحتوى)، بنفس حجمهم في صفحتنا
 * - الصورة بعرض الصفحة وبحجمها الحقيقي (مثل صفحة المنتج القديمة)، ومو ثابتة فوق
 * - بدون زر المفضلة الفاضي على الصورة
 * - الخطوط بنفس أحجام صفحتنا (المواصفات، التبويبات، العناوين، الخيارات، المحادثة)
 * تعديل تصميم بس (ملف joma-a20-ready-v1.css)، والهيدر والفوتر ما ينلمسون.
 * يحتاج قبله: joma-ready-look4-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-look4-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-look4';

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
if (str_contains($css, $marker) && str_contains($html, 'joma-a20-ready-v1.css?v=4"')) {
    echo "✅ التعديل موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}
if (! str_contains($css, 'a20-ready-look3') || ! preg_match('~joma-a20-ready-v1\.css\?v=([a-z0-9]+)"~', $html, $v)) {
    stop('التعديل الثالث مو موجود. شغّلي أول: joma-ready-look3-patch.php');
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
    $rules .= "  {$s} { padding-bottom: calc(18px + var(--jr-nav-floor, 0px) + env(safe-area-inset-bottom)); }\n"
        ."  {$s} .jr-nav { position: static; inset: auto; z-index: auto; padding: 0; margin: 20px 0 6px; background: none; border: 0; box-shadow: none; }\n"
        ."  {$s} .jr-nav button { min-height: 49px; font-size: 15px; border-radius: 30px; }\n"
        ."  {$s} .jr-visual { position: relative; top: auto; z-index: auto; box-shadow: none; }\n"
        ."  {$s} .jr-main-image { width: 100%; height: auto; max-height: 80vh; aspect-ratio: auto; object-fit: contain; background: transparent; border-radius: 16px; }\n"
        ."  {$s} .jr-favorite { display: none; }\n"
        ."  {$s} .jr-specs { gap: 4px; }\n"
        ."  {$s} .jr-specs li { font-size: 14px; gap: 4px; }\n"
        ."  {$s} .jr-tabs button { font-size: 12.5px; min-height: 70px; }\n"
        ."  {$s} .jr-panel-title, {$s} .jr-title, {$s} .jr-writing span { font-size: 15px; }\n"
        ."  {$s} .jr-hint { font-size: 14px; }\n"
        ."  {$s} .jr-options > .jr-option, {$s} .jr-shape-grid .jr-shape { font-size: 14px; }\n"
        ."  {$s} .jr-food .jr-option { font-size: 13px; }\n"
        ."  {$s} .jr-heading h1 { font-size: 17px; }\n"
        ."  {$s} .jr-ai textarea { font-size: 15px; }\n"
        ."  {$s} .jr-ai .jr-ai-send, {$s} .jr-ai .jr-ai-upload { font-size: 14px; }\n";
}
$newCss = $css."/* {$marker}: الجوال: السابق والتالي داخل الصفحة، بدون المفضلة، وخطوط مثل صفحتنا */\n@media (max-width: 759px) {\n{$rules}}\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v=4"', $html);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق (المنتجات: {$p[1]})، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-ready-look4-'.$stamp;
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
