@extends('layouts.app')

@section('title', __('Notifications'))

@section('content')
<div class="py-8">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-200 mb-4">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('Notifications') }}</h1>
            @if(Auth::user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700">{{ __('Mark all as read') }}</button></form>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm divide-y divide-slate-100">
            @forelse($notifications as $n)
                @php
                    $d = $n->data;
                    $bar = ['danger' => 'bg-rose-500', 'warning' => 'bg-amber-500', 'success' => 'bg-emerald-500'][$d['level'] ?? ''] ?? 'bg-sky-500';
                @endphp
                <form method="POST" action="{{ route('notifications.read', $n->id) }}">
                    @csrf
                    <button class="w-full text-left p-4 flex gap-3 hover:bg-slate-50 {{ $n->read_at ? 'opacity-70' : '' }}">
                        <span class="w-1.5 rounded-full {{ $bar }}"></span>
                        <span class="flex-1">
                            <span class="flex items-center gap-2 text-xs"><strong class="text-slate-900">{{ $d['title'] ?? __('Notifications') }}</strong>@unless($n->read_at)<span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-700 text-[10px] font-bold">NEW</span>@endunless</span>
                            <span class="block text-xs text-slate-600 mt-0.5">{{ $d['message'] ?? '' }}</span>
                            <span class="block text-[10px] text-slate-400 mt-1">{{ $n->created_at->diffForHumans() }}</span>
                        </span>
                    </button>
                </form>
            @empty
                <p class="p-6 text-xs text-slate-400">{{ __('You have no notifications yet.') }}</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $notifications->links() }}</div>
    </div>
</div>
@endsection
