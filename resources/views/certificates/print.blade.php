{{--
    Printable certificate (Phase 8 contract §8.3, ADR P8-K): standalone A4 landscape page without Vite or any
    third-party request (system fonts only), language switch ar/fr/en, verification QR code and code, noindex.
--}}
<!doctype html>
<html lang="{{ $locale->value }}" dir="{{ $locale->direction() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · {{ $certificate->code }}</title>
    <style>
        @page { size: A4 landscape; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #f4f1ea; color: #1f2a30; }
        body {
            font-family: 'IBM Plex Sans Arabic', 'Segoe UI', Tahoma, 'Noto Sans Arabic', 'Noto Sans', Arial, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar {
            display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; justify-content: center;
            padding: 1rem; font-size: 0.9rem;
        }
        .toolbar a, .toolbar button {
            border: 1px solid #0f6b5c; border-radius: 0.5rem; padding: 0.4rem 0.9rem; color: #0f6b5c;
            background: #fff; text-decoration: none; font: inherit; cursor: pointer;
        }
        .toolbar a[aria-current="true"], .toolbar button { background: #0f6b5c; color: #fff; }
        .sheet {
            width: 297mm; height: 210mm; margin: 0 auto 2rem; background: #fff; position: relative; overflow: hidden;
            padding: 14mm; box-shadow: 0 2px 16px rgba(0, 0, 0, 0.12);
        }
        .frame {
            height: 100%; border: 3px double #0f6b5c; border-radius: 6mm; padding: 10mm 16mm;
            display: flex; flex-direction: column; align-items: center; text-align: center; gap: 4mm;
        }
        .logo { height: 24mm; width: auto; }
        .brand { font-size: 11pt; color: #4b5a61; margin: 0; }
        .heading { font-size: 30pt; font-weight: 700; color: #0f6b5c; margin: 2mm 0 0; }
        .awarded { font-size: 13pt; margin: 0; color: #4b5a61; }
        .holder { font-size: 26pt; font-weight: 700; margin: 0; border-block-end: 1px solid #c9b98f; padding-block-end: 2mm; }
        .title { font-size: 16pt; font-weight: 600; margin: 0; max-width: 220mm; }
        .details { font-size: 11.5pt; margin: 0; color: #364349; }
        .footer {
            margin-block-start: auto; width: 100%; display: flex; align-items: flex-end; justify-content: space-between;
            gap: 8mm; text-align: start;
        }
        .footer .meta { font-size: 10pt; color: #4b5a61; display: flex; flex-direction: column; gap: 1.5mm; }
        .footer .code { font-family: ui-monospace, 'Cascadia Mono', Consolas, monospace; font-size: 12pt; color: #1f2a30; direction: ltr; unicode-bidi: isolate; }
        .footer .url { direction: ltr; unicode-bidi: isolate; word-break: break-all; }
        .qr svg { width: 34mm; height: 34mm; display: block; }
        .revoked {
            position: absolute; inset-block-start: 40%; inset-inline: 0; text-align: center; font-size: 40pt;
            font-weight: 800; color: rgba(185, 28, 28, 0.35); transform: rotate(-12deg); pointer-events: none;
        }
        @media print {
            html, body { background: #fff; }
            .toolbar { display: none; }
            .sheet { margin: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <nav class="toolbar" aria-label="{{ __('certificates.print.language') }}">
        @foreach ($locales as $option)
            <a href="{{ request()->fullUrlWithQuery(['lang' => $option->value]) }}" lang="{{ $option->value }}" hreflang="{{ $option->value }}" @if ($option === $locale) aria-current="true" @endif>{{ $option->nativeName() }}</a>
        @endforeach
        <button type="button" onclick="window.print()">{{ __('certificates.print.print') }}</button>
    </nav>

    <main class="sheet" data-certificate="{{ $certificate->uuid }}">
        @if ($certificate->isRevoked())
            <div class="revoked" role="status">{{ __('certificates.print.revoked') }}</div>
        @endif
        <div class="frame">
            <img class="logo" src="{{ $logoUrl }}" alt="{{ $brandName }}">
            <p class="brand">{{ $brandName }}@if ($institution) · {{ $institution }}@endif</p>
            <h1 class="heading">{{ __('certificates.print.heading') }}</h1>
            <p class="awarded">{{ __('certificates.print.awarded_to') }}</p>
            <p class="holder">{{ $certificate->holder_name }}</p>
            <p class="title">{{ $title }}</p>
            <p class="details">{{ __('certificates.print.sentences.'.$certificate->type->value) }}</p>
            @if ($hours !== null)
                <p class="details">{{ __('certificates.print.hours', ['hours' => $hours]) }}</p>
            @endif
            <p class="details">{{ __('certificates.print.issued_on', ['date' => $issuedOn]) }}</p>

            <div class="footer">
                <div class="meta">
                    <span>{{ __('certificates.print.verify_hint') }}</span>
                    <span class="code">{{ $certificate->code }}</span>
                    <span class="url">{{ $verifyUrl }}</span>
                </div>
                <div class="qr" role="img" aria-label="{{ __('certificates.print.qr_label') }}">{!! $qrSvg !!}</div>
            </div>
        </div>
    </main>
</body>
</html>
