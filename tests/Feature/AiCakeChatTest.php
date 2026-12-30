<?php

namespace Tests\Feature;

use App\Services\AiCakeChat;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiCakeChatTest extends TestCase
{
    private function answer(array|string $content): array
    {
        return ['choices' => [['finish_reason' => 'stop', 'message' => ['content' => is_string($content) ? $content : json_encode($content)]]]];
    }

    public function test_reply_under_another_key_is_used(): void
    {
        config(['services.openai.key' => 'test-key']);
        Http::fake(['api.openai.com/*' => Http::response($this->answer(['message' => 'هلا! وش تبين تغيّرين؟', 'action' => 'chat']))]);

        $result = app(AiCakeChat::class)->reply('specs', [['role' => 'user', 'content' => 'هلا']]);

        $this->assertSame('هلا! وش تبين تغيّرين؟', $result['reply']);
        Http::assertSentCount(1);
    }

    public function test_empty_reply_is_retried_once(): void
    {
        config(['services.openai.key' => 'test-key']);
        Http::fakeSequence('api.openai.com/*')
            ->push($this->answer(''))
            ->push($this->answer(['reply' => 'تمام', 'action' => 'chat']));

        $result = app(AiCakeChat::class)->reply('specs', [['role' => 'user', 'content' => 'كم مدة الطلب']]);

        $this->assertSame('تمام', $result['reply']);
        Http::assertSentCount(2);
    }

    public function test_gives_up_after_two_empty_replies(): void
    {
        config(['services.openai.key' => 'test-key']);
        Http::fakeSequence('api.openai.com/*')->push($this->answer(['action' => 'chat']))->push($this->answer(['action' => 'chat']));

        $this->assertNull(app(AiCakeChat::class)->reply('specs', [['role' => 'user', 'content' => 'x']]));
        Http::assertSentCount(2);
    }
}
