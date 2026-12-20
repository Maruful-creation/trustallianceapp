<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Shareholding Certificate - {{ $member->member_code }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f3f5f2; color: #173a32; font-family: Arial, sans-serif; }
        .certificate { position: relative; overflow: hidden; max-width: 900px; margin: 3rem auto; padding: 3rem; background: #fff; border: 8px double #0b5d4b; }
        .certificate-watermark { position: absolute; top: 50%; left: 50%; z-index: 0; width: 110mm; max-width: 60%; height: auto; transform: translate(-50%, -50%); opacity: .07; pointer-events: none; }
        .certificate > :not(.certificate-watermark) { position: relative; z-index: 1; }
        .certificate-logo { width: 76px; height: 76px; object-fit: cover; border-radius: 50%; }
        .certificate-title { color: #0b5d4b; letter-spacing: .12em; }
        .certificate-number { color: #68756f; }
        .share-quantity { color: #0b5d4b; font-size: 2rem; font-weight: 700; }
        @media print {
            @page { size: 210mm 297mm; margin: 0; }
            html, body { width: 210mm !important; height: 297mm !important; margin: 0 !important; padding: 0 !important; background: #fff !important; }
            .container { box-sizing: border-box; width: 210mm; height: 297mm; max-width: none !important; margin: 0 !important; padding: 10mm !important; }
            .certificate { box-sizing: border-box; width: 190mm; height: 277mm; max-width: none; margin: 0; padding: 15mm; border-width: 6px; }
            .print-actions { display: none !important; }
        }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="print-actions d-flex justify-content-between align-items-center mb-3">
        <a class="btn btn-outline-secondary" href="{{ route('modules.show', 'register') }}">Back to Share Register</a>
        <button class="btn btn-primary" type="button" onclick="window.print()">Print Certificate</button>
    </div>
    <main class="certificate text-center">
        <img class="certificate-watermark" src="{{ asset('asset/icon.jpg') }}" alt="" aria-hidden="true">
        <header class="d-flex justify-content-center align-items-center gap-3 mb-4">
            <img class="certificate-logo" src="{{ asset('asset/icon.jpg') }}" alt="">
            <div class="text-start">
                <h2 class="mb-1">{{ $companyName }}</h2>
                <div class="text-muted">Member Share Register</div>
                @if($companyAddress)
                    <small class="d-block text-muted">{{ $companyAddress }}</small>
                @endif
            </div>
        </header>
        <div class="certificate-number mb-3">Certificate reference: {{ $certificateReference }}</div>
        <h1 class="certificate-title fw-bold">SHAREHOLDING CERTIFICATE</h1>
        <p class="lead mt-4">This is to certify that</p>
        <h2 class="fw-bold">{{ $member->full_name }}</h2>
        <p class="text-muted">Member code: {{ $member->member_code }}</p>
        <p class="mt-4 mb-2">is recorded in the {{ $companyName }} share register as holding</p>
        <div class="share-quantity">{{ number_format($shareQuantity, 4) }} shares</div>
        <p class="mt-3">The share balance shown above reflects approved purchases and transfers recorded as of {{ now()->format('d F Y') }} for {{ $companyName }}.</p>
        <p class="mt-5 small text-muted">This certificate is automatically generated and does not require a signature.</p>
    </main>
</div>
</body>
</html>
