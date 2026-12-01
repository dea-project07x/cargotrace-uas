@extends('layouts.app')

@section('title', __('Notifications'))

@section('content')
    @php
        $types = [
            'delay' => ['Delay', 'bg-orange-50 text-orange-700 ring-orange-600/20'],
            'exception' => ['Exception', 'bg-red-50 text-red-700 ring-red-600/20'],
            'exception_resolved' => ['Resolved', 'bg-green-50 text-green-700 ring-green-600/20'],
        ];
        $ghost = 'rounded-full border-2 border-slate-200 px-3 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100';
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <x-kawaii.cloud class="kawaii-bob h-14 w-14 text-slate-300" />
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">{{ __('Notifications') }}</h1>
                <p class="text-sm text-slate-500">{{ $unread }} {{ __('unread') }} &middot; {{ __('delays and exceptions on your shipments') }}</p>
            </div>
        </div>

        @if ($unread > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="hover-lift rounded-full bg-sky-600 px-5 py-2 text-sm font-extrabold text-white hover:bg-sky-700">{{ __('Mark all as read') }}</button>
            </form>
        @endif
    </div>

    <div class="space-y-3">
        @forelse ($notifications as $notification)
            @php
                $type = $notification->data['type'] ?? 'delay';
                [$typeLabel, $typeClasses] = $types[$type] ?? ['Update', 'bg-slate-100 text-slate-700 ring-slate-500/20'];
                $unreadItem = $notification->read_at === null;
                $shipmentId = $notification->data['shipment_id'] ?? null;
            @endphp

            <article class="pop-in rounded-2xl border-2 p-4 {{ $unreadItem ? 'border-sky-200 bg-sky-50' : 'border-slate-200 bg-white' }}">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-bold ring-1 ring-inset {{ $typeClasses }}">{{ $typeLabel }}</span>
                    <span class="text-sm font-extrabold text-slate-900">{{ $notification->data['shipment_number'] ?? 'Shipment' }}</span>
                    @if ($unreadItem)
                        <span class="rounded-full bg-sky-600 px-2 py-0.5 text-xs font-bold text-white">New</span>
                    @endif
                    <time class="ms-auto text-xs text-slate-500" datetime="{{ $notification->created_at->toIso8601String() }}" title="{{ $notification->created_at->format('d M Y, H:i') }}">
                        {{ $notification->created_at->diffForHumans() }}
                    </time>
                </div>

                <p class="mt-2 text-sm text-slate-700">{{ $notification->data['message'] ?? '' }}</p>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    @if ($shipmentId && in_array($shipmentId, $openable, true))
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="hover-lift rounded-full bg-sky-600 px-4 py-1.5 text-xs font-extrabold text-white hover:bg-sky-700">{{ __('Open shipment') }}</button>
                        </form>
                    @endif

                    @if ($unreadItem)
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="stay" value="1">
                            <button type="submit" class="{{ $ghost }}">{{ __('Mark as read') }}</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="rounded-2xl border-2 border-dashed border-slate-300 bg-white/70 p-10 text-center">
                <x-kawaii.sun class="mx-auto h-20 w-20" />
                <p class="mt-2 font-extrabold text-slate-800">{{ __('No notifications yet') }}</p>
                <p class="text-sm text-slate-500">{{ __('You will see delay alerts and exception updates here.') }}</p>
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $notifications->links() }}</div>
@endsection
