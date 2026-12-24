<?php

/*
 * يشغّل كل المنتجات اللي عبّيتي شكلها في ملف الفرز (joma-products.csv) على الصفحة الجديدة، بشكلها هو بس.
 * يقرأ عمود "الرقم" وعمود "الشكل"، والسطر اللي شكله فاضي ينتجاهل.
 * المنتجات اللي أكثر من دور تنتجاهل للحين (مجسم AR يطلع دور واحد)، إلا لو كتبتي --with-tiers
 * كل منتج يمر على joma-ready-product.php (نفس الفحص والنسخ الاحتياطية).
 *
 * التشغيل:   cd /home/jomawqgx/apps/jomacake-ar && php scripts/joma-ready-products-apply.php /home/jomawqgx/joma-products.csv
 * التجربة بدون تعديل:   نفس الأمر وفي آخره --dry-run
 */

$file = null;
$extra = [];
$dryRun = in_array('--dry-run', $argv, true);
$withTiers = in_array('--with-tiers', $argv, true);
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--root=')) {
        $extra[] = substr($arg, 7);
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

$script = __DIR__.'/joma-ready-product.php';
$ok = 0;
$failed = [];
foreach ($jobs as $id => $shape) {
    $args = array_map('escapeshellarg', [PHP_BINARY, $script, (string) $id, $shape, ...$extra, ...($dryRun ? ['--dry-run'] : [])]);
    exec(implode(' ', $args).' 2>&1', $output, $code);
    $first = trim($output[0] ?? '');
    $output = [];
    if ($code === 0) {
        $ok++;
        echo "  {$id} ({$shape}): ".$first."\n";
    } else {
        $failed[] = $id;
        echo "  ❌ {$id} ({$shape}): ".$first."\n";
    }
}

echo "\n".($dryRun ? '✅ تجربة بس، ما تغيّر شي. ' : '✅ خلصت. ')."جاهز: {$ok}".($failed ? '، فشل: '.implode(',', $failed) : '')."\n";
if ($skippedTiers) {
    echo 'انتجاهلت (أكثر من دور، AR يطلع دور واحد للحين): '.implode(',', $skippedTiers)."\n";
}
if (! $dryRun && $ok) {
    echo "كل منتج له نسخة احتياطية باسم ….before-product-<الرقم>-… في public_html/jomacake.\n";
}
