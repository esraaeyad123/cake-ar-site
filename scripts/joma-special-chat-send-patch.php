<?php

/*
 * طلب المدير: صفحة الكعكة الخاصة (jomacake.com/special-order، صفحة عوض). كثير عملاء ما يعرفون يرسلون للذكاء الاصطناعي،
 * فنظهر زر الإرسال بترتيب الواتساب: سهم وردي يمين، الخانة في النص، و+ يسار. باهت لين يكتب العميل.
 * زر "إرسال" (chat-send) موجود في الصفحة وشغّال من قبل، بس كان مخفي بسطر a20-chat-look. هنا CSS بس، بعد ذاك السطر.
 * ما يلمس الجافاسكربت ولا api/ ولا السلة ولا الدفع.
 *
 * التشغيل:   php /home/jomawqgx/apps/jomacake-ar/scripts/joma-special-chat-send-patch.php
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$page = '/home/jomawqgx/public_html/jomacake/special-order/index.php';
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--page=')) {
        $page = substr($arg, 7);
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-chat-send';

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

$anchor = '[dir="rtl"] #joma1195-ai .chat-input .chat-attach{order:2}'."\n";
if (substr_count($html, $anchor) !== 1 || substr_count($html, 'id="chat-send"') < 1) {
    stop('ما لقيت خانة المحادثة مثل ما أعرفها. ما عدّلت شي، كلّميني.');
}

$arrow = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%23fff' d='M3.4 20.4 20.6 12 3.4 3.6l1.9 6.9 9.2 1.5-9.2 1.5z'/%3E%3C/svg%3E";
$css = "/* {$marker}: زر الإرسال بترتيب الواتساب: السهم يمين، الخانة في النص، و+ يسار */\n"
    .'#joma1195-ai .chat-input #chat-send{display:block!important;order:0;flex:0 0 46px;width:46px;height:46px;min-height:0;padding:0;margin:0;border:0;border-radius:50%;'
    .'background:#D4537E url("'.$arrow.'") center/22px 22px no-repeat;color:transparent;font-size:0;line-height:0;overflow:hidden;box-shadow:0 2px 8px rgba(212,83,126,.35);cursor:pointer;transition:opacity .15s,transform .15s}'."\n"
    .'#joma1195-ai .chat-input #chat-input{order:1}'."\n"
    .'#joma1195-ai .chat-input .chat-attach{order:2;flex:0 0 auto}'."\n"
    .'#joma1195-ai .chat-input #chat-send:disabled{opacity:.45;box-shadow:none;cursor:default}'."\n"
    .'#joma1195-ai .chat-input #chat-send:not(:disabled):active{transform:scale(.92)}'."\n";
$new = str_replace($anchor, $anchor.$css, $html);

$check = dirname($page).'/.a20-chat-send-check-'.getmypid().'.php';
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

$backup = $page.'.before-chat-send-'.date('Ymd-His');
if (! copy($page, $backup)) {
    stop('ما قدرت أسوي نسخة احتياطية.');
}
if (file_put_contents($page, $new) === false) {
    copy($backup, $page);
    stop('ما قدرت أكتب الملف، ورجّعته مثل ما كان.');
}

echo "✅ تم: زر الإرسال صار يمين الخانة و+ يسارها، زي الواتساب.\n";
echo "النسخة الاحتياطية:\n  {$backup}\n";
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  cp '{$backup}' '{$page}'\n";
