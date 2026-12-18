<div class="overflow-hidden py-4">
    @if ($covers !== [])
        <div class="marquee rotate-[-1deg]" aria-hidden="true">
            <div class="marquee-track py-2">
                @foreach ([0, 1] as $copy)
                    <div class="marquee-group">
                        @foreach ($covers as $cover)
                            <figure class="group relative aspect-[2/3] w-28 shrink-0 overflow-hidden rounded-xl border border-white/10 bg-white/5 shadow-lg shadow-black/40 transition-all duration-300 hover:-translate-y-2 hover:border-reward-glow/60 hover:shadow-xl hover:shadow-reward-glow/15 sm:w-36 lg:w-40 2xl:w-44">
                                <img src="{{ $cover['image_url'] }}"
                                     alt=""
                                     loading="lazy"
                                     decoding="async"
                                     referrerpolicy="no-referrer"
                                     class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                                <figcaption class="pointer-events-none absolute inset-x-0 bottom-0 translate-y-2 bg-gradient-to-t from-black/95 via-black/75 to-transparent px-2.5 pb-2.5 pt-8 text-[10px] font-medium leading-tight text-paper opacity-0 transition-all duration-300 group-hover:translate-y-0 group-hover:opacity-100">
                                    {{ $cover['title'] }}
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
