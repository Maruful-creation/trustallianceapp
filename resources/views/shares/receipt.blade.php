@extends(request()->boolean('print') ? 'layouts.receipt-print' : 'layouts.app')
@section('content')
<style>
    .receipt-paper { max-width:860px; margin:0 auto; padding:2rem; background:#fff; border:1px solid #dfe7e2; border-radius:.75rem; }
    .receipt-brand { display:flex; align-items:center; gap:1rem; }
    .receipt-logo { width:76px; height:76px; object-fit:cover; border-radius:50%; border:2px solid #d8b84a; }
    .receipt-qr { position:relative; width:192px; height:192px; margin:auto; }
    .receipt-qr canvas { display:block; width:192px; height:192px; }
    .receipt-qr-logo { position:absolute; top:50%; left:50%; width:42px; height:42px; padding:3px; transform:translate(-50%,-50%); border-radius:50%; background:#fff; object-fit:cover; }
    .receipt-summary { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.75rem; }
    .receipt-summary-item { padding:.85rem; border:1px solid #e4ebe6; border-radius:.5rem; }
    .receipt-page .btn-icon { display:inline-flex; align-items:center; justify-content:center; width:2.5rem; height:2.5rem; padding:.25rem; }
    @media print {
        @page { size:210mm 297mm; margin:10mm; }
        html, body { width:auto !important; min-width:0 !important; margin:0 !important; padding:0 !important; background:#fff !important; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        .receipt-page { width:100% !important; max-width:none !important; margin:0 !important; padding:0 !important; }
        .receipt-paper { display:flex; flex-direction:column; box-sizing:border-box; width:190mm; max-width:none; min-height:277mm; margin:0 auto; padding:0; border:0; border-radius:0; }
        .receipt-logo { width:18mm; height:18mm; }
        .receipt-qr,.receipt-qr canvas { width:42mm !important; height:42mm !important; }
        .receipt-qr-logo { width:10mm; height:10mm; }
        .receipt-summary { grid-template-columns:repeat(3,minmax(0,1fr)); gap:2mm; }
        .receipt-summary-item { padding:2.5mm; border-radius:0; font-size:9pt; }
        .receipt-details-row { flex-wrap:nowrap !important; margin:4mm 0 0 !important; padding:0 !important; --bs-gutter-x:4mm; }
        .receipt-details-row > .receipt-details-column { flex:0 0 66.666667%; width:66.666667%; max-width:66.666667%; }
        .receipt-details-row > .receipt-qr-column { flex:0 0 33.333333%; width:33.333333%; max-width:33.333333%; }
        .receipt-details-column dl > .col-sm-5 { flex:0 0 41.666667%; width:41.666667%; }
        .receipt-details-column dl > .col-sm-7 { flex:0 0 58.333333%; width:58.333333%; }
        .receipt-paper header,.receipt-summary-item,.receipt-qr,.receipt-paper tr { break-inside:avoid; page-break-inside:avoid; }
        .receipt-paper footer { margin-top:auto !important; }
        .no-print { display:none !important; }
    }
</style>

<main class="receipt-page">
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3 no-print">
        <a class="btn btn-outline-secondary btn-icon" href="{{ route('shares') }}" aria-label="Back to share purchases" title="Back to share purchases"><span class="material-symbols-rounded" aria-hidden="true">arrow_back</span></a>
        <button class="btn btn-primary btn-icon" type="button" data-print-receipt disabled aria-label="Print payment receipt" title="Print payment receipt"><span class="material-symbols-rounded" aria-hidden="true">print</span></button>
    </div>

    <article class="receipt-paper">
        <header class="d-flex justify-content-between align-items-start gap-3 pb-3 border-bottom">
            <div class="receipt-brand">
                <img class="receipt-logo" src="{{ asset('asset/icon.jpg') }}" alt="{{ $companyName }} logo">
                <div>
                    <h1 class="h3 mb-1">{{ $companyName }}</h1>
                    <div class="text-muted">Share Payment Receipt</div>
                    @if($companyAddress)
                        <small class="d-block text-muted">{{ $companyAddress }}</small>
                    @endif
                </div>
            </div>
            <div class="text-end">
                <strong>Receipt #TA-SP-{{ str_pad((string) $transaction->id, 6, '0', STR_PAD_LEFT) }}</strong>
                <div class="small text-muted">Printed {{ now()->format('d M Y, h:i A') }}</div>
            </div>
        </header>

        <div class="row g-4 py-4 receipt-details-row">
            <div class="col-md-8 receipt-details-column">
                <h2 class="h5">Member & payment details</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-5">Member name</dt><dd class="col-sm-7">{{ $member->full_name }}</dd>
                    <dt class="col-sm-5">Member code</dt><dd class="col-sm-7">{{ $member->member_code }}</dd>
                    <dt class="col-sm-5">Mobile</dt><dd class="col-sm-7">{{ $member->mobile }}</dd>
                    <dt class="col-sm-5">Payment date</dt><dd class="col-sm-7">{{ ($transaction->approved_at ?? $transaction->created_at)->format('d M Y, h:i A') }}</dd>
                    <dt class="col-sm-5">Payment reference</dt><dd class="col-sm-7">{{ $transaction->payment_reference }}</dd>
                    <dt class="col-sm-5">Payment method</dt><dd class="col-sm-7">{{ $transaction->payment_method }}</dd>
                    <dt class="col-sm-5">Receipt status</dt><dd class="col-sm-7"><span class="badge text-bg-success">Approved &amp; posted</span></dd>
                </dl>
            </div>
            <div class="col-md-4 text-center receipt-qr-column">
                <div class="receipt-qr">
                    <canvas data-receipt-qr data-url="{{ $qrUrl }}" data-auto-print="{{ request()->boolean('print') ? 'true' : 'false' }}" aria-label="QR code for secure receipt verification"></canvas>
                    <img class="receipt-qr-logo" src="{{ asset('asset/icon.jpg') }}" alt="">
                </div>
                <small class="text-muted">Scan to open this receipt in {{ $companyName }} ERP.</small>
                <div class="small text-danger mt-2" data-receipt-qr-error hidden></div>
            </div>
        </div>

        <h2 class="h5 mb-3">Payment summary</h2>
        <div class="receipt-summary mb-4">
            <div class="receipt-summary-item"><small class="text-muted d-block">Shares purchased</small><strong>{{ number_format((float) $transaction->quantity, 4) }}</strong></div>
            <div class="receipt-summary-item"><small class="text-muted d-block">NAV per share for this payment</small><strong>{{ $currency }} {{ number_format((float) $transaction->nav_per_share, 4) }}</strong></div>
            <div class="receipt-summary-item"><small class="text-muted d-block">This payment amount</small><strong>{{ $currency }} {{ number_format((float) $transaction->gross_amount, 2) }}</strong></div>
            <div class="receipt-summary-item"><small class="text-muted d-block">Member's current total shares</small><strong>{{ number_format($totalShareQuantity, 4) }}</strong></div>
            <div class="receipt-summary-item"><small class="text-muted d-block">Last paid amount</small><strong>{{ $lastPaidAmount !== null ? $currency . ' ' . number_format((float) $lastPaidAmount, 2) : '—' }}</strong><small class="d-block text-muted">{{ $lastPaidDate?->format('d M Y') ?? 'No approved payment recorded' }}</small></div>
            <div class="receipt-summary-item"><small class="text-muted d-block">Last NAV per share</small><strong>{{ $lastNav !== null ? $currency . ' ' . number_format((float) $lastNav, 4) : '—' }}</strong></div>
        </div>

        <h2 class="h5 mb-2">Recent member transaction history</h2>
        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle">
                <thead><tr><th>Date</th><th>Transaction</th><th>Details</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($recentHistory as $event)
                        <tr>
                            <td>{{ $event['date']?->format('d M Y') ?? '—' }}</td>
                            <td>{{ $event['type'] }}</td>
                            <td>{{ $event['details'] }}</td>
                            <td>{{ $event['amount'] !== null ? $currency . ' ' . number_format($event['amount'], 2) : '—' }}</td>
                            <td>{{ ucfirst($event['status']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">No other transaction history.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <footer class="d-flex justify-content-between gap-3 mt-5 pt-3 border-top small text-muted">
            <span>This receipt confirms the approved share payment recorded by {{ $companyName }}.</span>
            <span>Receipt #TA-SP-{{ str_pad((string) $transaction->id, 6, '0', STR_PAD_LEFT) }}</span>
        </footer>
    </article>
</main>
@endsection
