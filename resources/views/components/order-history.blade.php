@props(['events'])

@php
    $statusEvents = [
        'processing_status_changed' => ['processing', 'processing_status'],
        'payment_status_changed' => ['payment', 'payment_status'],
    ];
    $actors = ['system' => 'Система', 'manager' => 'Менеджер', 'client' => 'Клиент'];
    $label = fn (string $group, ?string $code) => $code === null
        ? null
        : config("plazma.{$group}_statuses.{$code}.label", $code);
@endphp

@if ($events->isEmpty())
    <p class="text-sm text-slate-500">Событий пока нет.</p>
@else
    <ol class="ml-1 space-y-6 border-l border-slate-200">
        @foreach ($events as $event)
            @php
                $meta = $statusEvents[$event->event_type] ?? null;
                $from = $meta ? $label($meta[0], $event->old_values[$meta[1]] ?? null) : null;
                $to = $meta ? $label($meta[0], $event->new_values[$meta[1]] ?? null) : null;
                $actor = $event->actor_label ?: ($actors[$event->actor_type] ?? null);
                $noteText = $event->event_type === 'note_updated'
                    ? ($event->new_values['processing_note'] ?? null)
                    : null;
            @endphp

            <li class="relative pl-6">
                <span class="absolute -left-[5px] top-1.5 size-2.5 rounded-full bg-blue-600 ring-4 ring-white"></span>

                <div class="font-medium">{{ $event->description }}</div>

                @if ($from && $to)
                    <div class="mt-0.5 text-sm text-slate-700">{{ $from }} → {{ $to }}</div>
                @endif

                @if ($noteText)
                    <div class="mt-1 whitespace-pre-line border-l-2 border-slate-300 pl-3 text-sm text-slate-600">{{ $noteText }}</div>
                @endif

                <div class="mt-0.5 text-xs text-slate-500">
                    {{ $event->created_at->format('d.m.Y H:i') }}@if ($actor), {{ $actor }}@endif
                </div>
            </li>
        @endforeach
    </ol>
@endif