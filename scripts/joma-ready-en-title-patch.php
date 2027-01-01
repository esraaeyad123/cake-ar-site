<?php

/*
 * صفحة المنتج الجديدة بالإنجليزي: اسم المنتج (العنوان) كان يطلع بالعربي (name_ar) حتى في /en.
 * في صفحات /en ياخذ name_en (لو موجود)، والعربي يبقى مثل ما هو. لازم joma-ready-en-patch.php يكون منطبق أول.
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-en-title';

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

$htmlFile = $root.'/index-spa-legacy.html';
$cssFile = $root.'/assets/joma-a20-ready-v1.css';
$html = is_file($htmlFile) ? file_get_contents($htmlFile) : '';
if (! preg_match('~src="/assets/(joma-interactive[^"?]*\.js)[^"]*a20-ready=(\d+)"~', $html, $m)) {
    stop('ما لقيت رابط ملف المتجر في الصفحة.');
}
if (! is_file($cssFile) || ! preg_match('~joma-a20-ready-v1\.css\?v=(\d+)"~', $html, $v)) {
    stop('ما لقيت ملف التصميم joma-a20-ready-v1.css أو رقم نسخته.');
}
$jsFile = $root.'/assets/'.$m[1];
$js = file_get_contents($jsFile);
$css = file_get_contents($cssFile);
if (str_contains($js, "/* {$marker} */")) {
    echo "✅ التعديل موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}
if (! str_contains($js, '/* a20-ready-en */')) {
    stop('لازم joma-ready-en-patch.php يكون منطبق أول.');
}
$from = 'product.name_ar';
if (substr_count($js, $from) !== 3) {
    stop('اسم المنتج في ملف المتجر متغيّر عن اللي أعرفه. ما عدّلت شي، كلّميني.');
}
$newJs = str_replace($from, '(A20_EN_ON() && product.name_en || product.name_ar)', $js);
$newJs = str_replace('/* a20-ready-en */', "/* a20-ready-en */ /* {$marker} */", $newJs);
$newHtml = str_replace('a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', $html);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-en-title-'.$stamp;
    if (! copy($file, $backups[$file])) {
        stop('ما قدرت أسوي نسخة احتياطية.');
    }
}
if (file_put_contents($jsFile, $newJs) === false || file_put_contents($htmlFile, $newHtml) === false) {
    foreach ($backups as $file => $backup) {
        copy($backup, $file);
    }
    stop('ما قدرت أكتب الملفات، ورجّعت كل شي مثل ما كان.');
}

echo "✅ تم: اسم المنتج يطلع بالإنجليزي في صفحات /en.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
