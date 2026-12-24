{{-- Table layout: PDF engines such as DomPDF do not support flexbox. --}}
@php($logo = $reportBranding->logoDataUri())

<table class="report-brand" role="presentation">
    <tr>
        @if ($logo)
            <td class="report-logo-cell">
                <img
                    src="{{ $logo }}"
                    alt="{{ $reportBranding->name }} logo"
                    class="report-logo"
                >
            </td>
        @endif

        <td class="report-laboratory">
            <h1>{{ $reportBranding->name }}</h1>

            @if ($reportBranding->address)
                <p class="report-address">{!! nl2br(e($reportBranding->address)) !!}</p>
            @endif

            @if ($reportBranding->phone || $reportBranding->email)
                <p class="report-contact">
                    @if ($reportBranding->phone)
                        <span>{{ $reportBranding->phone }}</span>
                    @endif
                    @if ($reportBranding->email)
                        <span>{{ $reportBranding->email }}</span>
                    @endif
                </p>
            @endif
        </td>
    </tr>
</table>
