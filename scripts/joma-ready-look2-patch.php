<?php

/*
 * صفحة المنتج الجديدة في jomacake.com (المنتجات اللي في joma-ready-look-patch.php، الحين 312): تكملة
 * - الخط نفس خط ar.jomacake.com (خط الجهاز)، داخل صفحة المنتج بس (الهيدر والفوتر ما ينلمسون)
 * - أيقونة المقاس في الملخص بنفس شكل الكيكة اللي بيروح مع الطلب (كانت تاخذ الشكل اللي انضغط في قسم الشكل)
 * يحتاج قبله: joma-ready-look-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-look2-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-look2';

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

function once(string $source, string $old, string $new, string $what): string
{
    $count = substr_count($source, $old);
    if ($count !== 1) {
        stop("ما لقيت مكان \"{$what}\" مرة وحدة بالضبط (لقيته {$count} مرات).");
    }

    return str_replace($old, $new, $source);
}

$htmlFile = $root.'/index-spa-legacy.html';
$cssFile = $root.'/assets/joma-a20-ready-v1.css';
if (! is_file($htmlFile) || ! is_file($cssFile)) {
    stop('شغّلي أول: joma-ready-look-patch.php');
}
$html = file_get_contents($htmlFile);
if (! preg_match('~src="/assets/(joma-interactive[^"?]*\.js)[^"]*a20-ready=1"~', $html, $m)) {
    if (str_contains($html, 'a20-ready=2')) {
        echo "✅ التعديل موجود من قبل، ما يحتاج شي.\n";
        exit(0);
    }
    stop('ما لقيت رابط ملف المتجر بعد التعديل الأول (a20-ready=1). شغّلي أول: joma-ready-look-patch.php');
}
$jsFile = $root.'/assets/'.$m[1];
$js = file_get_contents($jsFile);
$css = file_get_contents($cssFile);
if (! str_contains($js, 'a20-ready-look') || ! str_contains($css, 'a20-ready-look')) {
    stop('التعديل الأول مو موجود. شغّلي أول: joma-ready-look-patch.php');
}
if (str_contains($js, $marker) || str_contains($css, $marker)) {
    stop('التعديل منطبق نص نص. رجّعي من النسخ الاحتياطية وشغّلي من جديد.');
}

// 1) أيقونة المقاس بشكل الكيكة اللي بيروح مع الطلب
$newJs = once($js, "optionIllustration({ title: String(ye.value || '') }, 'size')",
    "/* {$marker} */ (jomaReadyShapePaths[shape] ? C('svg', { viewBox: '0 0 24 24', width: 30, height: 30, fill: 'none', stroke: 'currentColor', 'stroke-width': '1.6', 'stroke-linejoin': 'round' }, [C('path', { d: jomaReadyShapePaths[shape] })]) : null)",
    'أيقونة المقاس في الملخص');

// 2) الخط: نفس ar.jomacake.com، داخل صفحة المنتج بس
if (! preg_match('~\(المنتجات: ([0-9,]+)\)~', $css, $p)) {
    stop('ما لقيت أرقام المنتجات في ملف التصميم.');
}
$scope = implode(', ', array_map(fn ($id) => ".jr-layout[data-jr-product=\"{$id}\"]", explode(',', $p[1])));
$newCss = $css."/* {$marker}: خط ar.jomacake.com داخل صفحة المنتج بس */\n"
    // خط الموقع ممكن يكون مفروض على كل العناصر، فنحدد العناصر (بدون الأيقونات <i> عشان ما تخرب)
    .implode(', ', array_map(fn ($s) => "{$s}, {$s} :is(h1, h2, h3, p, span, strong, small, s, b, button, input, textarea, label, dt, dd, li, output, summary, a)", explode(', ', $scope)))
    ." { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Tahoma, sans-serif !important; }\n";

// 3) روابط جديدة عشان المتصفح ياخذ النسخة الجديدة
$newHtml = once($html, 'joma-a20-ready-v1.css?v=1"', 'joma-a20-ready-v1.css?v=2"', 'رابط ملف التصميم');
$newHtml = once($newHtml, 'a20-ready=1"', 'a20-ready=2"', 'رابط ملف المتجر');

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $htmlFile, $cssFile] as $file) {
    $backups[$file] = $file.'.before-ready-look2-'.$stamp;
    if (! copy($file, $backups[$file])) {
        stop('ما قدرت أسوي نسخة احتياطية.');
    }
}
$ok = file_put_contents($jsFile, $newJs) !== false
    && file_put_contents($cssFile, $newCss) !== false
    && file_put_contents($htmlFile, $newHtml) !== false;
if (! $ok) {
    foreach ($backups as $file => $backup) {
        copy($backup, $file);
    }
    stop('ما قدرت أكتب الملفات، ورجّعت كل شي مثل ما كان.');
}

echo "✅ تم التعديل.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
