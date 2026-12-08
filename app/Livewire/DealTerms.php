<?php

namespace App\Livewire;

use App\Actions\Deal\SyncPaymentTermsAction;
use App\Exceptions\PaymentTermLockedException;
use App\Livewire\Concerns\WithActivityReason;
use App\Models\Deal;
use App\Models\PaymentTerm;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Mary\Traits\Toast;

/**
 * Restructure a deal's payment terms on their own page — at any status, so a
 * finalized deal can be re-scheduled (e.g. 2 terms become 4). Paid / proven
 * terms keep their amount and cannot be removed.
 */
class DealTerms extends Component
{
    use Toast, WithActivityReason;

    #[Locked]
    public Deal $deal;

    /**
     * `settled` marks a paid / proven term: it cannot be removed and its amount is fixed.
     *
     * @var array<int, array{id: int|null, description: string, due_date: string, amount: string, settled: bool}>
     */
    public array $termRows = [];

    public function mount(Deal $deal): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);

        $this->deal = $deal->load('sponsor', 'package');

        $sync = app(SyncPaymentTermsAction::class);

        $this->termRows = $deal->paymentTerms()->get()
            ->map(fn (PaymentTerm $term): array => [
                'id' => $term->id,
                'description' => $term->description,
                'due_date' => $term->due_date->format('Y-m-d'),
                'amount' => (string) $term->amount,
                'settled' => $sync->isSettled($term),
            ])
            ->values()
            ->all();

        if ($this->termRows === []) {
            $this->addTermRow();
        }
    }

    /**
     * No confirm-modal actions here: the reason is filled in on the page.
     *
     * @return array<string, string>
     */
    protected function reasonActions(): array
    {
        return [];
    }

    public function addTermRow(): void
    {
        $this->termRows[] = [
            'id' => null,
            'description' => __('Term :number', ['number' => count($this->termRows) + 1]),
            'due_date' => '',
            'amount' => '',
            'settled' => false,
        ];
    }

    public function removeTermRow(int $index): void
    {
        if (! isset($this->termRows[$index]) || $this->termRows[$index]['settled']) {
            return;
        }

        unset($this->termRows[$index]);
        $this->termRows = array_values($this->termRows);
    }

    public function save(): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);

        $this->validate([
            'termRows' => ['required', 'array', 'min:1'],
            'termRows.*.description' => ['required', 'string', 'max:255'],
            'termRows.*.due_date' => ['required', 'date'],
            'termRows.*.amount' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
        ], [], [
            'termRows.*.description' => __('description'),
            'termRows.*.due_date' => __('due date'),
            'termRows.*.amount' => __('amount'),
        ]);

        $context = $this->activityContext();

        $terms = array_map(fn (array $row): array => [
            'id' => $row['id'],
            'description' => $row['description'],
            'due_date' => $row['due_date'],
            'amount' => (string) $row['amount'],
        ], array_values($this->termRows));

        try {
            app(SyncPaymentTermsAction::class)->execute($this->deal, $terms, $context);
        } catch (PaymentTermLockedException $e) {
            $this->error($e->getMessage());

            return;
        }

        $this->success(__('Payment terms updated.'), redirectTo: route('deals.show', $this->deal));
    }

    public function render(): View
    {
        $total = collect($this->termRows)->sum(fn (array $row): float => is_numeric($row['amount']) ? (float) $row['amount'] : 0.0);

        return view('livewire.deal-terms', ['termsTotal' => $total]);
    }
}
