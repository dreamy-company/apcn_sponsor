<div class="flex items-start max-md:flex-col">
    <div class="w-full pb-4 md:me-10 md:w-[220px]">
        <ul class="menu menu-horizontal w-full flex-wrap gap-1 md:menu-vertical">
            <li><a href="{{ route('profile.edit') }}" wire:navigate @class(['mary-active-menu bg-base-300' => request()->routeIs('profile.edit')])>{{ __('Profile') }}</a></li>
            <li><a href="{{ route('security.edit') }}" wire:navigate @class(['mary-active-menu bg-base-300' => request()->routeIs('security.edit')])>{{ __('Security') }}</a></li>
            <li><a href="{{ route('appearance.edit') }}" wire:navigate @class(['mary-active-menu bg-base-300' => request()->routeIs('appearance.edit')])>{{ __('Appearance') }}</a></li>
            <li><a href="{{ route('invoice-settings.edit') }}" wire:navigate @class(['mary-active-menu bg-base-300' => request()->routeIs('invoice-settings.edit')])>{{ __('Invoice') }}</a></li>
        </ul>
    </div>

    <hr class="border-base-300 md:hidden">

    <div class="flex-1 self-stretch max-md:pt-6">
        <h2 class="text-lg font-extrabold">{{ $heading ?? '' }}</h2>
        <p class="text-base-content/60">{{ $subheading ?? '' }}</p>

        <div class="mt-5 w-full max-w-lg">
            {{ $slot }}
        </div>
    </div>
</div>
