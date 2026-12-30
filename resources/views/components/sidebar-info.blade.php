@props(['text' => ''])

@if ($text !== '')
    <span
        x-data="{ buka: false }"
        x-on:pointerenter="if ($event.pointerType === 'mouse') buka = true"
        x-on:pointerleave="if ($event.pointerType === 'mouse') buka = false"
        x-on:click.outside="buka = false"
        x-on:keydown.escape.window="buka = false"
        x-on:click.stop.prevent="buka = !buka"
        x-on:keydown.enter.prevent="buka = !buka"
        x-on:keydown.space.prevent="buka = !buka"
        :aria-expanded="buka.toString()"
        role="button"
        tabindex="0"
        aria-label="{{ $text }}"
        {{ $attributes->merge(['class' => 'rb-sidebar-info relative ml-auto inline-flex shrink-0 cursor-help items-center']) }}
    >
        <svg class="size-3.5 opacity-70 transition-opacity hover:opacity-100" fill="none" viewBox="0 0 24 24"
             stroke-width="2" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5" />
            <path d="M12 7.5h.01" />
        </svg>

        <span x-cloak x-show="buka" x-transition.opacity.duration.150ms
              class="absolute right-0 top-full z-[70] mt-1 w-56 whitespace-normal rounded-lg bg-slate-900 px-3 py-2 text-left text-[11px] font-medium leading-relaxed text-white shadow-lg ring-1 ring-white/10">
            {{ $text }}
        </span>
    </span>
@endif
