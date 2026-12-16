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

    public function test_title_countdown_is_global_and_reads_the_layout_state(): void
    {
        $script = file_get_contents(resource_path('js/app.js'));
        $layout = file_get_contents(resource_path('views/components/layout.blade.php'));

        $this->assertIsString($script);
        $this->assertIsString($layout);
        $this->assertStringContainsString('animedoroTitle', $script);
        $this->assertStringContainsString('initFromLayout', $script);
        $this->assertStringContainsString('data.focusActive', $script);
        $this->assertStringContainsString('data.focusPaused', $script);
        $this->assertStringContainsString('animedoroTitle.sync', $script);
        $this->assertStringContainsString('data-focus-active', $layout);
        $this->assertStringContainsString('data-focus-paused-at', $layout);
    }
}
