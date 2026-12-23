<?php

/*
 * صفحة المنتج الجديدة في jomacake.com (نفس منتجات joma-ready-look-patch.php، الحين 312):
 * الفراغ بين الهيدر والمسار (الرئيسية > المتجر > …) يقصر. الصفحة تقيس الفراغ بنفسها وتخليه 10 بكسل،
 * والهيدر نفسه ما ينلمس.
 * يحتاج قبله: joma-ready-look12-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-gap-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-gap';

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
if (! preg_match('~src="/assets/(joma-interactive[^"?]*\.js)[^"]*a20-ready=(\d+)"~', $html, $m)) {
    stop('ما لقيت ملف الصفحة الجديدة في index-spa-legacy.html.');
}
$jsFile = $root.'/assets/'.$m[1];
$js = file_get_contents($jsFile);

if (str_contains($css, $marker) && str_contains($js, $marker)) {
    echo "✅ التعديل موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}
if (! str_contains($css, 'a20-ready-look12') || ! str_contains($js, 'a20-ready-look12') || ! preg_match('~joma-a20-ready-v1\.css\?v=([a-z0-9]+)"~', $html, $v)) {
    stop('التعديل اللي قبله مو موجود. شغّلي أول: joma-ready-look12-patch.php');
}
if (str_contains($css, $marker) || str_contains($js, $marker)) {
    stop('التعديل منطبق نص نص. رجّعي من النسخ الاحتياطية وشغّلي من جديد.');
}
if (! preg_match('~\(المنتجات: ([0-9,]+)\)~', $css, $p)) {
    stop('ما لقيت أرقام المنتجات في ملف التصميم.');
}

$anchor = "/* a20-ready-chat */\n";
if (substr_count($js, $anchor) !== 1) {
    stop('كود الصفحة متغيّر عن اللي أعرفه. ما عدّلت شي، كلّميني.');
}
// يقيس أسفل الهيدر الثابت وبداية المسار، ويسحب المسار لفوق لين يبقى 10 بكسل
$module = "/* {$marker} */\n"
    ."setInterval(() => {\n"
    ."  if (!a20On() || window.scrollY > 40) return;\n"
    ."  const crumbs = document.querySelector('.item-detail .breadcrumbs');\n"
    ."  if (!crumbs || crumbs.dataset.a20Gap) return;\n"
    ."  let bottom = 0;\n"
    ."  document.querySelectorAll('header, nav, [class*=\"header\"], [class*=\"app-bar\"], [class*=\"topbar\"]').forEach(el => {\n"
    ."    if (el.closest('.item-detail')) return;\n"
    ."    const pos = getComputedStyle(el).position;\n"
    ."    const box = el.getBoundingClientRect();\n"
    ."    if ((pos === 'fixed' || pos === 'sticky') && box.top <= 1 && box.height > 0 && box.height < 260) bottom = Math.max(bottom, box.bottom);\n"
    ."  });\n"
    ."  const gap = crumbs.getBoundingClientRect().top - bottom;\n"
    ."  crumbs.dataset.a20Gap = String(Math.round(gap));\n"
    ."  if (bottom > 0 && gap > 18 && gap < 200) crumbs.style.marginTop = (parseFloat(getComputedStyle(crumbs).marginTop) || 0) - (gap - 10) + 'px';\n"
    ."}, 700);\n";
$newJs = str_replace($anchor, $module.$anchor, $js);

$newCss = $css."/* {$marker}: فراغ أقل بين الهيدر والمسار (من كود الصفحة) */\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v=15"', $html);
$newHtml = str_replace('a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', $newHtml);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق (المنتجات: {$p[1]})، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-ready-gap-'.$stamp;
    if (! copy($file, $backups[$file])) {
        stop('ما قدرت أسوي نسخة احتياطية.');
    }
}
if (file_put_contents($jsFile, $newJs) === false || file_put_contents($cssFile, $newCss) === false || file_put_contents($htmlFile, $newHtml) === false) {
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
