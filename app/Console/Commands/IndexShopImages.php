<?php

namespace App\Console\Commands;

use App\Services\ImageSearch;
use Illuminate\Console\Command;

class IndexShopImages extends Command
{
    protected $signature = 'shop:index-images {--fresh : يعيد كل المنتجات من الصفر} {--limit=0 : أقصى عدد منتجات جديدة هالمرة}';

    protected $description = 'يبني فهرس البحث بالصورة لمنتجات جوماكيك (يكمل من وين وقف)';

    public function handle(ImageSearch $search): int
    {
        if (blank(config('services.openai.key'))) {
            $this->error('ما فيه OPENAI_API_KEY في ملف .env');

            return self::FAILURE;
        }

        $stats = $search->build((bool) $this->option('fresh'), (int) $this->option('limit'), function (array $s) {
            $this->output->write("\r  جديد: {$s['added']}  فشل: {$s['failed']}  ");
        });

        $this->newLine();
        $this->info("✅ المنتجات: {$stats['total']} | جديد: {$stats['added']} | ما تغيّر: {$stats['kept']} | فشل: {$stats['failed']}");

        return self::SUCCESS;
    }
}
