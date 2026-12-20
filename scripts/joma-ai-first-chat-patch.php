<?php

/*
 * محادثة الطلب الخاص في jomacake.com قبل أول صورة: كل رسالة تروح للذكاء الاصطناعي (مثل ar.jomacake.com)
 * يفهم الكتابة على الكيكة بأي صيغة ("مش حابة تكون كتابة" = بدون كتابة)، ويرد على أي كلام ثاني بشكل طبيعي.
 * نقاط التفكير تطلع بس وهو فعلاً يفكر (شلنا الثانية ونص الوهمية قبل الجمل المحفوظة).
 * لو الذكاء الاصطناعي ما رد: ترجع الطريقة القديمة (a20-first-chat) كاحتياط.
 * يحتاج قبله: joma-first-chat-patch.php و joma-chat-look-patch.php (موجودين).
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ai-first-chat-patch.php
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
$marker = 'a20-ai-first';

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

// 1) الرد الوهمي: نقاط ثانية ونص وبعدين جملة محفوظة ← الجملة على طول (تستخدم بس لو الذكاء الاصطناعي ما رد)
$oldSay = "/function jomaFirstChatSay\(key\) \{\n[ \t]*\/\/ a20-chat-look:[^\n]*\n([ \t]*)const en = [^\n]*\n[ \t]*const text = [^\n]*\n.*?setTimeout\(\(\) => \{ dots\.remove\(\); bubble\('assistant', text\); \}, 1500\);\n([ \t]*)\}/s";
if (preg_match_all($oldSay, $source) !== 1) {
    stop('ما لقيت jomaFirstChatSay (مع النقاط الوهمية) بالشكل المتوقع.');
}

// 2) خطوة ما قبل أول صورة في sendChat
$oldBase = "/if \(!base\) \{\n([ \t]*)const choice = firstChatAwaiting \? firstChatChoice\(text\) : '';\n.*?if \(choice === 'generate' && firstChatAwaiting\) void runAi\(generateFirstDescription\);\n[ \t]*return;\n([ \t]*)\}/s";
if (preg_match_all($oldBase, $source) !== 1) {
    stop('ما لقيت خطوة ما قبل الصورة في sendChat بالشكل المتوقع.');
}
foreach (['function localizedChat(', 'function runAi(', 'function spec(', 'function generateFirstDescription(', 'let jomaFirstChatStage = \'\';'] as $need) {
    if (! str_contains($source, $need)) {
        stop("ما لقيت {$need} في الملف.");
    }
}

$patched = preg_replace_callback($oldSay, fn ($m) => "function jomaFirstChatSay(key) {\n"
    ."{$m[1]}// a20-ai-first: بدون نقاط وهمية (النقاط تطلع بس وقت ما الذكاء الاصطناعي يفكر)\n"
    ."{$m[1]}const en = /^en/i.test(document.documentElement.lang || '');\n"
    ."{$m[1]}bubble('assistant', jomaFirstChatText[key][en ? 1 : 0]);\n"
    ."{$m[2]}}", $source, 1);

$patched = preg_replace_callback($oldBase, function ($m) {
    $i = $m[1];
    $o = $m[2];
    $js = <<<'JS'
// a20-ai-first: كل رسالة قبل أول صورة تروح للذكاء الاصطناعي: يفهم الكتابة على الكيكة وأي كلام ثاني، والنقاط تطلع بس وهو يفكر
appendCakeMessagePhotos(bubble('user',description),attached);
if (!jomaFirstMessages.length) jomaFirstNoteBase = $('joma-flow-notes').value.trim();
jomaFirstMessages.push({role:'user',content:(attached.length ? description + ' [صور مرفقة للتوضيح]' : description).slice(0,500)});
finishChatMessage(input,attached);
void runAi(async (signal,current) => {
  let reply;
  try {
    const form = spec();
    form.set('stage','first');
    form.set('messages',JSON.stringify(jomaFirstMessages.slice(-12)));
    reply = await localizedChat(form,signal);
  } catch (error) {
    if (signal.aborted || !current()) throw error;
    // الذكاء الاصطناعي ما رد: الطريقة القديمة
    const choice = firstChatAwaiting ? firstChatChoice(text) : '';
    if (!choice) { jomaFirstChatStep(text); return; }
    reply = {action:choice,reply:'',note:''};
  }
  if (!current()) return;
  // الوصف (والكتابة) اللي فهمه الذكاء الاصطناعي من المحادثة كلها
  if (reply.note) $('joma-flow-notes').value = [jomaFirstNoteBase,String(reply.note).trim()].filter(Boolean).join(' • ').slice(0,500);
  if (reply.action !== 'generate' && reply.reply) {
    bubble('assistant',reply.reply);
    jomaFirstMessages.push({role:'assistant',content:String(reply.reply).slice(0,500)});
  }
  if (reply.action === 'skip') {
    firstChatAwaiting = false;
    if (!reply.reply) bubble('assistant',firstChatCopy.skip);
    chatInput.blur();
  } else if (reply.action === 'generate') {
    if (quota === 0) {
      firstChatAwaiting = false;
      bubble('assistant',firstChatCopy.noQuota);
      return;
    }
    firstChatAwaiting = true;
    await generateFirstDescription(signal,current);
    jomaFirstMessages.length = 0;
  } else {
    firstChatAwaiting = true;
  }
});
return;
JS;
    $js = implode("\n", array_map(fn ($line) => $line === '' ? '' : $i.$line, explode("\n", $js)));

    return "if (!base) {\n{$js}\n{$o}}";
}, $patched, 1);

$patched = preg_replace("/\n([ \t]*)let jomaFirstChatStage = '';/", "\n\$1let jomaFirstChatStage = '';\n\$1const jomaFirstMessages = []; // a20-ai-first: محادثة ما قبل أول صورة\n\$1let jomaFirstNoteBase = '';", $patched ?? '', 1);
if (! is_string($patched) || ! str_contains($patched, $marker) || ! str_contains($patched, 'const jomaFirstMessages = [];') || str_contains($patched, '}, 1500);')) {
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

$backup = $file.'.before-ai-first-'.date('Ymd-His');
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
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  cp ".escapeshellarg($backup).' '.escapeshellarg($file)."\n";
