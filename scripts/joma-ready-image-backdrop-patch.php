<?php

/*
 * صورة المنتج في الجوال: بعد "تعبّي المربع" صارت بعض الصور تنقص (الكتابة فوق تنقطع). الحين الصورة
 * كاملة بدون قص، وعلى الجنبين نفس الصورة مكبّرة ومغبّشة، فتندمج الحواف مع الخلفية. الارتفاع الثابت يبقى.
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-image-backdrop';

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
/* a20-ready-image-backdrop */
setInterval(() => {
  if (!a20On()) return;
  document.querySelectorAll('.jr-layout[data-a20="1"] .jr-main-image').forEach(img => {
    const box = img.parentElement;
    const src = img.currentSrc || img.src;
    if (!box || !src || box.dataset.a20Bg === src) return;
    box.dataset.a20Bg = src;
    box.style.setProperty('--a20-bg', 'url("' + src.replace(/["\\\n]/g, encodeURIComponent) + '")');
  });
}, 400);
JS;

$newJs = str_replace($anchor, $code."\n".$anchor, $js);
$newCss = $css."/* {$marker}: الجوال: صورة المنتج كاملة، وعلى الجنبين نفس الصورة مغبّشة */
"
    ."@media (max-width: 759px) {
"
    .'  .jr-layout[data-a20="1"] [data-a20-bg] { position: relative; overflow: hidden; border-radius: 16px; isolation: isolate; }'."
"
    .'  .jr-layout[data-a20="1"] [data-a20-bg]::before { content: ""; position: absolute; inset: -40px; z-index: 0; background: var(--a20-bg) center / cover no-repeat; filter: blur(26px) brightness(1.14) saturate(1.05); pointer-events: none; }'."
"
    .'  .jr-layout[data-a20="1"] [data-a20-bg] > .jr-main-image { position: relative; z-index: 1; object-fit: contain; background: transparent; }'."
"
    ."}
";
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
    $backups[$file] = $file.'.before-image-backdrop-'.$stamp;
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

echo "✅ تم: صورة المنتج كاملة، والجنبين مغبّشين من نفس الصورة.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
