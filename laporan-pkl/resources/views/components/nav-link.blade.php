@props(['active' => false])

@php
    $classes = $active
        ? 'inline-flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-semibold text-slate-900 bg-white/85 shadow-sm ring-1 ring-slate-900/10 transition-all duration-200 whitespace-nowrap'
        : 'inline-flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-medium text-slate-700 hover:bg-white/60 hover:text-slate-900 transition-all duration-200 whitespace-nowrap';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
