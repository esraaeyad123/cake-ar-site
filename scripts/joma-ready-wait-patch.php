<?php

/*
 * صفحة المنتج الجديدة في jomacake.com (نفس منتجات joma-ready-look-patch.php، الحين 312):
 * وقت تجهيز صورة الذكاء الاصطناعي تطلع نافذة الانتظار نفسها اللي في صفحة الطلب الخاص:
 * انميشن الكيكة (Lottie) + "الرجاء الانتظار، جاري التوليد" + عداد الثواني + جملة توضيح.
 * وتنشال فقاعة الكيكة الصغيرة اللي في المحادثة (joma-ready-baking-patch.php).
 * يحتاج قبله: joma-ready-baking-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-wait-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-wait';

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

$htmlFile = $root.'/index-spa-legacy.html';
$cssFile = $root.'/assets/joma-a20-ready-v1.css';
$lottieFile = $root.'/assets/joma-a20-cake-loader.json';
$lottieSource = dirname(__DIR__).'/resources/animations/cake-loader.json';
if (! is_file($htmlFile) || ! is_file($cssFile)) {
    stop('شغّلي أول: joma-ready-look-patch.php');
}
if (! is_file($lottieSource) || json_decode(file_get_contents($lottieSource)) === null) {
    stop('ملف انميشن الكيكة مو موجود في المشروع. سوّي git pull وجربي.');
}
$html = file_get_contents($htmlFile);
$css = file_get_contents($cssFile);
if (! preg_match('~src="/assets/(joma-interactive[^"?]*\.js)[^"]*a20-ready=(\d+)"~', $html, $m)) {
    stop('ما لقيت ملف الصفحة الجديدة في index-spa-legacy.html.');
}
$jsFile = $root.'/assets/'.$m[1];
$js = file_get_contents($jsFile);

if (str_contains($css, $marker) && str_contains($js, $marker) && is_file($lottieFile)) {
    echo "✅ التعديل موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}
if (! str_contains($css, 'a20-ready-baking') || ! str_contains($js, 'a20-ready-baking') || ! preg_match('~joma-a20-ready-v1\.css\?v=([a-z0-9]+)"~', $html, $v)) {
    stop('تعديل انميشن الكيكة مو موجود. شغّلي أول: joma-ready-baking-patch.php');
}
if (str_contains($css, $marker) || str_contains($js, $marker)) {
    stop('التعديل منطبق نص نص. رجّعي من النسخ الاحتياطية وشغّلي من جديد.');
}
if (! preg_match('~\(المنتجات: ([0-9,]+)\)~', $css, $p)) {
    stop('ما لقيت أرقام المنتجات في ملف التصميم.');
}

// 1) فقاعة الكيكة في المحادثة تصير نافذة الانتظار (ثابتة فوق الصفحة)
$start = strpos($js, "    /* a20-ready-baking */ jomaReadyAiBusy.value ? C('div', { class: 'a20-msg a20-bot a20-baking'");
$end = $start === false ? false : strpos($js, "      : a20ChatBusy.value ? C('p'", $start);
if ($start === false || $end === false || ! preg_match('~innerHTML: ("(?:[^"\\\\]|\\\\.)*")~', substr($js, $start, $end - $start), $svg)) {
    stop('كود المحادثة متغيّر عن اللي أعرفه. ما عدّلت شي، كلّميني.');
}
$wait = "    /* {$marker} */ jomaReadyAiBusy.value ? C('div', { class: 'a20-wait', role: 'dialog', 'aria-live': 'polite', 'aria-label': 'جاري التوليد' }, [C('div', { class: 'a20-wait-sheet' }, [\n"
    ."      C('div', { class: 'a20-lottie', 'aria-hidden': 'true' }), C('div', { class: 'a20-wait-svg', innerHTML: {$svg[1]} }),\n"
    ."      C('h2', null, 'الرجاء الانتظار، جاري التوليد'),\n"
    ."      C('div', { class: 'a20-wait-time' }, a20WaitLeft.value > 0 ? a20WaitLeft.value + ' ثانية' : 'قربنا… ثواني بس'),\n"
    ."      C('p', null, 'الذكاء الاصطناعي يجهّز صورة كيكتك، ممكن ياخذ دقيقة أو أكثر.'),\n"
    ."    ])])\n";
$newJs = substr($js, 0, $start).$wait.substr($js, $end);

// 2) العداد وانميشن Lottie (تتحمّل أول مرة تطلع فيها النافذة بس)
$anchor = "/* a20-ready-chat */\n";
if (substr_count($newJs, $anchor) !== 1) {
    stop('كود المحادثة متغيّر عن اللي أعرفه. ما عدّلت شي، كلّميني.');
}
$module = "/* {$marker} */\n"
    ."const a20WaitLeft = ce(60);\n"
    ."let a20WaitStart = 0;\n"
    ."let a20LottieData;\n"
    ."function a20LottieLoad() {\n"
    ."  if (a20LottieData) return a20LottieData;\n"
    ."  a20LottieData = Promise.all([\n"
    ."    window.lottie ? Promise.resolve() : new Promise((ok, no) => { const s = document.createElement('script'); s.src = 'https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.12.2/lottie.min.js'; s.onload = ok; s.onerror = no; document.head.appendChild(s); }),\n"
    ."    fetch('/assets/joma-a20-cake-loader.json?v=1').then(r => r.json()),\n"
    ."  ]).then(([, data]) => data);\n"
    ."  a20LottieData.catch(() => {});\n"
    ."  return a20LottieData;\n"
    ."}\n"
    ."setInterval(() => {\n"
    ."  if (!jomaReadyAiBusy.value || !a20On()) { a20WaitStart = 0; return; }\n"
    ."  if (!a20WaitStart) a20WaitStart = Date.now();\n"
    ."  a20WaitLeft.value = 60 - Math.round((Date.now() - a20WaitStart) / 1000);\n"
    ."  const box = document.querySelector('.a20-lottie:not([data-a20])');\n"
    ."  if (!box) return;\n"
    ."  box.setAttribute('data-a20', '1');\n"
    ."  a20LottieLoad().then(data => { if (!window.lottie || !box.isConnected) return; const anim = lottie.loadAnimation({ container: box, renderer: 'svg', loop: true, autoplay: true, animationData: data }); anim.addEventListener('DOMLoaded', () => box.classList.add('ready')); }).catch(() => {});\n"
    ."}, 1000);\n";
$newJs = str_replace($anchor, $module.$anchor, $newJs);

$rules = '';
foreach (explode(',', $p[1]) as $id) {
    $S = ".jr-layout[data-jr-product=\"{$id}\"]";
    $rules .= "{$S} .a20-wait { position: fixed; inset: 0; z-index: 10000; background: rgba(75,21,40,.45); display: flex; align-items: center; justify-content: center; padding: 16px; }\n"
        ."{$S} .a20-wait-sheet { background: #fff; width: 100%; max-width: 420px; border-radius: 20px; text-align: center; padding: 26px 18px 22px; color: #4B1528; }\n"
        ."{$S} .a20-wait-sheet h2 { margin: 0 0 4px; font-size: 18px; font-weight: 800; }\n"
        ."{$S} .a20-wait-sheet p { margin: 6px 0 0; font-size: 12px; line-height: 1.6; color: #8A6B76; }\n"
        ."{$S} .a20-wait-time { font-size: 26px; font-weight: 800; color: #D4537E; margin: 8px 0 2px; }\n"
        ."{$S} .a20-lottie { width: 200px; height: 180px; margin: 0 auto 2px; display: none; }\n"
        ."{$S} .a20-lottie.ready { display: block; }\n"
        ."{$S} .a20-lottie.ready + .a20-wait-svg { display: none; }\n"
        ."{$S} .a20-wait-svg .a20-cake { width: 170px; height: 150px; }\n";
}
$newCss = $css."/* {$marker}: نافذة الانتظار مثل صفحة الطلب الخاص */\n{$rules}";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v=9"', $html);
$newHtml = str_replace('a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', $newHtml);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق (المنتجات: {$p[1]})، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-ready-wait-'.$stamp;
    if (! copy($file, $backups[$file])) {
        stop('ما قدرت أسوي نسخة احتياطية.');
    }
}
if (! copy($lottieSource, $lottieFile) || file_put_contents($jsFile, $newJs) === false || file_put_contents($cssFile, $newCss) === false || file_put_contents($htmlFile, $newHtml) === false) {
    foreach ($backups as $file => $backup) {
        copy($backup, $file);
    }
    @unlink($lottieFile);
    stop('ما قدرت أكتب الملفات، ورجّعت كل شي مثل ما كان.');
}

echo "✅ تم التعديل (المنتجات: {$p[1]}).\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))." && rm '{$lottieFile}'\n";
