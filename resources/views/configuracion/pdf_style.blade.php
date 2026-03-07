@php
    $paperKey = $paperSettingKey ?? 'paper_reports';
    $paperSize = $systemSettings[$paperKey] ?? ($systemSettings['paper_reports'] ?? 'A4');
@endphp
<style>
    @page { size: {{ $paperSize }}; margin: 18px; }
    .doc-branding {
        display: flex;
        justify-content: space-between;
        gap: 16px;
        align-items: flex-start;
        margin-bottom: 14px;
        border-bottom: 1px solid #d1d5db;
        padding-bottom: 10px;
    }
    .doc-branding-left {
        display: flex;
        gap: 12px;
        align-items: flex-start;
    }
    .doc-branding-logo {
        width: 52px;
        height: 52px;
        object-fit: contain;
    }
    .doc-branding h1 {
        margin: 0 0 4px;
    }
    .doc-branding-meta {
        font-size: 11px;
        color: #4b5563;
        line-height: 1.45;
    }
    .doc-footer-text {
        margin-top: 14px;
        font-size: 11px;
        color: #6b7280;
        text-align: center;
    }
    .doc-signatures {
        width: 100%;
        margin-top: 24px;
        border-collapse: collapse;
    }
    .doc-signatures td {
        width: 33.33%;
        text-align: center;
        vertical-align: top;
        border: 0;
        padding: 16px 8px 0;
    }
    .doc-signatures-line {
        border-top: 1px solid #9ca3af;
        margin: 0 auto 8px;
        width: 80%;
    }
</style>
