<?php

/*
 * صفحة المنتج الجديدة في jomacake.com (نفس منتجات joma-ready-look-patch.php، الحين 312):
 * الذكاء يصير محادثة مثل ar.jomacake.com. الزبونة تكتب، والذكاء يرد ويسأل عن الكتابة على الكيكة،
 * وبعدين يولّد الصورة، وبعدها كل رسالة تعديل تتحول لتعديل على آخر صورة.
 * يستخدم صفحة الذكاء المخفية في ar.jomacake.com (لازم يكون فيها المحادثة: git pull قبل).
 * يحتاج قبله: joma-ready-look-patch.php
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-chat-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-chat';

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

function once(string $source, string $old, string $new, string $what): string
{
    $count = substr_count($source, $old);
    if ($count !== 1) {
        stop("ما لقيت مكان \"{$what}\" مرة وحدة بالضبط (لقيته {$count} مرات).");
    }

    return str_replace($old, $new, $source);
}

$htmlFile = $root.'/index-spa-legacy.html';
$cssFile = $root.'/assets/joma-a20-ready-v1.css';
if (! is_file($htmlFile) || ! is_file($cssFile)) {
    stop('شغّلي أول: joma-ready-look-patch.php');
}
$html = file_get_contents($htmlFile);
if (! preg_match('~src="/assets/(joma-interactive[^"?]*\.js)[^"]*a20-ready=(\d+)"~', $html, $m)) {
    stop('ما لقيت رابط ملف المتجر بعد التعديلات الأولى. شغّلي أول: joma-ready-look-patch.php');
}
$jsFile = $root.'/assets/'.$m[1];
$js = file_get_contents($jsFile);
$css = file_get_contents($cssFile);
if (str_contains($js, $marker) && str_contains($css, $marker)) {
    echo "✅ التعديل موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}
if (str_contains($js, $marker) || str_contains($css, $marker)) {
    stop('التعديل منطبق نص نص. رجّعي من النسخ الاحتياطية وشغّلي من جديد.');
}
if (! preg_match('~  const a20 = (\[[0-9, ]+\])\.includes\(Number\(product\.id\)\);\n~', $js, $p)) {
    stop('التعديل الأول مو موجود. شغّلي أول: joma-ready-look-patch.php');
}
$products = $p[1];

// 1) حالة المحادثة وإرسالها واستقبال ردها (برا الصفحة، مع باقي حالة الذكاء)
$module = <<<JS
let jomaReadyAiTimer;
/* {$marker} */
const a20On = () => {$products}.includes(Number(j.value?.id));
const a20Chat = ce([]);
const a20ChatBusy = ce(false);
let a20ChatToken;
let a20ChatTimer;
let a20Writing = { state: 'unknown', text: '' };
function a20Layers() {
  const label = st.value.find(x => Number(x.value) === Number(le.value))?.title ?? he.value ?? '';
  return Number(String(label).replace(/[٠-٩]/g, c => String('٠١٢٣٤٥٦٧٨٩'.indexOf(c))).replace(/[۰-۹]/g, c => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(c))).match(/\d+/)?.[0]);
}
function a20ChatSend() {
  if (!jomaReadyEnabled() || !jomaReadyShow('ai') || a20ChatBusy.value || jomaReadyAiBusy.value) return;
  const text = jomaReadyAiText.value.trim();
  if (!text) { if (jomaReadyAiFiles.value.length) jomaReadyAiError.value = 'اكتبي وش تبين ناخذ من الصور.'; return; }
  const imageWindow = jomaReadyAiFrame.value?.contentWindow;
  if (!imageWindow || !jomaReadyAiLoaded.value) { jomaReadyAiConnect(); jomaReadyAiError.value = 'جاري الاتصال بخدمة المعاينة. أعيدي الضغط بعد ثواني.'; return; }
  const layers = a20Layers();
  if (!Number.isInteger(layers) || layers < 1 || layers > 4 || !Number.isSafeInteger(Number(Y.value)) || Number(Y.value) < 1) { jomaReadyAiError.value = 'اختاري المقاس والطبقات أول.'; return; }
  let token;
  try { token = crypto.randomUUID(); } catch (_) { jomaReadyAiError.value = 'حدّثي الصفحة وجربي مرة ثانية (AI_TOKEN).'; return; }
  a20Chat.value = [...a20Chat.value, { role: 'user', content: text.slice(0, 500) }];
  jomaReadyAiText.value = '';
  jomaReadyAiError.value = '';
  a20ChatToken = token;
  a20ChatBusy.value = true;
  clearTimeout(a20ChatTimer);
  a20ChatTimer = setTimeout(() => { if (a20ChatToken === token) { a20ChatToken = undefined; a20ChatBusy.value = false; jomaReadyAiError.value = 'الرد تأخر. جربي مرة ثانية.'; } }, 70000);
  const shape = jomaReadyPreviewShape.value;
  try { imageWindow.postMessage({
    protocol: 'joma-ready-ai-v2', type: 'chat', token, id: Number(j.value.id), size: Number(Y.value), layers,
    previewShape: shape === jomaReadyProfile.value.original ? '' : shape,
    stage: jomaReadyAiHistory.value.length ? '' : 'first', writingState: a20Writing.state, writing: a20Writing.text,
    messages: a20Chat.value.filter(m => m.role === 'user' || m.role === 'assistant').slice(-40).map(m => ({ role: m.role, content: String(m.content) })),
  }, jomaReadyArOrigin); } catch (_) { a20ChatToken = undefined; a20ChatBusy.value = false; jomaReadyAiError.value = 'تعذّر الإرسال (AI_SEND). حدّثي الصفحة وجربي.'; }
}
function a20ChatReceive(message) {
  if (message.token !== a20ChatToken) return;
  clearTimeout(a20ChatTimer);
  a20ChatToken = undefined;
  a20ChatBusy.value = false;
  if (typeof message.reply !== 'string' || !message.reply) {
    jomaReadyAiError.value = typeof message.message === 'string' ? message.message : 'تعذّر الرد الحين. جربي مرة ثانية.';
    return;
  }
  a20Chat.value = [...a20Chat.value, { role: 'assistant', content: message.reply.slice(0, 600) }];
  if (['none', 'same', 'text'].includes(message.writing_status)) {
    a20Writing = { state: message.writing_status, text: message.writing_status === 'text' ? String(message.writing || '').slice(0, 120) : '' };
  }
  let instruction = '';
  if (message.action === 'generate') {
    const lastUser = [...a20Chat.value].reverse().find(m => m.role === 'user')?.content || '';
    instruction = String(message.note || lastUser);
    if (a20Writing.state === 'text') instruction += ' | Write exactly this text on the cake: "' + a20Writing.text + '"';
    if (a20Writing.state === 'none') instruction += ' | No writing on the cake.';
    if (a20Writing.state === 'same') instruction += ' | Keep the same writing as on the cake photo.';
  } else if (message.action === 'edit' && typeof message.instruction === 'string') {
    instruction = message.instruction;
  }
  if (instruction.trim()) {
    jomaReadyAiText.value = instruction.trim().slice(0, 500);
    jomaReadyAiSend();
    jomaReadyAiText.value = '';
  }
}

JS;
$newJs = once($js, "let jomaReadyAiTimer;\n", $module, 'حالة الذكاء');
$newJs = once($newJs, "  if (message.type !== 'result' || message.token !== jomaReadyAiJob?.token) return;",
    "  if (message.type === 'chat-result') { a20ChatReceive(message); return; }\n"
    ."  if (message.type !== 'result' || message.token !== jomaReadyAiJob?.token) return;", 'استقبال رد الذكاء');
$newJs = once($newJs, "  jomaReadyAiText.value = '';\n  jomaReadyAiFiles.value = [];\n}",
    "  jomaReadyAiText.value = '';\n  jomaReadyAiFiles.value = [];\n  if (a20On()) a20Chat.value = [...a20Chat.value, { role: 'image', image }];\n}", 'صورة الذكاء في المحادثة');

// 2) شكل المحادثة في قسم الذكاء (المنتجات المختارة بس)
$newJs = once($newJs, $p[0], $p[0]
    ."  const a20Thread = () => C('div', { class: 'jr-ai-thread a20-chat', 'aria-live': 'polite' }, [\n"
    ."    a20Chat.value.length ? null : C('p', { class: 'a20-msg a20-bot' }, 'هلا 👋 وش تبين تغيّرين في الكيكة؟ مثلًا اللون، أو الكتابة، أو تضيفين شي.'),\n"
    ."    ...a20Chat.value.map((m, i) => m.role === 'image'\n"
    ."      ? C('img', { key: 'i' + i, class: 'a20-msg-img', src: m.image, alt: 'معاينة الكيكة', loading: 'lazy', onClick: () => a20Zoom(m.image) })\n"
    ."      : C('p', { key: 'm' + i, class: 'a20-msg ' + (m.role === 'user' ? 'a20-user' : 'a20-bot') }, m.content)),\n"
    ."    a20ChatBusy.value || jomaReadyAiBusy.value ? C('p', { class: 'a20-msg a20-bot a20-dots', 'aria-label': 'جاري الرد' }, [C('span'), C('span'), C('span')]) : null,\n"
    ."  ]);\n", 'بداية الصفحة');
$newJs = once($newJs, 'onSubmit: event => { event.preventDefault(); jomaReadyAiSend(); }',
    'onSubmit: event => { event.preventDefault(); a20 ? a20ChatSend() : jomaReadyAiSend(); }', 'إرسال النموذج');
$newJs = once($newJs, "hint('يمكنك طلب تعديل على صورة الكيكة نفسها. تُرفق آخر صورة بالطلب.')",
    "(a20 ? null : hint('يمكنك طلب تعديل على صورة الكيكة نفسها. تُرفق آخر صورة بالطلب.'))", 'الشرح');
$newJs = once($newJs, "C('div', { class: 'jr-ai-thread', 'aria-live': 'polite' }, jomaReadyAiHistory.value.map(",
    "a20 ? a20Thread() : C('div', { class: 'jr-ai-thread', 'aria-live': 'polite' }, jomaReadyAiHistory.value.map(", 'المحادثة');
$newJs = once($newJs, "C('span', null, 'التعديل المطلوب'),", "a20 ? null : C('span', null, 'التعديل المطلوب'),", 'عنوان الخانة');
$newJs = once($newJs, "placeholder: 'مثال: غيّر لون الكريمة إلى الوردي',",
    "placeholder: a20 ? 'اكتبي هنا… مثال: خليها وردي واكتبي عليها اسم سارة' : 'مثال: غيّر لون الكريمة إلى الوردي',", 'مثال الخانة');
$newJs = once($newJs, "event.preventDefault();\n                  jomaReadyAiSend();",
    "event.preventDefault();\n                  a20 ? a20ChatSend() : jomaReadyAiSend();", 'زر Enter');
$newJs = once($newJs, "C('button', { class: 'jr-ai-send', type: 'button', onClick: jomaReadyAiSend,",
    "C('button', { class: 'jr-ai-send', type: 'button', onClick: a20 ? a20ChatSend : jomaReadyAiSend,", 'زر الإرسال');
$newJs = once($newJs, 'disabled: busy || jomaReadyAiBusy.value || !hasAiInput',
    'disabled: busy || jomaReadyAiBusy.value || (a20 ? (a20ChatBusy.value || !jomaReadyAiText.value.trim()) : !hasAiInput)', 'تعطيل الزر');
$newJs = once($newJs, "jomaReadyAiBusy.value ? 'جاري تعديل الصورة…' : 'أرسل التعديل'",
    "jomaReadyAiBusy.value ? 'جاري تعديل الصورة…' : a20 ? 'إرسال' : 'أرسل التعديل'", 'كلمة الزر');

$scope = implode(', ', array_map(fn ($id) => ".jr-layout[data-jr-product=\"{$id}\"]", explode(',', str_replace([' ', '[', ']'], '', $products))));
$sel = fn (string $tail) => implode(', ', array_map(fn ($s) => "{$s} {$tail}", explode(', ', $scope)));
$newCss = $css."/* {$marker}: الذكاء محادثة */\n"
    .$sel('.a20-chat')." { display: flex; flex-direction: column; gap: 8px; margin: 6px 0 10px; }\n"
    .$sel('.a20-msg')." { margin: 0; max-width: 85%; padding: 9px 13px; border-radius: 16px; font-size: 14px; line-height: 1.6; white-space: pre-wrap; }\n"
    .$sel('.a20-bot')." { align-self: flex-end; background: #FAF3F5; border-bottom-left-radius: 5px; }\n"
    .$sel('.a20-user')." { align-self: flex-start; background: var(--jr-accent); color: #fff; border-bottom-right-radius: 5px; }\n"
    .$sel('.a20-msg-img')." { align-self: flex-end; width: min(78%, 280px); border-radius: 14px; border: 1px solid var(--jr-line); cursor: zoom-in; }\n"
    .$sel('.a20-dots')." { display: inline-flex; gap: 4px; }\n"
    .$sel('.a20-dots span')." { width: 7px; height: 7px; border-radius: 50%; background: var(--jr-accent); opacity: .3; animation: a20-dot 1s infinite; }\n"
    .$sel('.a20-dots span:nth-child(2)')." { animation-delay: .2s; }\n"
    .$sel('.a20-dots span:nth-child(3)')." { animation-delay: .4s; }\n"
    ."@keyframes a20-dot { 50% { opacity: 1; } }\n";

$newHtml = once($html, 'a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', 'رابط ملف المتجر');
$newHtml = preg_replace('~joma-a20-ready-v1\.css\?v=(\d+)"~', 'joma-a20-ready-v1.css?v=chat$1"', $newHtml, 1, $n);
if ($n !== 1) {
    stop('ما لقيت رابط ملف التصميم.');
}

if ($dryRun) {
    echo '✅ تجربة بس: التعديل جاهز وينطبق (المنتجات: '.trim($products, '[]')."), وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $htmlFile, $cssFile] as $file) {
    $backups[$file] = $file.'.before-ready-chat-'.$stamp;
    if (! copy($file, $backups[$file])) {
        stop('ما قدرت أسوي نسخة احتياطية.');
    }
}
$ok = file_put_contents($jsFile, $newJs) !== false
    && file_put_contents($cssFile, $newCss) !== false
    && file_put_contents($htmlFile, $newHtml) !== false;
if (! $ok) {
    foreach ($backups as $file => $backup) {
        copy($backup, $file);
    }
    stop('ما قدرت أكتب الملفات، ورجّعت كل شي مثل ما كان.');
}

echo "✅ تم التعديل.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
