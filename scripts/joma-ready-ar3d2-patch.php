<?php

/*
 * تكملة joma-ready-ar3d-patch.php: في الجوال ما تطلع النافذة أبد.
 * - المجسم جاهز: الكاميرا تفتح على طول
 * - مو جاهز بعد: تطلع رسالة صغيرة "لحظة، نجهّز الكيكة…" بدل النافذة
 * - ضغطة ثانية مباشرة بعد ما يسكّر AR تنتجاهل (كانت تفتح النافذة بعد الرجوع)
 * النافذة تبقى للكمبيوتر، أو لو الجوال ما يدعم AR.
 * يحتاج قبله: joma-ready-ar3d-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-ar3d2-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-ar3d2';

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
if (! str_contains($css, 'a20-ready-ar3d') || ! preg_match('~joma-a20-ready-v1\.css\?v=([a-z0-9]+)"~', $html, $v)) {
    stop('التعديل اللي قبله مو موجود. شغّلي أول: joma-ready-ar3d-patch.php');
}
if (str_contains($css, $marker) || str_contains($js, $marker)) {
    stop('التعديل منطبق نص نص. رجّعي من النسخ الاحتياطية وشغّلي من جديد.');
}
if (! preg_match('~\(المنتجات: ([0-9,]+)\)~', $css, $p)) {
    stop('ما لقيت أرقام المنتجات في ملف التصميم.');
}

$edits = [
    "    console.warn('a20 AR 3D', e);\n"
        => "    console.warn('a20 AR 3D', e);\n    a20Ar3d.failed = true;\n",
    "function a20ArClick(event) {\n"
        ."  const p = a20ArParams();\n"
        ."  const v = a20Ar3d.viewer;\n"
        ."  if (p && v && a20Ar3d.ready && p.key === a20Ar3d.key && v.canActivateAR) {\n"
        ."    event.preventDefault();\n"
        ."    v.activateAR();\n"
        ."    return;\n"
        ."  }\n"
        ."  return a20OpenAr(event);\n"
        ."}\n"
        => "/* {$marker} */\n"
        ."function a20ArToast(text) {\n"
        ."  document.getElementById('a20-ar-toast')?.remove();\n"
        ."  const t = document.createElement('div');\n"
        ."  t.id = 'a20-ar-toast'; t.className = 'a20-ar-toast'; t.textContent = text;\n"
        ."  document.body.appendChild(t);\n"
        ."  setTimeout(() => t.remove(), 3500);\n"
        ."}\n"
        ."function a20ArClick(event) {\n"
        ."  const p = a20ArParams();\n"
        ."  const v = a20Ar3d.viewer;\n"
        ."  const phone = /iPhone|iPad|iPod|Android/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);\n"
        ."  if (Date.now() - (a20Ar3d.lastAr || 0) < 2500) { event.preventDefault(); return; }\n"
        ."  if (p && v && a20Ar3d.ready && p.key === a20Ar3d.key && v.canActivateAR) {\n"
        ."    event.preventDefault();\n"
        ."    a20Ar3d.lastAr = Date.now();\n"
        ."    v.activateAR();\n"
        ."    return;\n"
        ."  }\n"
        ."  if (phone && !a20Ar3d.failed && !(a20Ar3d.ready && v && !v.canActivateAR)) {\n"
        ."    event.preventDefault();\n"
        ."    a20ArToast('لحظة، نجهّز الكيكة… اضغطي AR مرة ثانية بعد ثواني');\n"
        ."    a20Ar3dUpdate();\n"
        ."    return;\n"
        ."  }\n"
        ."  return a20OpenAr(event);\n"
        ."}\n",
];
$newJs = $js;
foreach ($edits as $from => $to) {
    if (substr_count($newJs, $from) !== 1) {
        stop('كود الصفحة متغيّر عن اللي أعرفه (زر AR في الجوال). ما عدّلت شي، كلّميني.');
    }
    $newJs = str_replace($from, $to, $newJs);
}

$newCss = $css."/* {$marker}: رسالة تجهيز AR في الجوال بدل النافذة */\n"
    .".a20-ar-toast { position: fixed; left: 50%; bottom: calc(110px + env(safe-area-inset-bottom)); transform: translateX(-50%); z-index: 100001; max-width: 86vw; padding: 11px 16px; border-radius: 14px; background: #4B1528; color: #fff; font-size: 14px; font-weight: 700; text-align: center; box-shadow: 0 6px 20px rgba(0,0,0,.25); }\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v=23"', $html);
$newHtml = str_replace('a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', $newHtml);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق (المنتجات: {$p[1]})، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-ready-ar3d2-'.$stamp;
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
