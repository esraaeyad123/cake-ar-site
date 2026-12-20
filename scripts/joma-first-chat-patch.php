<?php

/*
 * تصليح محادثة الطلب الخاص في jomacake.com (special-order/index.php عند عوض)
 * عشان تمشي مثل ar.jomacake.com/special-order:
 *   الوصف ← "وش حابة تكون الكتابة على الكيكة؟" ← "تمام، حابة أولّد لك الصورة بالذكاء الاصطناعي؟" ← نعم / لا
 * بدل ما يتكرر "كلامك واضح 👌 تبين أولّد لك صورة…" بعد كل رسالة.
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-first-chat-patch.php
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
$marker = 'a20-first-chat';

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
    echo "✅ التصليح موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}

// 1) المكان اللي يكرر السؤال: أي رسالة مو "نعم" أو "لا" ترجّع نفس السؤال
$old = '/if \(!choice\) \{\s*rememberDesignNote\(text\);\s*firstChatAwaiting = true;\s*bubble\(\'assistant\',\s*firstChatCopy\.ask\);\s*\}/';
if (preg_match_all($old, $source) !== 1) {
    stop('ما لقيت كود سؤال المحادثة بالشكل المتوقع (لازم يكون مرة وحدة بالضبط). يمكن الملف تغيّر.');
}

// 2) نضيف خطوات المحادثة قبل function sendChat()
if (preg_match_all('/\n([ \t]*)function sendChat\(\) \{/', $source, $m) !== 1) {
    stop('ما لقيت function sendChat() مرة وحدة بالضبط.');
}
$indent = $m[1][0];

$steps = <<<'JS'
// a20-first-chat: مثل ar.jomacake.com: الوصف ← سؤال الكتابة ← "تمام، حابة أولّد لك الصورة؟" ← نعم / لا (بدون تكرار السؤال)
let jomaFirstChatStage = '';
const jomaFirstChatText = {
  writing: ['وش حابة تكون الكتابة على الكيكة؟', 'What would you like written on the cake?'],
  confirm: ['تمام، حابة أولّد لك الصورة بالذكاء الاصطناعي؟', 'Great! Would you like me to generate the image with AI?'],
  added: ['تمام، ضفتها للوصف 👍', 'Got it, I added that to the description 👍'],
};
function jomaFirstChatSay(key) {
  const en = /^en/i.test(document.documentElement.lang || '');
  bubble('assistant', jomaFirstChatText[key][en ? 1 : 0]);
}
function jomaFirstChatStep(text) {
  const clean = String(text || '').toLowerCase().replace(/[\u064b-\u065f\u0670]/g, '')
    .replace(/[أإآ]/g, 'ا').replace(/[.!؟?،,؛\s]+/g, ' ').trim();
  if (jomaFirstChatStage === 'writing') {
    if (!clean || /^(نعم|اي|ايوه|ايوا|ايوة|اكيد|تمام|طيب|اوك|اوكي|yes|ok|okay)$/.test(clean)) {
      jomaFirstChatSay('writing');
      return;
    }
    const none = /^(لا|لا شكرا|لا شي|لا شيء|ولا شي|ولا شيء|بدون|بدون كتابه|بدون كتابة|ما ابي|ما ابغى|مابي|مابغى|no|none|nothing|no text)$/.test(clean)
      || /(بدون|ما|مو|لا) ?(ابي|ابغى|ابغي|بدي|ابدي|ودي|نبي)? ?(اي )?(كتاب|اكتب|نكتب|يكتب|تكتب|تنكتب)/.test(clean);
    rememberDesignNote(none ? 'بدون كتابة على الكيكة' : 'الكتابة على الكيكة: ' + String(text).trim());
    jomaFirstChatStage = 'confirm';
    firstChatAwaiting = true;
    jomaFirstChatSay('confirm');
    return;
  }
  if (jomaFirstChatStage === 'confirm') {
    rememberDesignNote(text);
    if (!firstChatAwaiting) {
      firstChatAwaiting = true;
      jomaFirstChatSay('confirm');
    } else {
      jomaFirstChatSay('added');
    }
    return;
  }
  rememberDesignNote(text);
  if (/(اكتب|مكتوب|كتابه|كتابة|عباره|عبارة|written|write)/.test(clean)) {
    jomaFirstChatStage = 'confirm';
    firstChatAwaiting = true;
    jomaFirstChatSay('confirm');
    return;
  }
  jomaFirstChatStage = 'writing';
  jomaFirstChatSay('writing');
}

JS;
$steps = implode("\n", array_map(fn ($line) => $line === '' ? '' : $indent.$line, explode("\n", $steps)));

$patched = preg_replace($old, "if (!choice) {\n        jomaFirstChatStep(text);\n      }", $source, 1);
$patched = preg_replace('/\n([ \t]*)function sendChat\(\) \{/', "\n".str_replace(['\\', '$'], ['\\\\', '\\$'], $steps)."\n\$1function sendChat() {", $patched, 1);
if (! is_string($patched) || ! str_contains($patched, $marker) || ! str_contains($patched, 'jomaFirstChatStep(text);')) {
    stop('صار خطأ وقت تجهيز التعديل.');
}

// 3) لو فيه CSP hash ثابت للسكربت، نحدّثه عشان المتصفح ما يوقف السكربت بعد التعديل
$hashNotes = [];
if (preg_match_all('#<script\b[^>]*>(.*?)</script>#s', $source, $oldScripts) && preg_match_all('#<script\b[^>]*>(.*?)</script>#s', $patched, $newScripts)
    && count($oldScripts[1]) === count($newScripts[1])) {
    foreach ($oldScripts[1] as $i => $body) {
        if ($body === $newScripts[1][$i]) {
            continue;
        }
        $oldHash = 'sha256-'.base64_encode(hash('sha256', $body, true));
        $newHash = 'sha256-'.base64_encode(hash('sha256', $newScripts[1][$i], true));
        $count = substr_count($patched, $oldHash);
        if ($count > 0) {
            $patched = str_replace($oldHash, $newHash, $patched);
            $hashNotes[] = "حدّثت CSP hash للسكربت ({$count} مكان).";
        }
    }
}

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق على الملف، وما تغيّر شي.\n";
    foreach ($hashNotes as $note) {
        echo "   {$note}\n";
    }
    exit(0);
}

$backup = $file.'.before-first-chat-'.date('Ymd-His');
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
foreach ($hashNotes as $note) {
    echo "   {$note}\n";
}
echo "النسخة الاحتياطية: {$backup}\n";
echo "للرجوع لو صار شي:\n  cp ".escapeshellarg($backup).' '.escapeshellarg($file)."\n";
