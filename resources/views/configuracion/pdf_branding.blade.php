@php
    $companyName = $systemSettings['company_name'] ?? 'Sistema Comercial';
    $companyLogo = $systemSettings['logo_path'] ?? '';
@endphp
<div class="doc-branding">
    <div class="doc-branding-left">
        @if($companyLogo)
            <img class="doc-branding-logo" src="{{ asset('storage/' . ltrim((string) $companyLogo, '/')) }}" alt="{{ $companyName }}">
        @endif
        <div>
            <h1>{{ $documentTitle ?? $companyName }}</h1>
            <div class="doc-branding-meta">
                {{ $companyName }}<br>
                @if(!empty($systemSettings['company_nit'])) NIT: {{ $systemSettings['company_nit'] }}<br>@endif
                @if(!empty($systemSettings['company_phone'])) Tel: {{ $systemSettings['company_phone'] }}<br>@endif
                @if(!empty($systemSettings['company_email'])) Email: {{ $systemSettings['company_email'] }}<br>@endif
                @if(!empty($systemSettings['company_address'])) {{ $systemSettings['company_address'] }} @endif
            </div>
        </div>
    </div>
    <div class="doc-branding-meta" style="text-align:right;">
        Generado: {{ now()->format('d/m/Y H:i') }}
    </div>
</div>
