<?php

/*
 * صفحة المنتج الجديدة في jomacake.com (الكيكة الجاهزة): أول دفعة تعديلات عشان تصير مثل ar.jomacake.com
 * - الملخص (مراجعة الطلب) بالصور: الشكل، المقاس، الطبقات، النكهة، الحشوة
 * - صورة المنتج في الجوال كاملة بدون قص، وتظل فوق وقت النزول
 * - الضغط على الصورة يكبّرها
 * يشتغل على المنتجات اللي في $products بس (الحين 312). الهيدر والفوتر والسلة ما تنلمس.
 *
 * يعدّل: ملف المتجر (joma-interactive-…js) و index-spa-legacy.html، ويضيف ملف CSS جديد: assets/joma-a20-ready-v1.css
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-ready-look-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$products = [312];
$marker = 'a20-ready-look';
$cssName = 'joma-a20-ready-v1.css';

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

function once(string $source, string $old, string $new, string $what): string
{
    $count = substr_count($source, $old);
    if ($count !== 1) {
        stop("ما لقيت مكان \"{$what}\" مرة وحدة بالضبط (لقيته {$count} مرات). يمكن عوض حدّث الملف.");
    }

    return str_replace($old, $new, $source);
}

$htmlFile = $root.'/index-spa-legacy.html';
if (! is_file($htmlFile) || ! is_readable($htmlFile)) {
    stop("ما لقيت الملف: {$htmlFile}");
}
$html = file_get_contents($htmlFile);
if (! preg_match('~<script type="module" crossorigin src="(/assets/(joma-interactive[^"?]*\.js)(\?[^"]*)?)"~', $html, $m)) {
    stop('ما لقيت سطر ملف المتجر (joma-interactive…js) في index-spa-legacy.html.');
}
$jsFile = $root.'/assets/'.$m[2];
if (! is_file($jsFile) || ! is_readable($jsFile) || ! is_writable($jsFile)) {
    stop("ما لقيت ملف المتجر أو ما أقدر أعدّله: {$jsFile}");
}
$js = file_get_contents($jsFile);
if (str_contains($js, $marker) && str_contains($html, $cssName)) {
    echo "✅ التعديل موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}
if (str_contains($js, $marker) || str_contains($html, $cssName)) {
    stop('التعديل منطبق نص نص (يمكن انرجع ملف واحد بس). رجّعي الملفين من النسخ الاحتياطية وشغّلي السكربت من جديد.');
}

// ===== 1) ملف المتجر =====
$list = implode(',', $products);
$patched = once($js, "  const headingId = 'joma-ready-step-heading';\n", <<<JS
  const headingId = 'joma-ready-step-heading';
  // {$marker}: تعديلات ar.jomacake.com على المنتجات اللي في القائمة بس
  const a20 = [{$list}].includes(Number(product.id));
  const a20Zoom = src => {
    if (!src) return;
    const box = document.createElement('div');
    box.className = 'a20-zoom';
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'true');
    box.innerHTML = '<button type="button" aria-label="إغلاق">×</button>';
    const picture = document.createElement('img');
    picture.src = src;
    picture.alt = label;
    box.appendChild(picture);
    const close = () => { box.remove(); document.documentElement.style.overflow = ''; removeEventListener('keydown', onKey); };
    const onKey = event => { if (event.key === 'Escape') close(); };
    box.addEventListener('click', event => { if (event.target !== picture) close(); });
    addEventListener('keydown', onKey);
    document.documentElement.style.overflow = 'hidden';
    document.body.appendChild(box);
  };

JS, 'بداية صفحة المنتج');

$patched = once($patched, "  const review = () => C('div', {key:'review'}, [\n    C('dl',{class:'jr-summary',style:{display:'grid'", <<<'JS'
  // a20: الملخص بالصور (مثل ar.jomacake.com)
  const a20Row = (name, text, pic) => text ? C('div', { class: 'a20-line' }, [
    C('dt', null, name),
    C('dd', null, [C('span', null, text), pic ? C('span', { class: 'a20-pic' }, [pic]) : null]),
  ]) : null;
  const a20Summary = () => {
    const shape = preview ? selectedShape : originalShape;
    const flavorPic = selectedFlavor ? itemImage(selectedFlavor) : '';
    const fillingPic = selectedFilling ? itemImage(selectedFilling) : '';
    return C('dl', { class: 'jr-summary a20-summary' }, [
      a20Row('الشكل', jomaReadyShapeLabels[shape], img(jomaReadyShapeImage(shape), '', { class: 'a20-fit' })),
      a20Row('المقاس', [ye.value, H.value].filter(Boolean).join(' · '), optionIllustration({ title: String(ye.value || '') }, 'size')),
      a20Row('الطبقات', he.value, optionIllustration({ title: String(he.value || '') }, 'layer')),
      a20Row('الأدوار', Se.value, null),
      a20Row('النكهة', itemTitle(Ye.value, Be.value), flavorPic ? img(flavorPic, '') : null),
      a20Row('الحشوة', itemTitle(je.value, Te.value), fillingPic ? img(fillingPic, '') : null),
      a20Row('الجنس', product.require_gender == 1 ? itemTitle(N.value, B.value) : '', null),
      jomaReadyShow('writing') ? a20Row('الكتابة', we.value, null) : null,
    ]);
  };
  const review = () => C('div', {key:'review'}, [
    a20 ? a20Summary() : null,
    a20 ? null : C('dl',{class:'jr-summary',style:{display:'grid'
JS, 'ملخص مراجعة الطلب');

$patched = once($patched, "{ class: 'jr-main-image', fetchpriority: 'high' }",
    "{ class: 'jr-main-image', fetchpriority: 'high', onClick: a20 ? () => a20Zoom(preview || product.image) : undefined }", 'صورة المنتج');

$patched = once($patched, "'data-jr-release': 'v13', class: 'jr-layout',",
    "'data-jr-release': 'v13', 'data-jr-product': String(product.id), class: 'jr-layout',", 'قسم صفحة المنتج');

// ===== 2) ملف التصميم الجديد (خاص بالمنتجات اللي في القائمة) =====
$scope = implode(',', array_map(fn ($id) => ".jr-layout[data-jr-product=\"{$id}\"]", $products));
$each = fn (string $tail) => implode(', ', array_map(fn ($id) => ".jr-layout[data-jr-product=\"{$id}\"] {$tail}", $products));
$css = "/* {$marker}: صفحة المنتج الجديدة مثل ar.jomacake.com (المنتجات: {$list}) */\n"
    .$each('.jr-main-image')." { cursor: zoom-in; background: #F7F2F4; }\n"
    ."@media (max-width: 759px) {\n"
    .'  '.$each('.jr-visual')." { position: sticky; top: 0; z-index: 6; background: var(--jr-bg); box-shadow: 0 4px 8px -6px rgba(75,21,40,.18); }\n"
    .'  '.$each('.jr-main-image')." { height: clamp(200px, 34vh, 320px); object-fit: contain; }\n"
    ."}\n"
    .".jr-layout .a20-summary { padding: 2px 14px; }\n"
    .".jr-layout .a20-summary .a20-line { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 9px 0; }\n"
    .".jr-layout .a20-summary dt { color: var(--jr-muted); font-weight: 700; font-size: 13px; }\n"
    .".jr-layout .a20-summary dd { display: flex; align-items: center; justify-content: flex-end; gap: 10px; margin: 0; font-weight: 800; font-size: 14px; text-align: left; }\n"
    .".jr-layout .a20-pic { width: 44px; height: 44px; border-radius: 10px; background: #FAF3F5; display: inline-flex; align-items: center; justify-content: center; color: var(--jr-accent); overflow: hidden; flex-shrink: 0; }\n"
    .".jr-layout .a20-pic img { width: 100%; height: 100%; object-fit: cover; display: block; }\n"
    .".jr-layout .a20-pic img.a20-fit { object-fit: contain; }\n"
    .".jr-layout .a20-pic .jr-size-art { height: auto; }\n"
    .".jr-layout .a20-pic svg { max-width: 34px; max-height: 34px; }\n"
    .".jr-layout .a20-pic .jr-layer-art { width: 26px; height: auto; }\n"
    .".a20-zoom { position: fixed; inset: 0; z-index: 99999; background: rgba(20, 8, 14, .92); display: flex; align-items: center; justify-content: center; padding: 16px; }\n"
    .".a20-zoom img { max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 12px; }\n"
    .".a20-zoom button { position: absolute; top: max(14px, env(safe-area-inset-top)); left: 14px; width: 42px; height: 42px; border-radius: 50%; border: 0; background: #fff; color: #4B1528; font-size: 22px; font-weight: 800; line-height: 1; cursor: pointer; }\n";
$cssFile = $root.'/assets/'.$cssName;

// ===== 3) index-spa-legacy.html: ملف التصميم الجديد + تحديث رابط ملف المتجر (عشان المتصفح ما ياخذ النسخة القديمة) =====
if (! preg_match('~<link rel="stylesheet" href="/assets/joma-ready-[^"]*\.css"[^>]*>~', $html, $link)) {
    stop('ما لقيت سطر ملف تصميم صفحة المنتج (joma-ready…css) في index-spa-legacy.html.');
}
$newHtml = once($html, $link[0], $link[0]."\n".'<link rel="stylesheet" href="/assets/'.$cssName.'?v=1">', 'سطر ملف التصميم');
$oldSrc = $m[1];
$newSrc = $oldSrc.(str_contains($oldSrc, '?') ? '&amp;' : '?').'a20-ready=1';
$newHtml = once($newHtml, 'src="'.$oldSrc.'"', 'src="'.$newSrc.'"', 'رابط ملف المتجر');

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق على الملفات (المنتجات: {$list})، وما تغيّر شي.\n";
    exit(0);
}

// ===== الحفظ مع نسخ احتياطية =====
$stamp = date('Ymd-His');
$jsBackup = $jsFile.'.before-ready-look-'.$stamp;
$htmlBackup = $htmlFile.'.before-ready-look-'.$stamp;
if (! copy($jsFile, $jsBackup) || ! copy($htmlFile, $htmlBackup)) {
    stop('ما قدرت أسوي نسخة احتياطية.');
}
$ok = file_put_contents($cssFile, $css) !== false
    && file_put_contents($jsFile, $patched) !== false
    && file_put_contents($htmlFile, $newHtml) !== false;
if (! $ok) {
    copy($jsBackup, $jsFile);
    copy($htmlBackup, $htmlFile);
    @unlink($cssFile);
    stop('ما قدرت أكتب الملفات، ورجّعت كل شي مثل ما كان.');
}
@chmod($cssFile, 0644);

echo "✅ تم التعديل (المنتجات: {$list}).\n";
echo "النسخ الاحتياطية:\n  {$jsBackup}\n  {$htmlBackup}\n";
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n";
echo "  cp '{$jsBackup}' '{$jsFile}' && cp '{$htmlBackup}' '{$htmlFile}' && rm '{$cssFile}'\n";
