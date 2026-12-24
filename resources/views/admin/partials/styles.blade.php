<style>
    .adm-page,
    .adm-modal {
        --adm-bg: #FAF9F6;
        --adm-surface: #FFFFFF;
        --adm-ink: #111315;
        --adm-ink-soft: #44403C;
        --adm-muted: #78716C;
        --adm-border: rgba(214, 211, 209, 0.9);
        --adm-divider: #F5F5F4;
        --adm-red: #E42313;
        --adm-red-hover: #C81D0F;
        --adm-mono: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
        font-family: 'Plus Jakarta Sans', sans-serif;
        color: var(--adm-ink);
    }

    .adm-mono {
        font-family: var(--adm-mono);
        font-variant-numeric: tabular-nums;
    }

    .adm-header {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 24px;
    }

    .adm-title {
        font-size: clamp(1.5rem, 2.2vw, 1.875rem);
        font-weight: 800;
        letter-spacing: -0.03em;
        line-height: 1.15;
        color: var(--adm-ink);
        margin: 0;
    }

    .adm-subtitle {
        font-size: 0.9rem;
        color: var(--adm-muted);
        margin: 6px 0 0;
    }

    .adm-date-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 6px 12px;
        border-radius: 10px;
        background: var(--adm-surface);
        border: 1px solid var(--adm-border);
        font-size: 0.78rem;
        color: var(--adm-ink-soft);
    }

    .adm-card {
        background: var(--adm-surface);
        border: 1px solid var(--adm-border);
        border-radius: 16px;
        box-shadow: 0 1px 2px rgba(28, 25, 23, 0.04);
    }

    .adm-stat-card {
        padding: 20px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 12px;
    }

    .adm-stat-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .adm-stat-label {
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--adm-muted);
    }

    .adm-stat-icon {
        color: #A8A29E;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .adm-stat-value {
        font-size: 1.55rem;
        font-weight: 700;
        line-height: 1.15;
        letter-spacing: -0.02em;
        color: var(--adm-ink);
    }

    .adm-stat-value.is-alert {
        color: var(--adm-red);
    }

    .adm-stat-meta {
        font-size: 0.76rem;
        color: var(--adm-muted);
    }

    .adm-ratio-bar {
        height: 6px;
        border-radius: 999px;
        background: #E7E5E4;
        overflow: hidden;
        display: flex;
        margin-top: 8px;
    }

    .adm-ratio-pro {
        background: #111315;
        height: 100%;
    }

    .adm-section-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 22px;
        border-bottom: 1px solid var(--adm-divider);
    }

    .adm-section-title {
        font-size: 0.98rem;
        font-weight: 700;
        color: var(--adm-ink);
        margin: 0;
    }

    .adm-section-sub {
        font-size: 0.78rem;
        color: var(--adm-muted);
        margin: 2px 0 0;
    }

    .adm-text-link {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--adm-ink);
        text-decoration: none;
        transition: color 0.15s ease;
    }

    .adm-text-link:hover {
        color: var(--adm-red);
    }

    .adm-legend {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 14px;
        font-size: 0.78rem;
        color: var(--adm-ink-soft);
    }

    .adm-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .adm-legend-dot {
        width: 8px;
        height: 8px;
        border-radius: 2px;
        display: inline-block;
    }

    .adm-chart-scroll {
        overflow-x: auto;
        scrollbar-width: thin;
    }

    .adm-chart-wrap {
        padding: 20px 22px 22px;
    }

    .adm-chart-grid {
        display: grid;
        gap: 10px;
        align-items: end;
        height: 188px;
        padding-top: 22px;
        border-bottom: 1px solid #E7E5E4;
        background-image: linear-gradient(to top, rgba(214, 211, 209, 0.35) 1px, transparent 1px);
        background-size: 100% 46px;
    }

    .adm-chart-grid.is-compact {
        height: 152px;
        background-size: 100% 38px;
    }

    .adm-bar-col {
        display: flex;
        flex-direction: column;
        align-items: center;
        height: 100%;
        justify-content: flex-end;
        gap: 5px;
    }

    .adm-bar-total {
        font-size: 0.66rem;
        color: var(--adm-muted);
        white-space: nowrap;
    }

    .adm-bar-pair {
        display: flex;
        align-items: flex-end;
        justify-content: center;
        gap: 3px;
        width: 100%;
        height: 136px;
    }

    .adm-chart-grid.is-compact .adm-bar-pair {
        height: 104px;
    }

    .adm-bar {
        width: 12px;
        border-radius: 4px 4px 0 0;
        transition: opacity 0.16s ease;
        min-height: 2px;
    }

    .adm-bar.is-slim {
        width: 8px;
    }

    .adm-bar:hover {
        opacity: 0.82;
    }

    .adm-bar-vibot {
        background: #111315;
    }

    .adm-bar-voice {
        background: var(--adm-red);
    }

    .adm-bar-empty {
        background: #E7E5E4;
        height: 2px;
    }

    .adm-chart-labels {
        display: grid;
        gap: 10px;
        margin-top: 8px;
    }

    .adm-day-label {
        text-align: center;
        font-size: 0.72rem;
        color: var(--adm-muted);
        line-height: 1.3;
    }

    .adm-day-label.is-today {
        color: var(--adm-ink);
        font-weight: 600;
    }

    .adm-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 22px;
        border-bottom: 1px solid var(--adm-divider);
        background: #FAF9F6;
    }

    .adm-filter-group {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .adm-filter-pill {
        display: inline-flex;
        align-items: center;
        padding: 6px 12px;
        border-radius: 10px;
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--adm-ink-soft);
        background: #FFFFFF;
        border: 1px solid var(--adm-border);
        text-decoration: none;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }

    .adm-filter-pill:hover {
        background: #F5F5F4;
        color: var(--adm-ink);
    }

    .adm-filter-pill.active {
        background: #111315;
        border-color: #111315;
        color: #FFFFFF;
    }

    .adm-search-form {
        display: flex;
        align-items: center;
        gap: 8px;
        flex: 1 1 260px;
        max-width: 360px;
    }

    .adm-search-input {
        width: 100%;
        padding: 7px 12px;
        border-radius: 10px;
        border: 1px solid var(--adm-border);
        background: #FFFFFF;
        font-size: 0.84rem;
        color: var(--adm-ink);
        transition: border-color 0.15s ease;
    }

    .adm-search-input:focus {
        outline: none;
        border-color: #111315;
        box-shadow: 0 0 0 2px rgba(17, 19, 21, 0.08);
    }

    .adm-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.85rem;
    }

    .adm-table thead th {
        padding: 12px 16px;
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--adm-muted);
        background: #FAF9F6;
        border-bottom: 1px solid var(--adm-border);
        white-space: nowrap;
    }

    .adm-table thead th:first-child,
    .adm-table tbody td:first-child {
        padding-left: 22px;
    }

    .adm-table thead th:last-child,
    .adm-table tbody td:last-child {
        padding-right: 22px;
    }

    .adm-table tbody td {
        padding: 13px 16px;
        border-bottom: 1px solid var(--adm-divider);
        vertical-align: middle;
    }

    .adm-table tbody tr:last-child td {
        border-bottom: none;
    }

    .adm-table tbody tr:hover {
        background: rgba(250, 249, 246, 0.75);
    }

    .adm-user-cell {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 200px;
    }

    .adm-avatar {
        width: 36px;
        height: 36px;
        border-radius: 999px;
        background: #111315;
        color: #FFFFFF;
        font-size: 0.75rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex-shrink: 0;
    }

    .adm-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .adm-user-name {
        font-weight: 600;
        color: var(--adm-ink);
        line-height: 1.25;
    }

    .adm-user-email {
        font-size: 0.76rem;
        color: var(--adm-muted);
        line-height: 1.25;
    }

    .adm-latest-list {
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .adm-latest-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 22px;
        border-bottom: 1px solid var(--adm-divider);
    }

    .adm-latest-item:last-child {
        border-bottom: none;
    }

    .adm-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 8px;
        font-size: 0.72rem;
        font-weight: 600;
        border: 1px solid transparent;
        white-space: nowrap;
    }

    .adm-badge-admin {
        background: #111315;
        color: #FFFFFF;
    }

    .adm-badge-user {
        background: #F5F5F4;
        color: #57534E;
        border-color: #E7E5E4;
    }

    .adm-badge-pro {
        background: #ECFDF5;
        color: #047857;
        border-color: #A7F3D0;
    }

    .adm-badge-ultra {
        background: #FEF2F2;
        color: #B91C1C;
        border-color: #FECACA;
    }

    .adm-badge-free {
        background: #FAF9F6;
        color: #57534E;
        border-color: #E7E5E4;
    }

    .adm-token-stack {
        display: flex;
        flex-direction: column;
        gap: 2px;
        font-size: 0.76rem;
        color: var(--adm-ink-soft);
        white-space: nowrap;
    }

    .adm-token-warn {
        color: var(--adm-red);
        font-weight: 600;
    }

    .adm-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
    }

    .adm-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        padding: 6px 11px;
        border-radius: 9px;
        font-size: 0.76rem;
        font-weight: 600;
        border: 1px solid var(--adm-border);
        background: #FFFFFF;
        color: var(--adm-ink);
        cursor: pointer;
        text-decoration: none;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        white-space: nowrap;
    }

    .adm-btn:hover {
        background: #F5F5F4;
        border-color: #D6D3D1;
    }

    .adm-btn-primary {
        background: #111315;
        border-color: #111315;
        color: #FFFFFF;
    }

    .adm-btn-primary:hover {
        background: var(--adm-red);
        border-color: var(--adm-red);
        color: #FFFFFF;
    }

    .adm-btn-red {
        background: var(--adm-red);
        border-color: var(--adm-red);
        color: #FFFFFF;
    }

    .adm-btn-red:hover {
        background: var(--adm-red-hover);
        border-color: var(--adm-red-hover);
        color: #FFFFFF;
    }

    .adm-btn-subtle {
        color: var(--adm-muted);
    }

    .adm-btn-subtle:hover {
        color: var(--adm-ink);
    }

    .adm-modal .modal-content {
        border: 1px solid var(--adm-border);
        border-radius: 16px;
        box-shadow: 0 18px 40px rgba(17, 19, 21, 0.14);
    }

    .adm-modal .modal-header {
        padding: 18px 22px;
        border-bottom: 1px solid var(--adm-divider);
    }

    .adm-modal .modal-body {
        padding: 20px 22px;
    }

    .adm-modal .modal-footer {
        padding: 14px 22px;
        border-top: 1px solid var(--adm-divider);
    }

    .adm-radio-option {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 11px 14px;
        border-radius: 10px;
        border: 1px solid var(--adm-border);
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .adm-radio-option:hover {
        background: #FAF9F6;
    }

    .adm-radio-option input:checked + span {
        color: var(--adm-ink);
        font-weight: 600;
    }
</style>
