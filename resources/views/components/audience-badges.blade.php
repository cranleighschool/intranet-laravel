@props(['audiences'])

<div class="flex flex-wrap gap-1">
    @forelse ($audiences as $audience)
        <span @class([
            'rounded-full px-2 py-0.5 text-xs font-medium',
            'bg-cranleigh/10 text-cranleigh' => $audience->school() === \App\Enums\School::Senior,
            'bg-cranleigh-heathland-green/20 text-emerald-900' => $audience->school() === \App\Enums\School::Prep,
        ])>{{ $audience->label() }}</span>
    @empty
        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Not on any page</span>
    @endforelse
</div>
