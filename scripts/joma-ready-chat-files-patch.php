<?php

/*
 * زر "+" (إرفاق صور) في محادثة الذكاء بصفحة المنتج الجديدة:
 *  - الصور تنضاف على اللي قبلها (كانت كل مرة تمسح اللي قبلها، فيبقى الرقم 1)
 *  - تطلع الصور المرفقة صغيرة فوق مربع الكتابة، وكل وحدة عليها × لشيلها
 *  - الصور تبقى مع المحادثة كلها، مو بس أول صورة تنعمل (كانت تنمسح بعد أول صورة،
 *    فلما العميل يقول "ليش ما حطيت الولد" ما تنرسل الصورة)
 *  - صور الآيفون الكبيرة أو HEIC تتصغّر وتتحول JPG بدل ما تنرفض بدون سبب
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-chat-files-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-chat-files';

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

// النص بالضبط، بس المسافات وأسطر الكود ممكن تختلف
function loose(string $code): string
{
    return implode('\s*', array_map(fn ($part) => preg_quote($part, '~'), preg_split('~\s+~', trim($code))));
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

$functions = <<<'JS'
/* a20-chat-files */
const a20FileUrls = new WeakMap();
function a20FileUrl(file) { let url = a20FileUrls.get(file); if (!url) { url = URL.createObjectURL(file); a20FileUrls.set(file, url); } return url; }
async function a20FixFile(file) {
  const ok = /^(image\/jpeg|image\/png|image\/webp)$/.test(file.type);
  if (ok && file.size <= 4194304) return file;
  if (!/^image\//.test(file.type) && !/\.(heic|heif)$/i.test(file.name || '')) return null;
  const url = URL.createObjectURL(file);
  try {
    const im = new Image();
    await new Promise((done, fail) => { im.onload = done; im.onerror = fail; im.src = url; });
    const k = Math.min(1, 2048 / Math.max(im.naturalWidth, im.naturalHeight, 1));
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(im.naturalWidth * k));
    canvas.height = Math.max(1, Math.round(im.naturalHeight * k));
    canvas.getContext('2d').drawImage(im, 0, 0, canvas.width, canvas.height);
    const blob = await new Promise(done => canvas.toBlob(done, 'image/jpeg', 0.88));
    if (!blob || blob.size > 10485760) return ok && file.size <= 10485760 ? file : null;
    return new File([blob], String(file.name || 'photo').replace(/\.[^.]*$/, '') + '.jpg', { type: 'image/jpeg' });
  } catch (_) {
    return ok && file.size <= 10485760 ? file : null;
  } finally { URL.revokeObjectURL(url); }
}
async function a20PickFiles(event) {
  const input = event.target;
  const picked = Array.from(input.files || []);
  input.value = '';
  if (!picked.length) return;
  const room = 6 - jomaReadyAiFiles.value.length;
  if (room <= 0) { jomaReadyAiError.value = 'وصلتي 6 صور. شيلي وحدة عشان تضيفين.'; return; }
  const fixed = (await Promise.all(picked.slice(0, room).map(a20FixFile))).filter(Boolean);
  const seen = new Set(jomaReadyAiFiles.value.map(f => f.name + ':' + f.size));
  jomaReadyAiFiles.value = [...jomaReadyAiFiles.value, ...fixed.filter(f => !seen.has(f.name + ':' + f.size))].slice(0, 6);
  jomaReadyAiError.value = picked.length > room ? 'تقدرين ترفقين 6 صور بس.'
    : fixed.length < picked.length ? 'وحدة من الصور ما انفتحت. جربي صورة ثانية (JPG أو PNG).' : '';
}
function a20RemoveFile(index) {
  const file = jomaReadyAiFiles.value[index];
  const url = file && a20FileUrls.get(file);
  if (url) { URL.revokeObjectURL(url); a20FileUrls.delete(file); }
  jomaReadyAiFiles.value = jomaReadyAiFiles.value.filter((_, n) => n !== index);
}
function a20FilesRow(C) {
  return C('div', { class: 'a20-ai-files' }, jomaReadyAiFiles.value.map((file, i) => C('span', { class: 'a20-ai-file', key: file.name + ':' + file.size + ':' + i }, [
    C('img', { src: a20FileUrl(file), alt: 'صورة مرفقة ' + (i + 1) }),
    C('button', { type: 'button', 'aria-label': 'شيلي الصورة', disabled: jomaReadyAiBusy.value, onClick: () => a20RemoveFile(i) }, '×'),
  ])));
}
JS;

$edits = [
    // الصور تبقى بعد أول صورة تنعمل
    'تبقى الصور' => [loose("jomaReadyAiText.value = ''; jomaReadyAiFiles.value = []; if (a20On()) a20Chat.value"),
        "jomaReadyAiText.value = '';\n  if (!a20On()) jomaReadyAiFiles.value = [];\n  if (a20On()) a20Chat.value"],
    // الاختيار ينضاف بدل ما يمسح
    'زر +' => [loose("onChange: event => { const files = Array.from(event.target.files || []); jomaReadyAiFiles.value = files.filter(file =>")
        .'.*?'.loose("event.target.value = ''; } }),"), 'onChange: a20PickFiles }),'],
    // الصور الصغيرة فوق مربع الكتابة
    'الصور الصغيرة' => [loose("C('label', { class: 'jr-writing' }, [ a20 ? null : C('span', null, 'التعديل المطلوب'),"),
        "a20 && jomaReadyAiFiles.value.length ? a20FilesRow(C) : null,\n          C('label', { class: 'jr-writing' }, [\n            a20 ? null : C('span', null, 'التعديل المطلوب'),"],
    // الدوال الجديدة
    'الدوال' => [loose('function a20ChatSend() {'), $functions."\nfunction a20ChatSend() {"],
];
$newJs = $js;
foreach ($edits as $name => [$pattern, $replacement]) {
    $pattern = '~'.$pattern.'~s';
    if (preg_match_all($pattern, $newJs) !== 1) {
        stop("ما لقيت مكان التعديل ({$name}) مرة وحدة بالضبط في ملف المتجر.");
    }
    $newJs = preg_replace_callback($pattern, fn () => $replacement, $newJs);
}

$newCss = $css."/* {$marker}: الصور المرفقة في محادثة الذكاء */\n"
    .".jr-layout[data-a20=\"1\"] .jr-ai > .a20-ai-files { display: flex; gap: 10px; overflow-x: auto; padding: 8px 8px 2px; margin: 0; }\n"
    .".jr-layout[data-a20=\"1\"] .a20-ai-file { position: relative; flex: 0 0 auto; width: 64px; height: 64px; }\n"
    .".jr-layout[data-a20=\"1\"] .a20-ai-file img { display: block; width: 100%; height: 100%; object-fit: cover; border-radius: 12px; border: 1px solid #f0c6d4; background: #fff; }\n"
    .".jr-layout[data-a20=\"1\"] .a20-ai-file button { position: absolute; top: -7px; inset-inline-end: -7px; width: 24px; height: 24px; padding: 0; border: 2px solid #fff; border-radius: 50%; background: #6b2a4a; color: #fff; font-size: 15px; line-height: 1; cursor: pointer; }\n";
$newHtml = str_replace(
    ['a20-ready='.$m[2].'"', 'joma-a20-ready-v1.css?v='.$v[1].'"'],
    ['a20-ready='.($m[2] + 1).'"', 'joma-a20-ready-v1.css?v='.($v[1] + 1).'"'],
    $html
);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق على ملف المتجر والتصميم، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $cssFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-chat-files-'.$stamp;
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

echo "✅ تم: زر + في محادثة الذكاء.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
