<?php

/*
 * طلب المدير: كثير عملاء ما يعرفون يرسلون للذكاء الاصطناعي، فنضيف زر إرسال (سهم) جنب خانة الكتابة،
 * زي الواتساب. الزر موجود في الكود من قبل بس كان مخفي، هنا نظهره دائرة وردية فيها سهم.
 * CSS بس، ما يلمس الجافاسكربت.
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-chat-send';

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

$htmlFile = $root.'/index-spa-legacy.html';
$cssFile = $root.'/assets/joma-a20-ready-v1.css';
$html = is_file($htmlFile) ? file_get_contents($htmlFile) : '';
if (! is_file($cssFile) || ! preg_match('~joma-a20-ready-v1\.css\?v=(\d+)"~', $html, $v)) {
    stop('ما لقيت ملف التصميم joma-a20-ready-v1.css أو رقم نسخته.');
}
$css = file_get_contents($cssFile);
if (str_contains($css, $marker)) {
    echo "✅ التصليح موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}
if (! str_contains($css, '.jr-layout[data-a20="1"] .jr-ai .jr-ai-send { display: none; }')) {
    stop('ما لقيت خانة المحادثة الجديدة في ملف التصميم.');
}

$newCss = $css."/* {$marker}: زر إرسال (سهم) جنب خانة الكتابة للذكاء الاصطناعي */\n"
    .'.jr-layout[data-a20="1"] .jr-ai > .jr-ai-actions { display: flex; gap: 8px; align-items: flex-end; }'."\n"
    .'.jr-layout[data-a20="1"] .jr-ai .jr-ai-send { display: block; flex: 0 0 46px; width: 46px; height: 46px; min-height: 0; padding: 0; margin: 0; border: 0; border-radius: 50%; '
    ."background: #D4537E url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%23fff' d='M20.6 20.4 3.4 12 20.6 3.6l-1.9 6.9L9.5 12l9.2 1.5z'/%3E%3C/svg%3E\") center / 22px 22px no-repeat; "
    .'color: transparent; font-size: 0; line-height: 0; overflow: hidden; box-shadow: 0 2px 8px rgba(212,83,126,.35); cursor: pointer; transition: opacity .15s, transform .15s; }'."\n"
    .'.jr-layout[data-a20="1"] .jr-ai .jr-ai-send:disabled { opacity: .45; box-shadow: none; cursor: default; }'."\n"
    .'.jr-layout[data-a20="1"] .jr-ai .jr-ai-send:not(:disabled):active { transform: scale(.92); }'."\n"
    .'[dir="ltr"] .jr-layout[data-a20="1"] .jr-ai .jr-ai-send { transform: scaleX(-1); }'."\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v='.($v[1] + 1).'"', $html);

if ($dryRun) {
    echo "✅ تجربة بس: التصليح جاهز وينطبق، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-chat-send-'.$stamp;
    if (! copy($file, $backups[$file])) {
        stop('ما قدرت أسوي نسخة احتياطية.');
    }
}
if (file_put_contents($cssFile, $newCss) === false || file_put_contents($htmlFile, $newHtml) === false) {
    foreach ($backups as $file => $backup) {
        copy($backup, $file);
    }
    stop('ما قدرت أكتب الملفات، ورجّعت كل شي مثل ما كان.');
}

echo "✅ تم: زر الإرسال (السهم) صار ظاهر جنب خانة الكتابة.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
