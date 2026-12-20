<?php

/*
 * خانة المحادثة وفقاعة التفكير في jomacake.com/special-order (special-order/index.php عند عوض)
 * عشان تصير مثل ar.jomacake.com/special-order:
 *   - خانة رفيعة سطر واحد و + جنبها على اليسار، تكبر مع الكتابة، والإرسال من زر الكيبورد (بدون زر "إرسال")
 *   - فقاعة التفكير (ثلاث نقاط) قبل ردود المحادثة الأولى (سؤال الكتابة، "حابة أولّد لك الصورة؟")
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-chat-look-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 * الرجوع:   السكربت يطبع أمر الرجوع (نسخة احتياطية قبل أي تعديل).
 */

$file = '/home/jomawqgx/public_html/jomacake/special-order/index.php';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $file = $arg;
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-chat-look';

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي في الملف.\n");
    exit(1);
}

if (! is_file($file) || ! is_readable($file)) {
    stop("ما لقيت الملف: {$file}");
}
$source = file_get_contents($file);
if (str_contains($source, $marker)) {
    echo "✅ التعديل موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}
if (! str_contains($source, 'a20-first-chat')) {
    stop('شغّلي أول سكربت المحادثة: joma-first-chat-patch.php');
}
$patched = $source;
$notes = [];

// 1) شكل الخانة: بعد قاعدة زر الإرسال في تصميم عوض (CSS يجي بعدها فيغلبها)
$anchor = '/(#joma1195-ai \.chat-input \.btn\{grid-area:send;[^\n]*\n)/';
if (preg_match_all($anchor, $patched) !== 1) {
    stop('ما لقيت تصميم خانة المحادثة بالشكل المتوقع (#joma1195-ai .chat-input .btn).');
}
$css = '/* a20-chat-look: خانة رفيعة و + جنبها، والإرسال من الكيبورد، والخانة تكبر مع الكتابة (مثل ar.jomacake.com) */'."\n"
    .'#joma1195-ai .chat-input{display:flex!important;gap:8px;align-items:flex-end}'."\n"
    .'#joma1195-ai #chat-input{flex:1;min-width:0;min-height:46px;height:46px;max-height:160px;padding:11px 14px;border-radius:14px;line-height:1.5}'."\n"
    .'#joma1195-ai .chat-input #chat-send{display:none!important}'."\n"
    .'[dir="rtl"] #joma1195-ai .chat-input .chat-attach{order:2}'."\n";
$patched = preg_replace($anchor, '$1'.str_replace(['\\', '$'], ['\\\\', '\\$'], $css), $patched, 1);

// إرسال من الكيبورد: لازم يكون موجود في كود عوض، وإلا ما نخفي زر الإرسال
if (! str_contains($patched, "chatInput.setAttribute('enterkeyhint', 'send')") || ! str_contains($patched, "chatInput.addEventListener('keydown'")) {
    stop('ما لقيت الإرسال من الكيبورد في الملف، فما راح أخفي زر الإرسال.');
}

// مثال أقصر يناسب الخانة الرفيعة
$oldPlaceholder = 'placeholder="مثال: خلي الورد أبيض وزيدي لمسة ذهبي"';
if (substr_count($patched, $oldPlaceholder) === 1) {
    $patched = str_replace($oldPlaceholder, 'placeholder="مثال: خلي الورد أبيض"', $patched);
    $notes[] = 'قصّرت المثال في الخانة.';
}

// 2) فقاعة التفكير قبل ردود المحادثة الأولى (نفس نقاط التصميم الموجودة عند عوض: joma-visual-thinking-dots)
$oldSay = "/function jomaFirstChatSay\(key\) \{\n([ \t]*)const en = \/\^en\/i\.test\(document\.documentElement\.lang \|\| ''\);\n[ \t]*bubble\('assistant', jomaFirstChatText\[key\]\[en \? 1 : 0\]\);\n[ \t]*\}/";
if (preg_match_all($oldSay, $patched, $m) !== 1) {
    stop('ما لقيت jomaFirstChatSay بالشكل المتوقع.');
}
$i = $m[1][0];
$o = substr($i, 0, -2);
$newSay = "function jomaFirstChatSay(key) {\n"
    ."{$i}// a20-chat-look: فقاعة التفكير (ثلاث نقاط) ثانية ونص قبل الرد\n"
    ."{$i}const en = /^en/i.test(document.documentElement.lang || '');\n"
    ."{$i}const text = jomaFirstChatText[key][en ? 1 : 0];\n"
    ."{$i}const thread = document.getElementById('chat-thread');\n"
    ."{$i}if (!thread) { bubble('assistant', text); return; }\n"
    ."{$i}const dots = document.createElement('div');\n"
    ."{$i}dots.className = 'bubble assistant typing';\n"
    ."{$i}dots.innerHTML = '<span class=\"joma-visual-thinking-dots\" aria-hidden=\"true\"><i></i><i></i><i></i></span>';\n"
    ."{$i}thread.append(dots);\n"
    ."{$i}thread.scrollTop = thread.scrollHeight;\n"
    ."{$i}setTimeout(() => { dots.remove(); bubble('assistant', text); }, 1500);\n"
    ."{$o}}";
$patched = preg_replace($oldSay, str_replace(['\\', '$'], ['\\\\', '\\$'], $newSay), $patched, 1);

if (! is_string($patched) || substr_count($patched, $marker) !== 2) {
    stop('صار خطأ وقت تجهيز التعديل.');
}

// 3) لو فيه CSP hash ثابت لسكربت أو ستايل تغيّر، نحدّثه عشان المتصفح ما يوقفه
foreach (['script', 'style'] as $tag) {
    $re = "#<{$tag}\\b[^>]*>(.*?)</{$tag}>#s";
    if (preg_match_all($re, $source, $old) && preg_match_all($re, $patched, $new) && count($old[1]) === count($new[1])) {
        foreach ($old[1] as $k => $body) {
            if ($body === $new[1][$k]) {
                continue;
            }
            $oldHash = 'sha256-'.base64_encode(hash('sha256', $body, true));
            $newHash = 'sha256-'.base64_encode(hash('sha256', $new[1][$k], true));
            $count = substr_count($patched, $oldHash);
            if ($count > 0) {
                $patched = str_replace($oldHash, $newHash, $patched);
                $notes[] = "حدّثت CSP hash ({$tag}، {$count} مكان).";
            }
        }
    }
}

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق على الملف، وما تغيّر شي.\n";
    foreach ($notes as $note) {
        echo "   {$note}\n";
    }
    exit(0);
}

$backup = $file.'.before-chat-look-'.date('Ymd-His');
if (! copy($file, $backup)) {
    stop('ما قدرت أسوي نسخة احتياطية.');
}
if (file_put_contents($file, $patched, LOCK_EX) === false) {
    copy($backup, $file);
    stop('ما قدرت أكتب الملف، ورجّعت النسخة الأصلية.');
}

$lint = shell_exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file).' 2>&1');
if (! is_string($lint) || ! str_contains($lint, 'No syntax errors')) {
    copy($backup, $file);
    stop("فحص PHP فشل، ورجّعت النسخة الأصلية:\n".trim((string) $lint));
}

echo "✅ تم التعديل.\n";
foreach ($notes as $note) {
    echo "   {$note}\n";
}
echo "النسخة الاحتياطية: {$backup}\n";
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  cp ".escapeshellarg($backup).' '.escapeshellarg($file)."\n";
