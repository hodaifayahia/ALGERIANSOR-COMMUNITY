{{--
    Printable quick-start sheet of a role guide (Phase 11 contract §8.2, ADR-131): standalone A4 portrait page without
    Vite or any third-party request (system fonts only), language switch ar/fr/en, QR code to the full guide, noindex.
    "PDF" is the browser's "Save as PDF".
--}}
<!doctype html>
<html lang="{{ $locale->value }}" dir="{{ $locale->direction() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }}</title>
    <style>
        @page { size: A4; margin: 14mm; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #f4f1ea; color: #1f2a30; }
        body {
            font-family: 'IBM Plex Sans Arabic', 'Segoe UI', Tahoma, 'Noto Sans Arabic', 'Noto Sans', Arial, sans-serif;
            font-size: 11pt; line-height: 1.55;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar {
            display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; justify-content: center;
            padding: 1rem; font-size: 0.9rem;
        }
        .toolbar a, .toolbar button {
            border: 1px solid #0e7c86; border-radius: 0.5rem; padding: 0.4rem 0.9rem; color: #0e7c86;
            background: #fff; text-decoration: none; font: inherit; cursor: pointer;
        }
        .toolbar a[aria-current="true"], .toolbar button { background: #0e7c86; color: #fff; }
        .sheet {
            width: 210mm; min-height: 297mm; margin: 0 auto 2rem; background: #fff; padding: 14mm;
            display: flex; flex-direction: column; gap: 5mm; box-shadow: 0 2px 16px rgba(0, 0, 0, 0.12);
        }
        .header { display: flex; align-items: center; gap: 5mm; border-block-end: 2px solid #0e7c86; padding-block-end: 4mm; }
        .logo { height: 16mm; width: auto; }
        .header h1 { font-size: 18pt; margin: 0; color: #0e7c86; }
        .header p { margin: 1mm 0 0; color: #4b5a61; font-size: 10pt; }
        .content h2 { font-size: 13pt; margin: 4mm 0 1.5mm; color: #0e7c86; }
        .content h3 { font-size: 11.5pt; margin: 3mm 0 1mm; }
        .content p, .content ul, .content ol { margin: 0 0 2mm; }
        .content ul, .content ol { padding-inline-start: 6mm; }
        .content a { color: #0e7c86; }
        .qr-block {
            margin-block-start: auto; display: flex; align-items: center; gap: 6mm;
            border: 1px solid #d8d2c4; border-radius: 3mm; padding: 4mm;
        }
        .qr svg { width: 32mm; height: 32mm; display: block; }
        .qr-block strong { display: block; margin-block-end: 1mm; }
        .url { direction: ltr; unicode-bidi: isolate; word-break: break-all; font-size: 9.5pt; color: #364349; }
        .footer { display: flex; justify-content: space-between; gap: 4mm; font-size: 9pt; color: #4b5a61; }
        @media print {
            html, body { background: #fff; }
            .toolbar { display: none; }
            .sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <nav class="toolbar" aria-label="{{ __('help-ui.print.language') }}">
        @foreach ($switcher as $option)
            <a href="{{ $option['url'] }}" lang="{{ $option['locale']->value }}" hreflang="{{ $option['locale']->value }}" @if ($option['locale'] === $locale) aria-current="true" @endif>{{ $option['locale']->nativeName() }}</a>
        @endforeach
        <button type="button" onclick="window.print()">{{ __('help-ui.print.print_button') }}</button>
    </nav>

    <main class="sheet">
        <header class="header">
            <img class="logo" src="{{ $logoUrl }}" alt="{{ $brandName }}">
            <div>
                <h1>{{ $title }}</h1>
                <p>{{ $brandName }}</p>
            </div>
        </header>

        {{-- Sanitised server-side: raw HTML stripped and unsafe links dropped (HelpCentre). --}}
        <div class="content">{!! $html !!}</div>

        <section class="qr-block">
            <div class="qr" role="img" aria-label="{{ __('help-ui.print.scan') }}">{!! $qrSvg !!}</div>
            <div>
                <strong>{{ __('help-ui.print.scan') }}</strong>
                <span>{{ __('help-ui.print.full_guide') }}:</span>
                <div class="url">{{ $guideUrl }}</div>
            </div>
        </section>

        <footer class="footer">
            <span>{{ $brandName }}</span>
            <span>{{ __('help-ui.print.printed_on', ['date' => $printedOn]) }}</span>
        </footer>
    </main>
</body>
</html>
