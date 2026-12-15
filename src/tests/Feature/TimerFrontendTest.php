<?php

namespace Tests\Feature;

use Tests\TestCase;

class TimerFrontendTest extends TestCase
{
    public function test_timer_cleans_up_interval_with_alpine_destroy_hook(): void
    {
        $script = file_get_contents(resource_path('js/app.js'));

        $this->assertIsString($script);
        $this->assertStringNotContainsString('$cleanup', $script);
        $this->assertStringContainsString('destroy()', $script);
        $this->assertStringContainsString('clearInterval(this.intervalId)', $script);
    }
}
