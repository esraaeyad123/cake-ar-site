<?php

namespace Tests\Feature;

use App\Services\ImageSearch;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImageSearchTest extends TestCase
{
    private const API = 'https://jomacake.com/api/customer/v1';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.openai.key' => 'test-key', 'cake_ar.pricing.api_url' => self::API]);
        File::delete(ImageSearch::indexPath());
    }

    protected function tearDown(): void
    {
        File::delete(ImageSearch::indexPath());
        parent::tearDown();
    }

    private function png(int $seed, int $size = 64): string
    {
        $img = imagecreatetruecolor($size, $size);
        for ($x = 0; $x < $size; $x++) {
            for ($y = 0; $y < $size; $y++) {
                $v = (int) (127 + 127 * sin(($x * $seed + $y * ($seed % 5 + 1)) / 7));
                imagesetpixel($img, $x, $y, imagecolorallocate($img, $v, 255 - $v, ($v * $seed) % 256));
            }
        }
        ob_start();
        imagepng($img);

        return (string) ob_get_clean();
    }

    private function vector(float $lead): array
    {
        return [$lead, ...array_fill(0, ImageSearch::DIMENSIONS - 1, 0.01)];
    }

    private function fakeWorld(): void
    {
        $row = fn (int $id, string $name) => [
            'id' => $id, 'name_ar' => $name, 'name_en' => null, 'image_url' => "https://img.test/{$id}.png",
            'is_active' => '1', 'enabled' => '1', 'sizes' => [], 'discounts' => [],
            'variations' => [['size_id' => 2, 'size' => ['name' => '6 Inch'], 'price' => '120', 'is_active' => true, 'sort_order' => 1]],
        ];
        Http::fake([
            self::API.'/shop*' => Http::response(['cakes' => ['data' => [$row(11, 'كيكة ورد'), $row(22, 'كيكة شوكولاتة')], 'last_page' => 1]]),
            'https://img.test/11.png' => Http::response($this->png(3)),
            'https://img.test/22.png' => Http::response($this->png(11)),
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['content' => 'pink roses']]]])
                ->push(['choices' => [['message' => ['content' => 'chocolate drip']]]])
                ->push(['choices' => [['message' => ['content' => 'chocolate drip photo']]]]),
            'https://api.openai.com/v1/embeddings' => Http::sequence()
                ->push(['data' => [['embedding' => $this->vector(1)]]])
                ->push(['data' => [['embedding' => $this->vector(-1)]]])
                ->push(['data' => [['embedding' => $this->vector(-1)]]]),
        ]);
    }

    public function test_index_then_same_photo_is_found_first_and_similar_by_meaning(): void
    {
        $this->fakeWorld();
        $this->artisan('shop:index-images')->assertSuccessful();
        $this->assertCount(2, app(ImageSearch::class)->index());

        $response = $this->withoutMiddleware(ThrottleRequests::class)
            ->withHeader('Origin', 'https://jomacake.com')
            ->post('/shop/image-search', ['photo' => UploadedFile::fake()->createWithContent('cake.png', $this->png(3)), 'lang' => 'ar'], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'https://jomacake.com')
            ->assertJsonPath('same.0.id', 11)
            ->assertJsonPath('same.0.url', 'https://jomacake.com/ar/shop/11')
            ->assertJsonPath('same.0.price', 120)
            ->assertJsonPath('similar.0.id', 22);
        $this->assertCount(1, $response->json('similar'));
    }

    public function test_second_run_keeps_unchanged_products(): void
    {
        $this->fakeWorld();
        $this->artisan('shop:index-images')->assertSuccessful();
        $this->artisan('shop:index-images')->expectsOutputToContain('ما تغيّر: 2')->assertSuccessful();
    }

    public function test_other_sites_get_no_cors_and_bad_files_are_rejected(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class)
            ->withHeader('Origin', 'https://evil.test')
            ->post('/shop/image-search', ['photo' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_page_renders(): void
    {
        $this->get('/shop/image-search')->assertOk()->assertSee('البحث بالصورة');
    }
}
