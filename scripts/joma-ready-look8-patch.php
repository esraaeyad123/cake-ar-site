<?php

/*
 * صفحة المنتج الجديدة في jomacake.com (نفس منتجات joma-ready-look-patch.php، الحين 312): ملاحظات المدير
 * "لازم نفس كعكة خاصة في كل شي":
 * - شريط المواصفات تحت الصورة بدون الكرت الأبيض والإطار، مثل صفحة الطلب الخاص
 * - فراغ أقل فوق الصورة
 * - "عدد الأدوار" ينشال لو فيه خيار واحد بس (الطلب الخاص ما فيه أدوار)
 * - "مشمول بالسعر" ينشال تحت النكهات والحشوات
 * يحتاج قبله: joma-ready-wait-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-look8-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-look8';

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
if (! str_contains($css, 'a20-ready-wait') || ! str_contains($js, 'a20-ready-wait') || ! preg_match('~joma-a20-ready-v1\.css\?v=([a-z0-9]+)"~', $html, $v)) {
    stop('تعديل نافذة الانتظار مو موجود. شغّلي أول: joma-ready-wait-patch.php');
}
if (str_contains($css, $marker) || str_contains($js, $marker)) {
    stop('التعديل منطبق نص نص. رجّعي من النسخ الاحتياطية وشغّلي من جديد.');
}
if (! preg_match('~\(المنتجات: ([0-9,]+)\)~', $css, $p)) {
    stop('ما لقيت أرقام المنتجات في ملف التصميم.');
}

$edits = [
    "        options('عدد الأدوار', qe.value, ge.value, kt, 'tier'),"
        => "        /* {$marker} */ a20 && qe.value.length <= 1 ? null : options('عدد الأدوار', qe.value, ge.value, kt, 'tier'),",
    "    if (kind === 'food' && number((item.flavor || item.stuffing)?.price) === 0) return 'مشمول بالسعر';"
        => "    if (kind === 'food' && number((item.flavor || item.stuffing)?.price) === 0) return a20 ? '' : 'مشمول بالسعر';",
];
$newJs = $js;
foreach ($edits as $from => $to) {
    if (substr_count($newJs, $from) !== 1) {
        stop('كود الصفحة متغيّر عن اللي أعرفه (الأدوار أو النكهات). ما عدّلت شي، كلّميني.');
    }
    $newJs = str_replace($from, $to, $newJs);
}

$rules = '';
foreach (explode(',', $p[1]) as $id) {
    $S = ".jr-layout[data-jr-product=\"{$id}\"]";
    $rules .= "  {$S} { padding-top: 0 !important; margin-top: 0 !important; }\n"
        ."  {$S} .jr-visual { border: 0; border-radius: 0; background: transparent; overflow: visible; }\n"
        ."  {$S} .jr-picture { border-radius: 16px; overflow: hidden; }\n"
        ."  {$S} .jr-specs { background: transparent; border: 0; justify-content: space-around; padding: 12px 4px 10px; }\n";
}
$newCss = $css."/* {$marker}: ملاحظات المدير: شريط المواصفات وفراغ أقل فوق الصورة */\n@media (max-width: 759px) {\n{$rules}}\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v=10"', $html);
$newHtml = str_replace('a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', $newHtml);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق (المنتجات: {$p[1]})، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-ready-look8-'.$stamp;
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
