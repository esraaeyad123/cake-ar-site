<?php

/*
 * تصليح joma-ready-draft-patch.php: رسائل محادثة الذكاء كانت ترجع فقاعات فاضية بعد "أكمل تصميمي"،
 * لأن الرسالة محفوظة في حقل content وأنا حفظتها باسم text. الحين تنحفظ وترجع صح، والفاضية ما ترجع.
 */

$root = '/home/jomawqgx/public_html/jomacake';
foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--dry-run') {
        $root = rtrim($arg, '/');
    }
}
$dryRun = in_array('--dry-run', $argv, true);
$marker = 'a20-ready-draft-chat';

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
if (! str_contains($js, '/* a20-ready-draft */')) {
    stop('لازم joma-ready-draft-patch.php يكون منطبق أول (أو شغّليه هو، صار فيه التصليح).');
}
if (str_contains($js, "{ role: m.role, content: String(m.content || '') }")) {
    echo "✅ التعديل موجود من قبل، ما يحتاج شي.\n";
    exit(0);
}
$edits = [
    "{ role: m.role, text: String(m.text || '') }" => "{ role: m.role, content: String(m.content || '') }",
    "if (Array.isArray(s.chat) && s.chat.length) a20Chat.value = s.chat;" => "if (Array.isArray(s.chat) && s.chat.length) { const chat = s.chat.filter(m => m && (m.role === 'image' ? m.image : String(m.content || '').trim())); if (chat.length) a20Chat.value = chat; }",
];
$newJs = $js;
foreach ($edits as $from => $to) {
    if (substr_count($newJs, $from) !== 1) {
        stop('كود الحفظ في ملف المتجر متغيّر عن اللي أعرفه. ما عدّلت شي، كلّميني.');
    }
    $newJs = str_replace($from, $to, $newJs);
}
$newJs = str_replace('/* a20-ready-draft */', "/* a20-ready-draft */ /* {$marker} */", $newJs);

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
    $backups[$file] = $file.'.before-ready-draft-chat-'.$stamp;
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

echo "✅ تم: محادثة الذكاء ترجع صح بعد \"أكمل تصميمي\".\nالنسخ الاحتياطية:\n";
foreach ($backups as $backup) {
    echo "  {$backup}\n";
}
echo "للرجوع لو صار شي (لا تشغلينه إلا لو الصفحة خربت):\n  "
    .implode(' && ', array_map(fn ($file) => "cp '{$backups[$file]}' '{$file}'", array_keys($backups)))."\n";
