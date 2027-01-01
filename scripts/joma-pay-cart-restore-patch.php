<?php

/*
 * طلب المدير: لما الدفع يفشل (البطاقة مرفوضة، ما فيها رصيد، العميل لغى…) الطلب ينحذف من السلة،
 * فالعميل ما يقدر يجرب بطاقة ثانية أو يغيّر طريقة الدفع (مثلًا لتحويل) إلا يعيد كل شي من أول.
 * السبب: صفحة عوض تمسح السلة قبل ما تودي العميل لصفحة Tap، يعني قبل ما نعرف إذا الدفع نجح.
 * التصليح (في ملف المتجر بس، ما يلمس api/ ولا Tap):
 *   1) قبل ما تنمسح السلة ناخذ منها نسخة مع رقم الطلب (في جوال العميل نفسه، 24 ساعة بالكثير).
 *   2) لما يرجع العميل من Tap لصفحة /ar/payment/callback: إذا status=failed لنفس الطلب
 *      نرجّع المنتجات للسلة (لو السلة فاضية). وإذا status=success نمسح النسخة.
 *   3) لو صفحة الدفع نفسها ما بدأت (السيرفر رجّع payment_error) كانت الصفحة تطلع "تم ارسال طلبك بنجاح"
 *      وتمسح السلة. الحين تطلع "الدفع ما بدأ" والسلة تبقى.
 * الطلب اللي فشل دفعه يبقى في "طلباتي" مثل قبل (عوض عنده زر حذف وإعادة دفع له).
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-pay-cart-restore-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-pay-cart-restore';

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
$anchor = 'if(console.log("Order confirmed successfully!"),Pt.data.redirect_url&&Pt.data.charge_id){';
if (substr_count($js, $anchor) !== 1 || ! str_contains($js, 'i.dispatch("localCart/clearCart"),window.location.href=\'/tap-launch.html')) {
    stop('كود الدفع في ملف المتجر متغيّر عن اللي أعرفه. ما عدّلت شي، كلّميني.');
}

// 1 + 3: قبل الانتقال لـ Tap ناخذ نسخة من السلة، ولو الدفع ما بدأ نطلع رسالة ونخلي السلة
$save = 'if(console.log("Order confirmed successfully!"),Pt.data&&Pt.data.success===false&&Pt.data.payment_error){'
    .'xt.fire({icon:"error",title:le.value?"الدفع ما بدأ":"Payment did not start",'
    .'text:le.value?"ما قدرنا نفتح صفحة الدفع. منتجاتك باقية في السلة، جرّب مرة ثانية أو اختر طريقة دفع ثانية.":"We could not open the payment page. Your items are still in the cart, please try again or choose another payment method.",'
    .'confirmButtonColor:"#D03D69",confirmButtonText:le.value?"حسنًا":"OK"}).then(()=>window.location.reload());return}'
    .'if(Pt.data.redirect_url&&Pt.data.charge_id){'
    .'try{localStorage.setItem("jomaPayCartBackup",JSON.stringify({order_id:Pt.data.order_id,at:Date.now(),'
    .'localCart:localStorage.getItem("localCart"),specialCakeCart:localStorage.getItem("specialCakeCart")}))}catch(_e){}';

// 2: أول ما يشتغل الملف، في صفحة الرجوع من Tap
$restore = <<<'JS'
/* a20-pay-cart-restore */ (() => {
  try {
    const raw = localStorage.getItem('jomaPayCartBackup');
    if (!raw) return;
    const b = JSON.parse(raw);
    if (!b || !b.order_id || Date.now() - Number(b.at || 0) > 864e5) { localStorage.removeItem('jomaPayCartBackup'); return; }
    if (!/^\/(ar|en)\/payment\/callback\/?$/.test(location.pathname)) return;
    const q = new URLSearchParams(location.search);
    if (String(q.get('order_id')) !== String(b.order_id)) return;
    const status = q.get('status');
    if (status === 'success') { localStorage.removeItem('jomaPayCartBackup'); return; }
    if (status !== 'failed') return;
    let restored = false;
    ['localCart', 'specialCakeCart'].forEach(key => {
      if (!b[key]) return;
      let now = [];
      try { now = JSON.parse(localStorage.getItem(key) || '[]') || []; } catch (_e) {}
      if (!now.length) { localStorage.setItem(key, b[key]); restored = true; }
    });
    localStorage.removeItem('jomaPayCartBackup');
    if (restored) location.reload();
  } catch (_e) {}
})();
JS;

$newJs = $restore."\n".str_replace($anchor, $save, $js);
$newHtml = str_replace('a20-ready='.$m[2].'"', 'a20-ready='.($m[2] + 1).'"', $html);

if ($dryRun) {
    echo "✅ تجربة بس: التعديل جاهز وينطبق، وما تغيّر شي.\n";
    exit(0);
}

$stamp = date('Ymd-His');
$backups = [];
foreach ([$jsFile, $htmlFile] as $file) {
    $backups[$file] = $file.'.before-pay-cart-restore-'.$stamp;
    if (! copy($file, $backups[$file])) {
        stop('ما قدرت أسوي نسخة احتياطية.');
    }
}
if (file_put_contents($jsFile, $newJs) === false || file_put_contents($htmlFile, $newHtml) === false) {
    foreach ($backups as $file => $backup) {
        copy($backup, $file);
    }
    stop('ما قدرت أكتب الملفات، ورجّعت كل شي مثل ما كان.');
}

echo "✅ تم: لو الدفع فشل، المنتجات ترجع للسلة.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
