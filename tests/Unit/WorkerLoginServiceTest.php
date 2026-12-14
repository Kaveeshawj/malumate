<?php

namespace Tests\Unit;

use App\Modules\Auth\Services\WorkerLoginService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WorkerLoginServiceTest extends TestCase
{
    #[Test]
    public function it_extracts_the_last_four_nic_digits(): void
    {
        $service = new WorkerLoginService;

        $this->assertSame('2345', $service->extractLoginPinFromNic('853202345V'));
        $this->assertSame('2345', $service->extractLoginPinFromNic('199085302345'));
    }

    #[Test]
    public function it_rejects_short_nics(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new WorkerLoginService)->extractLoginPinFromNic('12V');
    }
}
