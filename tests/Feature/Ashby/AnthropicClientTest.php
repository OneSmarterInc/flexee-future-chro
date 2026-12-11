<?php

namespace Tests\Feature\Ashby;

use App\Ashby\Ai\AnthropicClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

/** A slow or failed AI call ends inside the time limit, with one quick retry for a busy service. */
class AnthropicClientTest extends TestCase
{
    private function ok(): array
    {
        return ['content' => [['type' => 'text', 'text' => 'Fine.']], 'usage' => ['input_tokens' => 1, 'output_tokens' => 1], 'model' => 'm', 'stop_reason' => 'end_turn'];
    }

    public function test_a_busy_service_gets_one_more_try(): void
    {
        Http::fake(['*' => Http::sequence()->push(['error' => ['message' => 'Overloaded']], 529)->push($this->ok(), 200)]);
        $reply = (new AnthropicClient('k', 'm', 25))->complete('s', [['role' => 'user', 'content' => 'q']], 100);
        $this->assertSame('Fine.', $reply->text);
        Http::assertSentCount(2);
    }

    public function test_it_tries_at_most_twice_and_then_says_so(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'Overloaded']], 529)]);
        try {
            (new AnthropicClient('k', 'm', 25))->complete('s', [['role' => 'user', 'content' => 'q']], 100);
            $this->fail('A failed call must throw, so the caller keeps the fixed reply.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('HTTP 529', $e->getMessage());
        }
        Http::assertSentCount(2);
    }

    public function test_a_request_error_is_not_retried(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'Bad request']], 400)]);
        $this->expectException(RuntimeException::class);
        try {
            (new AnthropicClient('k', 'm', 25))->complete('s', [['role' => 'user', 'content' => 'q']], 100);
        } finally {
            Http::assertSentCount(1);
        }
    }

    public function test_a_dropped_connection_fails_cleanly(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: timed out'));
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('did not answer in time');
        (new AnthropicClient('k', 'm', 25))->complete('s', [['role' => 'user', 'content' => 'q']], 100);
    }

    public function test_the_time_limit_stays_under_the_web_request(): void
    {
        $this->assertLessThanOrEqual(30, (int) config('ashby.ai.timeout'));
    }
}
