// Paletas ancoradas nas cores do Tomate Místico: azul-marinho do contorno,
// verde das folhas, vermelho do tomate, dourado dos detalhes e creme.
const themes = {
    yugen: { name: 'Yūgen', ink: '10 13 30', focusDeep: '19 27 67', focusGlow: '86 214 134', rewardDeep: '48 15 22', rewardGlow: '255 196 61', paper: '247 240 230' },
    sakura: { name: 'Sakura', ink: '18 12 26', focusDeep: '54 20 48', focusGlow: '244 146 184', rewardDeep: '58 18 30', rewardGlow: '255 196 122', paper: '250 240 244' },
    ronin: { name: 'Ronin', ink: '14 10 16', focusDeep: '42 15 20', focusGlow: '255 96 79', rewardDeep: '36 22 10', rewardGlow: '255 206 84', paper: '246 238 228' },
    aurora: { name: 'Aurora', ink: '7 15 28', focusDeep: '10 35 56', focusGlow: '86 214 190', rewardDeep: '30 17 54', rewardGlow: '255 170 120', paper: '236 245 246' },
};

const THEME_STORAGE_KEY = 'animedoro-theme';
const storedTheme = localStorage.getItem(THEME_STORAGE_KEY);
const themeStore = {
    state: 'idle',
    key: themes[storedTheme] ? storedTheme : 'yugen',
    name: themes[storedTheme] ? themes[storedTheme].name : themes.yugen.name,
};

window.THEMES = themes;

function setThemeColorMeta(theme) {
    const meta = document.querySelector('meta[name="theme-color"]');

    if (meta) {
        meta.setAttribute('content', `rgb(${theme.ink.split(' ').join(', ')})`);
    }
}

window.applyTheme = function (key, options = {}) {
    const resolvedKey = themes[key] ? key : 'yugen';
    const theme = themes[resolvedKey];
    const root = document.documentElement;

    root.style.setProperty('--animedoro-ink', theme.ink);
    root.style.setProperty('--animedoro-focus-deep', theme.focusDeep);
    root.style.setProperty('--animedoro-focus-glow', theme.focusGlow);
    root.style.setProperty('--animedoro-reward-deep', theme.rewardDeep);
    root.style.setProperty('--animedoro-reward-glow', theme.rewardGlow);
    root.style.setProperty('--animedoro-paper', theme.paper);
    localStorage.setItem(THEME_STORAGE_KEY, resolvedKey);

    // O store do Alpine é um proxy reativo: atualize apenas por ele quando
    // existir (mutar o objeto bruto antes do proxy faz o Vue achar que nada
    // mudou e não notifica as bindings `$store.theme.*`).
    const reactiveStore = window.Alpine?.store?.('theme');

    if (reactiveStore) {
        reactiveStore.key = resolvedKey;
        reactiveStore.name = theme.name;
    } else {
        themeStore.key = resolvedKey;
        themeStore.name = theme.name;
    }

    setThemeColorMeta(theme);

    if (!options.silent) {
        window.dispatchEvent(new CustomEvent('theme-applied', {
            detail: { key: resolvedKey, name: theme.name },
        }));
    }
};

window.applyTheme(themeStore.key, { silent: true });

// Mantém o tema sincronizado entre abas abertas.
window.addEventListener('storage', (event) => {
    if (event.key === THEME_STORAGE_KEY && event.newValue) {
        window.applyTheme(event.newValue, { silent: true });
    }
});

// Troca de avatar no perfil: atualiza o avatar do cabeçalho e do menu mobile
// na hora, sem depender de reload (o layout fica fora do componente Livewire).
window.addEventListener('avatar-updated', (event) => {
    const url = event.detail?.url;

    if (!url) {
        return;
    }

    document.querySelectorAll('[data-user-avatar]').forEach((image) => {
        image.src = url;
    });
});

// Contagem regressiva global no título da aba. A página de foco atualiza o
// estado pelo Livewire; as demais páginas autenticadas leem os data-* do body.
const titleTicker = (() => {
    let intervalId = null;
    let state = null;

    function stop() {
        if (intervalId !== null) {
            clearInterval(intervalId);
            intervalId = null;
        }
    }

    function remainingSeconds() {
        if (!state || !state.startedAt) {
            return 0;
        }

        const endsAt = new Date(state.startedAt).getTime()
            + (state.plannedMinutes * 60 + state.totalPausedSeconds) * 1000;
        const anchor = (state.isPaused && state.pausedAt)
            ? new Date(state.pausedAt).getTime()
            : Date.now();

        return Math.max(0, Math.round((endsAt - anchor) / 1000));
    }

    function format(seconds) {
        const minutes = Math.floor(seconds / 60).toString().padStart(2, '0');
        const rest = (seconds % 60).toString().padStart(2, '0');

        return `${minutes}:${rest}`;
    }

    function render() {
        if (!state) {
            document.title = 'Animedoro';
            stop();
            return;
        }

        const remaining = remainingSeconds();
        const display = format(remaining);

        document.title = state.isPaused
            ? `⏸ ${display} · Animedoro`
            : `${display} · Animedoro`;

        if (!state.isPaused && remaining <= 0) {
            stop();
        }
    }

    function sync(nextState) {
        stop();

        state = nextState && nextState.status === 'in_progress' && nextState.startedAt
            ? {
                status: nextState.status,
                startedAt: nextState.startedAt,
                plannedMinutes: Number(nextState.plannedMinutes || 0),
                totalPausedSeconds: Number(nextState.totalPausedSeconds || 0),
                isPaused: Boolean(nextState.isPaused),
                pausedAt: nextState.pausedAt || null,
            }
            : null;

        render();

        if (state && !state.isPaused && remainingSeconds() > 0) {
            intervalId = setInterval(render, 1000);
        }
    }

    function initFromLayout() {
        const data = document.body ? document.body.dataset : {};

        if (data.focusActive !== 'true' || !data.focusStartedAt) {
            return;
        }

        sync({
            status: 'in_progress',
            startedAt: data.focusStartedAt,
            plannedMinutes: data.focusPlannedMinutes,
            totalPausedSeconds: data.focusTotalPausedSeconds,
            isPaused: data.focusPaused === 'true',
            pausedAt: data.focusPausedAt,
        });
    }

    return { sync, stop, render, initFromLayout };
})();

window.animedoroTitle = titleTicker;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => titleTicker.initFromLayout(), { once: true });
} else {
    titleTicker.initFromLayout();
}

document.addEventListener('alpine:init', () => {
    Alpine.store('theme', themeStore);

    const focusableSelector = [
        'a[href]',
        'button:not([disabled])',
        'input:not([disabled])',
        'select:not([disabled])',
        'textarea:not([disabled])',
        '[tabindex]:not([tabindex="-1"])',
    ].join(',');

    function trapTab(event, container) {
        if (event.key !== 'Tab' || !container) {
            return;
        }

        const nodes = Array.from(container.querySelectorAll(focusableSelector))
            .filter((element) => element.offsetParent !== null || element === document.activeElement);

        if (!nodes.length) {
            event.preventDefault();
            return;
        }

        const first = nodes[0];
        const last = nodes[nodes.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }

    function setScrollLock(locked) {
        document.documentElement.classList.toggle('app-scroll-lock', locked);
        document.body.classList.toggle('app-scroll-lock', locked);
    }

    Alpine.data('mobileNav', () => ({
        open: false,
        lastFocused: null,

        toggle(trigger) {
            this.open ? this.close() : this.show(trigger);
        },

        show(trigger) {
            this.lastFocused = trigger || document.activeElement;
            this.open = true;
            setScrollLock(true);
            this.$nextTick(() => this.$refs.closeButton?.focus());
        },

        close() {
            if (!this.open) {
                return;
            }

            this.open = false;
            setScrollLock(false);
            this.$nextTick(() => this.lastFocused?.focus?.());
        },

        onKeydown(event) {
            if (!this.open) {
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                this.close();
                return;
            }

            trapTab(event, this.$refs.panel);
        },

        onResize() {
            if (window.innerWidth >= 1024 && this.open) {
                this.close();
            }
        },
    }));

    Alpine.data('themeSwitcher', () => ({
        open: false,
        lastFocused: null,

        toggle(trigger) {
            this.open ? this.close() : this.show(trigger);
        },

        show(trigger) {
            this.lastFocused = trigger || document.activeElement;
            this.open = true;
            setScrollLock(true);
            this.$nextTick(() => this.$refs.closeButton?.focus());
        },

        close() {
            if (!this.open) {
                return;
            }

            this.open = false;
            setScrollLock(false);
            this.$nextTick(() => this.lastFocused?.focus?.());
        },

        onKeydown(event) {
            if (!this.open) {
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                this.close();
                return;
            }

            trapTab(event, this.$refs.panel);
        },
    }));

    Alpine.data('animedoroTimer', () => ({
        isPaused: false,
        remaining: 0,
        totalDuration: 0,
        endsAt: null,
        intervalId: null,
        display: '--:--',

        get progress() {
            if (!this.totalDuration) return 0;
            return Math.min(1, Math.max(0, 1 - (this.remaining / this.totalDuration)));
        },

        init() {
            this.recalculate();
            this.$wire.$watch('status', () => this.recalculate());
            this.$wire.$watch('isPaused', () => this.recalculate());

            this.intervalId = setInterval(() => this.tick(), 1000);
        },

        destroy() {
            clearInterval(this.intervalId);
        },

        recalculate() {
            const status = this.$wire.status;
            Alpine.store('theme').state = status === 'in_progress' ? 'focus'
                : status === 'awaiting_reward' ? 'reward'
                : 'idle';

            window.animedoroTitle.sync({
                status,
                startedAt: this.$wire.startedAt,
                plannedMinutes: this.$wire.plannedMinutes,
                totalPausedSeconds: this.$wire.totalPausedSeconds,
                isPaused: this.$wire.isPaused,
                pausedAt: this.$wire.pausedAt,
            });

            if (status !== 'in_progress' || !this.$wire.startedAt) {
                this.display = '--:--';
                return;
            }

            this.isPaused = this.$wire.isPaused;
            this.totalDuration = this.$wire.plannedMinutes * 60;
            this.endsAt = new Date(this.$wire.startedAt).getTime()
                + (this.$wire.plannedMinutes * 60 + this.$wire.totalPausedSeconds) * 1000;

            const anchor = (this.isPaused && this.$wire.pausedAt)
                ? new Date(this.$wire.pausedAt).getTime()
                : Date.now();

            this.remaining = Math.max(0, Math.round((this.endsAt - anchor) / 1000));
            this.render();
        },

        tick() {
            if (this.$wire.status !== 'in_progress' || this.isPaused) {
                return;
            }

            this.remaining = Math.max(0, Math.round((this.endsAt - Date.now()) / 1000));
            this.render();

            if (this.remaining <= 0) {
                this.playCompletionSound();
                this.$wire.complete();
            }
        },

        render() {
            const m = Math.floor(this.remaining / 60).toString().padStart(2, '0');
            const s = (this.remaining % 60).toString().padStart(2, '0');
            this.display = `${m}:${s}`;
        },

        playCompletionSound() {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            [0, 0.3].forEach((delay) => {
                const oscillator = ctx.createOscillator();
                const gain = ctx.createGain();
                oscillator.connect(gain);
                gain.connect(ctx.destination);
                oscillator.frequency.value = 880;
                gain.gain.setValueAtTime(0.2, ctx.currentTime + delay);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + delay + 0.4);
                oscillator.start(ctx.currentTime + delay);
                oscillator.stop(ctx.currentTime + delay + 0.4);
            });
        },
    }));
});

document.addEventListener('alpine:initialized', () => {
    const notice = document.getElementById('animedoro-notice');

    if (!notice) {
        return;
    }

    window.dispatchEvent(new CustomEvent('toast', {
        detail: {
            message: notice.dataset.message,
            type: notice.dataset.type || 'info',
        },
    }));
});
