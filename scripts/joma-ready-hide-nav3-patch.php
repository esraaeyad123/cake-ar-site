<?php

/*
 * تصليح لـ joma-ready-hide-nav2-patch.php: كنا نخفي عنصر joma-shell-v3 (#jgsV3Host) كامل في صفحة
 * المنتج الجديدة، وفيه الشريط اللي فوق كمان. الحين نرجّعه، ونخفي من داخله الشريط اللي تحت (.bottom-nav) بس.
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-hide-nav3-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-hide-bottom-nav';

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
    echo "✅ التصليح موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}

$oldRule = 'body:has(.jr-layout[data-a20="1"]) #jgsV3Host{display:none!important}';
if (substr_count($css, $oldRule) !== 1) {
    stop('ما لقيت قاعدة إخفاء الشريط القديمة في ملف التصميم.');
}
$anchor = 'function a20ChatSend() {';
if (substr_count($js, $anchor) !== 1) {
    stop('ما لقيت مكان التعديل في ملف المتجر.');
}

$code = <<<'JS'
/* a20-hide-bottom-nav */
(function () {
  function a20BottomNav() {
    const root = document.getElementById('jgsV3Host')?.shadowRoot;
    if (!root) return;
    let style = root.getElementById('a20-hide-bottom-nav');
    if (!style) { style = document.createElement('style'); style.id = 'a20-hide-bottom-nav'; root.appendChild(style); }
    const css = document.querySelector('.jr-layout[data-a20="1"]') ? '.bottom-nav{display:none!important}' : '';
    if (style.textContent !== css) style.textContent = css;
  }
  setInterval(a20BottomNav, 400);
})();
JS;

$newJs = str_replace($anchor, $code."\n".$anchor, $js);
$newCss = str_replace($oldRule, '/* '.$marker.': القاعدة اللي كانت تخفي #jgsV3Host كامل انشالت (كانت تخفي الشريط اللي فوق كمان) */', $css);
$newHtml = str_replace(
    ['a20-ready='.$m[2].'"', 'joma-a20-ready-v1.css?v='.$v[1].'"'],
    ['a20-ready='.($m[2] + 1).'"', 'joma-a20-ready-v1.css?v='.($v[1] + 1).'"'],
    $html
);

if ($dryRun) {
    echo "✅ تجربة بس: التصليح جاهز وينطبق، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-hide-nav3-'.$stamp;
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

echo "✅ تم: الشريط اللي فوق رجع، واللي تحت مخفي في صفحة المنتج بس.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
