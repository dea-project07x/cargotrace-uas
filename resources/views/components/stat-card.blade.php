@props(['label', 'value' => null, 'decimals' => 0, 'suffix' => '', 'caption' => '', 'icon' => 'box', 'delay' => 0])
<div class="pop-in hover-lift flex items-start justify-between gap-3 rounded-2xl border-2 border-slate-200 bg-white p-4" style="animation-delay: {{ $delay }}ms">
    <div class="min-w-0">
        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $label }}</p>
        <p class="mt-1 text-3xl font-extrabold text-slate-900"
           @if ($value !== null) data-count-to="{{ $value }}" data-decimals="{{ $decimals }}" data-suffix="{{ $suffix }}" @endif>{{ $value === null ? '-' : number_format($value, $decimals).$suffix }}</p>
        <p class="mt-1 truncate text-xs text-slate-500">{{ $caption }}</p>
    </div>
    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-slate-100">
        @switch($icon)
            @case('pumpkin') <x-kawaii.pumpkin class="kawaii-bob h-11 w-11" /> @break
            @case('acorn') <x-kawaii.acorn class="kawaii-bob h-11 w-11" /> @break
            @case('leaf') <x-kawaii.leaf class="kawaii-bob h-9 w-9 text-green-600" /> @break
            @case('sun') <x-kawaii.sun class="h-11 w-11" /> @break
            @case('cloud') <x-kawaii.cloud class="kawaii-bob h-11 w-11 text-slate-300" /> @break
            @default <x-kawaii.box class="kawaii-bob h-11 w-11" />
        @endswitch
    </span>
</div>
