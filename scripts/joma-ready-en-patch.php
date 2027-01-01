<?php

/*
 * طلب المدير: صفحة المنتج الجديدة تشتغل بالإنجليزي كمان (jomacake.com/en/shop/...). قبل كانت بالعربي بس، وبالإنجليزي يطلع الشكل القديم.
 *   1) نشيل شرط "العربي بس" من مكانين (قراءة الإعداد jomaReadyReadPolicy، والتشغيل jomaReadyEnabled).
 *   2) مترجم: في صفحات /en بس، يحوّل نصوص التصميم الجديد (الأزرار، الخطوات، التنبيهات، المحادثة) للإنجليزي وقت ما تطلع.
 *      النصوص اللي ما يعرفها تبقى مثل ما هي. الصفحة العربية ما يتغيّر فيها شي.
 *   3) السلة: اسم المقاس لو جا بالإنجليزي ("4 Inch") ما ينضاف له "انش".
 *   4) CSS: التصميم من اليسار لليمين في الإنجليزي، وخانة المحادثة: + يسار والسهم يمين.
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-en';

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
$edits = [
    $anchor => null,
    'if (!f.value || Ee.value || Number(r.params.id)!==jomaReadyProductId) return;' => 'if (Ee.value || Number(r.params.id)!==jomaReadyProductId) return;',
    'jomaReadyPolicyEnabled.value && f.value && !Ee.value' => 'jomaReadyPolicyEnabled.value && !Ee.value',
    'return n?u?n+" "+u:n+" انش":null' => 'return n?u?n+" "+u:(/inch/i.test(n)?n:n+" انش"):null',
];
foreach ($edits as $from => $to) {
    if (substr_count($js, $from) !== 1) {
        stop('كود المتجر متغيّر عن اللي أعرفه ('.mb_substr($from, 0, 40).'…). ما عدّلت شي، كلّميني.');
    }
}

$code = <<<'JS'
/* a20-ready-en */
const A20_EN_ON = () => /^\/en(\/|$)/.test(location.pathname);
const A20_EN = {"قلب":"Heart","قبة":"Dome","نجمة":"Star","سن ست":"Sunset","دائري":"Round","مخروطي":"Cone","الجنس":"Gender","الشكل":"Shape","إرسال":"Send","الطلب":"Order","الحجم":"Size","الخصم":"Discount","التالي":"Next","السابق":"Back","الحشوة":"Filling","المقاس":"Size","مراجعة":"Review","تفاصيل":"Details","النكهة":"Flavor","الكمية":"Quantity","الطبقات":"Layers","التعديل":"Edit","الكتابة":"Writing","والحشوة":"& filling","المفضلة":"Favorites","الأدوار":"Tiers","والطبقات":"& layers","قبل الخصم":"Before discount","جاري الرد":"Replying","بدون زيادة":"No extra charge","سعر المقاس":"Size price","سعر الحشوة":"Filling price","سعر النكهة":"Flavor price","صور الكيكة":"Cake photos","ريال سعودي":"Saudi riyal","شكل الكيكة":"Cake shape","عدد الأدوار":"Number of tiers","عدد الطبقات":"Number of layers","أكمل تصميمي":"Continue my design","شيلي الصورة":"Remove photo","اختيار الصور":"Choose photos","تقليل الكمية":"Decrease quantity","زيادة الكمية":"Increase quantity","مشمول بالسعر":"Included in price","تفاصيل الطلب":"Order details","أرسل التعديل":"Send edit","ابدأ من جديد":"Start over","شامل الضريبة":"VAT included","تفاصيل السعر":"Price details","مراجعة الطلب":"Order review","جاري التوليد":"Generating","إجمالي الكيك":"Cake total","معاينة الشكل":"Shape preview","شكل المعاينة":"Preview shape","إضافة الأدوار":"Add tiers","إضافة الطبقات":"Add layers","معاينة الكيكة":"Cake preview","أضف إلى السلة":"Add to cart","الحجم والطبقات":"Size & layers","يُحسب في السلة":"Calculated in cart","النكهة والحشوة":"Flavor & filling","قربنا… ثواني بس":"Almost there… just seconds","إرفاق صور للطلب":"Attach photos to the order","اكتب على الكيكة":"Writing on the cake","التعديل المطلوب":"Requested edit","الطبقات والأدوار":"Layers & tiers","إرفاق صور مرجعية":"Attach reference photos","قبل احتساب السلة":"Before cart calculation","بالذكاء الاصطناعي":"with AI","عندك تصميم محفوظ 🎂":"You have a saved design 🎂","خطوات تخصيص الكيكة":"Cake customization steps","سعر الكيكة الواحدة":"Price per cake","خدمة معاينة الكيكة":"Cake preview service","جاري تعديل الصورة…":"Editing the image…","اختر أحد الخيارات.":"Choose one of the options.","مثال: خلي الورد أبيض":"e.g. make the flowers white","سعر المقاس بعد الخصم":"Size price after discount","تمت الإضافة إلى السلة":"Added to cart","اختر النكهة للمتابعة.":"Choose a flavor to continue.","اختر الحشوة للمتابعة.":"Choose a filling to continue.","شاهدها على طاولتك (AR)":"See it on your table (AR)","تُرفق هذه الصورة بالطلب":"This image is attached to the order","تقدرين ترفقين 6 صور بس.":"You can attach up to 6 photos.","💬 اكتبي للذكاء الاصطناعي":"💬 Write to the AI","اكتب على الكيكة للمتابعة.":"Enter the writing for the cake to continue.","التعديل بالذكاء الاصطناعي":"AI edit","جاري تحديث المقاس والسعر…":"Updating size and price…","الصورة التي ستُرفق بالطلب":"The image that will be attached to the order","الرد تأخر. جربي مرة ثانية.":"The reply is taking too long. Please try again.","اختر المقاس والطبقات أولاً.":"Choose the size and layers first.","اختاري المقاس والطبقات أول.":"Choose the size and layers first.","اكتبي وش تبين ناخذ من الصور.":"Tell us what you want us to take from the photos.","الرجاء الانتظار، جاري التوليد":"Please wait, generating","الرجوع إلى صورة المنتج الأصلية":"Back to the original product photo","مثال: غيّر لون الكريمة إلى الوردي":"e.g. change the cream color to pink","تعذّر الرد الحين. جربي مرة ثانية.":"Couldn't reply right now. Please try again.","تعذّر تحديث المقاس. جرّب مرة أخرى.":"Couldn't update the size. Please try again.","وصلتي 6 صور. شيلي وحدة عشان تضيفين.":"You've reached 6 photos. Remove one to add another.","تبي تكمل عليه، ولا تبدأ تصميم جديد؟":"Would you like to continue it, or start a new design?","تعذّر إنشاء المعاينة. جرّب مرة أخرى.":"Couldn't create the preview. Please try again.","حدّثي الصفحة وجربي مرة ثانية (AI_TOKEN).":"Refresh the page and try again (AI_TOKEN).","اكتب التعديل المطلوب أو أرفق صورة مرجعية.":"Write the edit you want or attach a reference photo.","الكتابة للمعاينة يجب ألا تتجاوز 120 حرفًا.":"The preview writing must not exceed 120 characters.","تعذّر الإرسال (AI_SEND). حدّثي الصفحة وجربي.":"Couldn't send (AI_SEND). Refresh the page and try again.","لحظة، نجهّز الكيكة… اضغطي AR مرة ثانية بعد ثواني":"One moment, preparing the cake… tap AR again in a few seconds","افتحي الصفحة من الجوال وشوفي الكيكة على طاولتك 📱":"Open this page on your phone to see the cake on your table 📱","تعذّر إنشاء معرف طلب آمن (AI_TOKEN). حدّث الصفحة.":"Couldn't create a secure request ID (AI_TOKEN). Refresh the page.","المعاينة تدعم من طبقة واحدة إلى أربع طبقات حالياً.":"The preview currently supports one to four layers.","جاري الاتصال بخدمة المعاينة. أعد الضغط بعد الاتصال.":"Connecting to the preview service. Tap again once connected.","جاري الاتصال بخدمة المعاينة. أعيدي الضغط بعد ثواني.":"Connecting to the preview service. Tap again in a few seconds.","إغلاق":"Close","تخصيص المقاس والطبقات والنكهات حسب خيارات هذا المنتج.":"Customize the size, layers and flavors from this product's options.","تعذّر تحميل الطبقات. اضغط على المقاس لإعادة المحاولة.":"Couldn't load the layers. Tap the size to try again.","أنشئ صورة المعاينة للشكل المختار أو ارجع للشكل الأصلي.":"Create a preview image for the chosen shape or go back to the original shape.","تعذّر تجهيز الصورة لإرفاقها بالطلب. أعد إرسال التعديل.":"Couldn't prepare the image for the order. Please send the edit again.","وحدة من الصور ما انفتحت. جربي صورة ثانية (JPG أو PNG).":"One of the photos couldn't be opened. Try another photo (JPG or PNG).","المتصفح هذا ما يدعم AR. افتحي الصفحة من Safari أو Chrome":"This browser doesn't support AR. Open the page in Safari or Chrome","تعذّر إرسال التعديل (AI_SEND). حدّث الصفحة وأعد المحاولة.":"Couldn't send the edit (AI_SEND). Refresh the page and try again.","الذكاء الاصطناعي يجهّز صورة كيكتك، ممكن ياخذ دقيقة أو أكثر.":"The AI is preparing your cake image, it may take a minute or more.","استغرق إنشاء المعاينة وقتًا أطول من المتوقع. جرّب مرة أخرى.":"Creating the preview took longer than expected. Please try again.","يمكنك طلب تعديل على صورة الكيكة نفسها. تُرفق آخر صورة بالطلب.":"You can request an edit on the cake image itself. The latest image is attached to the order.","أرفق صورًا مرجعية خاصة بهذا المنتج لمساعدتنا على تنفيذ طلبك بدقة.":"Attach reference photos for this product to help us make your order accurately.","تُرفق صورة المعاينة بالطلب عند إنشائها. يُحسب السعر حسب خيارات المنتج.":"The preview image is attached to the order once created. The price is based on the product options.","هلا 👋 وش تبين تغيّرين في الكيكة؟ مثلًا اللون، أو الكتابة، أو تضيفين شي.":"Hi 👋 What would you like to change on the cake? For example the color, the writing, or adding something.","تعذّر الاتصال بخدمة المعاينة (AI_CONNECT). اضغط أرسل التعديل للمحاولة مجدداً.":"Couldn't connect to the preview service (AI_CONNECT). Tap Send edit to try again.","أضف للسلة":"Add to cart","مراجعة الطلب ":"Order review","جاري تجهيز الكيكة… حوالي دقيقة":"Preparing the cake… about a minute","لحظة، نجهّز الكيكة…":"One moment, preparing the cake…","الاستمرار في التسوق":"Continue shopping","الذهاب إلى السلة":"Go to cart","الرقم التسلسلي":"Serial number","شارك هذا المنتج":"Share this product","المنتجات المشابهة":"Similar products","الرجاء اختيار النكهة":"Please select a flavor","الرجاء اختيار الحشوة":"Please select a filling","الرجاء اختيار الجنس":"Please select a gender","الرجاء إدخال نص للكعكة":"Please enter a message for the cake"};
const A20_EN_RX = [
  [/^تخصيص (.+)$/, 'Customize $1'], [/^([0-9]+) ثانية$/, '$1 seconds'], [/^الكتابة: (.*)$/, 'Writing: $1'],
  [/^الصور المرجعية \(([0-9]+)\)$/, 'Reference photos ($1)'], [/^صورة مرفقة ([0-9]+)$/, 'Attached photo $1'],
  [/^الرقم التسلسلي (.+)$/, 'Serial number $1'], [/^الصورة المرجعية للمنتج (.+)$/, 'Product reference photo $1'],
  [/^معاينة التعديل على (.+)$/, 'Edit preview on $1'], [/^معاينة تعديل (.+)$/, 'Edit preview $1'],
  [/^صورة (.+) الأصلية$/, 'Original $1 photo'], [/^الصورة ([0-9]+)$/, 'Image $1'], [/^كيكة جوماكيك (.+)$/, 'JOMACAKE cake $1'],
  [/^([0-9.,]+)\s*ر\.س$/, '$1 SAR'], [/^([0-9.,]+)\s*ر\.ع$/, '$1 OMR'], [/^([0-9]+)\s*قطع$/, '$1 pcs'], [/^([0-9.]+)\s*انش$/, '$1 inch'],
];
function a20En(text) {
  const key = String(text).trim();
  if (!key || !/[\u0600-\u06FF]/.test(key)) return null;
  if (Object.prototype.hasOwnProperty.call(A20_EN, key)) return String(text).replace(key, A20_EN[key]);
  for (const [rx, to] of A20_EN_RX) if (rx.test(key)) return String(text).replace(key, key.replace(rx, to));
  return null;
}
function a20EnNode(node) {
  if (node.nodeType === 3) { const t = a20En(node.nodeValue); if (t !== null && t !== node.nodeValue) node.nodeValue = t; return; }
  if (node.nodeType !== 1 || /^(SCRIPT|STYLE)$/.test(node.tagName)) return;
  const attrs = el => ['placeholder', 'aria-label', 'title', 'alt'].forEach(a => { const v = el.getAttribute && el.getAttribute(a); if (v) { const t = a20En(v); if (t !== null && t !== v) el.setAttribute(a, t); } });
  attrs(node);
  node.querySelectorAll('[placeholder],[aria-label],[title],[alt]').forEach(attrs);
  const walker = document.createTreeWalker(node, NodeFilter.SHOW_TEXT);
  for (let n = walker.nextNode(); n; n = walker.nextNode()) { if (!n.parentElement || !/^(SCRIPT|STYLE|TEXTAREA)$/.test(n.parentElement.tagName)) { const t = a20En(n.nodeValue); if (t !== null && t !== n.nodeValue) n.nodeValue = t; } }
}
(() => {
  let pending = new Set(), queued = false, wasOn = false;
  const flush = () => { queued = false; const on = A20_EN_ON() && a20On(); document.documentElement.classList.toggle('a20-en', on);
    if (!on) { wasOn = false; pending.clear(); return; }
    if (!wasOn) { wasOn = true; pending = new Set([document.body]); }
    const nodes = [...pending]; pending.clear(); nodes.forEach(n => { if (n.isConnected) a20EnNode(n); }); };
  const queue = n => { pending.add(n); if (!queued) { queued = true; requestAnimationFrame(flush); } };
  new MutationObserver(list => { if (!A20_EN_ON()) return; for (const m of list) {
    if (m.type === 'childList') m.addedNodes.forEach(queue);
    else if (m.type === 'characterData') queue(m.target);
    else if (m.type === 'attributes') queue(m.target);
    if (!wasOn) queue(document.body);
  } }).observe(document.documentElement, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['placeholder', 'aria-label', 'title', 'alt', 'data-a20'] });
  setInterval(() => { if (A20_EN_ON() && a20On() && !wasOn) queue(document.body); if (wasOn && !a20On()) queue(document.body); }, 800);
})();
JS;

$newJs = $js;
foreach ($edits as $from => $to) {
    if ($to !== null) {
        $newJs = str_replace($from, $to, $newJs);
    }
}
$newJs = str_replace($anchor, $code."\n".$anchor, $newJs);
$newCss = $css."/* {$marker}: الإنجليزي من اليسار لليمين، وخانة المحادثة: + يسار والسهم يمين */\n"
    .'.a20-en .jr-layout[data-a20="1"] { direction: ltr; }'."\n"
    .'.a20-en .jr-layout[data-a20="1"] .jr-ai .jr-ai-upload { order: 1; }'."\n"
    .'.a20-en .jr-layout[data-a20="1"] .jr-ai > .jr-writing { order: 2; }'."\n"
    .'.a20-en .jr-layout[data-a20="1"] .jr-ai .jr-ai-send { order: 3; }'."\n";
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
    $backups[$file] = $file.'.before-ready-en-'.$stamp;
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

echo "✅ تم: صفحة المنتج الجديدة تشتغل بالإنجليزي كمان.\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
