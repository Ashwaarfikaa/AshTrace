@php
    $currentLocale = app()->getLocale();
@endphp
<div class="inline-flex items-center p-0.5 rounded-lg bg-slate-100 border border-slate-200 text-xs font-semibold" role="group" aria-label="Language selection">
    <a href="{{ route('locale.switch', 'id') }}"
       class="inline-flex items-center gap-1 px-2 py-1 rounded-md transition {{ $currentLocale === 'id' ? 'bg-white text-sky-700 shadow-xs font-bold' : 'text-slate-500 hover:text-slate-800' }}"
       title="Bahasa Indonesia">
        <span aria-hidden="true">🇮🇩</span>
        <span>ID</span>
    </a>
    <a href="{{ route('locale.switch', 'en') }}"
       class="inline-flex items-center gap-1 px-2 py-1 rounded-md transition {{ $currentLocale === 'en' ? 'bg-white text-sky-700 shadow-xs font-bold' : 'text-slate-500 hover:text-slate-800' }}"
       title="English">
        <span aria-hidden="true">🇬🇧</span>
        <span>EN</span>
    </a>
</div>
