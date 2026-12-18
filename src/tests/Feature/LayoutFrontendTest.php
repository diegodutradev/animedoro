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

    public function test_brand_uses_the_tomato_logo_and_favicon(): void
    {
        $layout = file_get_contents(resource_path('views/components/layout.blade.php'));
        $guestLayout = file_get_contents(resource_path('views/components/guest-layout.blade.php'));
        $head = file_get_contents(resource_path('views/partials/head.blade.php'));

        $this->assertIsString($layout);
        $this->assertIsString($guestLayout);
        $this->assertIsString($head);

        $this->assertStringContainsString("asset('images/tomate-mistico.png')", $layout);
        $this->assertStringContainsString("asset('images/tomate-mistico-256.png')", $layout);
        $this->assertStringContainsString("asset('images/tomate-mistico.png')", $guestLayout);
        $this->assertStringContainsString("asset('images/tomate-mistico-256.png')", $guestLayout);
        $this->assertStringContainsString("asset('favicon.ico')", $head);
        $this->assertStringContainsString("asset('images/tomate-mistico-32.png')", $head);
        $this->assertStringContainsString("asset('images/tomate-mistico-180.png')", $head);

        $this->assertFileExists(public_path('images/tomate-mistico.png'));
        $this->assertFileExists(public_path('images/tomate-mistico-256.png'));
        $this->assertFileExists(public_path('images/tomate-mistico-32.png'));
        $this->assertFileExists(public_path('images/tomate-mistico-180.png'));
        $this->assertFileExists(public_path('favicon.ico'));
        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')));
    }

    public function test_brand_uses_the_bundled_display_font_and_larger_logos(): void
    {
        $layout = file_get_contents(resource_path('views/components/layout.blade.php'));
        $guestLayout = file_get_contents(resource_path('views/components/guest-layout.blade.php'));
        $login = file_get_contents(resource_path('views/login.blade.php'));
        $vite = file_get_contents(base_path('vite.config.js'));
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertIsString($layout);
        $this->assertIsString($guestLayout);
        $this->assertIsString($login);
        $this->assertIsString($vite);
        $this->assertIsString($css);

        $this->assertStringContainsString('font-brand', $layout);
        $this->assertStringContainsString('font-brand', $guestLayout);
        $this->assertStringContainsString('font-brand', $login);
        $this->assertStringContainsString('h-16 w-16 sm:h-24 sm:w-24', $layout);
        $this->assertStringContainsString('h-24 w-24 sm:h-28 sm:w-28', $guestLayout);
        $this->assertStringContainsString('h-18 w-18', $login);
        $this->assertStringContainsString('lg:h-32 lg:w-32', $login);

        $this->assertStringContainsString("bunny('Bricolage Grotesque'", $vite);
        $this->assertStringContainsString("--font-brand: 'Bricolage Grotesque'", $css);
    }
}
