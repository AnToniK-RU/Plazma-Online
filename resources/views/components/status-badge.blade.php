@props(['type', 'status'])

@php
    $label = config("plazma.{$type}_statuses.{$status}.label", $status);
    $tone = config("plazma.{$type}_statuses.{$status}.tone", 'slate');

    $classes = match ($tone) {
        'blue' => 'bg-blue-50 text-blue-700 ring-blue-600/20',
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-600/30',
        'green' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'red' => 'bg-red-50 text-red-700 ring-red-600/20',
        default => 'bg-slate-100 text-slate-700 ring-slate-500/20',
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset', $classes]) }}>{{ $label }}</span>