<?php

/*
 * صفحة المنتج الجديدة في jomacake.com (نفس منتجات joma-ready-look-patch.php، الحين 312):
 * وقت ما الذكاء الاصطناعي يجهّز الصورة، تطلع في المحادثة انميشن الكيكة (كيس الكريمة) مثل ar.jomacake.com
 * بدل النقاط الثلاث. والنقاط تبقى وقت الرد الكتابي بس.
 * يحتاج قبله: joma-ready-look7-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-baking-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-baking';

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
if (! str_contains($css, 'a20-ready-look7') || ! str_contains($js, 'a20-ready-look7') || ! preg_match('~joma-a20-ready-v1\.css\?v=([a-z0-9]+)"~', $html, $v)) {
    stop('التعديل السابع مو موجود. شغّلي أول: joma-ready-look7-patch.php');
}
if (str_contains($css, $marker) || str_contains($js, $marker)) {
    stop('التعديل منطبق نص نص. رجّعي من النسخ الاحتياطية وشغّلي من جديد.');
}
if (! preg_match('~\(المنتجات: ([0-9,]+)\)~', $css, $p)) {
    stop('ما لقيت أرقام المنتجات في ملف التصميم.');
}

$old = "    a20ChatBusy.value || jomaReadyAiBusy.value ? C('p', { class: 'a20-msg a20-bot a20-dots', 'aria-label': 'جاري الرد' }, [C('span'), C('span'), C('span')]) : null,";
if (substr_count($js, $old) !== 1) {
    stop('كود المحادثة متغيّر عن اللي أعرفه. ما عدّلت شي، كلّميني.');
}
$cake = '<svg class="a20-cake" viewBox="0 0 200 170" role="img" aria-hidden="true"> <path class="ink" d="M22 152 H178" /> <path d="M30 152 h140 v7 h-140 z" fill="#F7EEF1" stroke="#4B1528" stroke-width="2" stroke-linejoin="round" /> <g class="cake"><rect x="50" y="92" width="100" height="60" rx="9" fill="#FBEAF0" stroke="#4B1528" stroke-width="2.2" /></g> <path class="pipe top" d="M54 92 q5.5 -9 11 0 t11 0 t11 0 t11 0 t11 0 t11 0 t11 0 t11 0 t11 0" /> <path class="pipe bottom" d="M54 150 q5.5 -9 11 0 t11 0 t11 0 t11 0 t11 0 t11 0 t11 0 t11 0 t11 0" /> <path class="pipe swag" d="M56 104 q11 14 22 0 q11 14 22 0 q11 14 22 0 q11 14 22 0" /> <g class="bag"> <path d="M0 0 L-6 -10 L22 -44 L40 -30 L6 -2 Z" fill="#fff" stroke="#4B1528" stroke-width="2.2" stroke-linejoin="round" /> <path class="ink" d="M22 -44 q14 -6 18 14" /> <path d="M-6 -10 L0 0 L-2 4 Z" fill="#D4537E" /> </g> <circle class="cherry" cx="78" cy="80" r="5" fill="#B4234D" stroke="#4B1528" stroke-width="1.6" /> <circle class="cherry" cx="100" cy="78" r="5" fill="#B4234D" stroke="#4B1528" stroke-width="1.6" /> <circle class="cherry" cx="122" cy="80" r="5" fill="#B4234D" stroke="#4B1528" stroke-width="1.6" /> </svg>';
$new = "    /* {$marker} */ jomaReadyAiBusy.value ? C('div', { class: 'a20-msg a20-bot a20-baking', role: 'status' }, [C('div', { innerHTML: ".json_encode($cake, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)." }), C('p', null, 'جاري تجهيز الكيكة… حوالي دقيقة')])\n"
    ."      : a20ChatBusy.value ? C('p', { class: 'a20-msg a20-bot a20-dots', 'aria-label': 'جاري الرد' }, [C('span'), C('span'), C('span')]) : null,";
$newJs = str_replace($old, $new, $js);

$rules = '';
foreach (explode(',', $p[1]) as $id) {
    $S = ".jr-layout[data-jr-product=\"{$id}\"]";
    $rules .= "{$S} .a20-baking { text-align: center; padding: 10px 14px; }\n"
        ."{$S} .a20-baking p { margin: 2px 0 0; font-size: 13px; font-weight: 600; }\n"
        ."{$S} .a20-cake { width: 150px; height: 128px; display: block; margin: 0 auto; overflow: visible; }\n"
        .str_replace('{S}', $S, '{S} .a20-cake .ink { fill: none; stroke: #4B1528; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; } {S} .a20-cake .cake { transform-box: fill-box; animation: a20cl-drop 5.6s ease-out infinite both; } {S} .a20-cake .pipe { fill: none; stroke: #D4537E; stroke-width: 5; stroke-linecap: round; stroke-linejoin: round; stroke-dasharray: 220; } {S} .a20-cake .pipe.top { animation: a20cl-top 5.6s ease-in-out infinite both; } {S} .a20-cake .pipe.bottom { animation: a20cl-bottom 5.6s ease-in-out infinite both; } {S} .a20-cake .pipe.swag { stroke-width: 3; stroke: #ED93B1; animation: a20cl-swag 5.6s ease-in-out infinite both; } {S} .a20-cake .bag { animation: a20cl-bag 5.6s ease-in-out infinite both; } {S} .a20-cake .cherry { transform-box: fill-box; transform-origin: center; animation: a20cl-pop 5.6s ease-out infinite both; } {S} .a20-cake .cherry:nth-of-type(2) { animation-delay: .12s; } {S} .a20-cake .cherry:nth-of-type(3) { animation-delay: .24s; }')."\n";
}
$newCss = $css."/* {$marker}: انميشن الكيكة وقت تجهيز الصورة */\n{$rules}"
    .'@keyframes a20cl-drop { 0% { transform: translateY(-50px); opacity: 0; } 10% { transform: translateY(0); opacity: 1; } 13% { transform: translateY(-4px); } 16%, 88% { transform: translateY(0); opacity: 1; } 100% { transform: translateY(0); opacity: 0; } } /* الكيس يرسم الحافة الفوقية من اليسار لليمين، وبعدها التحتية، وبعدها حبال الكريمة */ @keyframes a20cl-top { 0%, 18% { stroke-dashoffset: 220; opacity: 1; } 42%, 88% { stroke-dashoffset: 0; opacity: 1; } 100% { stroke-dashoffset: 0; opacity: 0; } } @keyframes a20cl-bottom { 0%, 46% { stroke-dashoffset: 220; opacity: 1; } 68%, 88% { stroke-dashoffset: 0; opacity: 1; } 100% { stroke-dashoffset: 0; opacity: 0; } } @keyframes a20cl-swag { 0%, 68% { stroke-dashoffset: 220; opacity: 1; } 78%, 88% { stroke-dashoffset: 0; opacity: 1; } 100% { stroke-dashoffset: 0; opacity: 0; } } @keyframes a20cl-bag { 0%, 14% { transform: translate(40px, 70px); opacity: 0; } 18% { transform: translate(50px, 90px); opacity: 1; } 42% { transform: translate(150px, 90px); opacity: 1; } 46% { transform: translate(50px, 146px); opacity: 1; } 68% { transform: translate(150px, 146px); opacity: 1; } 74%, 100% { transform: translate(166px, 126px); opacity: 0; } } @keyframes a20cl-pop { 0%, 76% { transform: scale(0); opacity: 0; } 81% { transform: scale(1.35); opacity: 1; } 85%, 88% { transform: scale(1); opacity: 1; } 100% { transform: scale(1); opacity: 0; } }'."\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v=8"', $html);
$newHtml = str_replace('a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', $newHtml);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق (المنتجات: {$p[1]})، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-ready-baking-'.$stamp;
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
