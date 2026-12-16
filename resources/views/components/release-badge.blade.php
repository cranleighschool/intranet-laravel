{{--
    The GitHub release that's live (config('intranet.release')), linked to that release on GitHub.
    Renders nothing when there's no release, e.g. locally. Pass on-dark for a dark background.
--}}
@props(['onDark' => false])

@if ($release = config('intranet.release'))
    <a href="https://github.com/{{ config('intranet.github_repository') }}/releases/tag/{{ $release }}"
       target="_blank" title="The release that's live. See what changed in it on GitHub."
        {{ $attributes->class([
            'inline-block rounded-full px-2.5 py-0.5 font-mono text-xs no-underline',
            'bg-slate-700 text-slate-300 hover:bg-slate-600 hover:text-white' => $onDark,
            'bg-slate-200 text-slate-600 hover:bg-slate-300 hover:text-slate-900' => ! $onDark,
        ]) }}>{{ $release }}</a>
@endif
