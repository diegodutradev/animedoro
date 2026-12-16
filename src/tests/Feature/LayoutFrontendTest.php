<?php

namespace Tests\Feature;

use Tests\TestCase;

class LayoutFrontendTest extends TestCase
{
    public function test_navbar_items_stay_on_a_single_line_on_desktop(): void
    {
        $layout = file_get_contents(resource_path('views/components/layout.blade.php'));

        $this->assertIsString($layout);
        $this->assertStringContainsString('md:flex-row', $layout);
        $this->assertStringContainsString('sm:flex-nowrap', $layout);
        $this->assertSame(6, substr_count($layout, 'whitespace-nowrap'));
    }
}
