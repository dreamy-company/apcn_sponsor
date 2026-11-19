<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/**
 * <x-ui.modal>, <x-ui.drawer>, <x-ui.confirm-modal> and <x-ui.dropdown>:
 * markup contract with resources/js/overlays.js and accessibility attributes.
 */
class OverlayComponentsTest extends TestCase
{
    // ---- <x-ui.modal> --------------------------------------------------------

    public function test_modal_is_a_native_dialog_labelled_by_its_title_and_description(): void
    {
        $html = $this->render('<x-ui.modal id="edit-doctor" title="Edit doctor" description="Update contact details"><p>Body</p></x-ui.modal>');

        $this->assertMatchesRegularExpression('/<dialog[^>]*class="modal modal-middle"/', $html);
        $this->assertStringContainsString('id="edit-doctor"', $html);
        $this->assertStringContainsString('aria-labelledby="edit-doctor-title"', $html);
        $this->assertStringContainsString('aria-describedby="edit-doctor-description"', $html);
        $this->assertStringContainsString('<h2 id="edit-doctor-title"', $html);
        $this->assertStringContainsString('<p id="edit-doctor-description"', $html);
        $this->assertStringContainsString('aria-label="Close"', $html);
        $this->assertStringContainsString('x-on:close-overlay.window="handleClose($event)"', $html);
        $this->assertStringContainsString('x-on:cancel.self="onCancel($event)"', $html);
        $this->assertStringContainsString('max-w-lg', $html, 'md is the default size.');
    }

    public function test_modal_keeps_its_open_attribute_through_livewire_morphs(): void
    {
        $html = $this->render('<x-ui.modal id="m" title="T">x</x-ui.modal>');

        $this->assertMatchesRegularExpression('/<dialog\s+wire:ignore\.self/', $html);
    }

    public function test_modal_entangles_wire_model_and_derives_a_stable_id(): void
    {
        $deferred = $this->render('<x-ui.modal wire:model="showDoctorModal" title="T">x</x-ui.modal>');
        $live = $this->render('<x-ui.modal wire:model.live="showDoctorModal" title="T">x</x-ui.modal>');

        $this->assertStringContainsString('open: $wire.entangle(&#039;showDoctorModal&#039;, false)', $deferred);
        $this->assertStringContainsString('open: $wire.entangle(&#039;showDoctorModal&#039;, true)', $live);
        $this->assertStringContainsString('id="overlay-showdoctormodal"', $deferred);
        $this->assertStringNotContainsString(' wire:model', $deferred, 'wire:model must not reach the <dialog>.');
        $this->assertSame($deferred, $this->render('<x-ui.modal wire:model="showDoctorModal" title="T">x</x-ui.modal>'));
    }

    public function test_modal_sizes(): void
    {
        foreach (['sm' => 'max-w-sm', 'lg' => 'max-w-3xl', 'xl' => 'max-w-5xl'] as $size => $class) {
            $this->assertStringContainsString($class, $this->render("<x-ui.modal id=\"m\" size=\"{$size}\">x</x-ui.modal>"));
        }
    }

    public function test_modal_backdrop_escape_and_close_button_are_configurable(): void
    {
        $html = $this->render('<x-ui.modal id="m" title="T" backdrop="static" :escape="false" :close-button="false">x</x-ui.modal>');

        $this->assertStringContainsString('backdrop: &#039;static&#039;, escape: false', $html);
        $this->assertStringNotContainsString('data-overlay-close', $html);
    }

    public function test_form_modal_wraps_body_and_footer_in_a_livewire_form_with_loading_state(): void
    {
        $html = $this->render(<<<'BLADE'
            <x-ui.modal id="m" title="New doctor" form="createDoctor" loading="createDoctor">
                <input name="name">
                <x-slot:footer><button type="submit">Save</button></x-slot:footer>
            </x-ui.modal>
        BLADE);

        $this->assertMatchesRegularExpression(
            '/<form wire:submit="createDoctor"[^>]*>.*data-overlay-body.*<button type="submit">Save<\/button>.*<\/form>/s',
            $html,
        );
        $this->assertStringContainsString('wire:loading.flex wire:target="createDoctor"', $html);
        $this->assertStringContainsString('wire:loading.attr="aria-busy" wire:target="createDoctor"', $html);
        $this->assertStringContainsString('role="status"', $html);
    }

    public function test_modal_header_slot_replaces_the_default_heading(): void
    {
        $html = $this->render('<x-ui.modal id="m"><x-slot:header><h3>Custom</h3></x-slot:header> <p>x</p></x-ui.modal>');

        $this->assertMatchesRegularExpression('/<div class="min-w-0 flex-1">\s*<h3>Custom<\/h3>/', $html);
        $this->assertStringNotContainsString('aria-labelledby', $html);
    }

    // ---- <x-ui.confirm-modal> ------------------------------------------------

    public function test_confirm_modal_is_an_alertdialog_focused_on_cancel(): void
    {
        $html = $this->render('<x-ui.confirm-modal id="del" title="Delete sponsor?" description="This cannot be undone." action="delete(7)" confirm-label="Delete" />');

        $this->assertStringContainsString('role="alertdialog"', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*x-on:click="close\(\)"[^>]*data-autofocus[^>]*>\s*Cancel/', $html);
        $this->assertMatchesRegularExpression('/class="btn btn-error"\s+wire:click="delete\(7\)"\s+wire:loading.attr="disabled"\s+wire:target="delete"/', $html);
        $this->assertStringContainsString('wire:loading.flex wire:target="delete"', $html);
        $this->assertStringContainsString('max-w-sm', $html);
    }

    public function test_confirm_modal_tone(): void
    {
        $html = $this->render('<x-ui.confirm-modal id="c" title="Finalize?" action="finalize" tone="primary" confirm-label="Finalize" />');

        $this->assertStringContainsString('btn btn-primary', $html);
        $this->assertStringContainsString('bg-primary/15 text-primary', $html);
    }

    // ---- <x-ui.drawer> -------------------------------------------------------

    public function test_drawer_docks_to_each_edge(): void
    {
        $expected = ['right' => 'modal-end', 'left' => 'modal-start', 'top' => 'modal-top', 'bottom' => 'modal-bottom'];

        foreach ($expected as $position => $class) {
            $html = $this->render("<x-ui.drawer id=\"d\" position=\"{$position}\" title=\"Filters\">x</x-ui.drawer>");

            $this->assertStringContainsString("class=\"modal {$class}\"", $html, $position);
            $this->assertStringContainsString("data-drawer=\"{$position}\"", $html);
        }
    }

    public function test_side_drawer_is_full_width_on_phones_and_sized_from_sm_up(): void
    {
        $html = $this->render('<x-ui.drawer id="d" size="lg" title="T">x</x-ui.drawer>');

        $this->assertStringContainsString('h-dvh max-h-dvh max-w-full w-full sm:w-[32rem]', $html);
    }

    public function test_drawer_forwards_slots_and_overlay_behaviour(): void
    {
        $html = $this->render(<<<'BLADE'
            <x-ui.drawer wire:model="showFilters" title="Filters" backdrop="static">
                <p>Nested content</p>
                <x-slot:footer><button>Apply</button></x-slot:footer>
            </x-ui.drawer>
        BLADE);

        $this->assertStringContainsString('$wire.entangle(&#039;showFilters&#039;, false)', $html);
        $this->assertStringContainsString('backdrop: &#039;static&#039;', $html);
        $this->assertStringContainsString('<p>Nested content</p>', $html);
        $this->assertMatchesRegularExpression('/data-overlay-footer>\s*<button>Apply<\/button>/', $html);
    }

    // ---- <x-ui.dropdown> -----------------------------------------------------

    public function test_dropdown_is_an_aria_menu_button(): void
    {
        $html = $this->render('<x-ui.dropdown id="row" label="Actions" align="end"><x-ui.dropdown-item label="View" href="/v" /></x-ui.dropdown>');

        $this->assertStringContainsString('class="dropdown dropdown-close dropdown-end"', $html);
        $this->assertMatchesRegularExpression('/<button\s+x-ref="trigger"\s+id="row-trigger"\s+type="button"\s+aria-haspopup="menu"\s+aria-controls="row-menu"\s+aria-expanded="false"/', $html);
        $this->assertMatchesRegularExpression('/<ul\s+x-ref="menu"\s+id="row-menu"\s+role="menu"\s+aria-labelledby="row-trigger"/', $html);
        $this->assertMatchesRegularExpression('/<li role="none"[^>]*>\s*<a role="menuitem" tabindex="-1" href="\/v"/', $html);
    }

    public function test_dropdown_renders_items_from_data(): void
    {
        $html = $this->render('<x-ui.dropdown id="d" label="Actions" :items="$items" />', ['items' => [
            ['label' => 'Edit', 'icon' => 'o-pencil-square', 'href' => '/edit'],
            ['divider' => true],
            ['title' => 'Danger zone'],
            ['label' => 'Delete', 'action' => 'delete(3)', 'danger' => true],
            ['label' => 'Archive', 'action' => 'archive(3)', 'disabled' => true],
        ]]);

        $this->assertStringContainsString('href="/edit"', $html);
        $this->assertStringContainsString('role="separator"', $html);
        $this->assertStringContainsString('<li role="presentation" class="menu-title">Danger zone</li>', $html);
        $this->assertMatchesRegularExpression('/role="menuitem"[^>]*class="[^"]*text-error"\s+wire:click="delete\(3\)"/', $html);
        $this->assertMatchesRegularExpression('/<li role="none" class="menu-disabled">\s*<button[^>]*aria-disabled="true"/', $html);
        $this->assertStringNotContainsString('archive(3)', $html, 'A disabled item must not carry its action.');
    }

    public function test_disabled_items_drop_every_click_handler_and_links_become_buttons(): void
    {
        $html = $this->render('<x-ui.dropdown id="d" label="A"><x-ui.dropdown-item label="Gone" href="/x" disabled x-on:click="boom()" wire:click="boom" /></x-ui.dropdown>');

        $this->assertStringNotContainsString('boom', $html);
        $this->assertStringNotContainsString('href="/x"', $html);
        $this->assertStringContainsString('aria-disabled="true"', $html);
    }

    public function test_icon_only_dropdown_names_its_trigger(): void
    {
        $html = $this->render('<x-ui.dropdown id="d" label="Row actions" icon="o-ellipsis-vertical" icon-only />');

        $this->assertStringContainsString('aria-label="Row actions" title="Row actions"', $html);
        $this->assertStringContainsString('btn btn-sm btn-square', $html);
    }

    public function test_dropdown_custom_trigger_stays_inside_the_managed_button(): void
    {
        $html = $this->render('<x-ui.dropdown id="d" label="Account"><x-slot:trigger><span class="avatar">AB</span></x-slot:trigger></x-ui.dropdown>');

        $this->assertMatchesRegularExpression('/aria-haspopup="menu"[^>]*>\s*<span class="avatar">AB<\/span>\s*<\/button>/', $html);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $template, array $data = []): string
    {
        view()->share('errors', new ViewErrorBag);

        return Blade::render($template, $data);
    }
}
