<?php

/*
 * صفحة المنتج الجديدة في jomacake.com (نفس منتجات joma-ready-look-patch.php، الحين 312): تكملة سادسة
 * - زر AR على الصورة تحت يسار مثل ar.jomacake.com: يفتح صفحتنا بنفس الشكل والمقاس والطبقات،
 *   والزبون يضغط AR هناك ويشوف الكيكة على طاولته
 * - كلام التبويبات أصغر وبدون بولد
 * - خانة المحادثة مثل صفحتنا: سطر واحد يكبر مع الكتابة، الإرسال من زر الكيبورد، و + للصور
 * الهيدر والفوتر ما ينلمسون.
 * يحتاج قبله: joma-ready-look6-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-look7-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-look7';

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
if (! str_contains($css, 'a20-ready-look6') || ! preg_match('~joma-a20-ready-v1\.css\?v=([a-z0-9]+)"~', $html, $v)) {
    stop('التعديل السادس مو موجود. شغّلي أول: joma-ready-look6-patch.php');
}
if (str_contains($css, $marker) || str_contains($js, $marker)) {
    stop('التعديل منطبق نص نص. رجّعي من النسخ الاحتياطية وشغّلي من جديد.');
}
if (! preg_match('~\(المنتجات: ([0-9,]+)\)~', $css, $p)) {
    stop('ما لقيت أرقام المنتجات في ملف التصميم.');
}

// زر AR بعد زر المفضلة داخل الصورة، للمنتجات المختارة بس
$old = "          onClick: () => Tn(product.id),\n        }) : null,\n      ]),";
if (substr_count($js, $old) !== 1 || ! str_contains($js, 'const a20 = [') || ! str_contains($js, 'function a20Layers()')) {
    stop('كود الصفحة متغيّر عن اللي أعرفه (زر المفضلة). ما عدّلت شي، كلّميني.');
}
$arIcon = '<svg viewBox="0 0 36 34" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M5.5 15.5 14 12.5l8.5 3L14 18.5z"/><path d="M5.5 15.5v10l8.5 3v-10M22.5 15.5v10l-8.5 3"/><path d="M10.5 7v4.8l4 2.2 4-2.2V7z" fill="#fff"/><path d="M14.5 9.2V14"/><path d="M10.5 7 14.5 4.8 18.5 7 14.5 9.2z" fill="#fff"/><rect x="18" y="20.5" width="12.5" height="8.5" rx="2" fill="#fff"/><path d="M21.2 20.5l1-1.7h3.4l1 1.7"/><circle cx="24.25" cy="24.8" r="2.3"/><path d="M28.5 10c.3 1.9.6 2.2 2.5 2.5-1.9.3-2.2.6-2.5 2.5-.3-1.9-.6-2.2-2.5-2.5 1.9-.3 2.2-.6 2.5-2.5z" fill="currentColor" stroke="none"/></svg>';
$new = "          onClick: () => Tn(product.id),\n        }) : null,\n        /* {$marker} */ a20 ? C('a', { class: 'a20-ar', 'aria-label': 'شاهدها على طاولتك (AR)', title: 'AR', target: '_blank', rel: 'noopener',\n"
    ."        href: 'https://ar.jomacake.com/products/' + product.id + '?' + new URLSearchParams({ ar: '1', shape: (selectedShape && selectedShape !== 'original' ? selectedShape : originalShape) || '', size: String(Y.value ?? ''), layers: String(a20Layers() || '') }),\n"
    ."        innerHTML: ".json_encode($arIcon, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).",\n        }) : null,\n      ]),";
$newJs = str_replace($old, $new, $js);

// خانة المحادثة مثل صفحتنا: سطر واحد يكبر مع الكتابة، والإرسال من زر الكيبورد (حتى في الكيبورد العربي بالآيفون)، و + للصور
$chatEdits = [
    "C('textarea', { value: jomaReadyAiText.value, maxlength: 500, rows: 2, enterkeyhint: 'send', disabled: jomaReadyAiBusy.value,"
        => "C('textarea', { value: jomaReadyAiText.value, maxlength: 500, rows: a20 ? 1 : 2, enterkeyhint: 'send', disabled: jomaReadyAiBusy.value, style: a20 && !jomaReadyAiText.value ? { height: '' } : null,\n"
        ."              onBeforeinput: event => { if (a20 && (event.inputType === 'insertLineBreak' || event.inputType === 'insertParagraph')) { event.preventDefault(); a20ChatSend(); } },",
    "onInput: event => { jomaReadyAiText.value = event.target.value; },\n              onKeydown:"
        => "onInput: event => { jomaReadyAiText.value = event.target.value; if (a20) { const box = event.target; box.style.height = 'auto'; box.style.height = Math.min(box.scrollHeight + 2, 160) + 'px'; } },\n              onKeydown:",
    "C('span', null, jomaReadyAiFiles.value.length ? 'الصور المرجعية ('"
        => "C('span', null, a20 ? '+' + (jomaReadyAiFiles.value.length || '') : jomaReadyAiFiles.value.length ? 'الصور المرجعية ('",
];
foreach ($chatEdits as $from => $to) {
    if (substr_count($newJs, $from) !== 1) {
        stop('كود الصفحة متغيّر عن اللي أعرفه (خانة المحادثة). ما عدّلت شي، كلّميني.');
    }
    $newJs = str_replace($from, $to, $newJs);
}

$rules = '';
$tabs = '';
foreach (explode(',', $p[1]) as $id) {
    $s = ".jr-layout[data-jr-product=\"{$id}\"]";
    $rules .= "{$s} .jr-picture { position: relative; }\n"
        ."{$s} .a20-ar { position: absolute; left: 12px; bottom: 12px; z-index: 3; display: grid; place-items: center; padding: 6px 8px; border-radius: 16px; background: #FDF6F8; color: #9A3556; border: 1.8px solid #D4537E; box-shadow: 0 2px 8px rgba(75,21,40,.12); text-decoration: none; }\n"
        ."{$s} .a20-ar svg { width: 42px; height: 40px; stroke-width: 1.1; }\n"
        ."{$s} .jr-ai { display: flex; flex-wrap: wrap; gap: 8px; align-items: flex-end; }\n"
        ."{$s} .jr-ai > * { flex: 0 0 100%; min-width: 0; }\n"
        ."{$s} .jr-ai > .jr-writing { flex: 1 1 0; margin: 0; }\n"
        ."{$s} .jr-ai > .jr-ai-actions { flex: 0 0 auto; margin: 0; }\n"
        ."{$s} .jr-ai .jr-writing textarea { box-sizing: border-box; min-height: 46px; height: 46px; max-height: 160px; padding: 11px 14px; border-radius: 14px; font-size: 16px; line-height: 1.5; resize: none; overflow-y: auto; }\n"
        ."{$s} .jr-ai .jr-ai-send { display: none; }\n"
        ."{$s} .jr-ai .jr-ai-upload { width: 46px; height: 46px; min-height: 0; padding: 0; border-radius: 50%; display: grid; place-items: center; font-size: 22px; font-weight: 500; line-height: 1; }\n";
    $tabs .= "  {$s} .jr-tabs > button, {$s} .jr-tabs > button span { font-size: 11px !important; font-weight: 500 !important; }\n"
        ."  {$s} .jr-tabs > button[aria-current=\"step\"], {$s} .jr-tabs > button[aria-current=\"step\"] span { font-weight: 600 !important; }\n";
}
$newCss = $css."/* {$marker}: زر AR، التبويبات، وخانة المحادثة مثل صفحتنا */\n{$rules}@media (max-width: 759px) {\n{$tabs}}\n";
$newHtml = str_replace('joma-a20-ready-v1.css?v='.$v[1].'"', 'joma-a20-ready-v1.css?v=7"', $html);
$newHtml = str_replace('a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', $newHtml);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق (المنتجات: {$p[1]})، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-ready-look7-'.$stamp;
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
