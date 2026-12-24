<?php

/*
 * صفحة المنتج الجديدة في jomacake.com (نفس منتجات joma-ready-look-patch.php، الحين 312):
 * زر AR يفتح الكاميرا على طول من أول ضغطة، مثل الكعكة الخاصة.
 * - بعد ما تخلص الصفحة تحميل، المجسم يتجهز بالخلفية (بنفس الشكل والحجم والطبقات المختارة)
 * - لو المجسم مو جاهز بعد، أو الجهاز ما يدعم AR (كمبيوتر)، يفتح النافذة مثل قبل
 * ينسخ ملف المجسمات (joma-ready-3d.js) ومجسمات الدور الواحد لمجلد assets/a20-3d في jomacake.
 * يحتاج قبله: joma-ready-arframe-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-ar3d-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-ar3d';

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
if (! str_contains($css, 'a20-ready-arframe') || ! preg_match('~joma-a20-ready-v1\.css\?v=([a-z0-9]+)"~', $html, $v)) {
    stop('التعديل اللي قبله مو موجود. شغّلي أول: joma-ready-arframe-patch.php');
}
if (str_contains($css, $marker) || str_contains($js, $marker)) {
    stop('التعديل منطبق نص نص. رجّعي من النسخ الاحتياطية وشغّلي من جديد.');
}
if (! preg_match('~\(المنتجات: ([0-9,]+)\)~', $css, $p)) {
    stop('ما لقيت أرقام المنتجات في ملف التصميم.');
}

$app = dirname(__DIR__);
$bundle = $app.'/public/js/joma-ready-3d.js';
$models = [];
foreach ([4, 6, 8, 10] as $inch) {
    foreach ([2, 3] as $layers) {
        $models[] = $app."/storage/app/public/models/cake_{$inch}in_layers{$layers}_v45.glb";
    }
}
foreach (array_merge([$bundle], $models) as $file) {
    if (! is_file($file)) {
        stop('ناقص ملف من موقعنا: '.$file.'  (سوّي git pull وجربي مرة ثانية)');
    }
}
$dir3d = $root.'/assets/a20-3d';

$edits = [
    "onClick: a20OpenAr,"
        => "onClick: a20ArClick,",
    "/* a20-ready-chat */\n"
        => "/* {$marker} */\n"
        ."const a20Ar3d = { viewer: null, key: '', busy: false, ready: false, url: null, since: 0 };\n"
        ."const A20_INCH = { 2: 4, 4: 6, 9: 8, 10: 10 };\n"
        ."function a20ArParams() {\n"
        ."  const link = document.querySelector('.a20-ar');\n"
        ."  if (!link) return null;\n"
        ."  const q = new URL(link.href).searchParams;\n"
        ."  const inch = A20_INCH[q.get('size')];\n"
        ."  if (!inch) return null;\n"
        ."  const layers = Math.max(1, Number(q.get('layers')) || 2);\n"
        ."  return { shape: q.get('shape') || 'round', inch, layers, key: (q.get('shape') || 'round') + '|' + inch + '|' + layers };\n"
        ."}\n"
        ."function a20Ar3dViewer() {\n"
        ."  if (a20Ar3d.viewer) return a20Ar3d.viewer;\n"
        ."  if (!customElements.get('model-viewer') && !document.getElementById('a20-mv-lib')) {\n"
        ."    const lib = document.createElement('script');\n"
        ."    lib.id = 'a20-mv-lib'; lib.type = 'module';\n"
        ."    lib.src = 'https://unpkg.com/@google/model-viewer@4.0.0/dist/model-viewer.min.js';\n"
        ."    document.head.appendChild(lib);\n"
        ."  }\n"
        ."  const v = document.createElement('model-viewer');\n"
        ."  [['ar', ''], ['ar-modes', 'webxr scene-viewer quick-look'], ['ar-scale', 'fixed'], ['ar-placement', 'floor'], ['loading', 'eager'], ['shadow-intensity', '0.1'], ['environment-image', 'neutral'], ['alt', 'JomaCake AR']].forEach(([k, val]) => v.setAttribute(k, val));\n"
        ."  v.setAttribute('aria-hidden', 'true');\n"
        ."  v.style.cssText = 'position:fixed;left:0;top:0;width:2px;height:2px;opacity:0;pointer-events:none;z-index:-1';\n"
        ."  document.body.appendChild(v);\n"
        ."  return a20Ar3d.viewer = v;\n"
        ."}\n"
        ."async function a20Ar3dUpdate() {\n"
        ."  const p = a20ArParams();\n"
        ."  if (!p || a20Ar3d.busy || p.key === a20Ar3d.key) return;\n"
        ."  a20Ar3d.busy = true; a20Ar3d.ready = false;\n"
        ."  try {\n"
        ."    const v = a20Ar3dViewer();\n"
        ."    const { composeCake } = await import('/assets/a20-3d/joma-ready-3d.js?v=1');\n"
        ."    const modelLayers = Math.min(Math.max(p.layers, 2), 3);\n"
        ."    const url = await composeCake('/assets/a20-3d/models/cake_' + p.inch + 'in_layers' + modelLayers + '_v45.glb', {\n"
        ."      color: '#F6EBD5', boardColor: p.inch === 4 ? '#F6DDE5' : '#ECEAE6', shape: p.shape, style: 'plain',\n"
        ."      extraHeight: Math.max(0, p.layers - modelLayers) * 0.04 });\n"
        ."    await customElements.whenDefined('model-viewer');\n"
        ."    const loaded = new Promise(res => v.addEventListener('load', res, { once: true }));\n"
        ."    if (a20Ar3d.url) URL.revokeObjectURL(a20Ar3d.url);\n"
        ."    a20Ar3d.url = url; v.src = url;\n"
        ."    await loaded;\n"
        ."    a20Ar3d.ready = true;\n"
        ."  } catch (e) {\n"
        ."    console.warn('a20 AR 3D', e);\n"
        ."  } finally {\n"
        ."    a20Ar3d.key = p.key; a20Ar3d.busy = false;\n"
        ."  }\n"
        ."}\n"
        ."setInterval(() => {\n"
        ."  if (!a20On() || document.readyState !== 'complete' || !document.querySelector('.a20-ar')) { a20Ar3d.since = 0; return; }\n"
        ."  if (!a20Ar3d.since) { a20Ar3d.since = Date.now(); return; }\n"
        ."  if (Date.now() - a20Ar3d.since > 1500) a20Ar3dUpdate();\n"
        ."}, 1000);\n"
        ."function a20ArClick(event) {\n"
        ."  const p = a20ArParams();\n"
        ."  const v = a20Ar3d.viewer;\n"
        ."  if (p && v && a20Ar3d.ready && p.key === a20Ar3d.key && v.canActivateAR) {\n"
        ."    event.preventDefault();\n"
        ."    v.activateAR();\n"
        ."    return;\n"
        ."  }\n"
        ."  return a20OpenAr(event);\n"
        ."}\n"
        ."/* a20-ready-chat */\n",
];
$newJs = $js;
foreach ($edits as $from => $to) {
    if (substr_count($newJs, $from) !== 1) {
        stop('كود الصفحة متغيّر عن اللي أعرفه (زر AR المباشر). ما عدّلت شي، كلّميني.');
    }
    $newJs = str_replace($from, $to, $newJs);
}

$newCss = $css."/* {$marker}: AR مباشر من أول ضغطة (المجسم يتجهز بالخلفية، من كود الصفحة) */\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v=22"', $html);
$newHtml = str_replace('a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', $newHtml);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق (المنتجات: {$p[1]})، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-ready-ar3d-'.$stamp;
    if (! copy($file, $backups[$file])) {
        stop('ما قدرت أسوي نسخة احتياطية.');
    }
}
// ملف المجسمات ومجسمات الدور الواحد (نفس موقعنا، بدون ما نطلب شي من موقع ثاني)
if (! is_dir($dir3d.'/models') && ! mkdir($dir3d.'/models', 0755, true)) {
    stop('ما قدرت أسوي مجلد assets/a20-3d. ما عدّلت شي.');
}
foreach (array_merge([$bundle], $models) as $file) {
    $to = $file === $bundle ? $dir3d.'/joma-ready-3d.js' : $dir3d.'/models/'.basename($file);
    if (! copy($file, $to)) {
        stop('ما قدرت أنسخ '.basename($file).'. ما عدّلت ملفات الصفحة.');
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
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))." && rm -rf '{$dir3d}'\n";
