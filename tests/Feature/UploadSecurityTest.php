<?php

namespace Tests\Feature;

use App\Livewire\DealForm;
use App\Livewire\DealShow;
use App\Livewire\Public\DoctorPortal;
use App\Livewire\Public\SponsorReport;
use App\Livewire\Sponsors\SponsorShow;
use App\Models\Deal;
use App\Models\DealAsset;
use App\Models\PaymentTerm;
use App\Models\Setting;
use App\Models\User;
use App\Support\PublicAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Uploads are whitelisted and stored privately; transfer proofs reach the
 * public portal only through a session-gated download.
 */
class UploadSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function dangerousFiles(): array
    {
        return [
            'php' => ['shell.php'],
            'svg' => ['logo.svg'],
            'html' => ['page.html'],
            'js' => ['script.js'],
            'exe' => ['setup.exe'],
        ];
    }

    #[DataProvider('dangerousFiles')]
    public function test_deal_page_rejects_dangerous_files(string $filename): void
    {
        $this->actingAs(User::factory()->j4u()->create());
        $deal = Deal::factory()->create();

        Livewire::test(DealShow::class, ['deal' => $deal])
            ->set('assets', [UploadedFile::fake()->create($filename, 10)])
            ->call('uploadAssets')
            ->assertHasErrors('assets.0');

        $this->assertSame(0, $deal->assets()->count());
    }

    public function test_sponsor_page_and_wizard_reject_dangerous_files(): void
    {
        $this->actingAs(User::factory()->j4u()->create());
        $deal = Deal::factory()->create();

        Livewire::test(SponsorShow::class, ['sponsor' => $deal->sponsor])
            ->set("dealAssets.{$deal->id}", [UploadedFile::fake()->create('shell.php', 10)])
            ->call('uploadAssets', $deal->id)
            ->assertHasErrors("dealAssets.{$deal->id}.0");

        Livewire::test(DealForm::class)
            ->set('assets', [UploadedFile::fake()->create('logo.svg', 10)])
            ->call('save')
            ->assertHasErrors('assets.0');

        $this->assertSame(0, DealAsset::count());
    }

    public function test_allowed_files_are_stored_on_the_private_disk_only(): void
    {
        $this->actingAs(User::factory()->j4u()->create());
        $deal = Deal::factory()->create();

        Livewire::test(DealShow::class, ['deal' => $deal])
            ->set('assets', [
                UploadedFile::fake()->create('Artwork.AI', 100),
                UploadedFile::fake()->create('teaser.mp4', 100),
            ])
            ->call('uploadAssets')
            ->assertHasNoErrors();

        $this->assertSame(2, $deal->assets()->count());

        foreach ($deal->assets as $asset) {
            $this->assertSame('local', $asset->disk);
            Storage::disk('local')->assertExists($asset->path);
            Storage::disk('public')->assertMissing($asset->path);
        }

        $this->assertStringEndsWith('.ai', $deal->assets()->where('original_name', 'Artwork.AI')->value('path'));
    }

    public function test_transfer_proofs_are_stored_on_the_private_disk(): void
    {
        $this->actingAs(User::factory()->j4u()->create());
        $term = PaymentTerm::factory()->create();

        Livewire::test(DealShow::class, ['deal' => $term->deal])
            ->set("proofUploads.{$term->id}", UploadedFile::fake()->image('bukti.png'))
            ->set('reason', 'Test reason')->call('uploadProof', $term->id)
            ->assertHasNoErrors();

        $term->refresh();

        $this->assertSame('local', $term->proof_disk);
        Storage::disk('local')->assertExists($term->proof_path);
        Storage::disk('public')->assertMissing($term->proof_path);
    }

    // ---- Public portal: gated proof download ---------------------------------

    public function test_portal_proof_download_requires_an_unlocked_session(): void
    {
        $term = $this->termWithProof();

        // No server-side unlock = no file.
        Livewire::test(DoctorPortal::class, ['token' => $term->deal->doctor->public_token])
            ->call('downloadProof', $term->id)
            ->assertForbidden();
    }

    public function test_unlocked_portal_downloads_its_own_proof_only(): void
    {
        Setting::set('public_access_code', 'SECRET1');
        $term = $this->termWithProof();
        $otherTerm = $this->termWithProof();

        $portal = Livewire::test(DoctorPortal::class, ['token' => $term->deal->doctor->public_token])
            ->set('code', 'SECRET1')
            ->call('unlock');

        $portal->call('downloadProof', $term->id)->assertFileDownloaded('bukti.pdf');

        $portal->call('downloadProof', $otherTerm->id)->assertNotFound();
    }

    public function test_sponsor_report_proof_download_is_gated_and_scoped(): void
    {
        Setting::set('report_public_token', 'report-token');
        Setting::set('public_access_code', 'SECRET1');
        $term = $this->termWithProof();
        $otherTerm = $this->termWithProof();

        $params = ['token' => 'report-token', 'sponsor' => $term->deal->sponsor];

        Livewire::test(SponsorReport::class, $params)
            ->call('downloadProof', $term->id)
            ->assertForbidden();

        $this->assertTrue(PublicAccess::attempt(PublicAccess::REPORT, 'SECRET1')['ok']);

        Livewire::test(SponsorReport::class, $params)
            ->call('downloadProof', $term->id)
            ->assertFileDownloaded('bukti.pdf');

        Livewire::test(SponsorReport::class, $params)
            ->call('downloadProof', $otherTerm->id)
            ->assertNotFound();
    }

    // ---- Migration of pre-existing public uploads ----------------------------

    public function test_command_moves_public_uploads_to_private_storage(): void
    {
        Storage::disk('public')->put('deal-assets/1/a.pdf', 'asset');
        Storage::disk('public')->put('payment-proofs/1/p.pdf', 'proof');

        $asset = DealAsset::factory()->create(['disk' => 'public', 'path' => 'deal-assets/1/a.pdf']);
        $missing = DealAsset::factory()->create(['disk' => 'public', 'path' => 'deal-assets/1/gone.pdf']);
        $term = PaymentTerm::factory()->create(['proof_disk' => 'public', 'proof_path' => 'payment-proofs/1/p.pdf']);

        // Dry run changes nothing.
        $this->artisan('uploads:make-private')->assertSuccessful();
        $this->assertSame('public', $asset->fresh()->disk);
        Storage::disk('public')->assertExists('deal-assets/1/a.pdf');

        $this->artisan('uploads:make-private', ['--force' => true])->assertSuccessful();

        $this->assertSame('local', $asset->fresh()->disk);
        $this->assertSame('local', $term->fresh()->proof_disk);
        $this->assertSame('public', $missing->fresh()->disk, 'Missing files keep their row untouched.');
        Storage::disk('local')->assertExists(['deal-assets/1/a.pdf', 'payment-proofs/1/p.pdf']);
        Storage::disk('public')->assertMissing(['deal-assets/1/a.pdf', 'payment-proofs/1/p.pdf']);
        $this->assertSame('asset', Storage::disk('local')->get('deal-assets/1/a.pdf'));
    }

    private function termWithProof(): PaymentTerm
    {
        $deal = Deal::factory()->create();
        $path = "payment-proofs/{$deal->id}/proof.pdf";
        Storage::disk('local')->put($path, 'pdf');

        return PaymentTerm::factory()->create([
            'deal_id' => $deal->id,
            'proof_disk' => 'local',
            'proof_path' => $path,
            'proof_original_name' => 'bukti.pdf',
        ]);
    }
}
