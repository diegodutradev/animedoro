<?php

namespace Tests\Feature;

use Tests\TestCase;

class LayoutFrontendTest extends TestCase
{
    public function test_navbar_uses_a_single_line_on_desktop_and_a_sheet_on_mobile(): void
    {
        $layout = file_get_contents(resource_path('views/components/layout.blade.php'));

        $this->assertIsString($layout);
        $this->assertStringContainsString('lg:flex', $layout);
        $this->assertStringContainsString('max-w-5xl', $layout);
        $this->assertStringContainsString('data-mobile-menu-trigger', $layout);
        $this->assertStringContainsString('toggle($event.currentTarget)', $layout);
        $this->assertStringContainsString('id="mobile-nav-sheet"', $layout);
        $this->assertStringContainsString('data-mobile-nav-sheet', $layout);
        $this->assertStringContainsString('aria-modal="true"', $layout);
        $this->assertStringContainsString('x-ref="closeButton"', $layout);
        $this->assertStringContainsString('safe-bottom', $layout);
        $this->assertStringContainsString('aria-live="polite"', $layout);
        $this->assertSame(2, substr_count($layout, 'whitespace-nowrap'));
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
        $this->assertStringContainsString('h-10 w-10', $layout);
        $this->assertStringContainsString('lg:h-24 lg:w-24', $layout);
        $this->assertStringContainsString('h-20 w-20 sm:h-28 sm:w-28', $guestLayout);
        $this->assertStringContainsString('h-14 w-14', $landing);
        $this->assertStringContainsString('lg:h-32 lg:w-32', $landing);

        $this->assertStringContainsString("bunny('Lilita One'", $vite);
        $this->assertStringContainsString('weights: [400]', $vite);
        $this->assertStringContainsString("--font-brand: 'Lilita One'", $css);
        $this->assertStringNotContainsString('Bricolage Grotesque', $vite);
        $this->assertStringNotContainsString('Bricolage Grotesque', $css);
        // Lilita One só tem o peso 400: evita negrito sintético no wordmark.
        $this->assertStringNotContainsString('font-extrabold', $layout);
        $this->assertStringNotContainsString('font-extrabold', $guestLayout);
        $this->assertStringNotContainsString('font-extrabold', $landing);
    }

    public function test_themes_use_the_tomato_mystic_palette(): void
    {
        $script = file_get_contents(resource_path('js/app.js'));
        $css = file_get_contents(resource_path('css/app.css'));
        $themeOptions = file_get_contents(resource_path('views/components/theme-options.blade.php'));
        $timer = file_get_contents(resource_path('views/livewire/timer.blade.php'));

        $this->assertIsString($script);
        $this->assertIsString($css);
        $this->assertIsString($themeOptions);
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

        $this->assertStringContainsString('from-[#56D686] to-[#FFC43D]', $themeOptions);
        $this->assertStringContainsString('from-[#F492B8] to-[#FFC47A]', $themeOptions);
        $this->assertStringContainsString('from-[#FF604F] to-[#FFCE54]', $themeOptions);
        $this->assertStringContainsString('from-[#56D6BE] to-[#FFAA78]', $themeOptions);
        $this->assertStringContainsString('data-theme-option', $themeOptions);
        $this->assertStringContainsString('aria-pressed', $themeOptions);
        // O seletor de temas vive no cabeçalho/menu; o timer não repete o seletor.
        $this->assertStringNotContainsString('<x-theme-switcher', $timer);
        $this->assertStringNotContainsString('Tema do seu foco', $timer);

        foreach ([
            'js/app.js',
            'css/app.css',
            'views/components/theme-options.blade.php',
            'views/components/theme-switcher.blade.php',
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

    public function test_avatar_changes_sync_the_header_and_mobile_menu_without_reload(): void
    {
        $layout = file_get_contents(resource_path('views/components/layout.blade.php'));
        $script = file_get_contents(resource_path('js/app.js'));
        $profile = file_get_contents(app_path('Livewire/Profile.php'));

        $this->assertIsString($layout);
        $this->assertIsString($script);
        $this->assertIsString($profile);

        // Cabeçalho desktop + card do usuário no menu mobile.
        $this->assertSame(2, substr_count($layout, 'data-user-avatar'));
        $this->assertStringContainsString("addEventListener('avatar-updated'", $script);
        $this->assertStringContainsString("querySelectorAll('[data-user-avatar]')", $script);
        $this->assertStringContainsString('image.src = url', $script);
        $this->assertStringContainsString("dispatch('avatar-updated', url: Auth::user()->avatarUrl())", $profile);
    }

    public function test_theme_switcher_is_accessible_and_persists_the_choice(): void
    {
        $script = file_get_contents(resource_path('js/app.js'));
        $css = file_get_contents(resource_path('css/app.css'));
        $switcher = file_get_contents(resource_path('views/components/theme-switcher.blade.php'));
        $options = file_get_contents(resource_path('views/components/theme-options.blade.php'));
        $head = file_get_contents(resource_path('views/partials/head.blade.php'));

        $this->assertIsString($script);
        $this->assertIsString($css);
        $this->assertIsString($switcher);
        $this->assertIsString($options);
        $this->assertIsString($head);

        $this->assertStringContainsString("Alpine.data('themeSwitcher'", $script);
        $this->assertStringContainsString("Alpine.data('mobileNav'", $script);
        $this->assertStringContainsString("Alpine.store('theme', themeStore)", $script);
        $this->assertStringContainsString('localStorage.setItem(THEME_STORAGE_KEY', $script);
        $this->assertStringContainsString("addEventListener('storage'", $script);
        $this->assertStringContainsString("const reactiveStore = window.Alpine?.store?.('theme')", $script);
        $this->assertStringContainsString('reactiveStore.key = resolvedKey', $script);
        $this->assertStringContainsString('toggle(trigger)', $script);
        $this->assertStringContainsString('this.lastFocused = trigger || document.activeElement', $script);
        $this->assertStringContainsString('trapTab(event, this.$refs.panel)', $script);
        $this->assertStringContainsString('setScrollLock(true)', $script);
        $this->assertStringContainsString('event.key === \'Escape\'', $script);
        $this->assertStringContainsString('.app-scroll-lock', $css);
        $this->assertStringContainsString('safe-area-inset-bottom', $css);
        $this->assertStringContainsString('data-theme-trigger', $switcher);
        $this->assertStringContainsString('toggle($event.currentTarget)', $switcher);
        $this->assertStringContainsString('data-theme-panel', $switcher);
        $this->assertStringContainsString('aria-modal="true"', $switcher);
        $this->assertStringContainsString('safe-bottom', $switcher);
        $this->assertStringContainsString('aria-live="polite"', $switcher);
        $this->assertStringContainsString('role="group"', $options);
        $this->assertStringContainsString('theme-selected', $options);
        $this->assertStringContainsString('meta name="theme-color"', $head);
        $this->assertStringContainsString('viewport-fit=cover', $head);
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
