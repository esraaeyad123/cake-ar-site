<?php

/*
 * تكملة joma-ready-gap2-patch.php: القياس بأسماء الهيدر ما لقى هيدر الموقع.
 * الحين يدوّر فوق المسار نقطة نقطة على أول شي مو خلفية الصفحة (يعني الهيدر)، أيًّا كان اسمه،
 * ويخلي الفراغ 10 بكسل. والمسار نفسه حشوته من فوق تصير 4 بكسل بدل 15. الهيدر ما ينلمس.
 * يحتاج قبله: joma-ready-gap2-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-gap3-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-gap3';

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
if (! str_contains($js, 'a20-ready-gap2') || ! preg_match('~joma-a20-ready-v1\.css\?v=([a-z0-9]+)"~', $html, $v)) {
    stop('التعديل اللي قبله مو موجود. شغّلي أول: joma-ready-gap2-patch.php');
}
if (str_contains($css, $marker.' ') || str_contains($js, $marker.' ')) {
    stop('التعديل منطبق نص نص. رجّعي من النسخ الاحتياطية وشغّلي من جديد.');
}
if (! preg_match('~\(المنتجات: ([0-9,]+)\)~', $css, $p)) {
    stop('ما لقيت أرقام المنتجات في ملف التصميم.');
}

$from = strpos($js, "/* a20-ready-gap2 */\nsetInterval(() => {\n");
$to = $from === false ? false : strpos($js, "}, 700);\n", $from);
if ($from === false || $to === false) {
    stop('كود الفراغ الثاني مو موجود مثل ما أعرفه. ما عدّلت شي، كلّميني.');
}
$module = "/* {$marker} */\n"
    ."setInterval(() => {\n"
    ."  if (!a20On()) return;\n"
    ."  const crumbs = document.querySelector('.item-detail .breadcrumbs') || document.querySelector('nav[aria-label=\"Breadcrumb\"]');\n"
    ."  if (!crumbs || crumbs.dataset.a20Gap3) return;\n"
    ."  crumbs.style.paddingTop = '4px';\n"
    ."  const top = Math.round(crumbs.getBoundingClientRect().top);\n"
    ."  if (top < 1 || top > innerHeight) return;\n"
    ."  const x = Math.round(innerWidth / 2);\n"
    ."  let bottom = 0;\n"
    ."  for (let y = top - 1; y >= 0; y -= 2) {\n"
    ."    const el = document.elementFromPoint(x, y);\n"
    ."    if (el && el !== document.body && el !== document.documentElement && !el.contains(crumbs)) { bottom = y + 1; break; }\n"
    ."  }\n"
    ."  const gap = top - bottom;\n"
    ."  crumbs.dataset.a20Gap3 = String(gap);\n"
    ."  if (gap > 18 && gap < 300) crumbs.style.marginTop = (parseFloat(getComputedStyle(crumbs).marginTop) || 0) - (gap - 10) + 'px';\n"
    ."}, 700);\n";
$newJs = substr($js, 0, $from).$module.substr($js, $to + strlen("}, 700);\n"));

$newCss = $css."/* {$marker} : الفراغ يتقاس من أول شي فوق المسار (من كود الصفحة) */\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v=17"', $html);
$newHtml = str_replace('a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', $newHtml);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق (المنتجات: {$p[1]})، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-ready-gap3-'.$stamp;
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
