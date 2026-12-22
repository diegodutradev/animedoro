@php
    $themes = [
        [
            'key' => 'yugen',
            'name' => 'Yūgen',
            'hint' => 'Verde e dourado',
            'gradient' => 'from-[#56D686] to-[#FFC43D]',
            'ink' => 'bg-[#0A0D1E]',
            'paper' => 'bg-[#F7F0E6]',
        ],
        [
            'key' => 'sakura',
            'name' => 'Sakura',
            'hint' => 'Rosa e pêssego',
            'gradient' => 'from-[#F492B8] to-[#FFC47A]',
            'ink' => 'bg-[#120C1A]',
            'paper' => 'bg-[#FAF0F4]',
        ],
        [
            'key' => 'ronin',
            'name' => 'Ronin',
            'hint' => 'Vermelho e âmbar',
            'gradient' => 'from-[#FF604F] to-[#FFCE54]',
            'ink' => 'bg-[#0E0A10]',
            'paper' => 'bg-[#F6EEE4]',
        ],
        [
            'key' => 'aurora',
            'name' => 'Aurora',
            'hint' => 'Turquesa e coral',
            'gradient' => 'from-[#56D6BE] to-[#FFAA78]',
            'ink' => 'bg-[#07151C]',
            'paper' => 'bg-[#ECF5F6]',
        ],
    ];
@endphp

<div data-theme-grid role="group" aria-label="Temas disponíveis" class="grid grid-cols-2 gap-2">
    @foreach ($themes as $theme)
        <button type="button"
                data-theme-option="{{ $theme['key'] }}"
                @click="window.applyTheme('{{ $theme['key'] }}'); $dispatch('theme-selected', { key: '{{ $theme['key'] }}' })"
                :aria-pressed="$store.theme.key === '{{ $theme['key'] }}'"
                :class="$store.theme.key === '{{ $theme['key'] }}'
                    ? 'border-reward-glow/70 bg-white/10 shadow-lg shadow-reward-glow/10'
                    : 'border-white/10 bg-white/[0.03] hover:border-white/20 hover:bg-white/[0.06]'"
                class="group relative overflow-hidden rounded-2xl border p-3 text-left transition-all duration-200 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-reward-glow focus-visible:ring-offset-2 focus-visible:ring-offset-ink">
            <span class="flex items-center gap-1.5" aria-hidden="true">
                <span class="h-2.5 w-9 rounded-full bg-gradient-to-br {{ $theme['gradient'] }}"></span>
                <span class="h-2.5 w-2.5 rounded-full ring-1 ring-white/20 {{ $theme['ink'] }}"></span>
                <span class="h-2.5 w-2.5 rounded-full ring-1 ring-white/20 {{ $theme['paper'] }}"></span>
            </span>

            <span class="mt-2.5 flex items-end justify-between gap-2">
                <span class="min-w-0">
                    <span class="block font-display text-sm font-semibold leading-tight">{{ $theme['name'] }}</span>
                    <span class="mt-0.5 block text-[11px] leading-tight text-paper/45">{{ $theme['hint'] }}</span>
                </span>
                <span x-show="$store.theme.key === '{{ $theme['key'] }}'"
                      x-cloak
                      data-theme-check
                      class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-reward-glow text-[10px] font-bold text-ink shadow-md shadow-reward-glow/30"
                      aria-hidden="true">✓</span>
            </span>
        </button>
    @endforeach
</div>
