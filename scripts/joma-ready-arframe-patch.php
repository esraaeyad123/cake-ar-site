<?php

/*
 * صفحة المنتج الجديدة في jomacake.com (نفس منتجات joma-ready-look-patch.php، الحين 312):
 * زر AR ما يفتح صفحة ثانية. يفتح نافذة داخل نفس الصفحة (تطلع من تحت) فيها المجسم وزر AR،
 * وزر ✕ يسكّرها والزبونة باقية في صفحة المنتج.
 * يحتاج قبله: joma-ready-look15-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-arframe-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-arframe';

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
if (! str_contains($css, 'a20-ready-look15') || ! preg_match('~joma-a20-ready-v1\.css\?v=([a-z0-9]+)"~', $html, $v)) {
    stop('التعديل اللي قبله مو موجود. شغّلي أول: joma-ready-look15-patch.php');
}
if (str_contains($css, $marker) || str_contains($js, $marker)) {
    stop('التعديل منطبق نص نص. رجّعي من النسخ الاحتياطية وشغّلي من جديد.');
}
if (! preg_match('~\(المنتجات: ([0-9,]+)\)~', $css, $p)) {
    stop('ما لقيت أرقام المنتجات في ملف التصميم.');
}

$edits = [
    "C('a', { class: 'a20-ar', 'aria-label': 'شاهدها على طاولتك (AR)', title: 'AR', target: '_blank', rel: 'noopener',"
        => "C('a', { class: 'a20-ar', 'aria-label': 'شاهدها على طاولتك (AR)', title: 'AR', target: '_blank', rel: 'noopener', onClick: a20OpenAr,",
    "/* a20-ready-chat */\n"
        => "/* {$marker} */\n"
        ."function a20OpenAr(event) {\n"
        ."  const link = event.currentTarget;\n"
        ."  if (!link || !link.href) return;\n"
        ."  event.preventDefault();\n"
        ."  document.getElementById('a20-ar-sheet')?.remove();\n"
        ."  const sheet = document.createElement('div');\n"
        ."  sheet.id = 'a20-ar-sheet';\n"
        ."  sheet.className = 'a20-ar-sheet';\n"
        ."  sheet.innerHTML = '<div class=\"a20-ar-box\" role=\"dialog\" aria-label=\"AR\"><button type=\"button\" class=\"a20-ar-close\" aria-label=\"إغلاق\">✕</button><iframe title=\"AR\" allow=\"xr-spatial-tracking; fullscreen; camera; gyroscope; accelerometer\" allowfullscreen></iframe></div>';\n"
        ."  sheet.querySelector('iframe').src = link.href + '&embed=1';\n"
        ."  const overflow = document.body.style.overflow;\n"
        ."  const close = () => { sheet.remove(); document.body.style.overflow = overflow; document.removeEventListener('keydown', onKey); };\n"
        ."  const onKey = e => { if (e.key === 'Escape') close(); };\n"
        ."  sheet.querySelector('.a20-ar-close').addEventListener('click', close);\n"
        ."  sheet.addEventListener('click', e => { if (e.target === sheet) close(); });\n"
        ."  document.addEventListener('keydown', onKey);\n"
        ."  document.body.appendChild(sheet);\n"
        ."  document.body.style.overflow = 'hidden';\n"
        ."}\n"
        ."/* a20-ready-chat */\n",
];
$newJs = $js;
foreach ($edits as $from => $to) {
    if (substr_count($newJs, $from) !== 1) {
        stop('كود الصفحة متغيّر عن اللي أعرفه (زر AR). ما عدّلت شي، كلّميني.');
    }
    $newJs = str_replace($from, $to, $newJs);
}

$newCss = $css."/* {$marker}: نافذة AR داخل الصفحة */\n"
    .".a20-ar-sheet { position: fixed; inset: 0; z-index: 100000; background: rgba(20, 8, 14, .55); display: flex; align-items: flex-end; justify-content: center; }\n"
    .".a20-ar-box { position: relative; width: 100%; max-width: 560px; height: 92vh; height: 92dvh; background: #fff; border-radius: 22px 22px 0 0; overflow: hidden; box-shadow: 0 -8px 30px rgba(0,0,0,.25); animation: a20ArUp .25s ease-out; }\n"
    .".a20-ar-box iframe { display: block; width: 100%; height: 100%; border: 0; }\n"
    .".a20-ar-close { position: absolute; top: 10px; left: 10px; z-index: 2; width: 38px; height: 38px; border-radius: 50%; border: 0; background: #fff; color: #4B1528; font-size: 18px; font-weight: 800; box-shadow: 0 2px 10px rgba(0,0,0,.18); cursor: pointer; }\n"
    ."@keyframes a20ArUp { from { transform: translateY(40px); opacity: 0; } to { transform: none; opacity: 1; } }\n"
    ."@media (min-width: 760px) { .a20-ar-sheet { align-items: center; } .a20-ar-box { height: 86vh; border-radius: 22px; } }\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v=21"', $html);
$newHtml = str_replace('a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', $newHtml);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق (المنتجات: {$p[1]})، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-ready-arframe-'.$stamp;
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
