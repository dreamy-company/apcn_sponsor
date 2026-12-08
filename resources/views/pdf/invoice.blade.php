<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $term->invoice_number }}</title>
    {{-- PDF (dompdf) cannot read the app's CSS tokens; plain named colors only. --}}
    <style>
        @page { margin: 36px 42px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10.5px; color: black; line-height: 1.45; }
        h1 { font-size: 24px; letter-spacing: 2px; margin: 0; }
        .muted { color: dimgray; }
        .small { font-size: 9px; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        table { width: 100%; border-collapse: collapse; }
        .head td { vertical-align: top; }
        .box { border: 1px solid silver; padding: 10px 12px; }
        .meta td { padding: 2px 0; }
        .lines th { text-align: left; border-bottom: 1.5px solid black; padding: 6px 4px; font-size: 9.5px; text-transform: uppercase; }
        .lines th.right { text-align: right; }
        .lines td { padding: 8px 4px; border-bottom: 1px solid gainsboro; vertical-align: top; }
        .total td { padding: 8px 4px; font-size: 12px; font-weight: bold; border-top: 1.5px solid black; }
        ul { margin: 4px 0 0 0; padding-left: 14px; }
        li { margin: 0; }
        .pre { white-space: pre-line; }
    </style>
</head>
<body>
    @php
        $currency = $deal->currency;
        $bank = $currency === \App\Enums\Currency::USD ? $issuer['bank_usd'] : $issuer['bank_idr'];
        $itemNames = $deal->items->map(fn ($item) => ($item->pivot->item_name ?? $item->name).(($item->pivot->quantity ?? 1) > 1 ? ' × '.$item->pivot->quantity : ''));
    @endphp

    <table class="head">
        <tr>
            <td style="width: 60%;">
                <div class="bold" style="font-size: 14px;">{{ $issuer['issuer_name'] ?: '—' }}</div>
                <div class="pre muted">{{ $issuer['issuer_address'] }}</div>
                <div class="muted">
                    {{ collect([$issuer['issuer_email'], $issuer['issuer_phone']])->filter()->implode(' · ') }}
                </div>
                @if ($issuer['issuer_npwp'] !== '')
                    <div class="muted">NPWP: {{ $issuer['issuer_npwp'] }}</div>
                @endif
            </td>
            <td class="right">
                <h1>INVOICE</h1>
                <table class="meta" style="margin-top: 8px;">
                    <tr><td class="muted right">Invoice No.</td><td class="right bold" style="width: 55%;">{{ $term->invoice_number }}</td></tr>
                    <tr><td class="muted right">Date</td><td class="right">{{ $term->invoice_issued_at?->format('d M Y') }}</td></tr>
                    <tr><td class="muted right">Due Date</td><td class="right">{{ $term->due_date->format('d M Y') }}</td></tr>
                    <tr><td class="muted right">Deal No.</td><td class="right">{{ $deal->deal_number }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="box" style="margin-top: 22px;">
        <div class="muted small bold">BILL TO</div>
        <div class="bold" style="font-size: 12px;">{{ $deal->sponsor->company_name }}</div>
        <div>Attn: {{ $deal->sponsor->pic_name }}</div>
        <div class="muted">{{ \App\Support\ContactInfo::display($deal->sponsor->pic_contact) }}</div>
    </div>

    <table class="lines" style="margin-top: 22px;">
        <thead>
            <tr>
                <th style="width: 6%;">#</th>
                <th>Description</th>
                <th class="right" style="width: 28%;">Amount ({{ $currency->value }})</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1</td>
                <td>
                    <div class="bold">{{ $term->description }} (term {{ $termIndex }} of {{ $termCount }})</div>
                    <div>
                        Sponsorship APCN &amp; AM InaSN 2027{{ $deal->packageLabel() ? ' — '.$deal->packageLabel().' package' : '' }}
                    </div>
                    @if ($itemNames->isNotEmpty())
                        <ul class="small muted">
                            @foreach ($itemNames as $name)
                                <li>{{ $name }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="small muted" style="margin-top: 4px;">
                        Agreed deal value: {{ $deal->money($deal->final_price) }}
                    </div>
                </td>
                <td class="right">{{ $deal->money($term->amount) }}</td>
            </tr>
        </tbody>
    </table>

    <table style="margin-top: 0;">
        <tr class="total">
            <td style="width: 72%;" class="right">TOTAL</td>
            <td class="right">{{ $deal->money($term->amount) }}</td>
        </tr>
    </table>

    <table style="margin-top: 28px;">
        <tr>
            <td style="width: 60%; vertical-align: top;">
                @if ($bank !== '')
                    <div class="muted small bold">PAYMENT TO</div>
                    <div class="pre">{{ $bank }}</div>
                    <div class="small muted" style="margin-top: 4px;">Please quote {{ $term->invoice_number }} with your payment. Payment in {{ $currency->value }}.</div>
                @endif
            </td>
            <td class="right" style="vertical-align: top;">
                @if ($issuer['signer_name'] !== '')
                    <div class="muted">{{ $issuer['issuer_name'] }}</div>
                    <div style="height: 64px;"></div>
                    <div class="bold">{{ $issuer['signer_name'] }}</div>
                    <div class="muted">{{ $issuer['signer_title'] }}</div>
                @endif
            </td>
        </tr>
    </table>

    @if ($issuer['footer_note'] !== '')
        <div class="pre small muted" style="margin-top: 28px; border-top: 1px solid gainsboro; padding-top: 8px;">{{ $issuer['footer_note'] }}</div>
    @endif
</body>
</html>
