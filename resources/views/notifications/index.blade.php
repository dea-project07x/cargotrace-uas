@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
    @php
        $typeBadge = fn (string $type) => match ($type) {
            'exception' => 'bg-red-50 text-red-700 ring-red-600/20',
            'exception_resolved' => 'bg-green-50 text-green-700 ring-green-600/20',
            'delay' => 'bg-orange-50 text-orange-700 ring-orange-500/20',
            default => 'bg-sky-50 text-sky-700 ring-sky-600/20',
        };
        $typeLabel = fn (string $type) => ucwords(str_replace('_', ' ', $type));
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <x-kawaii.acorn class="kawaii-bob h-14 w-14" />
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Notifications</h1>
                <p class="text-sm text-slate-500">
                    {{ $unreadCount }} unread {{ \Illuminate\Support\Str::plural('alert', $unreadCount) }}
                </p>
            </div>
        </div>

        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="hover-lift rounded-full bg-sky-600 px-5 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">
                    Mark all as read
                </button>
            </form>
        @endif
    </div>

    <div class="mb-5 flex flex-wrap items-center gap-2">
        <a href="{{ route('notifications.index') }}"
           class="rounded-full px-4 py-1.5 text-sm font-bold {{ $filter === 'all' ? 'bg-sky-600 text-white' : 'border-2 border-slate-200 bg-white text-slate-700 hover:bg-slate-100' }}">
            All
        </a>
        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
           class="rounded-full px-4 py-1.5 text-sm font-bold {{ $filter === 'unread' ? 'bg-sky-600 text-white' : 'border-2 border-slate-200 bg-white text-slate-700 hover:bg-slate-100' }}">
            Unread ({{ $unreadCount }})
        </a>
    </div>

    <div class="space-y-3">
        @forelse ($notifications as $notification)
            @php
                $data = $notification->data ?? [];
                $isUnread = $notification->read_at === null;
                $type = (string) ($data['type'] ?? 'alert');
                $shipmentId = $data['shipment_id'] ?? null;
                $shipmentNumber = $data['shipment_number'] ?? null;
            @endphp

            <article class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border-2 p-4 {{ $isUnread ? 'border-sky-200 bg-sky-50/50' : 'border-slate-200 bg-white' }}">
                <div class="min-w-0 flex-1">
                    <div class="mb-1.5 flex flex-wrap items-center gap-2">
                        @if ($isUnread)
                            <span class="h-2.5 w-2.5 rounded-full bg-sky-600" title="Unread"></span>
                        @endif
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase ring-1 ring-inset {{ $typeBadge($type) }}">
                            {{ $typeLabel($type) }}
                        </span>
                        @if ($shipmentNumber)
                            <span class="text-xs font-extrabold text-slate-700">{{ $shipmentNumber }}</span>
                        @endif
                        <span class="text-xs text-slate-400">
                            {{ $notification->created_at?->diffForHumans() }} &middot; {{ $notification->created_at?->format('d M Y, H:i') }}
                        </span>
                    </div>

                    <p class="text-sm font-semibold text-slate-800">
                        {{ $data['message'] ?? 'Shipment notification' }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($shipmentId)
                        @if ($isUnread)
                            <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="open" value="1">
                                <button type="submit" class="rounded-full border-2 border-sky-200 bg-white px-4 py-1.5 text-xs font-extrabold text-sky-700 hover:bg-sky-50">
                                    View shipment
                                </button>
                            </form>
                        @else
                            <a href="{{ route('shipments.show', $shipmentId) }}"
                               class="rounded-full border-2 border-slate-200 bg-white px-4 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-100">
                                View shipment
                            </a>
                        @endif
                    @endif

                    @if ($isUnread)
                        <form method="POST" action="{{ route('notifications.read', $notification) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="rounded-full border-2 border-slate-200 bg-white px-4 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-100">
                                Mark as read
                            </button>
                        </form>
                    @else
                        <span class="px-2 text-xs font-semibold text-slate-400">Read</span>
                    @endif
                </div>
            </article>
        @empty
            <div class="rounded-2xl border-2 border-dashed border-slate-200 bg-white p-10 text-center">
                <x-kawaii.leaf class="mx-auto mb-2 h-8 w-8 text-green-600" />
                <p class="text-sm font-bold text-slate-700">
                    {{ $filter === 'unread' ? 'You are all caught up — no unread notifications.' : 'No notifications yet.' }}
                </p>
            </div>
        @endforelse
    </div>

    @if ($notifications->hasPages())
        <div class="mt-6">
            {{ $notifications->links() }}
        </div>
    @endif
@endsection
