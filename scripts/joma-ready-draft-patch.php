<?php

/*
 * طلب المدير: صفحة منتجات جوما الجديدة (a20)، مثل الكعكة الخاصة. الصفحة ما كان فيها حفظ أبدًا.
 *   - حفظ تلقائي في جوال العميل لكل منتج 3 ساعات: الحجم، الطبقات، الأدوار، الجنس، النكهة، الحشوة، الكتابة،
 *     الكمية، الخطوة، الشكل، نص الذكاء، ومحادثة الذكاء وصورها (لو تتسع).
 *   - الحفظ يبدأ بس لو العميل سوّى شي بإيده (اختار، كتب). فتح الصفحة والتنقل بين الخطوات ما يحسب.
 *   - لو رجع للمنتج وعنده تصميم محفوظ: نافذة "أكمل تصميمي / ابدأ من جديد".
 *   - بعد "أضف للسلة" ينجح، ينمسح الحفظ.
 * أسماء المتغيرات في ملف عوض تتغيّر مع كل نسخة، فالسكربت يلقاها بنفسه من كود صفحة المنتج.
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-draft';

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
$anchor = 'function a20ChatSend() {';
if (substr_count($js, $anchor) !== 1) {
    stop('ما لقيت مكان التعديل في ملف المتجر.');
}

// أسماء متغيرات عوض (تتغيّر مع كل نسخة)
$find = [
    'product' => ['~function jomaReadyView\(Icon\) \{\s*//[^\n]*\n\s*const C = [^\n]*\n\s*const product = (\w+)\.value;~', 1],
    'size' => ["~options\(a20 \? 'الحجم' : 'المقاس', (\w+)\.value, (\w+)\.value, selectSize, 'size'\)~", 2],
    'sizeFn' => ['~function selectSize\(size\) \{[^}]*?await (\w+)\(size\);~s', 1],
    'layer' => ["~options\('عدد الطبقات', (\w+)\.value, (\w+)\.value, (\w+), 'layer'\)~", 3],
    'tier' => ["~options\('عدد الأدوار', (\w+)\.value, (\w+)\.value, (\w+), 'tier'\)~", 3],
    'gender' => ["~options\('الجنس', product\.require_gender == 1 \? (\w+)\.value : \[\], (\w+)\.value, (\w+)\)~", 3],
    'flavor' => ["~options\('النكهة', (\w+)\.value, (\w+)\.value, (\w+), 'food'\)~", 3],
    'filling' => ["~options\('الحشوة', (\w+)\.value, (\w+)\.value, (\w+), 'food'\)~", 3],
    'writing' => ["~C\('textarea',\{value:(\w+)\.value,maxlength:120,~", 1],
    'qty' => ["~C\('output', \{ 'aria-live': 'polite' \}, String\((\w+)\.value\)\),\s*button\('\+', \{ 'aria-label': 'زيادة الكمية', disabled: \w+\.value >= \w+\.value, onClick: (\w+) \}\)~", 2],
    'cart' => ["~return (\w+)\(\);\n  \}\n\n  return V\('section', \{ key: 'joma-ready-cake'~", 1],
];
$n = [];
foreach ($find as $key => [$re, $count]) {
    if (preg_match_all($re, $js, $all, PREG_SET_ORDER) !== 1) {
        stop("كود صفحة المنتج في ملف عوض متغيّر عن اللي أعرفه ({$key}). ما عدّلت شي، كلّميني.");
    }
    $n[$key] = array_slice($all[0], 1, $count);
}
foreach (['const a20Chat = ce([])', 'const jomaReadyStep = ce(', 'const jomaReadyPreviewShape = ce(', 'const jomaReadyAiHistory = ce(', 'const jomaReadyAiText = ce(', 'function jomaReadyAiConnect('] as $need) {
    if (substr_count($js, $need) !== 1) {
        stop('ما لقيت ('.$need.') في ملف المتجر. ما عدّلت شي، كلّميني.');
    }
}
$cartCall = 'return '.$n['cart'][0]."();\n  }\n\n  return V('section', { key: 'joma-ready-cake'";
if (substr_count($js, $cartCall) !== 1) {
    stop('ما لقيت زر أضف للسلة في ملف المتجر. ما عدّلت شي، كلّميني.');
}

$map = [
    'PRODUCT' => $n['product'][0],
    'SIZES' => $n['size'][0], 'SIZE' => $n['size'][1], 'SIZEFN' => $n['sizeFn'][0],
    'LAYERS' => $n['layer'][0], 'LAYER' => $n['layer'][1], 'LAYERFN' => $n['layer'][2],
    'TIERS' => $n['tier'][0], 'TIER' => $n['tier'][1], 'TIERFN' => $n['tier'][2],
    'GENDERS' => $n['gender'][0], 'GENDER' => $n['gender'][1], 'GENDERFN' => $n['gender'][2],
    'FLAVORS' => $n['flavor'][0], 'FLAVOR' => $n['flavor'][1], 'FLAVORFN' => $n['flavor'][2],
    'FILLINGS' => $n['filling'][0], 'FILLING' => $n['filling'][1], 'FILLINGFN' => $n['filling'][2],
    'WRITING' => $n['writing'][0], 'QTY' => $n['qty'][0], 'QTYUP' => $n['qty'][1],
];

$code = <<<'JS'
/* a20-ready-draft */
// حفظ تصميم العميل في صفحة المنتج، ونافذة أكمل تصميمي / ابدأ من جديد
const a20DraftPrefix = 'a20-ready-draft-';
const a20DraftLife = 3 * 60 * 60 * 1000;
const a20Draft = { pid: null, base: '', touched: false, paused: false, gesture: 0, tries: 0 };
document.addEventListener('pointerdown', e => { if (e.isTrusted) a20Draft.gesture = Date.now(); }, true);
document.addEventListener('keydown', e => { if (e.isTrusted) a20Draft.gesture = Date.now(); }, true);
document.addEventListener('input', e => { if (e.isTrusted && e.target.closest && e.target.closest('.jr-layout')) a20Draft.gesture = Date.now(); }, true);
try {
  for (let i = localStorage.length - 1; i >= 0; i--) {
    const k = localStorage.key(i);
    if (k && k.startsWith(a20DraftPrefix)) {
      let d = null; try { d = JSON.parse(localStorage.getItem(k)); } catch {}
      if (!d || !(Date.now() - d.at < a20DraftLife)) localStorage.removeItem(k);
    }
  }
} catch {}
function a20DraftState() {
  const keepImage = x => typeof x === 'string' && (/^https:/.test(x) || (/^data:image\//.test(x) && x.length < 700000)) ? x : '';
  return {
    size: @SIZE@.value ?? null, layer: @LAYER@.value ?? null, tier: @TIER@.value ?? null, gender: @GENDER@.value ?? null,
    flavor: @FLAVOR@.value ?? null, filling: @FILLING@.value ?? null, writing: String(@WRITING@.value || ''),
    qty: Number(@QTY@.value) || 1, step: jomaReadyStep.value, shape: jomaReadyPreviewShape.value, aiText: jomaReadyAiText.value || '',
    history: (jomaReadyAiHistory.value || []).map(h => ({ ...h, image: keepImage(h.image), orderImage: keepImage(h.orderImage) })).filter(h => h.image),
    chat: (a20Chat.value || []).map(m => m.role === 'image' ? { role: 'image', image: keepImage(m.image) } : { role: m.role, content: String(m.content || '') }).filter(m => m.role !== 'image' || m.image).slice(-40),
  };
}
function a20DraftSave(pid, state) {
  const record = JSON.stringify({ at: Date.now(), state });
  try { localStorage.setItem(a20DraftPrefix + pid, record); }
  catch {
    try { localStorage.setItem(a20DraftPrefix + pid, JSON.stringify({ at: Date.now(), state: { ...state, history: [], chat: state.chat.filter(m => m.role !== 'image') } })); } catch {}
  }
}
function a20DraftClear(pid) { try { localStorage.removeItem(a20DraftPrefix + pid); } catch {} }
async function a20DraftApply(s) {
  const wait = ms => new Promise(r => setTimeout(r, ms));
  const has = (list, v) => v != null && (list.value || []).some(x => x.value === v);
  if (s.size != null && s.size !== @SIZE@.value && has(@SIZES@, s.size)) { try { await @SIZEFN@(s.size); } catch {} await wait(300); }
  if (has(@LAYERS@, s.layer) && s.layer !== @LAYER@.value) { @LAYERFN@(s.layer); await wait(300); }
  if (has(@TIERS@, s.tier) && s.tier !== @TIER@.value) { try { await @TIERFN@(s.tier); } catch {} await wait(300); }
  if (has(@GENDERS@, s.gender)) @GENDERFN@(s.gender);
  if (has(@FLAVORS@, s.flavor)) @FLAVORFN@(s.flavor);
  if (has(@FILLINGS@, s.filling)) @FILLINGFN@(s.filling);
  if (s.writing) @WRITING@.value = s.writing.slice(0, 120);
  for (let i = Number(@QTY@.value) || 1; i < Math.min(Number(s.qty) || 1, 50); i++) @QTYUP@();
  if (s.shape) jomaReadyPreviewShape.value = s.shape;
  if (s.aiText) jomaReadyAiText.value = s.aiText;
  if (Array.isArray(s.history) && s.history.length) jomaReadyAiHistory.value = s.history;
  if (Array.isArray(s.chat) && s.chat.length) { const chat = s.chat.filter(m => m && (m.role === 'image' ? m.image : String(m.content || '').trim())); if (chat.length) a20Chat.value = chat; }
  if (Number.isInteger(s.step)) { jomaReadyStep.value = s.step; if (s.step === 2) { try { jomaReadyAiConnect(); } catch {} } }
}
function a20DraftAsk(pid, s) {
  a20Draft.paused = true;
  const box = document.createElement('div');
  box.id = 'a20-draft-ask';
  box.setAttribute('role', 'dialog');
  box.setAttribute('aria-modal', 'true');
  box.style.cssText = 'position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(40,16,28,.45)';
  const card = document.createElement('div');
  card.dir = 'rtl';
  card.style.cssText = 'width:100%;max-width:340px;background:#fff;border-radius:22px;padding:24px 18px 18px;text-align:center;font-family:inherit;box-shadow:0 18px 50px rgba(60,20,35,.28)';
  const title = document.createElement('div');
  title.textContent = 'عندك تصميم محفوظ 🎂';
  title.style.cssText = 'font-size:19px;font-weight:800;color:#4A1B2C;margin:0 0 8px';
  const text = document.createElement('div');
  text.textContent = 'تبي تكمل عليه، ولا تبدأ تصميم جديد؟';
  text.style.cssText = 'font-size:15px;line-height:1.6;color:#6B4A57;margin:0 0 18px';
  const button = (label, filled) => {
    const b = document.createElement('button');
    b.type = 'button';
    b.textContent = label;
    b.style.cssText = 'display:block;width:100%;min-height:48px;margin:0 0 10px;border-radius:999px;font:inherit;font-size:16px;font-weight:700;cursor:pointer;'
      + (filled ? 'background:#D4537E;color:#fff;border:0' : 'background:#fff;color:#4A1B2C;border:1.5px solid #E7B9C9');
    return b;
  };
  const keep = button('أكمل تصميمي', true);
  const fresh = button('ابدأ من جديد', false);
  fresh.style.marginBottom = '0';
  keep.addEventListener('click', async () => {
    box.remove();
    try { await a20DraftApply(s); } catch (e) { console.warn('a20 draft restore', e); }
    setTimeout(() => { a20Draft.base = JSON.stringify(a20DraftState()); a20Draft.touched = true; a20Draft.paused = false; }, 400);
  });
  fresh.addEventListener('click', () => {
    box.remove();
    a20DraftClear(pid);
    a20Draft.base = JSON.stringify(a20DraftState());
    a20Draft.touched = false;
    a20Draft.paused = false;
  });
  card.append(title, text, keep, fresh);
  box.append(card);
  document.body.append(box);
  try { keep.focus({ preventScroll: true }); } catch {}
}
function a20DraftDone() {
  if (a20Draft.pid != null) a20DraftClear(a20Draft.pid);
  a20Draft.touched = false;
  a20Draft.base = '';
}
setInterval(() => {
  const layout = document.querySelector('.jr-layout[data-a20="1"]');
  const pid = layout && @PRODUCT@.value && String(@PRODUCT@.value.id);
  if (!pid || layout.dataset.jrProduct !== pid) {
    if (!layout) { a20Draft.pid = null; document.getElementById('a20-draft-ask')?.remove(); a20Draft.paused = false; }
    return;
  }
  if (a20Draft.pid !== pid) {
    if (!(@SIZES@.value || []).length && a20Draft.tries++ < 10) return;
    a20Draft.pid = pid; a20Draft.tries = 0; a20Draft.touched = false; a20Draft.paused = false;
    a20Draft.base = JSON.stringify(a20DraftState());
    let d = null;
    try { d = JSON.parse(localStorage.getItem(a20DraftPrefix + pid) || 'null'); } catch {}
    if (d && d.state && Date.now() - d.at < a20DraftLife && d.at <= Date.now()) a20DraftAsk(pid, d.state);
    else if (d) a20DraftClear(pid);
    return;
  }
  if (a20Draft.paused || jomaReadyUpdatingSize.value) return;
  const state = a20DraftState();
  const now = JSON.stringify(state);
  if (now === a20Draft.base) return;
  if (!a20Draft.touched && Date.now() - a20Draft.gesture > 2000) { a20Draft.base = now; return; }
  const before = a20Draft.base ? JSON.parse(a20Draft.base) : {};
  const onlyMoved = Object.keys(state).every(k => k === 'step' || JSON.stringify(state[k]) === JSON.stringify(before[k]));
  a20Draft.base = now;
  if (!a20Draft.touched && onlyMoved) return;
  a20Draft.touched = true;
  a20DraftSave(pid, state);
}, 800);
JS;

$code = preg_replace_callback('~@([A-Z]+)@~', fn ($m) => $map[$m[1]] ?? stop('خطأ داخلي في السكربت ('.$m[1].').'), $code);
$newJs = str_replace($anchor, $code."\n".$anchor, $js);
$newJs = str_replace($cartCall, 'return Promise.resolve('.$n['cart'][0]."()).then(r => { a20DraftDone(); return r; });\n  }\n\n  return V('section', { key: 'joma-ready-cake'", $newJs);
// فحص JavaScript لو node موجود: الملف الأصلي لازم ينفحص صح، والجديد كمان
$syntaxOk = function (string $source): ?bool {
    if (trim((string) shell_exec('command -v node 2>/dev/null')) === '') {
        return null;
    }
    $tmp = sys_get_temp_dir().'/a20-ready-draft-check-'.getmypid().'-'.mt_rand().'.mjs';
    if (file_put_contents($tmp, $source) === false) {
        return null;
    }
    exec('node --check '.escapeshellarg($tmp).' 2>&1', $out, $status);
    @unlink($tmp);

    return $status === 0;
};
if ($syntaxOk($js) === true && $syntaxOk($newJs) !== true) {
    stop('ملف المتجر بعد التعديل فيه خطأ JavaScript. ما عدّلت شي، كلّميني.');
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
    $backups[$file] = $file.'.before-ready-draft-'.$stamp;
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

echo "✅ تم: صفحة المنتج تحفظ تصميم العميل، ونافذة \"أكمل تصميمي / ابدأ من جديد\".\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
