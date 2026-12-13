<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facture {{ $order->order_number }}</title>
    <style>
        @if(empty($isPdf))
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
        @endif

        @page {
            size: A4 portrait;
            margin: 8mm 10mm;
        }

        :root {
            --primary: #1a1a2e;
            --accent: #f4791e;
            --accent2: #f48c06;
            --light: #f8f9fa;
            --border: #dee2e6;
            --text: #212529;
            --muted: #6c757d;
            --white: #ffffff;
            --cream: #f4efe4;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: {{ !empty($isPdf) ? "'DejaVu Sans', Helvetica, Arial, sans-serif" : "'Inter', 'Segoe UI', Arial, sans-serif" }};
            background: {{ !empty($isPdf) ? '#ffffff' : '#f0f2f5' }};
            color: #212529;
            font-size: {{ !empty($isPdf) ? '11.5px' : '12.5px' }};
            line-height: 1.45;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* ── Print / PDF action bar (screen only) ── */
        .print-button-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            padding: 12px 24px;
            background: #1a1a2e;
        }
        .bar-left {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .bar-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .mode-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .2px;
        }
        .mode-pill-client {
            background: rgba(25, 135, 84, .18);
            color: #6ee7b7;
            border: 1px solid rgba(110, 231, 183, .35);
        }
        .mode-pill-archive {
            background: rgba(244, 121, 30, .2);
            color: #fdba74;
            border: 1px solid rgba(253, 186, 116, .35);
        }
        .btn-switch, .btn-print, .btn-download {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 16px;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            letter-spacing: .2px;
            transition: background .2s;
            text-decoration: none;
            white-space: nowrap;
        }
        .btn-switch { background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.22); font-size: 12px; padding: 6px 12px; }
        .btn-switch:hover { background: rgba(255,255,255,.22); }
        .btn-print { background: #f4791e; }
        .btn-print:hover { background: #f48c06; }
        .btn-download { background: #198754; }
        .btn-download:hover { background: #157347; }

        /* ── Single-Page A4 Wrapper ── */
        .page {
            width: 100%;
            max-width: {{ !empty($isPdf) ? '100%' : '800px' }};
            margin: {{ !empty($isPdf) ? '0' : '18px auto' }};
            background: #ffffff;
            box-shadow: {{ !empty($isPdf) ? 'none' : '0 4px 24px rgba(0,0,0,.10)' }};
            border-radius: {{ !empty($isPdf) ? '0' : '6px' }};
            overflow: hidden;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        /* ── TOP HEADER (table layout for 100% browser + DomPDF compatibility) ── */
        .inv-header {
            display: table;
            width: 100%;
            table-layout: fixed;
            padding: {{ !empty($isPdf) ? '6px 10px 8px' : '22px 32px 6px' }};
        }
        .inv-header-left {
            display: table-cell;
            vertical-align: top;
            width: 60%;
            padding-right: 12px;
        }
        .inv-header-right {
            display: table-cell;
            vertical-align: top;
            width: 40%;
            text-align: right;
            padding-top: 4px;
        }
        .mobinardo-logo {
            height: {{ !empty($isPdf) ? '44px' : '50px' }};
            max-width: 220px;
            width: auto;
            object-fit: contain;
            display: block;
            margin-bottom: 8px;
        }
        .company-block {
            font-size: {{ !empty($isPdf) ? '10.5px' : '11.5px' }};
            color: #212529;
            line-height: 1.5;
        }
        .company-block .company-name {
            font-weight: 800;
            font-size: {{ !empty($isPdf) ? '12px' : '13px' }};
            letter-spacing: .3px;
            margin-bottom: 1px;
        }
        .inv-header-right .facture-title {
            font-size: {{ !empty($isPdf) ? '17px' : '20px' }};
            font-weight: 700;
            color: #212529;
            line-height: 1.25;
        }
        .inv-header-right .facture-title b { font-weight: 800; }
        .inv-header-right .facture-date {
            margin-top: 5px;
            font-size: {{ !empty($isPdf) ? '10.5px' : '12px' }};
            color: #495057;
            font-weight: 500;
        }

        /* ── STATUS bar (archive screen only) ── */
        .status-bar {
            display: flex;
            justify-content: flex-end;
            padding: 4px 32px 0;
            gap: 8px;
            align-items: center;
            font-size: 11.5px;
            color: #6c757d;
        }
        .badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .5px;
        }
        .badge-pending   { background: #fff3cd; color: #92600a; border: 1px solid #ffc107; }
        .badge-validated { background: #d1fae5; color: #065f46; border: 1px solid #34d399; }
        .badge-rejected  { background: #fee2e2; color: #991b1b; border: 1px solid #f87171; }

        /* ── BODY ── */
        .invoice-body {
            padding: {{ !empty($isPdf) ? '10px 10px 12px' : '16px 32px 18px' }};
        }

        /* ── Client box (table layout for DomPDF + web) ── */
        .client-row {
            display: table;
            width: 100%;
            table-layout: fixed;
            border-bottom: 2px solid #212529;
            padding-bottom: 12px;
            margin-bottom: 16px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .client-box-left {
            display: table-cell;
            vertical-align: middle;
            background: #f4efe4;
            width: 38%;
            padding: 12px 16px;
            font-weight: 700;
            font-size: {{ !empty($isPdf) ? '11.5px' : '12.5px' }};
        }
        .client-box-right {
            display: table-cell;
            vertical-align: middle;
            padding: 10px 0 10px 18px;
            font-size: {{ !empty($isPdf) ? '11.5px' : '12.5px' }};
            line-height: 1.75;
        }
        .client-box-right.client-simple {
            padding: 8px 12px;
            background: #f9f7f2;
            border-left: 3px solid #f4791e;
        }
        .client-box-right strong { font-weight: 700; }

        /* ── Items table ── */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 0;
            font-size: {{ !empty($isPdf) ? '11px' : '12.5px' }};
        }
        .items-table thead tr {
            background: #f4791e;
            color: #212529;
        }
        .items-table th {
            padding: {{ !empty($isPdf) ? '8px 8px' : '10px 10px' }};
            font-weight: 700;
            font-size: {{ !empty($isPdf) ? '10.5px' : '11.5px' }};
            text-decoration: underline;
            border: 1px solid #212529;
        }
        .items-table td {
            padding: {{ !empty($isPdf) ? '9px 8px' : '11px 10px' }};
            border: 1px solid #212529;
            vertical-align: top;
            background: #f4efe4;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .col-desig { width: 46%; text-align: left; }
        .col-qty   { width: 8%;  text-align: center; }
        .col-tva   { width: 10%; text-align: center; }
        .col-pu    { width: 18%; text-align: right; }
        .col-ttc   { width: 18%; text-align: right; }

        .item-designation { font-weight: 700; font-size: {{ !empty($isPdf) ? '11.5px' : '12.5px' }}; }
        .item-designation .sub-line { font-weight: 400; font-size: {{ !empty($isPdf) ? '10.5px' : '12px' }}; margin-top: 2px; }
        .item-designation .sub-line strong { font-weight: 700; }

        /* ── Totals section ── */
        .totals-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: {{ !empty($isPdf) ? '11.5px' : '12.5px' }};
            margin-top: 0;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .totals-table td {
            padding: {{ !empty($isPdf) ? '7px 10px' : '9px 12px' }};
            border: 1px solid #212529;
            border-top: none;
        }
        .totals-table .label-col {
            font-weight: 700;
            width: 64%;
            background: #ffffff;
        }
        .totals-table .val-col {
            width: 36%;
            text-align: right;
            background: #f4efe4;
            font-weight: 600;
            white-space: nowrap;
        }
        .totals-table .total-ttc .label-col {
            font-weight: 800;
            text-decoration: underline;
        }
        .totals-table .total-ttc .val-col {
            font-weight: 800;
            font-size: {{ !empty($isPdf) ? '12.5px' : '13.5px' }};
        }

        /* ── Notes / Amount in words ── */
        .notes-section {
            margin-top: 12px;
            border-left: 3px solid #f4791e;
            padding: 8px 12px;
            background: #fffbf5;
            border-radius: 0 6px 6px 0;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .notes-section .notes-label {
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .8px;
            color: #f4791e;
            margin-bottom: 2px;
        }
        .notes-section p { font-size: {{ !empty($isPdf) ? '11px' : '12px' }}; color: #212529; }

        /* ── Electronic Signature (archive only) ── */
        .validation-zone {
            margin-top: 16px;
            text-align: right;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .sig-section {
            display: inline-block;
            text-align: right;
            max-width: 100%;
        }
        .sig-section-title {
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: #6c757d;
            margin-bottom: 6px;
        }
        .sig-section-accent {
            display: inline-block;
            width: 14px;
            height: 2px;
            background: #f4791e;
            vertical-align: middle;
            margin-right: 5px;
        }
        .sig-canvas-wrap {
            border: 1.5px dashed #ced4da;
            border-radius: 8px;
            background: #f8f9fa;
            position: relative;
            display: inline-block;
            max-width: 100%;
        }
        .sig-canvas-wrap canvas {
            display: block;
            border-radius: 8px;
            cursor: crosshair;
            max-width: 100%;
            height: auto;
        }
        .sig-canvas-placeholder {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
            font-size: 11.5px;
            color: #adb5bd;
            font-style: italic;
        }
        .sig-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-top: 6px;
        }
        .btn-sig-clear {
            padding: 6px 14px;
            border: 1.5px solid #dee2e6;
            background: #fff;
            border-radius: 6px;
            font-size: 11.5px;
            cursor: pointer;
            color: #6c757d;
        }
        .btn-sig-validate {
            padding: 6px 16px;
            background: #1a1a2e;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-sig-validate:hover { background: #f4791e; }
        .btn-sig-validate:disabled { opacity: .6; cursor: not-allowed; }
        .sig-saved-wrap { text-align: right; }
        .sig-verified-badge {
            display: inline-block;
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
            border-radius: 20px;
            padding: 3px 10px;
            font-size: 10px;
            font-weight: 700;
            margin-bottom: 6px;
        }
        .sig-saved-img {
            display: inline-block;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            max-width: 220px;
            max-height: 68px;
            background: #fff;
        }
        .sig-meta {
            font-size: 9.5px;
            color: #6c757d;
            margin-top: 3px;
        }
        #sigMsg {
            font-size: 11.5px;
            margin-top: 6px;
            padding: 5px 10px;
            border-radius: 4px;
            display: none;
        }

        /* ── Stamp & Signature zone (simple client invoice) ── */
        .stamp-sig-zone {
            display: table;
            width: 100%;
            margin-top: {{ !empty($isPdf) ? '28px' : '32px' }};
            margin-bottom: {{ !empty($isPdf) ? '14px' : '18px' }};
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .stamp-sig-spacer {
            display: table-cell;
            width: 55%;
        }
        .stamp-sig-box {
            display: table-cell;
            width: 45%;
            vertical-align: top;
            text-align: center;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            padding: 10px 14px;
            height: {{ !empty($isPdf) ? '125px' : '135px' }};
            background: #ffffff;
        }
        .stamp-sig-title {
            font-size: {{ !empty($isPdf) ? '10.5px' : '11.5px' }};
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #475569;
            padding-bottom: 6px;
            border-bottom: 1px solid #e2e8f0;
        }

        /* ── Footer ── */
        .invoice-footer {
            margin-top: {{ !empty($isPdf) ? '20px' : '24px' }};
            padding: 12px 24px 16px;
            border-top: 1px solid #e9ecef;
            text-align: center;
            font-size: {{ !empty($isPdf) ? '9.5px' : '10.5px' }};
            color: #212529;
            line-height: 1.6;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .invoice-footer .footer-line2 { color: #6c757d; }

        /* ── MOBILE RESPONSIVE (fits 1 single compact page with 0 horizontal overflow) ── */
        @media screen and (max-width: 768px) {
            body {
                background: #ffffff;
                font-size: 11px;
                line-height: 1.38;
            }
            .print-button-bar {
                padding: 10px 12px;
                gap: 8px;
            }
            .bar-left, .bar-right {
                width: 100%;
                justify-content: space-between;
            }
            .btn-print, .btn-download {
                flex: 1 1 45%;
                padding: 8px 10px;
                font-size: 12px;
            }
            .page {
                margin: 0;
                border-radius: 0;
                box-shadow: none;
                max-width: 100%;
            }
            .inv-header {
                padding: 14px 12px 6px;
            }
            .inv-header-left { width: 58%; padding-right: 8px; }
            .inv-header-right { width: 42%; padding-top: 2px; }
            .mobinardo-logo {
                height: 34px;
                margin-bottom: 6px;
            }
            .company-block {
                font-size: 9.5px;
                line-height: 1.4;
            }
            .company-block .company-name { font-size: 11px; }
            .inv-header-right .facture-title { font-size: 14px; }
            .inv-header-right .facture-date { font-size: 10px; margin-top: 3px; }

            .status-bar { padding: 4px 12px 0; font-size: 10.5px; }
            .invoice-body { padding: 10px 12px 12px; }

            .client-row {
                padding-bottom: 8px;
                margin-bottom: 12px;
            }
            .client-box-left {
                width: 34%;
                padding: 8px 8px;
                font-size: 10.5px;
            }
            .client-box-right {
                padding: 6px 0 6px 10px;
                font-size: 10.5px;
                line-height: 1.55;
            }

            .items-table { font-size: 10px; }
            .items-table th {
                padding: 7px 4px;
                font-size: 9.5px;
            }
            .items-table td {
                padding: 7px 4px;
            }
            .col-desig { width: 42%; }
            .col-qty   { width: 8%; }
            .col-tva   { width: 10%; }
            .col-pu    { width: 20%; }
            .col-ttc   { width: 20%; }

            .item-designation { font-size: 10.5px; }
            .item-designation .sub-line { font-size: 9.5px; }

            .totals-table { font-size: 10.5px; }
            .totals-table td { padding: 7px 8px; }
            .totals-table .label-col { width: 60%; }
            .totals-table .val-col { width: 40%; }
            .totals-table .total-ttc .val-col { font-size: 11.5px; }

            .notes-section {
                margin-top: 10px;
                padding: 7px 10px;
            }
            .notes-section .notes-label { font-size: 8.5px; }
            .notes-section p { font-size: 10.5px; }

            .validation-zone { margin-top: 12px; }
            .sig-saved-img { max-width: 170px; max-height: 55px; }
            .stamp-sig-zone { margin-top: 18px; margin-bottom: 8px; }
            .stamp-sig-spacer { width: 42%; }
            .stamp-sig-box { width: 58%; height: 95px; padding: 8px 10px; }
            .stamp-sig-title { font-size: 9.5px; }

            .invoice-footer {
                margin-top: 14px;
                padding: 10px 12px 14px;
                font-size: 9px;
                line-height: 1.5;
            }
        }

        /* ── PRINT styles (strictly 1 single A4 page on both desktop & mobile browsers) ── */
        @media print {
            html, body {
                background: #ffffff !important;
                font-size: 11px !important;
                line-height: 1.38 !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .no-print { display: none !important; }
            .status-bar { display: none !important; }
            .page {
                max-width: 100% !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .inv-header { padding: 6px 10px 6px !important; }
            .mobinardo-logo { height: 42px !important; margin-bottom: 6px !important; }
            .company-block { font-size: 10px !important; line-height: 1.45 !important; }
            .inv-header-right .facture-title { font-size: 17px !important; }
            .invoice-body { padding: 10px 10px 8px !important; }
            .client-row { padding-bottom: 8px !important; margin-bottom: 12px !important; }
            .client-box-left {
                padding: 10px 12px !important;
                font-size: 11px !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .client-box-right { padding: 8px 0 8px 14px !important; font-size: 11px !important; line-height: 1.6 !important; }
            .items-table { font-size: 10.5px !important; }
            .items-table thead tr {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .items-table th { padding: 7px 8px !important; font-size: 10px !important; }
            .items-table td {
                padding: 8px 8px !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .totals-table { font-size: 11px !important; }
            .totals-table td { padding: 6px 10px !important; }
            .totals-table .val-col {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .notes-section { margin-top: 10px !important; padding: 6px 10px !important; }
            .validation-zone { margin-top: 12px !important; }
            .sig-saved-img { max-height: 60px !important; }
            .stamp-sig-zone { margin-top: 26px !important; margin-bottom: 12px !important; }
            .stamp-sig-box { height: 125px !important; }
            .invoice-footer {
                margin-top: 16px !important;
                padding: 10px 10px 6px !important;
                font-size: 9.5px !important;
            }
        }
    </style>
</head>
<body>
<?php
    /* ── Helper: number to French words ── */
    if (!function_exists('invIntToFr')) {
        function invIntToFr($n) {
            $ones = ['', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf',
                     'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf'];
            $tens = ['', '', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante', 'soixante', 'quatre-vingt', 'quatre-vingt'];
            if ($n < 20) return $ones[$n];
            if ($n < 70)  { $t=$tens[intval($n/10)]; $o=$n%10; return $t.($o?'-'.$ones[$o]:''); }
            if ($n < 80)  { $o=$n-60; return 'soixante-'.($ones[$o]??''); }
            if ($n < 100) { $o=$n-80; return 'quatre-vingt'.($o?'-'.$ones[$o]:'s'); }
            $c=intval($n/100); $r=$n%100;
            $cp=($c==1?'cent':$ones[$c].' cent').($r==0&&$c>1?'s':'');
            return $cp.($r?' '.invIntToFr($r):'');
        }
    }
    if (!function_exists('numberToFrench')) {
        function numberToFrench($number, $currency = 'MAD') {
            $number   = round(floatval($number), 2);
            $intPart  = intval($number);
            $decPart  = round(($number - $intPart) * 100);
            $millions = intval($intPart / 1000000);
            $thousands= intval(($intPart % 1000000) / 1000);
            $rest     = $intPart % 1000;
            $words = '';
            if ($millions)  $words .= invIntToFr($millions).' million'.($millions>1?'s':'').' ';
            if ($thousands) $words .= ($thousands==1?'mille':invIntToFr($thousands).' mille').' ';
            if ($rest)      $words .= invIntToFr($rest);
            $words = trim($words) ?: 'zéro';
            return ucfirst($words).' '.strtolower($currency).($decPart?' et '.invIntToFr($decPart).' centimes':'');
        }
    }

    $isPdf       = !empty($isPdf);
    $isSimple    = isset($isSimple) ? (bool) $isSimple : request()->boolean('simple');

    $logo         = \App\Models\Utility::get_file('uploads/logo');
    $company_logo = \App\Models\Utility::GetLogo();
    $logoFileName = !empty($company_logo) ? $company_logo : 'logo-dark.png';
    $logoSrc      = $logo . '/' . $logoFileName . '?timestamp=' . time();

    // For DomPDF: embed logo as base64 from local disk if available so PDF always renders fast & reliably
    if ($isPdf) {
        $candidatePaths = [
            public_path('storage/uploads/logo/' . $logoFileName),
            storage_path('uploads/logo/' . $logoFileName),
            public_path('uploads/logo/' . $logoFileName),
            base_path('storage/uploads/logo/' . $logoFileName),
        ];
        foreach ($candidatePaths as $cp) {
            if (is_file($cp) && is_readable($cp)) {
                $ext = strtolower(pathinfo($cp, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'gif'         => 'image/gif',
                    'webp'        => 'image/webp',
                    'svg'         => 'image/svg+xml',
                    default       => 'image/png',
                };
                $logoSrc = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($cp));
                break;
            }
        }
    }

    $cur         = $store->currency ?? 'MAD';
    $storeName   = $store->name ?? 'MOBI-NARDO';
    $storeAddr   = $store->address ?? 'RDC LOT N° 816 LOTISSEMENT MAYSSANE OULAD SALEH';
    $storeCity   = $store->city ?? 'NOUACEUR - CASABLANCA';
    $storePhone  = $store->whatsapp_number ?? '+212 664 35 13 12';
    $storeEmail  = 'contact@mobi-nardo.com';

    /* Legal / registration numbers shown in the footer */
    $storeIF       = '60220807';
    $storePatente  = '72000550';
    $storeRC       = '611061';
    $storeICE      = '00340264500001';
    $storeFooterTel= '0664.35.13.12';

    /* ── TVA (20%) & HT / TTC Calculation ──
     * Selling prices entered in POS / Excel are TTC (20% VAT included).
     * Only if an order explicitly saved TVA > 0 AND total_price == itemsSum * (1 + tva/100)
     * do we treat item prices as HT.
     */
    $rawTva      = floatval($order->tva ?? 0);
    $tvaRate     = $rawTva > 0 ? $rawTva : 20.0;
    $itemsSum    = floatval($order->items->sum('price'));
    $discount    = floatval($order->discount ?? 0);
    $storedTotal = floatval($order->total_price ?? 0);

    $pricesAreHT = ($rawTva > 0) && ($itemsSum > 0) && (abs($storedTotal - ($itemsSum * (1 + $rawTva / 100))) < 1.0);

    if ($pricesAreHT) {
        $htNet     = max(0, round($itemsSum - $discount, 2));
        $tvaAmount = round($htNet * $tvaRate / 100, 2);
        $totalTTC  = round($htNet + $tvaAmount, 2);
    } else {
        $totalTTC  = max(0, round($itemsSum - $discount, 2));
        $htNet     = round($totalTTC / (1 + $tvaRate / 100), 2);
        $tvaAmount = round($totalTTC - $htNet, 2);
    }

    $amountWords = numberToFrench($totalTTC, $cur);
    $invoiceDate = $order->created_at ? $order->created_at->format('d/m/Y') : now()->format('d/m/Y');
    $tvaLabel    = rtrim(rtrim(number_format($tvaRate, 2, ',', ''), '0'), ',');
?>

    @if(!$isPdf)
    <!-- Top Print / PDF / Mode Bar (screen only) -->
    <div class="print-button-bar no-print">
        <div class="bar-left">
            @if($isSimple)
                <span class="mode-pill mode-pill-client">Version Client (Simple)</span>
                <a class="btn-switch" href="{{ route('chassis-orders.invoice', $order->id) }}">Voir version Archivage</a>
            @else
                <span class="mode-pill mode-pill-archive">Version Archivage</span>
                <a class="btn-switch" href="{{ route('chassis-orders.invoice', ['id' => $order->id, 'simple' => 1]) }}">Voir version Client</a>
            @endif
        </div>
        <div class="bar-right">
            <a class="btn-download" href="{{ route('chassis-orders.invoice-pdf', ['id' => $order->id, 'simple' => $isSimple ? 1 : null]) }}">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
                Télécharger PDF
            </a>
            <button class="btn-print" onclick="window.print()">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6z"/></svg>
                Imprimer
            </button>
        </div>
    </div>
    @endif

    <div class="page">

        <!-- ── TOP HEADER ── -->
        <div class="inv-header">
            <div class="inv-header-left">
                <img src="{{ $logoSrc }}" alt="{{ $storeName }}" class="mobinardo-logo">
                <div class="company-block">
                    <div class="company-name">{{ strtoupper($storeName) }}</div>
                    @if($storeAddr)<div>{{ $storeAddr }}</div>@endif
                    @if($storeCity)<div>{{ $storeCity }}</div>@endif
                    @if($storePhone)<div>{{ $storePhone }}</div>@endif
                    @if($storeEmail)<div>{{ $storeEmail }}</div>@endif
                </div>
            </div>
            <div class="inv-header-right">
                <div class="facture-title">Facture N° : <b>{{ $order->order_number }}</b></div>
                <div class="facture-date">Date : <strong>{{ $invoiceDate }}</strong></div>
            </div>
        </div>

        @if(!$isSimple && !$isPdf)
        <!-- ── STATUS bar (archive screen only) ── -->
        <div class="status-bar no-print">
            <span>Statut :</span>
            @if($order->status == 'pending')
                <span class="badge badge-pending">En attente</span>
            @elseif($order->status == 'validated')
                <span class="badge badge-validated">Validée</span>
            @else
                <span class="badge badge-rejected">Rejetée</span>
            @endif
        </div>
        @endif

        <!-- ── BODY ── -->
        <div class="invoice-body">

            <!-- Client box -->
            <div class="client-row">
                @if(!$isSimple)
                <div class="client-box-left">Facture à l'attention de :</div>
                @endif
                <div class="client-box-right {{ $isSimple ? 'client-simple' : '' }}">
                    <div><strong>Nom du client :</strong> {{ $order->customer_name ?: '—' }}</div>
                    @if($order->doc_type || $order->doc_number)
                    <div><strong>{{ $order->doc_type ?: 'CIN' }} :</strong> {{ $order->doc_number ?: '—' }}</div>
                    @endif
                    @if($order->customer_phone)
                    <div><strong>Téléphone :</strong> {{ $order->customer_phone }}</div>
                    @endif
                </div>
            </div>

            <!-- Items table -->
            <table class="items-table">
                <thead>
                    <tr>
                        <th class="col-desig">Désignation</th>
                        <th class="col-qty">Qté</th>
                        <th class="col-tva">TVA</th>
                        <th class="col-pu">Prix U. HT</th>
                        <th class="col-ttc">Montant TTC</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $i => $item)
                    <?php
                        if ($pricesAreHT) {
                            $itemHT  = round(floatval($item->price), 2);
                            $itemTTC = round($itemHT * (1 + $tvaRate / 100), 2);
                        } else {
                            $itemTTC = round(floatval($item->price), 2);
                            $itemHT  = round($itemTTC / (1 + $tvaRate / 100), 2);
                        }
                    ?>
                    <tr>
                        <td class="col-desig">
                            <div class="item-designation">{{ trim(($item->brand_name ?? '') . ' ' . ($item->model_name ?? '')) ?: ($item->family_name ?? 'Moto') }}</div>
                            @if($item->chassis_number)
                            <div class="sub-line"><strong>N°chassis :</strong> {{ $item->chassis_number }}</div>
                            @endif
                            @if($item->family_name)
                            <div class="sub-line"><strong>Couleur / Famille :</strong> {{ $item->family_name }}</div>
                            @endif
                        </td>
                        <td class="col-qty">1</td>
                        <td class="col-tva">{{ $tvaLabel }}%</td>
                        <td class="col-pu">{{ number_format($itemHT, 2, ',', ' ') }}</td>
                        <td class="col-ttc">{{ number_format($itemTTC, 2, ',', ' ') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>

            <!-- Totals -->
            <table class="totals-table">
                <tr>
                    <td class="label-col">TOTAL HT</td>
                    <td class="val-col">{{ number_format($htNet, 2, ',', ' ') }}</td>
                </tr>
                @if($discount > 0)
                <tr>
                    <td class="label-col">Remise</td>
                    <td class="val-col" style="color:#dc3545;">− {{ number_format($discount, 2, ',', ' ') }}</td>
                </tr>
                @endif
                <tr>
                    <td class="label-col">TVA ({{ $tvaLabel }}%)</td>
                    <td class="val-col">{{ number_format($tvaAmount, 2, ',', ' ') }}</td>
                </tr>
                <tr class="total-ttc">
                    <td class="label-col">Montant TTC</td>
                    <td class="val-col">{{ number_format($totalTTC, 2, ',', ' ') }}</td>
                </tr>
            </table>

            @if(!$isSimple)
            <!-- Amount in words (archive) -->
            <div class="notes-section">
                <div class="notes-label">Arrêtée la présente facture à la somme de</div>
                <p>{{ $amountWords }}</p>
            </div>

            @if($order->notes)
            <div class="notes-section" style="margin-top:8px;">
                <div class="notes-label">Notes</div>
                <p>{{ $order->notes }}</p>
            </div>
            @endif

            @if(!empty($order->comment))
            <div class="notes-section" style="margin-top:8px;border-left-color:#0ea5e9;background:#f0f9ff;">
                <div class="notes-label" style="color:#0ea5e9;">Commentaire</div>
                <p>{{ $order->comment }}</p>
            </div>
            @endif

            <!-- Electronic signature (archive) -->
            <div class="validation-zone">
                <div class="sig-section">
                    <div class="sig-section-title">
                        <span class="sig-section-accent"></span>Signature électronique de validation
                    </div>

                    @if($order->signature)
                        <div class="sig-saved-wrap">
                            <div class="sig-verified-badge">&#10003; Facture validée et signée</div>
                            <div><img src="{{ $order->signature }}" alt="Signature" class="sig-saved-img"></div>
                            <div class="sig-meta">
                                Signé le {{ $order->signed_at ? $order->signed_at->format('d/m/Y à H:i') : '' }}
                                @if($order->signer) &nbsp;&bull;&nbsp; {{ $order->signer->name }} @endif
                            </div>
                        </div>
                    @elseif(!$isPdf)
                        @auth
                            @if(in_array(Auth::user()->type, ['Owner', 'admin', 'super admin'], true))
                            <div class="sig-canvas-wrap no-print" id="sigWrap">
                                <canvas id="sigCanvas" width="280" height="96"></canvas>
                                <div class="sig-canvas-placeholder" id="sigPlaceholder">Dessinez votre signature ici</div>
                            </div>
                            <div class="sig-actions no-print">
                                <button class="btn-sig-clear" onclick="clearSig()">&#8635; Effacer</button>
                                <button class="btn-sig-validate" id="btnValidate" onclick="saveSig()">
                                    &#10003; Valider &amp; Signer
                                </button>
                            </div>
                            <div id="sigMsg"></div>
                            @else
                                <div class="no-print" style="color:#6c757d;font-size:11px;font-style:italic;">Seul un admin peut signer cette facture.</div>
                            @endif
                        @else
                            <div class="no-print" style="color:#6c757d;font-size:11px;font-style:italic;">Connectez-vous en tant qu'admin pour signer.</div>
                        @endauth
                    @endif
                </div>
            </div>
            @else
            <!-- Cachet & Signature space (client simple invoice) -->
            <div class="stamp-sig-zone">
                <div class="stamp-sig-spacer"></div>
                <div class="stamp-sig-box">
                    <div class="stamp-sig-title">Cachet &amp; Signature</div>
                </div>
            </div>
            @endif

        </div><!-- /invoice-body -->

        <!-- ── FOOTER ── -->
        <div class="invoice-footer">
            <div>{{ $storeAddr }}@if($storeCity) {{ $storeCity }}@endif</div>
            <div class="footer-line2">IF :{{ $storeIF }} Patente :{{ $storePatente }} RC :{{ $storeRC }} ICE :{{ $storeICE }} TEL :{{ $storeFooterTel }}</div>
        </div>
    </div><!-- /page -->

@auth
@if(!$isPdf && !$isSimple)
<script>
(function() {
    const canvas = document.getElementById('sigCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const placeholder = document.getElementById('sigPlaceholder');
    let drawing = false;
    let hasDrawn = false;

    ctx.strokeStyle = '#1a1a2e';
    ctx.lineWidth   = 2;
    ctx.lineCap     = 'round';
    ctx.lineJoin    = 'round';

    function getPos(e) {
        const rect = canvas.getBoundingClientRect();
        const src  = e.touches ? e.touches[0] : e;
        const scaleX = canvas.width / rect.width;
        const scaleY = canvas.height / rect.height;
        return { x: (src.clientX - rect.left) * scaleX, y: (src.clientY - rect.top) * scaleY };
    }

    function startDraw(e) {
        drawing = true;
        hasDrawn = true;
        if (placeholder) placeholder.style.display = 'none';
        ctx.beginPath();
        const p = getPos(e);
        ctx.moveTo(p.x, p.y);
        e.preventDefault();
    }
    function draw(e) {
        if (!drawing) return;
        const p = getPos(e);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
        e.preventDefault();
    }
    function stopDraw() { drawing = false; }

    canvas.addEventListener('mousedown',  startDraw);
    canvas.addEventListener('mousemove',  draw);
    canvas.addEventListener('mouseup',    stopDraw);
    canvas.addEventListener('mouseleave', stopDraw);
    canvas.addEventListener('touchstart', startDraw, { passive: false });
    canvas.addEventListener('touchmove',  draw,      { passive: false });
    canvas.addEventListener('touchend',   stopDraw);

    window.clearSig = function() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        hasDrawn = false;
        if (placeholder) placeholder.style.display = 'flex';
    };

    window.saveSig = function() {
        if (!hasDrawn) {
            alert('Veuillez dessiner votre signature avant de valider.');
            return;
        }
        const btn = document.getElementById('btnValidate');
        btn.disabled = true;
        btn.textContent = 'Validation en cours…';

        const sigData = canvas.toDataURL('image/png');

        fetch('{{ route("chassis-orders.sign", $order->id) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN':  '{{ csrf_token() }}'
            },
            body: JSON.stringify({ signature: sigData })
        })
        .then(r => r.json())
        .then(data => {
            const msg = document.getElementById('sigMsg');
            if (data.success) {
                msg.style.display = 'block';
                msg.style.background = '#d1fae5';
                msg.style.color = '#065f46';
                msg.innerHTML = '✓ Facture validée et signée par ' + data.signer + ' le ' + data.signed_at;
                setTimeout(() => window.location.reload(), 1400);
            } else {
                btn.disabled = false;
                btn.textContent = '✓ Valider & Signer';
                msg.style.display = 'block';
                msg.style.background = '#fee2e2';
                msg.style.color = '#991b1b';
                msg.textContent = 'Erreur lors de la validation.';
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.textContent = '✓ Valider & Signer';
        });
    };
})();
</script>
@endif
@endauth

</body>
</html>
