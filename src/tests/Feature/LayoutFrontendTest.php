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
        $landing = file_get_contents(resource_path('views/landing.blade.php'));
        $vite = file_get_contents(base_path('vite.config.js'));
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertIsString($layout);
        $this->assertIsString($guestLayout);
        $this->assertIsString($landing);
        $this->assertIsString($vite);
        $this->assertIsString($css);

        $this->assertStringContainsString('font-brand', $layout);
        $this->assertStringContainsString('font-brand', $guestLayout);
        $this->assertStringContainsString('font-brand', $landing);
        $this->assertStringContainsString('h-16 w-16 sm:h-24 sm:w-24', $layout);
        $this->assertStringContainsString('h-24 w-24 sm:h-28 sm:w-28', $guestLayout);
        $this->assertStringContainsString('h-18 w-18', $landing);
        $this->assertStringContainsString('lg:h-32 lg:w-32', $landing);

        $this->assertStringContainsString("bunny('Bricolage Grotesque'", $vite);
        $this->assertStringContainsString("--font-brand: 'Bricolage Grotesque'", $css);
    }

    public function test_themes_use_the_tomato_mystic_palette(): void
    {
        $script = file_get_contents(resource_path('js/app.js'));
        $css = file_get_contents(resource_path('css/app.css'));
        $timer = file_get_contents(resource_path('views/livewire/timer.blade.php'));

        $this->assertIsString($script);
        $this->assertIsString($css);
        $this->assertIsString($timer);

        $this->assertStringContainsString(
            "yugen: { name: 'Yūgen', ink: '10 13 30', focusDeep: '19 27 67', focusGlow: '86 214 134', rewardDeep: '48 15 22', rewardGlow: '255 196 61', paper: '247 240 230' }",
            $script,
        );
        $this->assertStringContainsString('--animedoro-ink: 10 13 30;', $css);
        $this->assertStringContainsString('--animedoro-focus-glow: 86 214 134;', $css);
        $this->assertStringContainsString('--animedoro-reward-glow: 255 196 61;', $css);
        $this->assertStringContainsString('--animedoro-paper: 247 240 230;', $css);

        foreach (['sakura', 'ronin', 'aurora'] as $theme) {
            $this->assertStringContainsString($theme.': { name:', $script);
        }

        $this->assertStringContainsString('from-[#56D686] to-[#FFC43D]', $timer);
        $this->assertStringContainsString('from-[#F492B8] to-[#FFC47A]', $timer);
        $this->assertStringContainsString('from-[#FF604F] to-[#FFCE54]', $timer);
        $this->assertStringContainsString('from-[#56D6BE] to-[#FFAA78]', $timer);

        foreach ([
            'js/app.js',
            'css/app.css',
            'views/livewire/timer.blade.php',
            'views/components/layout.blade.php',
            'views/components/guest-layout.blade.php',
            'views/landing.blade.php',
        ] as $file) {
            $contents = file_get_contents(resource_path($file));

            $this->assertIsString($contents);
            $this->assertStringNotContainsString('#8B7FFF', $contents, $file);
            $this->assertStringNotContainsString('139 127 255', $contents, $file);
            $this->assertStringNotContainsString('139,127,255', $contents, $file);
        }
    }

    public function test_logo_shadows_use_the_leaf_green_from_the_palette(): void
    {
        foreach ([
            'views/components/layout.blade.php',
            'views/components/guest-layout.blade.php',
            'views/landing.blade.php',
        ] as $file) {
            $contents = file_get_contents(resource_path($file));

            $this->assertIsString($contents);
            $this->assertStringContainsString('rgba(86,214,134,', $contents, $file);
            $this->assertStringNotContainsString('rgba(139,127,255,', $contents, $file);
        }
    }

    public function test_episode_inputs_fit_three_digit_numbers(): void
    {
        $library = file_get_contents(resource_path('views/livewire/anime-library.blade.php'));
        $timer = file_get_contents(resource_path('views/livewire/timer.blade.php'));
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertIsString($library);
        $this->assertIsString($timer);
        $this->assertIsString($css);

        $this->assertGreaterThanOrEqual(2, substr_count($library, 'episode-input w-16'));
        $this->assertStringContainsString('w-20 rounded-lg', $library);
        $this->assertStringContainsString('episode-select-mobile-', $library);
        $this->assertStringContainsString('inputmode="numeric"', $library);
        $this->assertStringNotContainsString('w-[4.5rem]', $library);
        $this->assertStringNotContainsString('episode-input w-10', $library);
        $this->assertStringContainsString('reward-episode-input w-14', $timer);
        $this->assertStringContainsString('.episode-input::-webkit-outer-spin-button', $css);
        $this->assertStringContainsString('.episode-input::-webkit-inner-spin-button', $css);
    }
}
