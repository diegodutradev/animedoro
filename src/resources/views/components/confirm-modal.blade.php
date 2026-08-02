<div x-data="{ open: false, message: '', action: null, args: [] }"
     x-on:confirm-action.window="open = true; message = $event.detail.message; action = $event.detail.action; args = $event.detail.args || []"
     x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4"
     x-transition.opacity>
    <div @click.outside="open = false" x-transition
         class="bg-ink border border-white/10 rounded-2xl p-6 max-w-sm w-full">
        <p class="text-paper mb-6" x-text="message"></p>
        <div class="flex gap-3 justify-end">
            <button @click="open = false" class="px-4 py-2 rounded-full bg-white/10 hover:bg-white/20 transition-all duration-200 hover:scale-105">Voltar</button>
            <button @click="const a = action, ar = args; open = false; $wire.call(a, ...ar)"
                    class="px-4 py-2 rounded-full bg-rose-500 hover:bg-rose-400 text-white font-semibold transition-all duration-200 hover:scale-105">
                Confirmar
            </button>
        </div>
    </div>
</div>