<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * البحث بالصورة في منتجات جوماكيك:
 * - بصمة للصورة (dHash): لو العميل أرسل نفس صورة المنتج (من إنستقرام أو واتساب) نلقاه بالضبط.
 * - وصف بالذكاء الاصطناعي + تحويله لأرقام (embedding): عشان نلقى الأشبه لو الصورة مو من عندنا.
 * الفهرس ملف واحد في storage، ينبني بأمر shop:index-images.
 */
class ImageSearch
{
    public const DIMENSIONS = 256;

    /** فرق البصمة اللي نعتبره "نفس الصورة" (من 64) */
    public const SAME_IMAGE = 10;

    private const PROMPT = 'Describe this cake (or product) for a visual similarity search. '
        .'In about 50 English words cover: shape and number of tiers, main colors, decorations (flowers, fruit, toppers, drip, pearls, piping), '
        .'theme or occasion, and any visible writing. Only what you see, no guesses, no intro.';

    public function __construct(private ShopProducts $shop) {}

    public static function indexPath(): string
    {
        return storage_path('app/image-search/index.json');
    }

    public function index(): array
    {
        $path = self::indexPath();

        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }

    public function saveIndex(array $items): void
    {
        File::ensureDirectoryExists(dirname(self::indexPath()));
        $tmp = self::indexPath().'.tmp';
        file_put_contents($tmp, json_encode(array_values($items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        rename($tmp, self::indexPath());
    }

    /** كل منتجات المتجر الفعّالة (كل الأقسام) */
    public function products(): array
    {
        $api = rtrim((string) config('cake_ar.pricing.api_url'), '/');
        $rows = [];
        for ($page = 1; $page <= 60; $page++) {
            $data = Http::acceptJson()->timeout(15)->get("{$api}/shop", [
                'store_id' => config('shop.store_id'), 'page' => $page, 'per_page' => 60,
            ])->throw()->json('cakes');
            $chunk = $data['data'] ?? null;
            if (! is_array($chunk) || ! $chunk) {
                break;
            }
            $rows = [...$rows, ...$chunk];
            if ($page >= (int) ($data['last_page'] ?? 0)) {
                break;
            }
        }

        return collect($rows)
            ->filter(fn ($row) => ($row['is_active'] ?? '1') == '1' && ($row['enabled'] ?? '1') == '1'
                && filled($row['image_url'] ?? $row['image'] ?? null))
            ->map(function ($row) {
                $product = $this->shop->fromRow($row);
                $prices = collect($product['sizes'])->map(fn ($s) => ShopProducts::finalPrice($s['price'], $s['discount']));

                return [
                    'id' => $product['id'],
                    'name' => $product['name'],
                    'name_en' => $product['name_en'],
                    'image' => $product['image'],
                    'price' => $prices->isEmpty() ? null : $prices->min(),
                ];
            })
            ->unique('id')->values()->all();
    }

    /**
     * يبني الفهرس أو يكمله: المنتج اللي صورته ما تغيّرت ما يتعاد.
     *
     * @return array{total:int, added:int, kept:int, failed:int}
     */
    public function build(bool $fresh = false, int $limit = 0, ?callable $progress = null): array
    {
        $old = $fresh ? [] : collect($this->index())->keyBy('id')->all();
        $items = [];
        $stats = ['total' => 0, 'added' => 0, 'kept' => 0, 'failed' => 0];

        foreach ($this->products() as $product) {
            $stats['total']++;
            $prev = $old[$product['id']] ?? null;
            if ($prev && $prev['image'] === $product['image'] && ! empty($prev['vector'])) {
                $items[] = [...$prev, ...$product];
                $stats['kept']++;

                continue;
            }
            if ($limit && $limit <= $stats['added'] + $stats['failed']) {
                continue;
            }

            try {
                $bytes = Http::timeout(20)->get($product['image'])->throw()->body();
                $hash = $this->hash($bytes);
                $description = $this->describe($this->dataUrl($bytes));
                $vector = $description ? $this->embed($description) : null;
                if (! $hash || ! $vector) {
                    throw new \RuntimeException('no hash or vector');
                }
                $items[] = [...$product, 'hash' => $hash, 'description' => $description, 'vector' => $vector];
                $stats['added']++;
            } catch (Throwable $e) {
                Log::warning('Image index failed', ['id' => $product['id'], 'error' => $e->getMessage()]);
                $stats['failed']++;
            }

            if ($progress) {
                $progress($stats);
            }
            if (($stats['added'] + $stats['failed']) % 20 === 0) {
                $this->saveIndex($items);
            }
        }

        $this->saveIndex($items);

        return $stats;
    }

    /**
     * @return array{same: array, similar: array}
     */
    public function search(string $bytes, int $count = 12): array
    {
        $index = $this->index();
        $hash = $this->hash($bytes);
        if (! $index || ! $hash) {
            return ['same' => [], 'similar' => []];
        }

        $same = collect($index)
            ->map(fn ($item) => [...$item, 'distance' => $this->distance($hash, $item['hash'] ?? '')])
            ->filter(fn ($item) => $item['distance'] <= self::SAME_IMAGE)
            ->sortBy('distance')->take(3)->values();

        $similar = collect();
        $description = $this->describe($this->dataUrl($bytes));
        $vector = $description ? $this->embed($description) : null;
        if ($vector) {
            $similar = collect($index)
                ->reject(fn ($item) => $same->contains('id', $item['id']))
                ->map(fn ($item) => [...$item, 'score' => $this->cosine($vector, $item['vector'] ?? [])])
                ->sortByDesc('score')->take($count)->values();
        }

        $clean = fn ($items) => $items->map(fn ($item) => collect($item)->only(['id', 'name', 'name_en', 'image', 'price'])->all())->all();

        return ['same' => $clean($same), 'similar' => $clean($similar)];
    }

    /** بصمة الصورة (dHash 64 بت، 16 حرف hex) */
    public function hash(string $bytes): ?string
    {
        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            return null;
        }
        $small = imagecreatetruecolor(9, 8);
        imagecopyresampled($small, $image, 0, 0, 0, 0, 9, 8, imagesx($image), imagesy($image));
        $bits = '';
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $bits .= $this->gray($small, $x, $y) > $this->gray($small, $x + 1, $y) ? '1' : '0';
            }
        }
        imagedestroy($image);
        imagedestroy($small);

        return implode('', array_map(fn ($chunk) => str_pad(dechex(bindec($chunk)), 4, '0', STR_PAD_LEFT), str_split($bits, 16)));
    }

    public function distance(string $a, string $b): int
    {
        if (strlen($a) !== 16 || strlen($b) !== 16) {
            return 64;
        }
        $bits = 0;
        foreach (str_split($a, 4) as $i => $chunk) {
            $bits += substr_count(decbin(hexdec($chunk) ^ hexdec(substr($b, $i * 4, 4))), '1');
        }

        return $bits;
    }

    private function gray($image, int $x, int $y): float
    {
        $rgb = imagecolorat($image, $x, $y);

        return 0.299 * (($rgb >> 16) & 255) + 0.587 * (($rgb >> 8) & 255) + 0.114 * ($rgb & 255);
    }

    /** نسخة صغيرة JPEG (512) عشان الذكاء: أرخص وأسرع */
    public function dataUrl(string $bytes): string
    {
        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            throw new \RuntimeException('Not an image');
        }
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, 512 / max($w, $h));
        $out = imagecreatetruecolor(max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)));
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $image, 0, 0, 0, 0, imagesx($out), imagesy($out), $w, $h);
        ob_start();
        imagejpeg($out, null, 82);
        $jpeg = (string) ob_get_clean();
        imagedestroy($image);
        imagedestroy($out);

        return 'data:image/jpeg;base64,'.base64_encode($jpeg);
    }

    public function describe(string $imageUrl): ?string
    {
        $response = Http::withToken((string) config('services.openai.key'))->timeout(60)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => config('services.openai.chat_model'),
                'messages' => [[
                    'role' => 'user',
                    'content' => [
                        ['type' => 'text', 'text' => self::PROMPT],
                        ['type' => 'image_url', 'image_url' => ['url' => $imageUrl, 'detail' => 'low']],
                    ],
                ]],
            ]);
        if (! $response->successful()) {
            Log::warning('Image describe failed', ['status' => $response->status(), 'error' => $response->json('error.message')]);

            return null;
        }
        $text = trim((string) $response->json('choices.0.message.content'));

        return $text !== '' ? $text : null;
    }

    public function embed(string $text): ?array
    {
        $response = Http::withToken((string) config('services.openai.key'))->timeout(30)
            ->post('https://api.openai.com/v1/embeddings', [
                'model' => 'text-embedding-3-small', 'input' => $text, 'dimensions' => self::DIMENSIONS,
            ]);
        $vector = $response->successful() ? $response->json('data.0.embedding') : null;
        if (! is_array($vector) || count($vector) !== self::DIMENSIONS) {
            Log::warning('Image embed failed', ['status' => $response->status()]);

            return null;
        }

        return array_map(fn ($v) => round((float) $v, 5), $vector);
    }

    private function cosine(array $a, array $b): float
    {
        if (count($a) !== count($b) || ! $a) {
            return 0.0;
        }
        $dot = $na = $nb = 0.0;
        foreach ($a as $i => $v) {
            $dot += $v * $b[$i];
            $na += $v * $v;
            $nb += $b[$i] * $b[$i];
        }

        return $na && $nb ? $dot / sqrt($na * $nb) : 0.0;
    }
}
