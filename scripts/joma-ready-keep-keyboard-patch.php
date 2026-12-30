<?php

/*
 * طلب المدير: لما العميل يضغط سهم الإرسال في محادثة الذكاء، الصفحة فجأة "تطلع من الشات".
 * السبب: الضغط على السهم ياخذ التركيز من خانة الكتابة فيتسكّر الكيبورد، والصفحة تخلص عند المشاركة فتنزاح لفوق.
 * التصليح: الضغط على السهم ما ياخذ التركيز من الخانة (زي الواتساب)، فالكيبورد يبقى مفتوح والإرسال يشتغل عادي.
 * صفحة المنتج الجديدة بس.
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-keep-keyboard';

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
/* a20-ready-keep-keyboard */
document.addEventListener('mousedown', e => {
  const send = e.target.closest && e.target.closest('.jr-layout[data-a20="1"] .jr-ai-send');
  const active = document.activeElement;
  if (send && active && active.closest && active.closest('.jr-layout[data-a20="1"] .jr-ai')) e.preventDefault();
}, true);
JS;

$newJs = str_replace($anchor, $code."\n".$anchor, $js);
$newHtml = str_replace('a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', $html);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-keep-keyboard-'.$stamp;
    if (! copy($file, $backups[$file])) {
        stop('ما قدرت أسوي نسخة احتياطية.');
    }
}
if (file_put_contents($jsFile, $newJs) === false || file_put_contents($htmlFile, $newHtml) === false) {
    foreach ($backups as $file => $backup) {
        copy($backup, $file);
    }
    stop('ما قدرت أكتب الملفات، ورجّعت كل شي مثل ما كان.');
}

echo "✅ تم: الضغط على سهم الإرسال يخلي الكيبورد مفتوح والصفحة ما تنزاح.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
