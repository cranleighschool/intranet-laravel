@props(['pages'])

<div class="flex flex-wrap gap-1">
    @forelse ($pages as $page)
        <span @class([
            'rounded-full px-2 py-0.5 text-xs font-medium',
            'bg-cranleigh-clay/20 text-amber-950' => $page instanceof \App\Models\SubPage,
            'bg-cranleigh/10 text-cranleigh' => $page instanceof \App\Enums\Audience && $page->school() === \App\Enums\School::Senior,
            'bg-cranleigh-heathland-green/20 text-emerald-900' => $page instanceof \App\Enums\Audience && $page->school() === \App\Enums\School::Prep,
        ])>{{ $page->label() }}</span>
    @empty
        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Not on any page</span>
    @endforelse
</div>
