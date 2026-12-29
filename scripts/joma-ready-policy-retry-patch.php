<?php

/*
 * أحيانًا صفحة المنتج تطلع بشكل عوض القديم، وبعد ريفرش ترجع للجديد. السبب: قبل ما تختار الشكل، الصفحة تقرأ
 * ملف الإعداد joma-interactive-mode-v10.json وتنتظره ثانيتين ونص بس، ومحاولة وحدة. لو تأخر أو فشل أو وصل
 * ناقص (وقت ما يتحدث الملف)، تطلع الشكل القديم.
 * الحين: تنتظر لين 6 ثواني، وتعيد المحاولة لين 3 مرات لو الرد فشل أو ما كان JSON كامل.
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-policy-retry';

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
$edits = [
    'const timer = setTimeout(()=>controller.abort(),2500);' => 'const timer = setTimeout(()=>controller.abort(),6000);',
    "const response = await fetch('/joma-interactive-mode-v10.json?t='+Date.now(),{cache:'no-store',signal:controller.signal});" => <<<'JS'
/* a20-ready-policy-retry */ let response = null;
    for (let a20Try = 0; a20Try < 3 && !response; a20Try++) {
      try {
        const a20Res = await fetch('/joma-interactive-mode-v10.json?t='+Date.now()+'-'+a20Try,{cache:'no-store',signal:controller.signal});
        if (a20Res.ok) { JSON.parse(await a20Res.clone().text()); response = a20Res; }
      } catch (_) { if (controller.signal.aborted) break; }
      if (!response && a20Try < 2) await new Promise(done => setTimeout(done, 500));
    }
    if (!response) return;
JS,
];
$newJs = $js;
foreach ($edits as $from => $to) {
    if (substr_count($newJs, $from) !== 1) {
        stop('كود قراءة الإعداد في ملف المتجر متغيّر عن اللي أعرفه. ما عدّلت شي، كلّميني.');
    }
    $newJs = str_replace($from, $to, $newJs);
}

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
    $backups[$file] = $file.'.before-policy-retry-'.$stamp;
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

echo "✅ تم: صفحة المنتج تنتظر ملف الإعداد أكثر وتعيد المحاولة، فما ترجع للشكل القديم بالغلط.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
