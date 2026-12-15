@if ($links->isEmpty())
    <p class="px-5 py-8 text-center text-sm text-slate-500">No clicks recorded in this period yet.</p>
@else
    <table class="w-full text-sm">
        <thead class="text-left text-xs uppercase tracking-wider text-slate-500">
            <tr>
                <th class="px-5 py-2 w-10">#</th>
                <th class="px-5 py-2">Link</th>
                <th class="px-5 py-2 hidden lg:table-cell">Pages</th>
                <th class="px-5 py-2 w-1/3">Clicks</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($links as $link)
                <tr wire:key="popular-{{ $link->id }}">
                    <td class="px-5 py-3 text-slate-400">{{ $loop->iteration }}</td>
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-12 shrink-0 items-center justify-center rounded" style="background: {{ $link->background_colour }}">
                                @if ($link->icon_url)<img src="{{ $link->icon_url }}" alt="" class="h-6">@endif
                            </span>
                            <span class="font-medium">{{ $link->title }}</span>
                        </div>
                    </td>
                    <td class="px-5 py-3 hidden lg:table-cell">
                        <x-audience-badges :audiences="$link->audiences()"/>
                    </td>
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-3">
                            <div class="h-2 flex-1 rounded-full bg-slate-100">
                                <div class="h-2 rounded-full bg-cranleigh-gold" style="width: {{ round($link->clicks_count / $links->first()->clicks_count * 100) }}%"></div>
                            </div>
                            <span class="w-24 text-right tabular-nums">{{ number_format($link->clicks_count) }} <span class="text-xs text-slate-400">({{ round($link->clicks_count / $total * 100) }}%)</span></span>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
