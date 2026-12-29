<?php

/*
 * طلبات المدير لصفحة المنتج الجديدة:
 *  1) الجوال: زوم خفيف على صورة المنتج عشان الأطراف الزايدة تروح، وحافة اليمين واليسار تندمج مع الخلفية
 *     (الارتفاع الثابت مثل الكعكة الخاصة يبقى من joma-ready-image-height-patch.php)
 *  2) نشيل "المنتجات المشابهة"، فتخلص الصفحة عند أزرار المشاركة (جوال وكمبيوتر)
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-image-blend-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-image-blend';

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
if (! str_contains($css, 'a20-ready-image-height')) {
    stop('لازم joma-ready-image-height-patch.php يكون منطبق أول.');
}
$anchor = 'function a20ChatSend() {';
if (substr_count($js, $anchor) !== 1) {
    stop('ما لقيت مكان التعديل في ملف المتجر.');
}

$code = <<<'JS'
/* a20-ready-image-blend */
setInterval(() => {
  const hidden = document.querySelectorAll('[data-a20-similar]');
  if (!a20On()) { hidden.forEach(el => { el.style.display = ''; el.removeAttribute('data-a20-similar'); }); return; }
  const share = document.querySelector('.share-buttons');
  const title = [...document.querySelectorAll('h1,h2,h3,h4,h5,.section-title,[class*="title"]')]
    .find(el => /المنتجات المشابهة|Similar Products/i.test(el.textContent || '') && el.children.length < 3 && !el.hasAttribute('data-a20-similar'));
  if (!share || !title) return;
  let section = title;
  while (section.parentElement && section.parentElement !== document.body && !section.parentElement.contains(share)) section = section.parentElement;
  if (section.contains(share)) return;
  const parts = [section];
  for (let el = section.nextElementSibling; el; el = el.nextElementSibling) {
    if (el.contains(share) || /^(FOOTER|HEADER|SCRIPT|STYLE)$/.test(el.tagName) || el.querySelector('footer')) break;
    parts.push(el);
  }
  parts.forEach(el => { el.style.display = 'none'; el.setAttribute('data-a20-similar', '1'); });
}, 500);
JS;

$newJs = str_replace($anchor, $code."\n".$anchor, $js);
$newCss = $css."/* {$marker}: الجوال: زوم خفيف على صورة المنتج، والحواف تندمج مع الخلفية */\n"
    ."@media (max-width: 759px) {\n"
    ."  .jr-layout[data-a20=\"1\"] :has(> .jr-main-image) { overflow: hidden; border-radius: 16px; }\n"
    ."  .jr-layout[data-a20=\"1\"] .jr-main-image { background: transparent; transform: scale(1.12);\n"
    ."    -webkit-mask-image: linear-gradient(to right, transparent 0, #000 13%, #000 87%, transparent 100%);\n"
    ."    mask-image: linear-gradient(to right, transparent 0, #000 13%, #000 87%, transparent 100%); }\n"
    ."}\n";
$newHtml = str_replace(
    ['a20-ready='.$m[2].'"', 'joma-a20-ready-v1.css?v='.$v[1].'"'],
    ['a20-ready='.($m[2] + 1).'"', 'joma-a20-ready-v1.css?v='.($v[1] + 1).'"'],
    $html
);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-image-blend-'.$stamp;
    if (! copy($file, $backups[$file])) {
        stop('ما قدرت أسوي نسخة احتياطية.');
    }
}
if (file_put_contents($jsFile, $newJs) === false || file_put_contents($cssFile, $newCss) === false
    || file_put_contents($htmlFile, $newHtml) === false) {
    foreach ($backups as $file => $backup) {
        copy($backup, $file);
    }
    stop('ما قدرت أكتب الملفات، ورجّعت كل شي مثل ما كان.');
}

echo "✅ تم: زوم ودمج صورة المنتج، والمنتجات المشابهة انشالت.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
