<?php

namespace App\DTOs\Sponsor;

/**
 * Company details J4U keeps on a sponsor (for tracing deals).
 */
final readonly class CompanyDetailsData
{
    /**
     * @param  list<array{email: string, label: string|null}>  $emails
     * @param  list<array{name: string, position: string|null, phone: string|null, email: string|null}>  $contacts
     */
    public function __construct(
        public ?string $legalName,
        public ?string $address,
        public ?string $npwp,
        public ?string $billingAddress,
        public ?string $notes,
        public array $emails,
        public array $contacts,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $emails
     * @param  array<int, array<string, mixed>>  $contacts
     */
    public static function fromInput(
        ?string $legalName,
        ?string $address,
        ?string $npwp,
        ?string $billingAddress,
        ?string $notes,
        array $emails,
        array $contacts,
    ): self {
        $clean = fn (mixed $v): ?string => is_string($v) && trim($v) !== '' ? trim($v) : null;

        return new self(
            $clean($legalName),
            $clean($address),
            $clean($npwp),
            $clean($billingAddress),
            $clean($notes),
            array_values(array_map(fn (array $row): array => [
                'email' => (string) $clean($row['email'] ?? null),
                'label' => $clean($row['label'] ?? null),
            ], array_filter($emails, fn (array $row): bool => $clean($row['email'] ?? null) !== null))),
            array_values(array_map(fn (array $row): array => [
                'name' => (string) $clean($row['name'] ?? null),
                'position' => $clean($row['position'] ?? null),
                'phone' => $clean($row['phone'] ?? null),
                'email' => $clean($row['email'] ?? null),
            ], array_filter($contacts, fn (array $row): bool => $clean($row['name'] ?? null) !== null))),
        );
    }
}
