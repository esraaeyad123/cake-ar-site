<?php

/*
 * الأشكال الجديدة في jomacake.com/special-order (صفحة عوض)، مثل ar.jomacake.com وقوالب المطبخ (docs/shape-templates):
 *   بيضاوي (6/8/10)، بيضاوي دورين (8+6 و10+8)، قطعة كيك (زاوية 60°)، كتاب مفتوح. كلها 2-3 طبقات.
 *   - index.php: كروت الأشكال، الأيقونات، المقاسات والطبقات، التحقق من الشكل، عدد الأدوار للبيضاوي دورين، صور الكروت،
 *     وبصمة الأمان (integrity) الجديدة لملف الـ 3D مع رقم نسخة جديد.
 *   - visual.js (الـ 3D والـ AR، في المجلد الخاص): رسمة الأشكال والسماح فيها.
 *   - joma-steps-v1/{oval,oval2,slice,book}.webp: صور الكروت (من ar.jomacake.com).
 * لازم سكربت الأجنحة (joma-wings-patch.php) يكون منطبق قبله. ما يلمس api/ ولا السلة ولا الدفع.
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-new-shapes-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$page = '/home/jomawqgx/public_html/jomacake/special-order/index.php';
$visual = '/home/jomawqgx/.joma-a12-03-private/assets/visual.js';
$images = '/home/jomawqgx/apps/jomacake-ar/public/images/shapes';
foreach (array_slice($argv, 1) as $arg) {
    foreach (['--page=' => 'page', '--visual=' => 'visual', '--images=' => 'images'] as $prefix => $var) {
        if (str_starts_with($arg, $prefix)) {
            $$var = substr($arg, strlen($prefix));
        }
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-new-shapes';
$keys = ['oval', 'oval2', 'slice', 'book'];

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

foreach ([$page, $visual] as $file) {
    if (! is_file($file) || ! is_readable($file)) {
        stop("ما لقيت الملف: {$file}");
    }
}
foreach ($keys as $key) {
    if (! is_file("{$images}/{$key}.webp")) {
        stop("ما لقيت صورة الكرت {$key}.webp (سوي git pull في jomacake-ar أول)");
    }
}
$html = file_get_contents($page);
$js = file_get_contents($visual);
if (str_contains($html, $marker) && str_contains($js, $marker)) {
    echo "✅ التعديل موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}
if (str_contains($html, $marker) || str_contains($js, $marker)) {
    stop('التعديل منطبق نص نص. رجّعي من النسخ الاحتياطية وشغّلي من جديد.');
}
if (! str_contains($html, 'a20-wings') || ! str_contains($js, 'a20-wings')) {
    stop('لازم سكربت الأجنحة (joma-wings-patch.php) يكون منطبق أول.');
}

// بصمة ملف الـ 3D الحالية لازم تطابق اللي في الصفحة، وإلا فيه شي متغيّر ما أعرفه
$hash = fn (string $s) => 'sha384-'.base64_encode(hash('sha384', $s, true));
if (! preg_match('~src="/special-order/\\?joma_design_asset=a1203&amp;v=wings1" integrity="(sha384-[A-Za-z0-9+/=]+)"~', $html, $sri)) {
    stop('ما لقيت سطر ملف الـ 3D وبصمته في الصفحة.');
}
if ($sri[1] !== $hash($js)) {
    stop('بصمة ملف الـ 3D في الصفحة ما تطابق الملف نفسه. ما عدّلت شي، كلّميني.');
}

// رسمة الأشكال من فوق (نفس cake-composer.js في ar.jomacake.com): x لليمين و z للقدّام، r = نص المقاس
$shapes = <<<'JS'
function jomaOvalPoints(r, count = 240) {
const pts = [];
for (let i = 0; i < count; i++) { const a = (Math.PI*2) * i / count; pts.push({ x: r * Math.cos(a), z: 0.72 * r * Math.sin(a) }); }
return pts;
}
function jomaSliceUnit() {
const half = Math.PI / 6, rApex = 0.035, p = [];
const apex = [0, 0.5];
for (let i = 0; i <= 80; i++) { const a = -half + (2 * half) * i / 80; p.push([Math.sin(a), 0.5 - Math.cos(a)]); }
const side = (from, to, k) => { const out = []; for (let i = 1; i < k; i++) { const t = i / k; out.push([from[0] + (to[0] - from[0]) * t, from[1] + (to[1] - from[1]) * t]); } return out; };
const dist = rApex / Math.tan(half);
const R = p[p.length - 1], L = p[0];
const lenR = Math.hypot(R[0] - apex[0], R[1] - apex[1]);
const nearR = [apex[0] + (R[0] - apex[0]) * dist / lenR, apex[1] + (R[1] - apex[1]) * dist / lenR];
const nearL = [apex[0] + (L[0] - apex[0]) * dist / lenR, apex[1] + (L[1] - apex[1]) * dist / lenR];
p.push(...side(R, nearR, 60), nearR);
const cy = apex[1] - rApex / Math.sin(half);
const a0 = Math.atan2(nearR[1] - cy, nearR[0]), a1 = Math.atan2(nearL[1] - cy, nearL[0]);
for (let i = 1; i < 12; i++) { const a = a0 + (a1 - a0 + (a1 < a0 ? (Math.PI*2) : 0)) * i / 12; p.push([rApex * Math.cos(a), cy + rApex * Math.sin(a)]); }
p.push(nearL, ...side(nearL, L, 60));
const ys = p.map(q => q[1]), mid = (Math.min(...ys) + Math.max(...ys)) / 2;
return p.map(([x, y]) => [x, y - mid]);
}
function jomaBookUnit(n = 60) {
const W = 0.5, D = 0.36, bow = 0.022, notchB = 0.05, notchF = 0.03, c = 0.03, p = [];
const edge = (y0, sign, notch) => { const out = [];
for (let i = 0; i <= n; i++) { const x = -W + c + (2 * (W - c)) * i / n, u = Math.abs(x) / W;
out.push([x, y0 + sign * bow * Math.sin(Math.PI * u) - sign * notch * Math.max(0, 1 - u / 0.12) ** 1.5]); }
return out; };
const corner = (cx, cy, a0) => { const out = []; for (let i = 1; i < 8; i++) { const a = a0 + (Math.PI / 2) * i / 8; out.push([cx + c * Math.cos(a), cy + c * Math.sin(a)]); } return out; };
const back = edge(-D, -1, notchB);
const front = edge(D, 1, notchF).reverse();
p.push(...back, ...corner(W - c, -D + c, -Math.PI / 2), [W, -D + c], [W, D - c], ...corner(W - c, D - c, 0), ...front, ...corner(-W + c, D - c, Math.PI / 2), [-W, D - c], [-W, -D + c], ...corner(-W + c, -D + c, Math.PI));
return p;
}
const JOMA_SLICE_UNIT = jomaSliceUnit(), JOMA_BOOK_UNIT = jomaBookUnit();
const jomaScaled = unit => r => unit.map(([x, y]) => ({ x: x * 2 * r, z: y * 2 * r }));
const jomaSlicePoints = jomaScaled(JOMA_SLICE_UNIT), jomaBookPoints = jomaScaled(JOMA_BOOK_UNIT);
JS;
$jsEdits = [
    'n==="wings"?Bh(jomaWingsPoints(x.r)):' => 'n==="wings"?Bh(jomaWingsPoints(x.r)):n==="oval"||n==="oval2"?Bh(jomaOvalPoints(x.r)):n==="slice"?Bh(jomaSlicePoints(x.r)):n==="book"?Bh(jomaBookPoints(x.r)):',
    'wings:(x,_)=>pf(x,_,jomaWingsPoints),' => 'wings:(x,_)=>pf(x,_,jomaWingsPoints),oval:(x,_)=>pf(x,_,jomaOvalPoints),oval2:(x,_)=>pf(x,_,jomaOvalPoints),slice:(x,_)=>pf(x,_,jomaSlicePoints),book:(x,_)=>pf(x,_,jomaBookPoints),',
    '"dome","wings"])' => '"dome","wings","oval","oval2","slice","book"])',
];
$newJs = $js;
foreach ($jsEdits as $from => $to) {
    if (substr_count($newJs, $from) !== 1) {
        stop('كود الـ 3D متغيّر عن اللي أعرفه ('.substr($from, 0, 30).'…). ما عدّلت شي، كلّميني.');
    }
    $newJs = str_replace($from, $to, $newJs);
}
$newJs = "/* {$marker} */\n{$shapes}\n".$newJs;

$icons = [
    'oval' => 'M3 12a9 6.5 0 1 0 18 0a9 6.5 0 1 0-18 0z',
    'oval2' => 'M3 12a9 6.5 0 1 0 18 0a9 6.5 0 1 0-18 0zM7.5 12a4.5 3.2 0 1 0 9 0a4.5 3.2 0 1 0-9 0z',
    'slice' => 'M12 20.5 4.4 6.3Q12 2.2 19.6 6.3z',
    'book' => 'M12 6.5C9.5 4.8 6.5 4.5 3.5 5v13c3-.5 6-.2 8.5 1.5 2.5-1.7 5.5-2 8.5-1.5V5c-3-.5-6-.2-8.5 1.5zM12 6.5v13',
];
$iconLines = '';
foreach ($icons as $key => $d) {
    $iconLines .= "      {$key}: '{$d}',\n";
}
$wingsIcon = "      wings: 'M12 7.6C10 5 7.5 4.2 5.6 5.4 3.4 6.8 3 10 3.6 13c.6 2.9 1.8 5.4 2.6 6.6l.4-.2c.7-3.2 1.7-6.6 3-8.6.7-1 1.5-1.6 2.4-1.6s1.7.6 2.4 1.6c1.3 2 2.3 5.4 3 8.6l.4.2c.8-1.2 2-3.7 2.6-6.6.6-3 .2-6.2-2-7.6-1.9-1.2-4.4-.4-6.4 2.2z',\n";
$pageEdits = [
    "'tier3.webp', 'wall.webp', 'wings.webp'," => "'tier3.webp', 'wall.webp', 'wings.webp', 'oval.webp', 'oval2.webp', 'slice.webp', 'book.webp',",
    "['wings', 'أجنحة', 'wings', 1]" => "['wings', 'أجنحة', 'wings', 1], ['oval', 'بيضاوي', 'oval', 1], ['oval2', 'بيضاوي دورين', 'oval2', 1], ['slice', 'قطعة كيك', 'slice', 1], ['book', 'كتاب مفتوح', 'book', 1]",
    $wingsIcon => $wingsIcon.$iconLines,
    "'star','dome','square','rectangle','wings'].includes(s.shape)" => "'star','dome','square','rectangle','wings','oval','oval2','slice','book'].includes(s.shape)",
    "(s.shape === 'tier2' || s.shape === 'wall') ? 2" => "(s.shape === 'tier2' || s.shape === 'wall' || s.shape === 'oval2') ? 2",
    "        /* a20-wings */ 'wings' =>" => "        /* {$marker} */ 'oval' => ['sizes'=>['6in','8in','10in'],'layers'=>[2,3],'tiers'=>1,'price_factor'=>1,'vintage'=>true],\n"
        ."        'oval2' => ['sizes'=>['tier2_8-6','tier2_10-8'],'layers'=>[2,3],'tiers'=>2,'price_factor'=>1,'vintage'=>true],\n"
        ."        'slice' => ['sizes'=>['6in','8in','10in'],'layers'=>[2,3],'tiers'=>1,'price_factor'=>1,'vintage'=>true],\n"
        ."        'book' => ['sizes'=>['6in','8in','10in'],'layers'=>[2,3],'tiers'=>1,'price_factor'=>1,'vintage'=>false],\n"
        ."        /* a20-wings */ 'wings' =>",
    "const shapePicture = key => key === 'wings' ? '/special-order/?joma_steps_asset_v1=wings.webp' : ("
        => "const shapePicture = key => ['wings','oval','oval2','slice','book'].includes(key) ? '/special-order/?joma_steps_asset_v1=' + key + '.webp' : (",
    'src="/special-order/?joma_design_asset=a1203&amp;v=wings1" integrity="'
        => 'src="/special-order/?joma_design_asset=a1203&amp;v=shapes2" integrity="',
];
$newHtml = $html;
foreach ($pageEdits as $from => $to) {
    if (substr_count($newHtml, $from) !== 1) {
        stop('صفحة الكعكة الخاصة متغيّرة عن اللي أعرفه ('.mb_substr($from, 0, 40).'…). ما عدّلت شي، كلّميني.');
    }
    $newHtml = str_replace($from, $to, $newHtml);
}
// البصمة مكتوبة مرتين: في سطر الملف، وفي Content-Security-Policy (script-src). الاثنين يتغيّرون مع بعض
if (substr_count($newHtml, $sri[1]) !== 2 || substr_count($newHtml, "script-src 'sha256") < 1) {
    stop('البصمة القديمة لملف الـ 3D مكتوبة في أماكن غير اللي أعرفها. ما عدّلت شي، كلّميني.');
}
$newHtml = str_replace($sri[1], $hash($newJs), $newHtml);
$tmp = tempnam(dirname($page), 'shapes-check-');
file_put_contents($tmp, $newHtml);
exec('php -l '.escapeshellarg($tmp).' 2>&1', $lint, $code);
unlink($tmp);
if ($code !== 0) {
    stop('الصفحة بعد التعديل فيها خطأ PHP. ما عدّلت شي، كلّميني.');
}
// ملف الـ 3D لازم يكون جافاسكربت سليم (لو node موجود في السيرفر)
exec('command -v node 2>/dev/null', $nodePath);
if ($nodePath) {
    $tmpJs = tempnam(sys_get_temp_dir(), 'shapes-js-').'.mjs';
    file_put_contents($tmpJs, $newJs);
    exec('node --check '.escapeshellarg($tmpJs).' 2>&1', $jsLint, $jsCode);
    unlink($tmpJs);
    if ($jsCode !== 0) {
        stop('ملف الـ 3D بعد التعديل فيه خطأ. ما عدّلت شي، كلّميني.');
    }
}

$stepsDir = dirname($page).'/joma-steps-v1';
if (! is_dir($stepsDir)) {
    stop("ما لقيت مجلد صور الأشكال: {$stepsDir}");
}

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق على الصفحة وملف الـ 3D، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$page, $visual] as $file) {
    $backups[$file] = $file.'.before-new-shapes-'.$stamp;
    if (! copy($file, $backups[$file])) {
        stop('ما قدرت أسوي نسخة احتياطية.');
    }
}
$pictures = [];
$ok = true;
foreach ($keys as $key) {
    $pictures[] = $stepsDir.'/'.$key.'.webp';
    $ok = $ok && copy("{$images}/{$key}.webp", $stepsDir.'/'.$key.'.webp');
}
// الصور وملف الـ 3D أول، بعدها الصفحة (اللي فيها بصمته الجديدة)
if (! $ok || file_put_contents($visual, $newJs) === false || file_put_contents($page, $newHtml) === false) {
    foreach ($backups as $file => $backup) {
        copy($backup, $file);
    }
    foreach ($pictures as $picture) {
        @unlink($picture);
    }
    stop('ما قدرت أكتب الملفات، ورجّعت كل شي مثل ما كان.');
}

echo "✅ تم: الأشكال الجديدة (بيضاوي، بيضاوي دورين، قطعة كيك، كتاب مفتوح) في صفحة الكعكة الخاصة.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))
    .' && rm '.implode(' ', array_map(fn ($p) => "'{$p}'", $pictures))."\n";
