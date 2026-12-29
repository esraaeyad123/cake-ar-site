<?php

/*
 * طلب المدير: صفحة المنتج الجديدة تخلص عند أزرار المشاركة. بعد ما شلنا الفوتر بقى فراغ تحتها.
 * يقيس الفراغ بين آخر أزرار المشاركة وآخر الصفحة، ولو أكثر من 16 بكسل: يخفي أي عنصر ظاهر بعد
 * المشاركة (مو ثابت على الشاشة)، ويصفّر المسافة اللي تحت العناصر اللي فيها المشاركة.
 * في صفحة المنتج الجديدة بس، ويرجّع كل شي في الصفحات الثانية.
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-share-end';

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

$code = <<<'JS'
/* a20-ready-share-end */
setInterval(() => {
  if (!a20On()) {
    document.querySelectorAll('[data-a20-end]').forEach(el => {
      if (el.dataset.a20End === 'hide') el.style.display = el.dataset.a20Display || '';
      else { el.style.paddingBottom = el.dataset.a20Pb || ''; el.style.marginBottom = el.dataset.a20Mb || ''; }
      ['data-a20-end', 'data-a20-display', 'data-a20-pb', 'data-a20-mb'].forEach(a => el.removeAttribute(a));
    });
    return;
  }
  const share = document.querySelector('.share-buttons');
  if (!share || !share.offsetHeight) return;
  const end = () => document.documentElement.scrollHeight - Math.ceil(share.getBoundingClientRect().bottom + scrollY);
  if (end() <= 16) return;
  for (let el = share; el && el !== document.documentElement; el = el.parentElement) {
    for (let next = el.nextElementSibling; next; next = next.nextElementSibling) {
      if (/^(SCRIPT|STYLE|LINK|TEMPLATE)$/.test(next.tagName) || next.hasAttribute('data-a20-end') || (next.id || '').startsWith('a20')) continue;
      const pos = getComputedStyle(next).position;
      if (pos === 'fixed' || pos === 'sticky' || !next.getBoundingClientRect().height) continue;
      next.dataset.a20Display = next.style.display;
      next.style.display = 'none';
      next.setAttribute('data-a20-end', 'hide');
    }
    if (el !== share && el !== document.body && !el.hasAttribute('data-a20-end')) {
      const c = getComputedStyle(el);
      if (parseFloat(c.paddingBottom) > 16 || parseFloat(c.marginBottom) > 16) {
        el.dataset.a20Pb = el.style.paddingBottom;
        el.dataset.a20Mb = el.style.marginBottom;
        el.style.paddingBottom = '16px';
        el.style.marginBottom = '0px';
        el.setAttribute('data-a20-end', 'space');
      }
    }
  }
}, 600);
JS;

$newJs = str_replace($anchor, $code."\n".$anchor, $js);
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
    $backups[$file] = $file.'.before-share-end-'.$stamp;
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

echo "✅ تم: الفراغ تحت أزرار المشاركة انشال.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
