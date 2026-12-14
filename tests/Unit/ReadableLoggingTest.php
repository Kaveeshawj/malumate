<?php

namespace Tests\Unit;

use App\Support\Logging\LogRedactor;
use App\Support\Logging\ReadableLineFormatter;
use Illuminate\Database\QueryException;
use Monolog\Level;
use Monolog\LogRecord;
use PDOException;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class ReadableLoggingTest extends TestCase
{
    #[Test]
    public function exception_output_has_one_header_and_filters_vendor_frames(): void
    {
        $exception = new RuntimeException('Sensitive 199085302345 and password=secret');
        $record = new LogRecord(
            new \DateTimeImmutable('2026-12-10 10:16:02'),
            'malumate',
            Level::Error,
            'Unexpected application error',
            ['_event' => 'app.unexpected_error', 'req' => 'A1B2C3', 'user' => 'guest', 'ref' => 'ERR-ABC12', 'exception' => $exception]
        );

        $output = (new ReadableLineFormatter)->format($record);
        $lines = preg_split('/\R/', trim($output));

        $this->assertCount(1, array_filter($lines, fn ($line) => str_starts_with($line, '2026-')));
        $this->assertLessThanOrEqual(6, count($lines));
        $this->assertStringNotContainsString('/vendor/', $output);
        $this->assertStringNotContainsString('199085302345', $output);
    }

    #[Test]
    public function redactor_masks_phones_and_sensitive_context(): void
    {
        $redactor = new LogRedactor;
        $safe = $redactor->redact([
            'phone' => '0770000000',
            'nic' => '853202345V',
            'pin' => '2345',
            'password' => 'owner-secret',
            'message' => 'Reference 199085302345',
        ]);

        $this->assertSame('077***0000', $safe['phone']);
        $this->assertSame('***', $safe['nic']);
        $this->assertSame('***', $safe['pin']);
        $this->assertSame('***', $safe['password']);
        $this->assertStringNotContainsString('199085302345', $safe['message']);
    }

    #[Test]
    public function query_exception_never_prints_sql_values(): void
    {
        $pdo = new PDOException('Duplicate entry 0770000000 for key phone', 23000);
        $exception = new QueryException('mysql', 'SELECT * FROM users WHERE phone = ? AND password = ?', ['0770000000', 'secret'], $pdo);

        $record = new LogRecord(
            new \DateTimeImmutable('2026-12-10 10:16:02'),
            'malumate',
            Level::Error,
            'Database operation failed',
            ['_event' => 'trip.create_failed', 'req' => 'A1B2C3', 'user' => '5(owner)', 'ref' => 'ERR-ABC12', 'exception' => $exception]
        );

        $output = (new ReadableLineFormatter)->format($record);

        $this->assertStringContainsString('SQL values omitted', $output);
        $this->assertStringNotContainsString('0770000000', $output);
        $this->assertStringNotContainsString('SELECT * FROM users', $output);
    }
}
