<?php

/*
 * صفحة الكعكة الخاصة (صفحة عوض) بالإنجليزي: أسماء الأشكال الجديدة (أجنحة، بيضاوي، بيضاوي دورين، قطعة كيك، كتاب مفتوح)
 * كانت تطلع بالعربي. نضيفها في أول قائمة الترجمة اللي في الصفحة (const translations). العربي ما يتغيّر.
 * ما يلمس api/ ولا السلة ولا الدفع.
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-special-shape-names-en-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$page = '/home/jomawqgx/public_html/jomacake/special-order/index.php';
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--page=')) {
        $page = substr($arg, 7);
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-shape-names-en';

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

if (! is_file($page) || ! is_readable($page)) {
    stop("ما لقيت الملف: {$page}");
}
$html = file_get_contents($page);
if (str_contains($html, $marker)) {
    echo "✅ التعديل موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}

$anchor = 'const translations = {';
if (substr_count($html, $anchor) !== 1) {
    stop('ما لقيت قائمة الترجمة مثل ما أعرفها. ما عدّلت شي، كلّميني.');
}
$names = [
    'أجنحة' => 'Wings',
    'بيضاوي' => 'Oval',
    'بيضاوي دورين' => 'Two-tier oval',
    'قطعة كيك' => 'Cake slice',
    'كتاب مفتوح' => 'Open book',
];
$entries = '';
foreach ($names as $ar => $en) {
    $entries .= json_encode($ar, JSON_UNESCAPED_UNICODE).': '.json_encode($en).', ';
}
$new = str_replace($anchor, $anchor."/* {$marker} */ ".$entries, $html);

$check = dirname($page).'/.a20-shape-names-en-check-'.getmypid().'.php';
file_put_contents($check, $new);
exec('php -l '.escapeshellarg($check).' 2>&1', $lint, $code);
@unlink($check);
if ($code !== 0) {
    stop('الصفحة بعد التعديل فيها خطأ PHP. ما عدّلت شي، كلّميني.');
}

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق، وما تغيّر شي.\n";
    exit(0);
}

$backup = $page.'.before-shape-names-en-'.date('Ymd-His');
if (! copy($page, $backup)) {
    stop('ما قدرت أسوي نسخة احتياطية.');
}
if (file_put_contents($page, $new) === false) {
    copy($backup, $page);
    stop('ما قدرت أكتب الملف، ورجّعته مثل ما كان.');
}

echo "✅ تم: أسماء الأشكال الجديدة تطلع بالإنجليزي في صفحة الكعكة الخاصة.\n";
echo "النسخة الاحتياطية:\n  {$backup}\n";
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  cp '{$backup}' '{$page}'\n";
