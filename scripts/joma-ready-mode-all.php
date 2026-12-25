<?php

/*
 * يشغّل الصفحة الجديدة على كل المنتجات المسموحة عند عوض (eligible) مرة وحدة: يغيّر "mode" في ملف إعداد عوض من selected إلى all.
 * المنتجات اللي ما انحدد شكلها بعد تطلع دائري بس (بعد joma-ready-round-default-patch.php)، ولما المدير يحدد شكلها بملف الفرز تصير شكلها.
 * المنتج الجديد يشتغل لحاله على الصفحة الجديدة لو كان في قائمة eligible.
 * ما يلمس ملف JS ولا التصميم. نسخة احتياطية وحدة صغيرة.
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-mode-all.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 * الرجوع للمختارة بس:   نفس الأمر وفي آخره --back
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if (! str_starts_with($arg, '--')) {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$back = in_array('--back', $argv, true);
$target = $back ? 'selected' : 'all';

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

$file = $root.'/joma-interactive-mode-v10.json';
$config = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
if (! is_array($config) || ($config['version'] ?? null) !== 1 || ! is_array($config['eligible'] ?? null) || ! in_array($config['mode'] ?? '', ['selected', 'all'], true)) {
    stop('ملف إعداد عوض مو بالشكل المتوقع (version 1، eligible، mode selected أو all).');
}
$eligible = count($config['eligible']);
$shaped = count(array_filter(array_keys($config['profiles'] ?? []), fn ($id) => in_array((int) $id, $config['eligible'], true)));
if ($config['mode'] === $target) {
    echo $back ? "✅ الصفحة الجديدة على المنتجات المختارة بس من قبل، ما يحتاج شي.\n" : "✅ الصفحة الجديدة على كل المنتجات من قبل ({$eligible} منتج)، ما يحتاج شي.\n";
    exit(0);
}
$text = $back
    ? 'الصفحة الجديدة ترجع للمنتجات المختارة بس ('.count($config['selected'] ?? []).' منتج)'
    : "الصفحة الجديدة بتشتغل على كل المنتجات المسموحة ({$eligible} منتج)، منها {$shaped} شكلها محدد، والباقي دائري لين يتحدد";
if ($dryRun) {
    echo "✅ تجربة بس: {$text}. ما تغيّر شي.\n";
    exit(0);
}

$config['mode'] = $target;
$config['revision'] = (int) ($config['revision'] ?? 0) + 1;
$json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($json === false || json_decode($json, true) === null) {
    stop('تعذّر تجهيز ملف الإعداد الجديد.');
}
$backup = $file.'.before-mode-'.$target.'-'.date('Ymd-His');
if (! copy($file, $backup)) {
    stop('ما قدرت أسوي نسخة احتياطية (يمكن المساحة مليانة).');
}
$tmp = $file.'.tmp-'.getmypid();
if (file_put_contents($tmp, $json) === false || ! rename($tmp, $file)) {
    @unlink($tmp);
    stop('ما قدرت أكتب ملف الإعداد (يمكن المساحة مليانة).');
}
@chmod($file, fileperms($backup) & 0777);

echo "✅ تم: {$text}.\n";
echo "النسخة الاحتياطية: {$backup}\n";
echo $back ? '' : "للرجوع للمختارة بس لو صار شي:\n  php ".__FILE__." --back\n";
