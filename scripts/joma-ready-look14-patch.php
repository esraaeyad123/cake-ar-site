<?php

/*
 * صفحة المنتج الجديدة في jomacake.com (نفس منتجات joma-ready-look-patch.php، الحين 312): ملاحظات المدير
 * - يشيل الجملة تحت الأشكال ("تُرفق صورة المعاينة بالطلب...")
 * - يشيل كلمة "بدون زيادة" من كروت الطبقات/الأدوار
 * - خطوة الذكاء: يكفي ترحيب واحد، فينشال سطر المثال تحت العنوان ويبقى ترحيب المحادثة
 * - يقصّر الفراغ بين أزرار المشاركة و"المنتجات المشابهة" (يقيسه بنفسه، وما يلمس الهيدر والفوتر)
 * يحتاج قبله: joma-ready-look13-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-look14-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-look14';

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
if (! str_contains($css, 'a20-ready-look13') || ! preg_match('~joma-a20-ready-v1\.css\?v=([a-z0-9]+)"~', $html, $v)) {
    stop('التعديل اللي قبله مو موجود. شغّلي أول: joma-ready-look13-patch.php');
}
if (str_contains($css, $marker) || str_contains($js, $marker)) {
    stop('التعديل منطبق نص نص. رجّعي من النسخ الاحتياطية وشغّلي من جديد.');
}
if (! preg_match('~\(المنتجات: ([0-9,]+)\)~', $css, $p)) {
    stop('ما لقيت أرقام المنتجات في ملف التصميم.');
}

$edits = [
    "amount === 0 ? 'بدون زيادة' :"
        => "amount === 0 ? (a20 ? '' : 'بدون زيادة') :",
    "        hint(jomaReadyShow('ai')?'تُرفق صورة المعاينة"
        => "        /* {$marker} */ a20 ? null : hint(jomaReadyShow('ai')?'تُرفق صورة المعاينة",
    ", C('p', null, 'مثل: خليها وردي واكتبي عليها كل عام وانتم بخير. وللإرسال اضغطي زر الإرسال في الكيبورد.')])"
        => "])",
    "/* a20-ready-chat */\n"
        => "/* {$marker} */\n"
        ."setInterval(() => {\n"
        ."  if (!a20On()) return;\n"
        ."  const share = document.querySelector('.share-buttons');\n"
        ."  if (!share || share.dataset.a20Gap) return;\n"
        ."  const title = [...document.querySelectorAll('h1,h2,h3,h4,h5,.section-title,[class*=\"title\"]')].find(el => /المنتجات المشابهة|Similar Products/i.test(el.textContent || '') && el.children.length < 3);\n"
        ."  if (!title) return;\n"
        ."  const gap = Math.round(title.getBoundingClientRect().top - share.getBoundingClientRect().bottom);\n"
        ."  share.dataset.a20Gap = String(gap);\n"
        ."  if (gap > 40 && gap < 400) title.style.marginTop = (parseFloat(getComputedStyle(title).marginTop) || 0) - (gap - 28) + 'px';\n"
        ."}, 700);\n"
        ."/* a20-ready-chat */\n",
];
$newJs = $js;
foreach ($edits as $from => $to) {
    if (substr_count($newJs, $from) !== 1) {
        stop('كود الصفحة متغيّر عن اللي أعرفه (ملاحظات المدير). ما عدّلت شي، كلّميني.');
    }
    $newJs = str_replace($from, $to, $newJs);
}

$newCss = $css."/* {$marker}: ملاحظات المدير (من كود الصفحة) */\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v=19"', $html);
$newHtml = str_replace('a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', $newHtml);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق (المنتجات: {$p[1]})، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-ready-look14-'.$stamp;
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
