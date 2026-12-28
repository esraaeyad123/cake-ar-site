<?php

/*
 * شكل "أجنحة" (قالب JOMACAKE Wings) في jomacake.com/special-order (صفحة عوض)، مثل ar.jomacake.com:
 *   - index.php: كرت الشكل (أجنحة)، الأيقونة، المقاسات 6/8/10 إنش و2-3 طبقات، التحقق من الشكل، صورة الكرت،
 *     وبصمة الأمان (integrity) الجديدة لملف الـ 3D مع رقم نسخة جديد عشان المتصفح ما يستخدم القديم.
 *   - visual.js (الـ 3D والـ AR، في المجلد الخاص): رسمة الأجنحة والسماح بالشكل.
 *   - joma-steps-v1/wings.webp: صورة الكرت (من ar.jomacake.com).
 * ما يلمس api/ ولا السلة ولا الدفع.
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-wings-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$page = '/home/jomawqgx/public_html/jomacake/special-order/index.php';
$visual = '/home/jomawqgx/.joma-a12-03-private/assets/visual.js';
$image = '/home/jomawqgx/apps/jomacake-ar/public/images/shapes/wings.webp';
foreach (array_slice($argv, 1) as $arg) {
    foreach (['--page=' => 'page', '--visual=' => 'visual', '--image=' => 'image'] as $prefix => $var) {
        if (str_starts_with($arg, $prefix)) {
            $$var = substr($arg, strlen($prefix));
        }
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-wings';

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

foreach ([$page, $visual, $image] as $file) {
    if (! is_file($file) || ! is_readable($file)) {
        stop("ما لقيت الملف: {$file}".($file === $image ? ' (سوي git pull في jomacake-ar أول)' : ''));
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

// بصمة ملف الـ 3D الحالية لازم تطابق اللي في الصفحة، وإلا فيه شي متغيّر ما أعرفه
$hash = fn (string $s) => 'sha384-'.base64_encode(hash('sha384', $s, true));
if (! preg_match('~src="/special-order/\?joma_design_asset=a1203" integrity="(sha384-[A-Za-z0-9+/=]+)"~', $html, $sri)) {
    stop('ما لقيت سطر ملف الـ 3D وبصمته في الصفحة.');
}
if ($sri[1] !== $hash($js)) {
    stop('بصمة ملف الـ 3D في الصفحة ما تطابق الملف نفسه. ما عدّلت شي، كلّميني.');
}

$wings = 'function jomaWingsPoints(r,count=300){const L=[[0,.149],[-.063,.082],[-.122,.037],[-.185,.008],[-.246,0],[-.3,.007],[-.346,.025],[-.428,.097],[-.481,.2],[-.5,.336],[-.488,.5],[-.443,.679],[-.384,.828],[-.352,.885],[-.334,.903],[-.318,.893],[-.306,.858],[-.279,.724],[-.227,.53],[-.167,.381],[-.093,.291],[-.045,.268],[0,.263]];const h=L.slice(1,-1),P=[L[0],...h,L[L.length-1],...h.slice().reverse().map(([x,y])=>[-x,y])],n=P.length,d=(a,b)=>Math.pow(Math.hypot(b[0]-a[0],b[1]-a[1]),.5)||1e-4,S=[];for(let i=0;i<n;i++){const p0=P[(i-1+n)%n],p1=P[i],p2=P[(i+1)%n],p3=P[(i+2)%n],t1=d(p0,p1),t2=t1+d(p1,p2),t3=t2+d(p2,p3);for(let k=0;k<24;k++){const t=t1+(t2-t1)*k/24,m=(a,b,ta,tb)=>[a[0]+(b[0]-a[0])*(t-ta)/(tb-ta),a[1]+(b[1]-a[1])*(t-ta)/(tb-ta)],A1=m(p0,p1,0,t1),A2=m(p1,p2,t1,t2),A3=m(p2,p3,t2,t3),B1=m(A1,A2,0,t2),B2=m(A2,A3,t1,t3);S.push(m(B1,B2,t1,t2))}}const c=[0];for(let i=1;i<=S.length;i++)c.push(c[i-1]+Math.hypot(S[i%S.length][0]-S[i-1][0],S[i%S.length][1]-S[i-1][1]));const T=c[S.length],w=2*r,mid=.4515,o=[];let j=0;for(let i=0;i<count;i++){const s=T*i/count;while(c[j+1]<s)j++;const a=S[j],b=S[(j+1)%S.length],u=(s-c[j])/((c[j+1]-c[j])||1);o.push({x:(a[0]+(b[0]-a[0])*u)*w,z:(a[1]+(b[1]-a[1])*u-mid)*w})}return o}';
$jsEdits = [
    'n==="star"?Bh(JT(x.r)):h?' => 'n==="star"?Bh(JT(x.r)):n==="wings"?Bh(jomaWingsPoints(x.r)):h?',
    'star:(x,_)=>pf(x,_,JT),' => 'star:(x,_)=>pf(x,_,JT),wings:(x,_)=>pf(x,_,jomaWingsPoints),',
    '"star","square","rectangle","dome"])' => '"star","square","rectangle","dome","wings"])',
];
$newJs = $js;
foreach ($jsEdits as $from => $to) {
    if (substr_count($newJs, $from) !== 1) {
        stop('كود الـ 3D متغيّر عن اللي أعرفه ('.substr($from, 0, 30).'…). ما عدّلت شي، كلّميني.');
    }
    $newJs = str_replace($from, $to, $newJs);
}
$newJs = "/* {$marker} */ {$wings}\n".$newJs;

$pageEdits = [
    "'tier3.webp', 'wall.webp'," => "'tier3.webp', 'wall.webp', 'wings.webp',",
    "['dome', 'قبة', 'dome', 1]" => "['dome', 'قبة', 'dome', 1], ['wings', 'أجنحة', 'wings', 1]",
    "      star: 'M12 3.2l2.6 5.4 5.9.8-4.3 4.1 1.1 5.8L12 16.5l-5.3 2.8 1.1-5.8-4.3-4.1 5.9-.8z',\n"
        => "      star: 'M12 3.2l2.6 5.4 5.9.8-4.3 4.1 1.1 5.8L12 16.5l-5.3 2.8 1.1-5.8-4.3-4.1 5.9-.8z',\n"
        ."      wings: 'M12 7.6C10 5 7.5 4.2 5.6 5.4 3.4 6.8 3 10 3.6 13c.6 2.9 1.8 5.4 2.6 6.6l.4-.2c.7-3.2 1.7-6.6 3-8.6.7-1 1.5-1.6 2.4-1.6s1.7.6 2.4 1.6c1.3 2 2.3 5.4 3 8.6l.4.2c.8-1.2 2-3.7 2.6-6.6.6-3 .2-6.2-2-7.6-1.9-1.2-4.4-.4-6.4 2.2z',\n",
    "['round','heart','tier2','tier3','cone','sunset','wall','star','dome','square','rectangle'].includes(s.shape)"
        => "['round','heart','tier2','tier3','cone','sunset','wall','star','dome','square','rectangle','wings'].includes(s.shape)",
    "\$selectionData['shapes'] = array_replace(\$selectionData['shapes'], ["
        => "\$selectionData['shapes'] = array_replace(\$selectionData['shapes'], [\n        /* {$marker} */ 'wings' => ['sizes'=>['6in','8in','10in'],'layers'=>[2,3],'tiers'=>1,'price_factor'=>1,'vintage'=>false],",
    'const shapePicture = key => ('
        => "const shapePicture = key => key === 'wings' ? '/special-order/?joma_steps_asset_v1=wings.webp' : (",
    'src="/special-order/?joma_design_asset=a1203" integrity="'
        => 'src="/special-order/?joma_design_asset=a1203&amp;v=wings1" integrity="',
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
$tmp = tempnam(dirname($page), 'wings-check-');
file_put_contents($tmp, $newHtml);
exec('php -l '.escapeshellarg($tmp).' 2>&1', $lint, $code);
unlink($tmp);
if ($code !== 0) {
    stop('الصفحة بعد التعديل فيها خطأ PHP. ما عدّلت شي، كلّميني.');
}

$stepsDir = dirname($page).'/joma-steps-v1';
$picture = $stepsDir.'/wings.webp';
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
    $backups[$file] = $file.'.before-wings-'.$stamp;
    if (! copy($file, $backups[$file])) {
        stop('ما قدرت أسوي نسخة احتياطية.');
    }
}
// ملف الـ 3D أول، بعدها الصفحة (اللي فيها بصمته الجديدة)
if (file_put_contents($visual, $newJs) === false || file_put_contents($page, $newHtml) === false || ! copy($image, $picture)) {
    foreach ($backups as $file => $backup) {
        copy($backup, $file);
    }
    @unlink($picture);
    stop('ما قدرت أكتب الملفات، ورجّعت كل شي مثل ما كان.');
}

echo "✅ تم: شكل الأجنحة في صفحة الكعكة الخاصة.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))
    ." && rm '{$picture}'\n";
