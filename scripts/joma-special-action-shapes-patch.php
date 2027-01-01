<?php

/*
 * الأشكال الجديدة (أجنحة، بيضاوي، بيضاوي دورين، قطعة كيك، كتاب مفتوح) تطلع في صفحة الكعكة الخاصة،
 * بس لما العميل يضغط "إرسال للمراجعة" ينرفض ويطلع "راجع تفاصيل الكعكة قبل الإرسال" (DESIGN_FIELDS).
 * السبب: ملف الإرسال special-order/action.php فيه قائمة أشكال مسموحة قديمة.
 * التصليح في action.php بس:
 *   - نضيف الأشكال الجديدة لقائمة الإرسال، ولقائمة توليد صورة الذكاء.
 *   - البيضاوي دورين عدد أدواره 2 (زي tier2 و wall).
 * ما يلمس api/ ولا السلة ولا الدفع.
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-special-action-shapes-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$page = '/home/jomawqgx/public_html/jomacake/special-order/action.php';
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--page=')) {
        $page = substr($arg, 7);
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-action-shapes';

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

$new5 = ",'wings','oval','oval2','slice','book'";
$edits = [
    "if (!in_array(\$shape,['round','heart','star','dome','cone','sunset','wall'],true)"
        => "if (!in_array(\$shape,['round','heart','star','dome','cone','sunset','wall'{$new5}],true) /* {$marker} */",
    "|| !in_array(\$shape,['round','heart','tier2','tier3','cone','sunset','wall','star','square','rectangle','dome'],true)"
        => "|| !in_array(\$shape,['round','heart','tier2','tier3','cone','sunset','wall','star','square','rectangle','dome'{$new5}],true)",
    "|| \$tiers!==((\$shape==='tier2'||\$shape==='wall')?2:(\$shape==='tier3'?3:1))"
        => "|| \$tiers!==((\$shape==='tier2'||\$shape==='wall'||\$shape==='oval2')?2:(\$shape==='tier3'?3:1))",
];
$new = $html;
foreach ($edits as $from => $to) {
    if (substr_count($html, $from) !== 1) {
        stop('ملف الإرسال متغيّر عن اللي أعرفه. ما عدّلت شي، كلّميني.');
    }
    $new = str_replace($from, $to, $new);
}

$check = dirname($page).'/.a20-action-shapes-check-'.getmypid().'.php';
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

$backup = $page.'.before-action-shapes-'.date('Ymd-His');
if (! copy($page, $backup)) {
    stop('ما قدرت أسوي نسخة احتياطية.');
}
if (file_put_contents($page, $new) === false) {
    copy($backup, $page);
    stop('ما قدرت أكتب الملف، ورجّعته مثل ما كان.');
}

echo "✅ تم: الأشكال الجديدة تنرسل للمراجعة عادي.\n";
echo "النسخة الاحتياطية:\n  {$backup}\n";
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  cp '{$backup}' '{$page}'\n";
