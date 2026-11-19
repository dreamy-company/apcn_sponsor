<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\DealShow;
use App\Livewire\Doctors\DoctorForm;
use App\Livewire\Doctors\DoctorIndex;
use App\Livewire\Public\DoctorPortal;
use App\Livewire\Public\SponsorReport;
use App\Livewire\Public\SponsorshipReport;
use App\Livewire\Sponsors\SponsorShow;
use App\Models\Deal;
use App\Models\Setting;
use App\Models\Sponsor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Form step 3: <x-copy-field>, <x-access-code-gate> and <x-asset-uploader>
 * replace the duplicated markup without changing what the pages do.
 */
class ReusableFormComponentsTest extends TestCase
{
    use RefreshDatabase;

    // ---- <x-copy-field> ------------------------------------------------------

    public function test_copy_field_copies_from_the_input_not_from_inline_javascript(): void
    {
        $url = "https://example.test/report/it's-a-token";

        $html = $this->renderBlade('<x-copy-field label="Report link" :value="$url" copy-label="Copy link" />', ['url' => $url]);

        preg_match('/<label for="([^"]+)"/', $html, $label);
        $this->assertNotEmpty($label, 'The label must point at the input.');
        $this->assertMatchesRegularExpression('/<input\s+id="'.preg_quote($label[1], '/').'"/', $html);
        $this->assertStringContainsString('readonly', $html);
        $this->assertStringContainsString('value="'.e($url).'"', $html);
        $this->assertStringContainsString('aria-label="Copy link: Report link"', $html);
        $this->assertStringContainsString('aria-live="polite"', $html);
        $this->assertStringNotContainsString('writeText(\'', $html, 'Values must not be embedded in JS strings.');
        $this->assertStringContainsString("execCommand('copy')", $html, 'Plain-HTTP fallback.');
    }

    public function test_editable_copy_field_binds_the_property_and_shows_its_error(): void
    {
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['accessCode' => ['Too short.']]));

        $html = $this->renderBlade('<x-copy-field label="Access code" wire:model="accessCode" />', [], $errors);

        $this->assertMatchesRegularExpression('/<input[^>]*wire:model="accessCode"/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*readonly/', $html);
        $this->assertStringContainsString('Too short.', $html);
    }

    public function test_button_only_copy_field_keeps_an_off_screen_source(): void
    {
        $html = $this->renderBlade('<x-copy-field value="https://x.test/d/abc" copy-label="Copy link" button-only />');

        $this->assertStringContainsString('class="sr-only"', $html);
        $this->assertStringContainsString('value="https://x.test/d/abc"', $html);
        $this->assertStringContainsString('Copy link', $html);
    }

    public function test_pages_use_the_copy_field(): void
    {
        $this->actingAs(User::factory()->j4u()->create());
        $doctor = User::factory()->doctor()->create();

        Livewire::test(Dashboard::class)
            ->assertSeeHtml('value="'.route('public.report', Setting::get('report_public_token')).'"')
            ->assertSee('Copy link')
            ->assertSeeHtml('wire:model="accessCode"');

        Livewire::test(DoctorForm::class, ['doctor' => $doctor])
            ->assertSeeHtml('value="'.$doctor->publicUrl().'"');

        Livewire::test(DoctorIndex::class)
            ->assertSeeHtml('value="'.$doctor->publicUrl().'"')
            ->assertDontSeeHtml("writeText('".$doctor->publicUrl());
    }

    public function test_dashboard_no_longer_suggests_a_default_access_code(): void
    {
        $this->actingAs(User::factory()->j4u()->create());

        Livewire::test(Dashboard::class)->assertDontSeeHtml('placeholder="APCN2027"');
    }

    // ---- <x-access-code-gate> ------------------------------------------------

    public function test_access_code_gate_renders_on_every_public_page(): void
    {
        Setting::set('public_access_code', 'SECRET1');
        Setting::set('report_public_token', 'rtok');
        $doctor = User::factory()->doctor()->create(['name' => 'Dr. Gate']);
        $sponsor = Sponsor::factory()->create(['company_name' => 'PT Gate']);

        foreach ([
            [Livewire::test(DoctorPortal::class, ['token' => $doctor->public_token]), "Dr. Gate's sponsorship deals", 'View deals'],
            [Livewire::test(SponsorReport::class, ['token' => 'rtok', 'sponsor' => $sponsor]), "PT Gate's sponsorship detail", 'View detail'],
            [Livewire::test(SponsorshipReport::class, ['token' => 'rtok']), 'APCN 2027 sponsorship report', 'View report'],
        ] as [$page, $description, $button]) {
            $page->assertSee('Enter access code')
                ->assertSee($description)
                ->assertSee($button)
                ->assertSeeHtml('wire:submit="unlock"')
                ->assertSeeHtml('wire:model="code"');
        }
    }

    public function test_the_gate_still_unlocks(): void
    {
        Setting::set('public_access_code', 'SECRET1');
        $doctor = User::factory()->doctor()->create();
        $deal = Deal::factory()->create(['doctor_id' => $doctor->id]);

        Livewire::test(DoctorPortal::class, ['token' => $doctor->public_token])
            ->set('code', 'SECRET1')
            ->call('unlock')
            ->assertSee($deal->deal_number)
            ->assertDontSee('Enter access code');
    }

    // ---- <x-asset-uploader> --------------------------------------------------

    public function test_asset_uploader_names_each_selected_file_accessibly(): void
    {
        $this->actingAs(User::factory()->j4u()->create());
        $deal = Deal::factory()->create();

        Livewire::test(DealShow::class, ['deal' => $deal])
            ->set('assets', [UploadedFile::fake()->create('kontrak.pdf', 10), UploadedFile::fake()->create('logo.png', 10)])
            ->assertSeeHtml('wire:target="uploadAssets, assets"')
            ->assertSeeHtml('wire:model="assetNames.0"')
            ->assertSeeHtml('aria-label="Name for kontrak.pdf"')
            ->assertSeeHtml('aria-label="Name for logo.png"');
    }

    public function test_asset_uploader_shows_per_file_errors_on_the_sponsor_page(): void
    {
        $this->actingAs(User::factory()->j4u()->create());
        $deal = Deal::factory()->create();

        Livewire::test(SponsorShow::class, ['sponsor' => $deal->sponsor])
            ->set("dealAssets.{$deal->id}", [UploadedFile::fake()->create('shell.php', 10)])
            ->call('uploadAssets', $deal->id)
            ->assertHasErrors("dealAssets.{$deal->id}.0")
            ->assertSeeHtml('btn-sm')
            ->assertSeeHtml('wire:target="uploadAssets('.$deal->id.'), dealAssets.'.$deal->id.'"');
    }

    public function test_both_pages_use_the_uploader(): void
    {
        $this->actingAs(User::factory()->j4u()->create());
        $deal = Deal::factory()->create();

        Livewire::test(DealShow::class, ['deal' => $deal])
            ->assertSeeHtml('wire:submit="uploadAssets"');

        Livewire::test(SponsorShow::class, ['sponsor' => $deal->sponsor])
            ->assertSeeHtml('wire:submit="uploadAssets('.$deal->id.')"');
    }

    /**
     * Render a Blade snippet outside a request, sharing $errors like
     * ShareErrorsFromSession does for every view.
     *
     * @param  array<string, mixed>  $data
     */
    private function renderBlade(string $template, array $data = [], ?ViewErrorBag $errors = null): string
    {
        view()->share('errors', $errors ?? new ViewErrorBag);

        return Blade::render($template, $data);
    }
}
