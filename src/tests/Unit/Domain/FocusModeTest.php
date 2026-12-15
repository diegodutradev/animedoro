<?php

namespace Tests\Unit\Domain;

use App\Domain\FocusMode;
use PHPUnit\Framework\TestCase;

class FocusModeTest extends TestCase
{
    public function test_each_mode_has_its_duration_and_session_points(): void
    {
        $this->assertSame(40, FocusMode::Easy->durationMinutes());
        $this->assertSame(1, FocusMode::Easy->sessionPoints());

        $this->assertSame(60, FocusMode::Hard->durationMinutes());
        $this->assertSame(2, FocusMode::Hard->sessionPoints());
    }
}
