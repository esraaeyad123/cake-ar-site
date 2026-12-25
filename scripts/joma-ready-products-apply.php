<?php

/*
 * يشغّل كل المنتجات اللي عبّيتي شكلها في ملف الفرز (joma-products.csv) على الصفحة الجديدة، بشكلها هو بس.
 * يقرأ عمود "الرقم" وعمود "الشكل"، والسطر اللي شكله فاضي ينتجاهل.
 * المنتجات اللي أكثر من دور تنتجاهل للحين (مجسم AR يطلع دور واحد)، إلا لو كتبتي --with-tiers
 * يكتب ملف إعداد عوض (joma-interactive-mode-v10.json) مرة وحدة بنسخة احتياطية وحدة، مهما كان عدد المنتجات.
 * يحتاج قبله: joma-ready-all-patch.php
 *
 * التشغيل:   cd /home/jomawqgx/apps/jomacake-ar && php scripts/joma-ready-products-apply.php /home/jomawqgx/joma-products.csv
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$file = null;
$root = '/home/jomawqgx/public_html/jomacake';
$dryRun = in_array('--dry-run', $argv, true);
$withTiers = in_array('--with-tiers', $argv, true);
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--root=')) {
        $root = rtrim(substr($arg, 7), '/');
    } elseif (! str_starts_with($arg, '--')) {
        $file = $arg;
    }
}
$shapes = ['round', 'heart', 'cone', 'sunset', 'star', 'dome'];
$arabic = ['دائري' => 'round', 'قلب' => 'heart', 'مخروطي' => 'cone', 'سن ست' => 'sunset', 'نجمة' => 'star', 'قبة' => 'dome'];

function stop(string $message): void
{
    fwrite(STDERR, "❌ {$message}\nما تغيّر شي.\n");
    exit(1);
}

if (! $file || ! is_file($file)) {
    stop('اكتبي مكان ملف الفرز، مثل: ... joma-ready-products-apply.php /home/jomawqgx/joma-products.csv');
}
$f = fopen($file, 'r');
$head = fgetcsv($f);
if (! $head) {
    stop('الملف فاضي.');
}
$head = array_map(fn ($h) => trim(str_replace("\xEF\xBB\xBF", '', (string) $h)), $head);
$idCol = array_search('الرقم', $head, true);
$shapeCol = array_search('الشكل', $head, true);
$tierCol = array_search('أكثر عدد أدوار', $head, true);
if ($idCol === false || $shapeCol === false) {
    stop('ما لقيت عمود "الرقم" أو عمود "الشكل". استخدمي الملف اللي طلّعه joma-ready-products-list.php');
}

$jobs = [];
$problems = [];
$skippedTiers = [];
$line = 1;
while (($row = fgetcsv($f)) !== false) {
    $line++;
    $id = (int) trim((string) ($row[$idCol] ?? ''));
    $shape = strtolower(trim((string) ($row[$shapeCol] ?? '')));
    $shape = $arabic[$shape] ?? $shape;
    if (! $id || $shape === '') {
        continue;
    }
    if (! in_array($shape, $shapes, true)) {
        $problems[] = "سطر {$line} (المنتج {$id}): الشكل \"{$row[$shapeCol]}\" مو معروف";
        continue;
    }
    if (! $withTiers && $tierCol !== false && (int) ($row[$tierCol] ?? 1) > 1) {
        $skippedTiers[] = $id;
        continue;
    }
    $jobs[$id] = $shape;
}
fclose($f);

if ($problems) {
    stop("فيه أشكال غلط، صلّحيها في الملف:\n  ".implode("\n  ", $problems)."\nالأشكال: round heart cone sunset star dome (أو بالعربي: دائري قلب مخروطي سن ست نجمة قبة)");
}
if (! $jobs) {
    stop('ما فيه ولا منتج شكله معبّى.'.($skippedTiers ? ' (انتجاهلت منتجات الأدوار: '.implode(',', $skippedTiers).')' : ''));
}

$configFile = $root.'/joma-interactive-mode-v10.json';
$htmlFile = $root.'/index-spa-legacy.html';
if (! is_file($configFile) || ! is_file($htmlFile)) {
    stop("ما لقيت ملفات الموقع في {$root}");
}
if (! preg_match('~src="/assets/(joma-interactive[^"?]*\.js)~', (string) file_get_contents($htmlFile), $m)
    || ! str_contains((string) file_get_contents($root.'/assets/'.$m[1]), "const A20_PRODUCTS = 'all';")) {
    stop('شغّلي أول (مرة وحدة بس): joma-ready-all-patch.php');
}
$config = json_decode((string) file_get_contents($configFile), true);
if (! is_array($config) || ($config['version'] ?? null) !== 1 || ! is_array($config['eligible'] ?? null) || ! in_array($config['mode'] ?? '', ['selected', 'all'], true)) {
    stop('ملف إعداد عوض مو بالشكل المتوقع (version 1، eligible، mode selected أو all).');
}
$names = ['round' => 'دائري', 'heart' => 'قلب', 'cone' => 'مخروطي', 'sunset' => 'سن ست', 'star' => 'نجمة', 'dome' => 'قبة'];
$selected = is_array($config['selected'] ?? null) ? $config['selected'] : [];
$config['profiles'] = is_array($config['profiles'] ?? null) ? $config['profiles'] : [];
$added = $changed = $same = 0;
$notEligible = [];
$count = [];
foreach ($jobs as $id => $shape) {
    if (! in_array($id, $config['eligible'], true)) {
        $notEligible[] = $id;
        continue;
    }
    $old = $config['profiles'][$id] ?? null;
    $profile = array_merge(['ai' => true, 'references' => true, 'description' => true, 'gallery' => true, 'specs' => true, 'writing' => false], is_array($old) ? $old : []);
    $profile['original'] = $shape;
    $profile['shapes'] = [$shape];
    $on = in_array($id, $selected, true);
    if ($old == $profile && $on) {
        $same++;
    } else {
        $on ? $changed++ : $added++;
    }
    $config['profiles'][$id] = $profile;
    if (! $on) {
        $selected[] = $id;
    }
    $count[$shape] = ($count[$shape] ?? 0) + 1;
}
$config['selected'] = $selected;

$summary = [];
foreach ($count as $shape => $n) {
    $summary[] = "{$names[$shape]} {$n}";
}
$report = "جديد: {$added}، تغيّر شكله: {$changed}، ما تغيّر: {$same}".($summary ? ' ('.implode('، ', $summary).')' : '');
$tail = ($notEligible ? "\nمو مسموحة عند عوض (انتجاهلت): ".implode(',', $notEligible) : '')
    .($skippedTiers ? "\nانتجاهلت (أكثر من دور، AR يطلع دور واحد للحين): ".implode(',', $skippedTiers) : '');

if ($added + $changed === 0) {
    echo "✅ كل المنتجات اللي في الملف شغالة من قبل بأشكالها، ما يحتاج شي. {$report}{$tail}\n";
    exit(0);
}
if ($dryRun) {
    echo "✅ تجربة بس، ما تغيّر شي. {$report}{$tail}\n";
    exit(0);
}

$config['revision'] = (int) ($config['revision'] ?? 0) + 1;
$json = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($json === false || json_decode($json, true) === null) {
    stop('تعذّر تجهيز ملف الإعداد الجديد.');
}
$backup = $configFile.'.before-products-'.date('Ymd-His');
if (! copy($configFile, $backup)) {
    stop('ما قدرت أسوي نسخة احتياطية (يمكن المساحة مليانة).');
}
$tmp = $configFile.'.tmp-'.getmypid();
if (file_put_contents($tmp, $json) === false || ! rename($tmp, $configFile)) {
    @unlink($tmp);
    stop('ما قدرت أكتب ملف الإعداد (يمكن المساحة مليانة).');
}
@chmod($configFile, fileperms($backup) & 0777);

echo "✅ تم. {$report}{$tail}\n";
echo "النسخة الاحتياطية: {$backup}\n";
echo "للرجوع لو صار شي (لا تشغلينه إلا لو احتجتي):\n  cp '{$backup}' '{$configFile}'\n";
