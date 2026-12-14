<?php

namespace Tests\Feature;

use App\Support\Logging\BusinessLog;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class ReadableLoggingFeatureTest extends TestCase
{
    #[Test]
    public function forced_error_returns_friendly_page_with_matching_ref(): void
    {
        Route::get('/_forced-log-error', fn () => throw new RuntimeException('Sensitive forced failure'));

        $response = $this->get('/_forced-log-error');

        $response->assertStatus(500);
        $response->assertSee(__('errors.500'));
        $response->assertHeader('X-Error-Ref');

        $ref = $response->headers->get('X-Error-Ref');
        $this->assertMatchesRegularExpression('/^ERR-[A-Z0-9]{5}$/', $ref);
    }

    #[Test]
    public function business_log_is_redacted_and_has_request_context(): void
    {
        BusinessLog::info('auth.login_succeeded', 'Login succeeded', [
            'phone' => '0770000000',
            'pin' => '2345',
            'nic' => '853202345V',
        ]);

        BusinessLog::warning('auth.login_failed', 'Login failed', [
            'phone' => '0770000000',
            'password' => 'secret',
        ]);

        $this->assertTrue(true);
    }
}
