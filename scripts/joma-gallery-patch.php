<?php

/*
 * معرض الصور في jomacake.com مثل ar.jomacake.com:
 * الضغط على الصورة اللي قدّام يفتح معرض تسحبين فيه يمين ويسار، فوق عداد (مثل 2 / 3) وزر "حذف الصورة".
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-gallery-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$file = '/home/jomawqgx/public_html/jomacake/special-order/index.php';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $file = $arg;
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-gallery';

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
$patched = $source;
$notes = [];

// 1) شكل المعرض (نفس ar.jomacake.com)
$anchor = '/(body input\[type="date"\]::-webkit-date-and-time-value\{text-align:center\}\n)/';
if (preg_match_all($anchor, $patched) !== 1) {
    stop('شغّلي أول سكربت خانة التاريخ: joma-date-box-patch.php');
}
$css = '/* a20-gallery: معرض الصور المرفقة مثل ar.jomacake.com */'."\n"
    .'.joma-zoom{position:fixed;inset:0;z-index:2147483000;background:rgba(30,10,16,.96);display:flex;flex-direction:column}'."\n"
    .'.joma-zoom-bar{display:flex;align-items:center;justify-content:space-between;padding:14px 16px;padding-top:max(14px,env(safe-area-inset-top));color:#fff;font-weight:800}'."\n"
    .'.joma-zoom-bar span{direction:ltr;unicode-bidi:isolate}'."\n"
    .'.joma-zoom-close{width:40px;height:40px;border-radius:50%;border:none;background:#fff;color:#3A2A30;font-size:18px;cursor:pointer}'."\n"
    .'.joma-zoom-del{border:none;border-radius:20px;background:#fff;color:#B4234D;font-family:inherit;font-size:14px;font-weight:800;padding:9px 16px;cursor:pointer}'."\n"
    .'.joma-zoom-track{flex:1;display:flex;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none}'."\n"
    .'.joma-zoom-track::-webkit-scrollbar{display:none}'."\n"
    .'.joma-zoom-slide{flex:0 0 100%;scroll-snap-align:center;display:flex;align-items:center;justify-content:center;padding:10px 20px 40px;box-sizing:border-box}'."\n"
    .'.joma-zoom-slide img{max-width:100%;max-height:78vh;border-radius:14px;box-shadow:0 10px 30px rgba(0,0,0,.4)}'."\n"
    .'#attach-view .polaroids .ref.front{cursor:zoom-in}'."\n";
$patched = preg_replace($anchor, '$1'.str_replace(['\\', '$'], ['\\\\', '\\$'], $css), $patched, 1);

// 2) الضغط على الصورة اللي قدّام يفتح المعرض: تسحبين يمين ويسار، عداد، وزر حذف الصورة
$click = "card.addEventListener('click',e=>{e.stopPropagation();if(!front){selected=item.src;reflect();}});";
$before = "    let selected = null;\n    let lastSignature = '';";
if (! is_string($patched) || substr_count($patched, $click) !== 1 || substr_count($patched, $before) !== 1) {
    stop('ما لقيت كود كروت الصور بالشكل المتوقع.');
}
$gallery = <<<'JS'
    function jomaGallery(list, start, english) { // a20-gallery
      document.querySelector('.joma-zoom')?.remove();
      const order = list.slice().reverse(); // الأمامية أول
      const box = document.createElement('div'); box.className = 'joma-zoom';
      const bar = document.createElement('div'); bar.className = 'joma-zoom-bar';
      const close = document.createElement('button'); close.type = 'button'; close.className = 'joma-zoom-close'; close.textContent = '✕';
      close.setAttribute('aria-label', english ? 'Close' : 'إغلاق');
      const cnt = document.createElement('span'); cnt.dir = 'ltr';
      const del = document.createElement('button'); del.type = 'button'; del.className = 'joma-zoom-del';
      del.textContent = '🗑 ' + (english ? 'Remove image' : 'حذف الصورة');
      bar.append(close, cnt, del);
      const track = document.createElement('div'); track.className = 'joma-zoom-track';
      order.forEach(it => { const s = document.createElement('div'); s.className = 'joma-zoom-slide'; const im = document.createElement('img'); im.src = it.src; im.alt = ''; s.append(im); track.append(s); });
      box.append(bar, track); document.body.append(box);
      const cur = () => Math.round(Math.abs(track.scrollLeft) / track.clientWidth);
      const upd = () => { cnt.textContent = (cur() + 1) + ' / ' + order.length; };
      track.addEventListener('scroll', upd, {passive:true});
      const first = Math.max(0, order.indexOf(start));
      requestAnimationFrame(() => { track.scrollLeft = (getComputedStyle(track).direction === 'rtl' ? -1 : 1) * first * track.clientWidth; upd(); });
      close.addEventListener('click', () => box.remove());
      track.addEventListener('click', e => { if (e.target === track || e.target.classList.contains('joma-zoom-slide')) box.remove(); });
      del.addEventListener('click', () => {
        const i = cur(), it = order[i];
        box.remove(); it.remove.click();
        const rest = order.filter(x => x !== it);
        if (rest.length) setTimeout(() => jomaGallery(rest.slice().reverse(), rest[Math.min(i, rest.length - 1)], english), 80);
      });
    }

JS;
$patched = str_replace($before, $gallery.$before, $patched);
$patched = str_replace($click, "card.addEventListener('click',e=>{e.stopPropagation();if(!front){selected=item.src;reflect();}else jomaGallery(ordered,item,english);});", $patched);

if (substr_count($patched, 'a20-gallery') !== 2 || ! str_contains($patched, 'else jomaGallery(ordered,item,english)')) {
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

$backup = $file.'.before-gallery-'.date('Ymd-His');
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
