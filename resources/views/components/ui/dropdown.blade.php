{{--
    Dropdown menu (daisyUI `dropdown` + `menu`, WAI-ARIA menu button).
    Behaviour: dropdownMenu() in resources/js/overlays.js.

    Keyboard: Enter/Space/↓ open on the first item, ↑ on the last; ↑/↓ move
    (wrapping), Home/End, type a letter to jump, Enter/Space activate, Escape
    closes and returns focus to the trigger (without closing a surrounding
    modal), Tab closes. Click outside closes. Disabled items are skipped.

    Items from data — each entry is one of:
        ['label' => 'Edit', 'icon' => 'o-pencil-square', 'href' => route(...)]
        ['label' => 'Delete', 'icon' => 'o-trash', 'action' => 'delete(5)', 'danger' => true]   // wire:click
        ['label' => 'Archive', 'disabled' => true]
        ['divider' => true]
        ['title' => 'Export']
    <x-ui.dropdown :label="__('Actions')" :items="$items" />

    Or custom content: <x-ui.dropdown-item>, <x-ui.dropdown-divider>, any markup.
    <x-ui.dropdown :label="__('Row actions')" icon="o-ellipsis-vertical" icon-only align="end">
        <x-ui.dropdown-item :label="__('View')" icon="o-eye" :href="route('deals.show', $deal)" />
        <x-ui.dropdown-divider />
        <x-ui.dropdown-item :label="__('Delete')" icon="o-trash" danger
            x-on:click="$dispatch('open-overlay', { id: 'delete-deal' })" />
    </x-ui.dropdown>

    Props
      label        trigger text (also its accessible name when icon-only)
      icon         trigger icon (default o-chevron-down; trailing unless icon-only)
      icon-only    square icon button, label becomes aria-label + tooltip
      align        start | end           position  bottom | top
      trigger-class classes for the trigger button (default "btn btn-sm")
      menu-class   extra classes for the menu panel (e.g. "w-56")
    Slot `trigger` replaces the trigger's content (it stays inside the managed <button>).
--}}
@props([
    'id' => null,
    'label' => null,
    'icon' => 'o-chevron-down',
    'iconOnly' => false,
    'align' => 'start',
    'position' => 'bottom',
    'items' => [],
    'triggerClass' => 'btn btn-sm',
    'menuClass' => null,
    'trigger' => null,
])

@php
    // Children (not the root) carry the ids, so a fresh id per render is safe under morph.
    $id ??= 'dropdown-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8));
    $triggerId = $id.'-trigger';
    $menuId = $id.'-menu';
@endphp

<div
    x-data="dropdownMenu()"
    x-on:keydown.escape="onEscape($event)"
    x-on:click.outside="close(false)"
    x-bind:class="{ 'dropdown-open': open, 'dropdown-close': ! open }"
    {{ $attributes->class([
        'dropdown dropdown-close',
        'dropdown-end' => $align === 'end',
        'dropdown-top' => $position === 'top',
    ]) }}
>
    <button
        x-ref="trigger"
        id="{{ $triggerId }}"
        type="button"
        aria-haspopup="menu"
        aria-controls="{{ $menuId }}"
        aria-expanded="false"
        x-bind:aria-expanded="open ? 'true' : 'false'"
        x-on:click="toggle($event)"
        x-on:keydown="onTriggerKeydown($event)"
        @if ($iconOnly && filled($label)) aria-label="{{ $label }}" title="{{ $label }}" @endif
        @class([$triggerClass, 'btn-square' => $iconOnly && ! $trigger])
    >
        @if ($trigger)
            {{ $trigger }}
        @elseif ($iconOnly)
            <x-icon :name="$icon" class="h-5 w-5" />
        @else
            <span>{{ $label }}</span>
            @if ($icon)
                <x-icon :name="$icon" class="h-4 w-4" />
            @endif
        @endif
    </button>

    <ul
        x-ref="menu"
        id="{{ $menuId }}"
        role="menu"
        aria-labelledby="{{ $triggerId }}"
        x-on:keydown="onMenuKeydown($event)"
        x-on:click="onItemClick($event)"
        @class([
            'dropdown-content menu z-50 min-w-48 flex-nowrap rounded-box border border-base-content/10 bg-base-100 p-2 text-base-content shadow-lg',
            'mt-1' => $position !== 'top',
            'mb-1' => $position === 'top',
            $menuClass,
        ])
    >
        @foreach ($items as $item)
            @if (! empty($item['divider']))
                <x-ui.dropdown-divider />
            @elseif (isset($item['title']))
                <li role="presentation" class="menu-title">{{ $item['title'] }}</li>
            @else
                <x-ui.dropdown-item
                    :label="$item['label'] ?? ''"
                    :icon="$item['icon'] ?? null"
                    :href="$item['href'] ?? null"
                    :disabled="(bool) ($item['disabled'] ?? false)"
                    :danger="(bool) ($item['danger'] ?? false)"
                    :attributes="new \Illuminate\View\ComponentAttributeBag(array_filter(['wire:click' => $item['action'] ?? null]))"
                />
            @endif
        @endforeach

        {{ $slot }}
    </ul>
</div>
