<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Animedoro</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">

<style>
    [x-cloak] { display: none !important; }
    :root {
        --color-ink: 12 12 20;
        --color-focus-deep: 25 18 51;
        --color-focus-glow: 139 127 255;
        --color-reward-deep: 46 21 8;
        --color-reward-glow: 255 178 56;
        --color-paper: 242 236 227;
    }
</style>

<script>
    window.THEMES = {
        yugen: { name: 'Yūgen', ink: '12 12 20', 'focus-deep': '25 18 51', 'focus-glow': '139 127 255', 'reward-deep': '46 21 8', 'reward-glow': '255 178 56', paper: '242 236 227' },
        sakura: { name: 'Sakura', ink: '20 12 18', 'focus-deep': '43 17 48', 'focus-glow': '232 160 196', 'reward-deep': '51 16 24', 'reward-glow': '255 122 147', paper: '247 237 242' },
        ronin: { name: 'Ronin', ink: '10 10 12', 'focus-deep': '26 20 20', 'focus-glow': '196 83 74', 'reward-deep': '43 13 13', 'reward-glow': '255 71 87', paper: '237 234 230' },
        aurora: { name: 'Aurora', ink: '8 17 26', 'focus-deep': '13 36 56', 'focus-glow': '79 209 232', 'reward-deep': '26 13 56', 'reward-glow': '184 79 232', paper: '232 244 248' },
    };

    window.applyTheme = function (key) {
        const theme = window.THEMES[key] || window.THEMES.yugen;
        const root = document.documentElement;
        root.style.setProperty('--color-ink', theme.ink);
        root.style.setProperty('--color-focus-deep', theme['focus-deep']);
        root.style.setProperty('--color-focus-glow', theme['focus-glow']);
        root.style.setProperty('--color-reward-deep', theme['reward-deep']);
        root.style.setProperty('--color-reward-glow', theme['reward-glow']);
        root.style.setProperty('--color-paper', theme.paper);
        localStorage.setItem('animedoro-theme', key);
    };

    window.applyTheme(localStorage.getItem('animedoro-theme') || 'yugen');
</script>

<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                colors: {
                    ink: 'rgb(var(--color-ink) / <alpha-value>)',
                    'focus-deep': 'rgb(var(--color-focus-deep) / <alpha-value>)',
                    'focus-glow': 'rgb(var(--color-focus-glow) / <alpha-value>)',
                    'reward-deep': 'rgb(var(--color-reward-deep) / <alpha-value>)',
                    'reward-glow': 'rgb(var(--color-reward-glow) / <alpha-value>)',
                    paper: 'rgb(var(--color-paper) / <alpha-value>)',
                },
                fontFamily: {
                    display: ['"Space Grotesk"', 'sans-serif'],
                    timer: ['"JetBrains Mono"', 'monospace'],
                },
            },
        },
    };
</script>

@livewireStyles