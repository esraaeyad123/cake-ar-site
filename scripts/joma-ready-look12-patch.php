<?php

/*
 * صفحة المنتج الجديدة في jomacake.com (نفس منتجات joma-ready-look-patch.php، الحين 312): مراجعة الطلب مثل الطلب الخاص
 * - النكهة كانت ما تطلع في المراجعة حتى لو مختارة: تطلع الحين
 * - الترتيب: الشكل، الأدوار (بأيقونة)، الحجم (المقاس بس)، الطبقات، النكهة، الحشوة
 * - القيمة جنب اسم السطر والصورة على الطرف، وخط أصغر شوي
 * يحتاج قبله: joma-ready-look11-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-look12-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-look12';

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
if (! str_contains($css, 'a20-ready-look11') || ! preg_match('~joma-a20-ready-v1\.css\?v=([a-z0-9]+)"~', $html, $v)) {
    stop('التعديل اللي قبله مو موجود. شغّلي أول: joma-ready-look11-patch.php');
}
if (str_contains($css, $marker) || str_contains($js, $marker)) {
    stop('التعديل منطبق نص نص. رجّعي من النسخ الاحتياطية وشغّلي من جديد.');
}
if (! preg_match('~\(المنتجات: ([0-9,]+)\)~', $css, $p)) {
    stop('ما لقيت أرقام المنتجات في ملف التصميم.');
}

$edits = [
    "      a20Row('المقاس', [ye.value, H.value].filter(Boolean).join(' · '),"
        => "      /* {$marker} */ a20Row('الأدوار', Se.value, referenceIcon(specIcons[3])),\n      a20Row('الحجم', ye.value,",
    "      a20Row('الأدوار', Se.value, null),\n"
        => "",
    "      a20Row('النكهة', itemTitle(Ye.value, Be.value),"
        => "      a20Row('النكهة', selectedFlavor?.title || itemTitle(Ye.value, Be.value),",
    "      a20Row('الحشوة', itemTitle(je.value, Te.value),"
        => "      a20Row('الحشوة', selectedFilling?.title || itemTitle(je.value, Te.value),",
];
$newJs = $js;
foreach ($edits as $from => $to) {
    if (substr_count($newJs, $from) !== 1) {
        stop('كود الصفحة متغيّر عن اللي أعرفه (مراجعة الطلب). ما عدّلت شي، كلّميني.');
    }
    $newJs = str_replace($from, $to, $newJs);
}

$rules = '';
foreach (explode(',', $p[1]) as $id) {
    $S = ".jr-layout[data-jr-product=\"{$id}\"]";
    $rules .= "{$S} .a20-summary .a20-line { gap: 10px; }\n"
        ."{$S} .a20-summary dt { flex: 0 0 74px; font-size: 13px; font-weight: 600; }\n"
        ."{$S} .a20-summary dd { flex: 1; justify-content: space-between; font-size: 13.5px; font-weight: 700; text-align: start; }\n"
        ."{$S} .a20-summary .a20-pic .jr-reference-icon svg { width: 26px; height: 26px; }\n";
}
$newCss = $css."/* {$marker}: مراجعة الطلب مثل الطلب الخاص */\n{$rules}";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v=14"', $html);
$newHtml = str_replace('a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', $newHtml);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق (المنتجات: {$p[1]})، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-ready-look12-'.$stamp;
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
