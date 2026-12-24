<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? $reportBranding->name }}</title>
    <style>
        @page {
            margin: 18mm 16mm;
        }

        body {
            color: #111827;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 12px;
            line-height: 1.5;
            margin: 0;
        }

        .report-header {
            border-bottom: 1px solid #d1d5db;
            margin-bottom: 20px;
            padding-bottom: 12px;
        }

        .report-brand {
            border-collapse: collapse;
            width: 100%;
        }

        .report-brand td {
            padding: 0;
            vertical-align: middle;
        }

        .report-logo-cell {
            padding-right: 16px !important;
            width: 160px;
        }

        .report-logo {
            max-height: 72px;
            max-width: 160px;
        }

        .report-laboratory h1 {
            font-size: 20px;
            margin: 0 0 4px;
        }

        .report-laboratory p {
            margin: 2px 0;
        }

        .report-contact span + span::before {
            content: " · ";
        }

        .report-footer {
            border-top: 1px solid #d1d5db;
            margin-top: 28px;
            padding-top: 12px;
        }

        .report-signature {
            margin-bottom: 12px;
        }

        .report-signature-image {
            display: block;
            max-height: 56px;
            max-width: 180px;
            margin-bottom: 4px;
        }

        .report-pathologist-name,
        .report-pathologist-title,
        .report-footer-text {
            margin: 0;
        }

        .report-pathologist-name {
            font-weight: bold;
        }

        @media print {
            .report-header,
            .report-footer {
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <header class="report-header">
        @include('reports.partials.header')
    </header>

    <main class="report-content">
        @yield('content')
    </main>

    <footer class="report-footer">
        @include('reports.partials.signature')
        @include('reports.partials.footer')
    </footer>
</body>
</html>
