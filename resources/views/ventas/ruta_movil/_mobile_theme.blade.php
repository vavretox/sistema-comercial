<style>
    .route-mobile-page {
        max-width: 760px;
        margin: 0 auto;
        display: grid;
        gap: 16px;
    }
    .route-mobile-card {
        padding: 16px;
        border-radius: 22px;
        overflow: visible;
    }
    .route-mobile-hero {
        display:flex;
        justify-content:space-between;
        align-items:flex-start;
        gap:12px;
        margin: -16px -16px 14px;
        padding: 18px 16px 16px;
        border-bottom: 1px solid rgba(255,255,255,.08);
        background:
            radial-gradient(circle at top right, rgba(34,197,94,.18), transparent 34%),
            radial-gradient(circle at top left, rgba(59,130,246,.18), transparent 34%),
            linear-gradient(135deg, rgba(15,23,42,.96), rgba(9,14,28,.96));
    }
    .route-mobile-kicker {
        margin-bottom: 8px;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .14em;
        text-transform: uppercase;
        color: #93c5fd;
    }
    .route-mobile-hero h1 {
        font-size: clamp(30px, 6vw, 38px);
        line-height: 1.02;
        color: #f8fafc;
    }
    .route-mobile-subtitle {
        margin-top: 8px;
        max-width: 540px;
        color: #cbd5e1;
        font-size: 14px;
        line-height: 1.45;
    }
    .route-route-chip {
        display:inline-flex;
        align-items:center;
        margin-top: 10px;
        padding: 8px 12px;
        border-radius: 999px;
        background: rgba(255,255,255,.10);
        color: #ecfeff;
        font-size: 12px;
        font-weight: 700;
    }
    .route-soft-btn {
        background: rgba(255,255,255,.06);
        border-color: rgba(148,163,184,.22);
    }
    .route-client-search {
        padding:12px;
        border:1px solid var(--line);
        border-radius:18px;
        background:linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.02));
    }
    .route-search-box {
        position: relative;
        min-width: 260px;
    }
    .route-search-box > input {
        width: 100%;
    }
    .route-search-suggestions {
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        z-index: 15;
        display: none;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: linear-gradient(180deg, var(--card-1), var(--card-2));
        box-shadow: var(--shadow);
        overflow: hidden;
    }
    .route-search-suggestions button {
        width: 100%;
        border: 0;
        border-bottom: 1px solid var(--line-soft);
        background: transparent;
        color: var(--text);
        text-align: left;
        padding: 10px 12px;
        cursor: pointer;
        font: inherit;
    }
    .route-search-suggestions button:last-child {
        border-bottom: 0;
    }
    .route-search-suggestions button:hover {
        background: rgba(14, 165, 164, .10);
    }
    .route-mobile-panel,
    .route-client-kpis > div,
    .route-client-meta-card {
        border:1px solid var(--line);
        border-radius:14px;
        padding:12px;
        background: rgba(255,255,255,.03);
    }
    .route-mobile-panel {
        display: grid;
        gap: 12px;
    }
    .route-mobile-panel-title {
        font-size: 12px;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: var(--muted);
    }
    .route-client-kpis {
        display:grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap:8px;
        margin-top: 10px;
    }
    .route-client-kpis > div {
        display:grid;
        gap:4px;
    }
    .route-client-kpis span,
    .route-client-meta-card span {
        font-size: 11px;
        color: var(--muted);
        text-transform: uppercase;
        letter-spacing: .08em;
    }
    .route-client-kpis strong,
    .route-client-meta-card strong {
        font-size: 16px;
    }
    .route-client-meta-grid {
        display:grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap:8px;
    }
    .route-client-meta-card {
        display:grid;
        gap:4px;
    }
    .route-client-meta-card small {
        color: var(--muted);
        font-size: 12px;
    }
    .route-client-item {
        position: relative;
        border-radius: 18px;
        overflow: hidden;
        background:
            linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.02)),
            linear-gradient(180deg, var(--card-1), var(--card-2));
        border-color: rgba(148,163,184,.18);
    }
    .route-client-item::before {
        content: "";
        position: absolute;
        inset: 0 auto 0 0;
        width: 4px;
        background: linear-gradient(180deg, #0ea5a4, #22c55e);
    }
    .route-client-name {
        display:block;
        font-size: 20px;
        line-height: 1.1;
        letter-spacing: -.02em;
    }
    .route-mobile-actions {
        width: 100%;
        gap: 8px;
    }
    .route-mobile-actions .btn,
    .route-mobile-actions form {
        flex: 1 1 160px;
    }
    .route-mobile-actions .btn,
    .route-mobile-actions form .btn {
        min-height: 44px;
        width: 100%;
        justify-content: center;
    }
    .route-credit-warning {
        color: #fca5a5;
        font-weight: 600;
    }
    .route-form-grid {
        display: grid;
        gap: 12px;
    }
    .route-form-grid .grid {
        margin: 0;
    }
    @media (max-width: 768px) {
        .route-mobile-page {
            max-width: 100%;
        }
        .route-mobile-card {
            padding: 12px;
            border-radius: 18px;
        }
        .route-mobile-hero {
            margin: -12px -12px 14px;
            padding: 16px 12px 14px;
            border-radius: 18px 18px 0 0;
            display:grid;
            gap: 10px;
        }
        .route-client-kpis,
        .route-client-meta-grid,
        .route-mobile-actions {
            grid-template-columns: 1fr;
            display:grid;
        }
        .route-client-search.searchbar {
            display:grid;
            grid-template-columns: 1fr;
            gap:8px;
            align-items:stretch;
        }
        .route-search-box {
            min-width: 100%;
        }
        .route-form-grid .grid {
            grid-template-columns: 1fr;
        }
    }
</style>
