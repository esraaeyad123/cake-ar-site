<?php

/*
 * يشغّل صفحة المنتج الجديدة (الكيكة الجاهزة) على منتج زيادة في jomacake.com
 * يضيف رقم المنتج لقائمة "selected" في ملف إعداد عوض، ويزيد رقم النسخة (revision).
 * ما يلمس أي شي ثاني في الملف (الإعدادات الخاصة بالمنتجات تظل مثل ما هي).
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-select-patch.php 312
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$file = '/home/jomawqgx/public_html/jomacake/joma-interactive-mode-v10.json';
$id = null;
foreach (array_slice($argv, 1) as $arg) {
    if (ctype_digit($arg)) {
        $id = (int) $arg;
    } elseif ($arg !== '--dry-run') {
        $file = $arg;
    }
}
$dryRun = in_array('--dry-run', $argv, true);

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي في الملف.\n");
    exit(1);
}

if (! $id) {
    stop('اكتبي رقم المنتج بعد اسم السكربت، مثل: ... joma-ready-select-patch.php 312');
}
if (! is_file($file) || ! is_readable($file)) {
    stop("ما لقيت الملف: {$file}");
}
$source = file_get_contents($file);
$config = json_decode($source, true);
if (! is_array($config) || ($config['version'] ?? null) !== 1 || ! is_array($config['eligible'] ?? null)) {
    stop('ملف الإعداد مو بالشكل المتوقع (version 1 و eligible).');
}
if (($config['mode'] ?? '') !== 'selected') {
    stop('الوضع مو "selected" (يمكن صار شغال على كل المنتجات)، فما يحتاج نضيف شي.');
}
if (! in_array($id, $config['eligible'], true)) {
    stop("المنتج {$id} مو في قائمة المنتجات المسموحة (eligible)، فما راح يشتغل عليه.");
}
$selected = is_array($config['selected'] ?? null) ? $config['selected'] : [];
if (in_array($id, $selected, true)) {
    echo "✅ المنتج {$id} شغال على الصفحة الجديدة من قبل، ما يحتاج شي.\n";
    exit(0);
}

$config['selected'] = [...$selected, $id];
$config['revision'] = (int) ($config['revision'] ?? 0) + 1;
$json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($json === false || json_decode($json, true) === null) {
    stop('تعذّر تجهيز الملف الجديد.');
}

if ($dryRun) {
    echo "✅ تجربة بس: بيضاف المنتج {$id} للصفحة الجديدة (المختارة الحين: ".implode(',', $selected).")، وما تغيّر شي.\n";
    exit(0);
}

$backup = $file.'.before-select-'.$id.'-'.date('Ymd-His');
if (! copy($file, $backup)) {
    stop('ما قدرت أسوي نسخة احتياطية.');
}
$tmp = $file.'.tmp-'.getmypid();
if (file_put_contents($tmp, $json) === false || ! rename($tmp, $file)) {
    @unlink($tmp);
    stop('ما قدرت أكتب الملف.');
}
@chmod($file, fileperms($backup) & 0777);

echo "✅ تم: المنتج {$id} صار على الصفحة الجديدة (المختارة: ".implode(',', $config['selected']).").\n";
echo "النسخة الاحتياطية: {$backup}\n";
echo "للرجوع لو صار شي (لا تشغلينه إلا لو احتجتي):\n  cp '{$backup}' '{$file}'\n";
