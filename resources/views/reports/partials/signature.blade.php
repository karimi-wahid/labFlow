@php($signature = $reportBranding->signatureDataUri())

@if ($signature || $reportBranding->pathologistName || $reportBranding->pathologistTitle)
    <div class="report-signature">
        @if ($signature)
            <img
                src="{{ $signature }}"
                alt="Pathologist signature"
                class="report-signature-image"
            >
        @endif

        @if ($reportBranding->pathologistName)
            <p class="report-pathologist-name">{{ $reportBranding->pathologistName }}</p>
        @endif

        @if ($reportBranding->pathologistTitle)
            <p class="report-pathologist-title">{{ $reportBranding->pathologistTitle }}</p>
        @endif
    </div>
@endif
