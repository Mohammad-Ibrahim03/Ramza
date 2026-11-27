<!doctype html>
<html lang="en"><head><meta charset="utf-8"><style>
body { color: #262039; font-size: 9.6pt; line-height: 1.55; }
h1 { color: #211638; font-size: 29pt; margin: 2px 0 4px; }
h2 { color: #342252; font-size: 12.5pt; margin: 19px 0 6px; }
p { margin: 4px 0 8px; }
table { border-collapse: collapse; width: 100%; }
td { vertical-align: top; padding: 8px 10px; }
.masthead td { padding: 0 0 12px; vertical-align: middle; border-bottom: 2px solid #a980d4; }
.brand-caption { color: #6c4c92; font-size: 8pt; font-weight: bold; letter-spacing: 1px; }
.cover { padding: 16px 0 9px; }
.label { color: #635473; font-size: 8pt; font-weight: bold; }
.reference td { background: #f4eff9; border-bottom: 1px solid #ded3eb; }
.parties td { background: #faf8fc; border: 1px solid #e4dbec; width: 50%; }
.grid th { text-align: left; color: #615071; background: #f4eff9; padding: 7px 10px; font-size: 8pt; }
.grid td { border-bottom: 1px solid #e7e0ef; }
.grid .amount { text-align: right; }
.grid .total td { color: #fff; background: #35224f; font-weight: bold; }
.scope-item { border-bottom: 1px solid #ece5f3; padding: 5px 0; }
.scope-number { color: #70479b; font-size: 8pt; font-weight: bold; }
.terms { background: #f8f5fa; border-left: 2px solid #ac8acd; padding: 9px 12px; }
.note { color: #61546e; font-size: 8pt; margin-top: 8px; }
</style></head><body>
<table class="masthead" aria-label="RAMZA"><tr>
    <td><img src="{{ $logo }}" width="83" alt="RAMZA"></td>
    <td align="right" class="brand-caption">RAMZA CREATIVE MARKETPLACE</td>
</tr></table>
<div class="cover">
    <h1>{{ $heading }}</h1>
    <p style="font-size: 13pt;" dir="auto">{{ $proposal->displayTitle() }}</p>
</div>
<table class="reference"><tr>
    <td width="53%"><span class="label">DOCUMENT REFERENCE</span><br>{{ $reference }}</td>
    <td width="19%"><span class="label">ISSUED</span><br>{{ $issued }}</td>
    <td width="28%"><span class="label">STATUS</span><br>{{ $documentStatus }}</td>
</tr></table>

<h2>Parties to the project</h2>
<table class="parties"><tr>
    <td><span class="label">CLIENT</span><br><strong dir="auto">{{ $client }}</strong>@if($company)<br><span dir="auto">{{ $company }}</span>@endif</td>
    <td><span class="label">FREELANCER</span><br><strong dir="auto">{{ $freelancer }}</strong></td>
</tr></table>

<h2>{{ $documentType === 'invoice' ? 'Invoice breakdown' : 'Proposed pricing' }}</h2>
<table class="grid">
    <thead><tr><th>DESCRIPTION</th><th class="amount">AMOUNT</th></tr></thead>
    <tbody>
        <tr><td>Project subtotal</td><td class="amount">{{ $money($subtotal) }}</td></tr>
        <tr><td>Client service fee</td><td class="amount">{{ $money($total - $subtotal) }}</td></tr>
        <tr class="total"><td>{{ $invoice ? 'Total agreed' : 'Estimated total' }}</td><td class="amount">{{ $money($total) }}</td></tr>
        <tr><td>Initial deposit</td><td class="amount">{{ $money($deposit) }}</td></tr>
        <tr><td>Remaining balance</td><td class="amount">{{ $money($total - $deposit) }}</td></tr>
    </tbody>
</table>
<p class="note">Delivery deadline: {{ $deadline }} UTC @if($agreedAt) &nbsp; | &nbsp; Accepted: {{ $agreedAt }} UTC @endif</p>

<h2>Scope of work</h2>
@foreach($requirements as $requirement)
    <p class="scope-item" dir="auto"><span class="scope-number">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}.</span>
        {!! nl2br(e($requirement['task'] ?? '')) !!}</p>
@endforeach

<h2>{{ $invoice ? 'Accepted terms' : 'Terms for acceptance' }}</h2>
<div class="terms" dir="auto">{{ $agreement }}</div>
@if($documentType === 'invoice')
    <p class="note">This document records the agreed scope and charges. See the project workspace for payment activity.</p>
@endif
</body></html>
