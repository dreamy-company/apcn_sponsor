{{-- ID | EN switch. Posts the choice (stored in a cookie) and reloads the page. --}}
@props(['full' => false])

<div role="group" aria-label="{{ __('Language') }}" {{ $attributes->class('flex items-center gap-1') }}>
    @foreach (\App\Enums\Locale::cases() as $locale)
        @php($active = app()->getLocale() === $locale->value)
        <form method="POST" action="{{ route('locale.update', $locale) }}">
            @csrf
            <button
                type="submit"
                lang="{{ $locale->value }}"
                title="{{ $locale->label() }}"
                aria-label="{{ $locale->label() }}"
                aria-pressed="{{ $active ? 'true' : 'false' }}"
                @class([
                    'btn',
                    'btn-primary' => $full && $active,
                    'btn-outline' => $full && ! $active,
                    'btn-ghost btn-xs text-inherit hover:bg-base-content/10' => ! $full,
                    'font-bold underline underline-offset-4' => ! $full && $active,
                    'font-normal opacity-60' => ! $full && ! $active,
                ])
            >{{ $full ? $locale->label() : strtoupper($locale->value) }}</button>
        </form>
    @endforeach
</div>
