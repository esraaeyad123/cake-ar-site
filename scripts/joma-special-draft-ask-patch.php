<?php

/*
 * طلب المدير: صفحة الكعكة الخاصة (jomacake.com/special-order، صفحة عوض). لو العميل سوى ريفرش أو رجع للصفحة
 * وعنده تصميم محفوظ، تطلع له نافذة: "أكمل تصميمي" أو "ابدأ من جديد".
 *   - الحفظ ينتقل من sessionStorage إلى localStorage (نفس المفتاح ونفس المدة 3 ساعات)، فيبقى حتى لو سكّر التبويب.
 *   - "ابدأ من جديد" يمسح المسودة (freezeCakeDraft حق عوض) ويفتح الصفحة فاضية.
 *   - المسودة المنتهية تنمسح من الجوال.
 *   - النافذة تطلع بس لو العميل سوّى شي فعلًا: كتب، أو رفع صورة، أو اختار شي بإيده (مو مجرد فتح الصفحة أو التنقل بين الخطوات).
 *   - لو النسخة الأولى من هذا السكربت منطبقة، يحدّثها.
 * عوض يحسب بصمة الحماية (CSP) من الكود نفسه، فتتحدث لحالها. ما يلمس api/ ولا السلة ولا الدفع.
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-special-draft-ask-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$page = '/home/jomawqgx/public_html/jomacake/special-order/index.php';
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--page=')) {
        $page = substr($arg, 7);
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-draft-ask2';

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

if (! is_file($page) || ! is_readable($page)) {
    stop("ما لقيت الملف: {$page}");
}
$html = file_get_contents($page);
if (str_contains($html, $marker)) {
    echo "✅ التعديل موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}

$ask = <<<'JS'
  /* a20-draft-ask2: نافذة أكمل تصميمي / ابدأ من جديد، بس لو العميل سوّى شي فعلًا (كتب، اختار، رفع صورة) */
  const a20TouchedKey = 'joma-special-order-draft-v1-touched';
  let a20LastGesture = 0;
  const a20Touch = function () { try { localStorage.setItem(a20TouchedKey, String(Date.now())); } catch {} };
  document.addEventListener('pointerdown', function (e) { if (e.isTrusted) a20LastGesture = Date.now(); }, true);
  document.addEventListener('keydown', function (e) { if (e.isTrusted) a20LastGesture = Date.now(); }, true);
  document.addEventListener('input', function (e) { if (e.isTrusted) a20Touch(); }, true);
  document.addEventListener('change', function (e) { if (e.isTrusted) a20Touch(); }, true);
  ['joma-pilot-selection-change', 'joma1194-ai-preview-change'].forEach(function (name) {
    window.addEventListener(name, function () { if (Date.now() - a20LastGesture < 2000) a20Touch(); });
  });
  function a20DraftAsk(draft, lifetime) {
    const now = Date.now();
    const fresh = draft && Number.isFinite(draft.at) && now - draft.at < lifetime && draft.at <= now;
    let touched = 0;
    try { touched = Number(localStorage.getItem(a20TouchedKey)) || 0; } catch {}
    if (!fresh) {
      if (draft) { try { localStorage.removeItem(cakeDraftKey); sessionStorage.removeItem(cakeDraftKey); localStorage.removeItem(a20TouchedKey); } catch {} }
      return;
    }
    if (!touched || now - touched > lifetime) return;
    setTimeout(function () {
      if (document.getElementById('a20-draft-ask')) return;
      const en = document.documentElement.lang === 'en';
      const box = document.createElement('div');
      box.id = 'a20-draft-ask';
      box.setAttribute('role', 'dialog');
      box.setAttribute('aria-modal', 'true');
      box.style.cssText = 'position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(40,16,28,.45)';
      const card = document.createElement('div');
      card.dir = en ? 'ltr' : 'rtl';
      card.style.cssText = 'width:100%;max-width:340px;background:#fff;border-radius:22px;padding:24px 18px 18px;text-align:center;font-family:inherit;box-shadow:0 18px 50px rgba(60,20,35,.28)';
      const title = document.createElement('div');
      title.textContent = en ? 'You have a saved design 🎂' : 'عندك تصميم محفوظ 🎂';
      title.style.cssText = 'font-size:19px;font-weight:800;color:#4A1B2C;margin:0 0 8px';
      const text = document.createElement('div');
      text.textContent = en ? 'Continue where you left off, or start a new design?' : 'تبي تكمل عليه، ولا تبدأ تصميم جديد؟';
      text.style.cssText = 'font-size:15px;line-height:1.6;color:#6B4A57;margin:0 0 18px';
      const button = function (label, filled) {
        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = label;
        b.style.cssText = 'display:block;width:100%;min-height:48px;margin:0 0 10px;border-radius:999px;font:inherit;font-size:16px;font-weight:700;cursor:pointer;'
          + (filled ? 'background:#D4537E;color:#fff;border:0' : 'background:#fff;color:#4A1B2C;border:1.5px solid #E7B9C9');
        return b;
      };
      const keep = button(en ? 'Continue my design' : 'أكمل تصميمي', true);
      const fresh = button(en ? 'Start over' : 'ابدأ من جديد', false);
      fresh.style.marginBottom = '0';
      keep.addEventListener('click', function () { box.remove(); });
      fresh.addEventListener('click', function () {
        keep.disabled = true; fresh.disabled = true;
        try { freezeCakeDraft(); } catch {}
        try { localStorage.removeItem(cakeDraftKey); sessionStorage.removeItem(cakeDraftKey); localStorage.removeItem(a20TouchedKey); } catch {}
        location.reload();
      });
      card.append(title, text, keep, fresh);
      box.append(card);
      document.body.append(box);
      try { keep.focus({ preventScroll: true }); } catch {}
    }, 300);
  }

  function mountCakeDraft() {
JS;
$askV1 = <<<'JS'
  /* a20-draft-ask: نافذة أكمل تصميمي / ابدأ من جديد */
  function a20DraftAsk(draft, lifetime) {
    const now = Date.now();
    const fresh = draft && Number.isFinite(draft.at) && now - draft.at < lifetime && draft.at <= now;
    if (!fresh) {
      if (draft) { try { localStorage.removeItem(cakeDraftKey); sessionStorage.removeItem(cakeDraftKey); } catch {} }
      return;
    }
    setTimeout(function () {
      if (document.getElementById('a20-draft-ask')) return;
      const en = document.documentElement.lang === 'en';
      const box = document.createElement('div');
      box.id = 'a20-draft-ask';
      box.setAttribute('role', 'dialog');
      box.setAttribute('aria-modal', 'true');
      box.style.cssText = 'position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(40,16,28,.45)';
      const card = document.createElement('div');
      card.dir = en ? 'ltr' : 'rtl';
      card.style.cssText = 'width:100%;max-width:340px;background:#fff;border-radius:22px;padding:24px 18px 18px;text-align:center;font-family:inherit;box-shadow:0 18px 50px rgba(60,20,35,.28)';
      const title = document.createElement('div');
      title.textContent = en ? 'You have a saved design 🎂' : 'عندك تصميم محفوظ 🎂';
      title.style.cssText = 'font-size:19px;font-weight:800;color:#4A1B2C;margin:0 0 8px';
      const text = document.createElement('div');
      text.textContent = en ? 'Continue where you left off, or start a new design?' : 'تبي تكمل عليه، ولا تبدأ تصميم جديد؟';
      text.style.cssText = 'font-size:15px;line-height:1.6;color:#6B4A57;margin:0 0 18px';
      const button = function (label, filled) {
        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = label;
        b.style.cssText = 'display:block;width:100%;min-height:48px;margin:0 0 10px;border-radius:999px;font:inherit;font-size:16px;font-weight:700;cursor:pointer;'
          + (filled ? 'background:#D4537E;color:#fff;border:0' : 'background:#fff;color:#4A1B2C;border:1.5px solid #E7B9C9');
        return b;
      };
      const keep = button(en ? 'Continue my design' : 'أكمل تصميمي', true);
      const fresh = button(en ? 'Start over' : 'ابدأ من جديد', false);
      fresh.style.marginBottom = '0';
      keep.addEventListener('click', function () { box.remove(); });
      fresh.addEventListener('click', function () {
        keep.disabled = true; fresh.disabled = true;
        try { freezeCakeDraft(); } catch {}
        try { localStorage.removeItem(cakeDraftKey); sessionStorage.removeItem(cakeDraftKey); } catch {}
        location.reload();
      });
      card.append(title, text, keep, fresh);
      box.append(card);
      document.body.append(box);
      try { keep.focus({ preventScroll: true }); } catch {}
    }, 300);
  }

  function mountCakeDraft() {
JS;

// لو النسخة الأولى منطبقة: نبدّل كودها بالجديد بس
if (str_contains($html, 'a20-draft-ask')) {
    $edits = [
        $askV1 => $ask,
        'try { localStorage.removeItem(cakeDraftKey); sessionStorage.removeItem(cakeDraftKey); } catch {}' => 'try { localStorage.removeItem(cakeDraftKey); sessionStorage.removeItem(cakeDraftKey); localStorage.removeItem(\'joma-special-order-draft-v1-touched\'); } catch {}',
    ];
} else {
$edits = [
    'sessionStorage.setItem(cakeDraftKey,JSON.stringify(record));' => 'localStorage.setItem(cakeDraftKey,JSON.stringify(record));',
    'try { sessionStorage.removeItem(cakeDraftKey); } catch {}' => 'try { localStorage.removeItem(cakeDraftKey); sessionStorage.removeItem(cakeDraftKey); localStorage.removeItem(\'joma-special-order-draft-v1-touched\'); } catch {}',
    "try { draft = JSON.parse(sessionStorage.getItem(cakeDraftKey) || 'null'); } catch {}"
        => "try { draft = JSON.parse(localStorage.getItem(cakeDraftKey) || sessionStorage.getItem(cakeDraftKey) || 'null'); } catch {}\n    a20DraftAsk(draft, cakeDraftLifetime);",
    '  function mountCakeDraft() {' => $ask,
];
}
$new = $html;
foreach ($edits as $from => $to) {
    if (substr_count($new, $from) !== 1) {
        stop('صفحة الكعكة الخاصة متغيّرة عن اللي أعرفه ('.mb_substr(trim($from), 0, 45).'…). ما عدّلت شي، كلّميني.');
    }
    $new = str_replace($from, $to, $new);
}
foreach (["const cakeDraftKey = 'joma-special-order-draft-v1';", 'function freezeCakeDraft() {', 'const cakeDraftLifetime ='] as $need) {
    if (substr_count($new, $need) !== 1) {
        stop('ما لقيت كود الحفظ حق عوض مثل ما أعرفه. ما عدّلت شي، كلّميني.');
    }
}

$check = dirname($page).'/.a20-draft-check-'.getmypid().'.php';
file_put_contents($check, $new);
exec('php -l '.escapeshellarg($check).' 2>&1', $lint, $code);
@unlink($check);
if ($code !== 0) {
    stop('الصفحة بعد التعديل فيها خطأ PHP. ما عدّلت شي، كلّميني.');
}

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق، وما تغيّر شي.\n";
    exit(0);
}

$backup = $page.'.before-draft-ask-'.date('Ymd-His');
if (! copy($page, $backup)) {
    stop('ما قدرت أسوي نسخة احتياطية.');
}
if (file_put_contents($page, $new) === false) {
    copy($backup, $page);
    stop('ما قدرت أكتب الملف، ورجّعته مثل ما كان.');
}

echo "✅ تم: نافذة \"أكمل تصميمي / ابدأ من جديد\"، والتصميم يبقى 3 ساعات حتى لو سكّر المتصفح.\n";
echo "النسخة الاحتياطية:\n  {$backup}\n";
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  cp '{$backup}' '{$page}'\n";
