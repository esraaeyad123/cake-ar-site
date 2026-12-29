<?php

/*
 * طلب المدير: صفحة المنتج الجديدة تخلص عند أزرار المشاركة، وبدون الفوتر الوردي
 * (الفوتر يبقى في الصفحة الرئيسية وصفحة المنتجات). يدوّر على الفوتر في الصفحة وداخل عناصر
 * عوض اللي لها shadow DOM (مثل joma-shell-v3)، ويخفيه في صفحة المنتج الجديدة بس، ويرجّعه في غيرها.
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-no-footer';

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
$anchor = 'function a20ChatSend() {';
if (substr_count($js, $anchor) !== 1) {
    stop('ما لقيت مكان التعديل في ملف المتجر.');
}

$code = <<<'JS'
/* a20-ready-no-footer */
setInterval(() => {
  const on = a20On();
  const pick = 'footer,[class*="footer" i],[id*="footer" i]';
  document.querySelectorAll('[data-a20-footer]').forEach(el => { if (!on) { el.style.display = ''; el.removeAttribute('data-a20-footer'); } });
  [...document.body.children].forEach(host => {
    const root = host.shadowRoot;
    if (!root) return;
    let style = root.getElementById('a20-hide-footer');
    if (!style) { style = document.createElement('style'); style.id = 'a20-hide-footer'; root.appendChild(style); }
    const css = on ? pick + '{display:none!important}' : '';
    if (style.textContent !== css) style.textContent = css;
  });
  if (!on) return;
  document.querySelectorAll(pick).forEach(el => {
    if (el.hasAttribute('data-a20-footer') || el.querySelector('.jr-layout,.share-buttons') || el.closest('.jr-layout')) return;
    if (el.parentElement?.closest(pick)) return;
    el.style.display = 'none';
    el.setAttribute('data-a20-footer', '1');
  });
}, 500);
JS;

$newJs = str_replace($anchor, $code."\n".$anchor, $js);
$newCss = $css;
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
    $backups[$file] = $file.'.before-no-footer-'.$stamp;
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

echo "✅ تم: صفحة المنتج تخلص عند أزرار المشاركة، بدون الفوتر.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
