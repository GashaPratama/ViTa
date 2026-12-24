<style>
    :root {
        --tm-bg: #FAF9F6;
        --tm-white: #FFFFFF;
        --tm-charcoal: #111315;
        --tm-ink: #1C1917;
        --tm-secondary: #57534E;
        --tm-muted: #78716C;
        --tm-border: #E7E5E4;
        --tm-border-strong: #D6D3D1;
        --tm-divider: #F5F5F4;
        --tm-accent: #E42313;
        --tm-accent-hover: #C81E10;
        --tm-ease: cubic-bezier(0.22, 1, 0.36, 1);
        --tm-shadow: 0 1px 2px rgba(28, 25, 23, 0.04), 0 4px 12px rgba(28, 25, 23, 0.03);
    }

    .page-content > .alert-success {
        background-color: #F4FAF6;
        border: 1px solid #D1E7D8;
        border-left: 3px solid #166534;
        color: #166534;
        border-radius: 10px;
        font-size: 0.875rem;
        font-weight: 500;
        padding: 12px 16px;
    }

    .tm-mono {
        font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
        font-variant-numeric: tabular-nums;
    }

    .tm-page-title {
        font-size: 1.75rem;
        font-weight: 800;
        letter-spacing: -0.03em;
        line-height: 1.15;
        color: var(--tm-ink);
        margin: 0;
    }

    .tm-page-sub {
        font-size: 0.92rem;
        color: var(--tm-secondary);
        margin: 6px 0 0;
    }

    .tm-section-title {
        font-size: 1.02rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        color: var(--tm-ink);
        margin: 0;
    }

    .tm-subtle {
        font-size: 0.8rem;
        color: var(--tm-muted);
        line-height: 1.5;
    }

    .tm-card {
        background: var(--tm-white);
        border: 1px solid rgba(231, 229, 228, 0.95);
        border-radius: 14px;
        box-shadow: var(--tm-shadow);
    }

    .tm-dir-card {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 16px;
        height: 100%;
        padding: 20px 22px;
        background: var(--tm-white);
        border: 1px solid rgba(214, 211, 209, 0.9);
        border-radius: 16px;
        box-shadow: var(--tm-shadow);
        color: inherit;
        text-decoration: none;
        transition: border-color 160ms var(--tm-ease), box-shadow 160ms var(--tm-ease), transform 160ms var(--tm-ease);
    }

    .tm-dir-card:hover {
        border-color: #111315;
        box-shadow: 0 4px 16px rgba(28, 25, 23, 0.07);
        transform: translateY(-2px);
        color: inherit;
    }

    .tm-dir-title {
        font-size: 1.05rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        color: var(--tm-ink);
        margin: 0;
    }

    .tm-dir-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-top: 12px;
        border-top: 1px solid var(--tm-divider);
        font-size: 0.76rem;
        color: var(--tm-secondary);
    }

    .tm-back-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 9px;
        background: var(--tm-white);
        border: 1px solid rgba(214, 211, 209, 0.9);
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--tm-ink);
        text-decoration: none;
        transition: background-color 150ms var(--tm-ease), border-color 150ms var(--tm-ease);
    }

    .tm-back-link:hover {
        background: var(--tm-bg);
        border-color: #A8A29E;
        color: var(--tm-ink);
    }

    .tm-quota-badge {
        display: inline-flex;
        align-items: center;
        padding: 6px 12px;
        border-radius: 10px;
        background: var(--tm-white);
        border: 1px solid rgba(214, 211, 209, 0.9);
        font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--tm-secondary);
        white-space: nowrap;
    }

    .tm-quota-badge.is-full {
        background: #FEF2F2;
        border-color: #FECACA;
        color: #B91C1C;
    }

    .tm-empty-card {
        background: var(--tm-white);
        border: 1.5px dashed var(--tm-border-strong);
        border-radius: 16px;
        padding: 56px 24px;
        text-align: center;
    }

    .tm-empty-icon {
        width: 56px;
        height: 56px;
        margin: 0 auto 16px;
        border-radius: 14px;
        background: var(--tm-bg);
        border: 1px solid var(--tm-border);
        color: var(--tm-muted);
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .tm-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 600;
        border: 1px solid var(--tm-border);
        background: var(--tm-bg);
        color: var(--tm-secondary);
        white-space: nowrap;
    }

    .tm-pill-dot::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 999px;
        background: currentColor;
    }

    .tm-pill-emerald {
        background: #ECFDF5;
        color: #047857;
        border-color: #A7F3D0;
    }

    .tm-pill-amber {
        background: #FFFBEB;
        color: #92400E;
        border-color: #FDE68A;
    }

    .tm-pill-red {
        background: #FEF2F2;
        color: #B91C1C;
        border-color: #FECACA;
    }

    .tm-pill-charcoal {
        background: var(--tm-charcoal);
        color: var(--tm-white);
        border-color: var(--tm-charcoal);
    }

    .btn-tm-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 40px;
        padding-inline: 18px;
        border-radius: 8px;
        border: 1px solid var(--tm-accent);
        background: var(--tm-accent);
        color: var(--tm-white);
        font-size: 0.875rem;
        font-weight: 600;
        text-decoration: none;
        box-shadow: 0 1px 2px rgba(228, 35, 19, 0.2), 0 4px 10px rgba(228, 35, 19, 0.14);
        transition: background-color 160ms var(--tm-ease), border-color 160ms var(--tm-ease), transform 160ms var(--tm-ease);
    }

    .btn-tm-primary:hover {
        background: var(--tm-accent-hover);
        border-color: var(--tm-accent-hover);
        color: var(--tm-white);
        transform: translateY(-1px);
    }

    .btn-tm-charcoal {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 36px;
        padding-inline: 14px;
        border-radius: 8px;
        border: 1px solid var(--tm-charcoal);
        background: var(--tm-charcoal);
        color: var(--tm-white);
        font-size: 0.8rem;
        font-weight: 600;
        white-space: nowrap;
        transition: background-color 160ms var(--tm-ease), transform 160ms var(--tm-ease);
    }

    .btn-tm-charcoal:hover {
        background: #27272A;
        border-color: #27272A;
        color: var(--tm-white);
    }

    .btn-tm-outline {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 40px;
        padding-inline: 16px;
        border-radius: 8px;
        border: 1px solid var(--tm-border-strong);
        background: var(--tm-white);
        color: #292524;
        font-size: 0.875rem;
        font-weight: 600;
        text-decoration: none;
        transition: background-color 160ms var(--tm-ease), border-color 160ms var(--tm-ease), color 160ms var(--tm-ease);
    }

    .btn-tm-outline:hover {
        background: var(--tm-bg);
        border-color: #A8A29E;
        color: var(--tm-ink);
    }

    .btn-tm-sm {
        height: 34px;
        padding-inline: 12px;
        font-size: 0.78rem;
    }

    .btn-tm-leave {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 36px;
        padding-inline: 14px;
        border-radius: 8px;
        border: 1px solid var(--tm-border);
        background: var(--tm-white);
        color: var(--tm-secondary);
        font-size: 0.8rem;
        font-weight: 600;
        transition: border-color 160ms var(--tm-ease), color 160ms var(--tm-ease), background-color 160ms var(--tm-ease);
    }

    .btn-tm-leave:hover {
        border-color: #FECACA;
        color: #DC2626;
        background: rgba(254, 242, 242, 0.7);
    }

    .tm-kpi-label {
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--tm-secondary);
    }

    .tm-kpi-icon {
        color: #A8A29E;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .tm-kpi-value {
        font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 1.3rem;
        font-weight: 700;
        letter-spacing: -0.03em;
        color: var(--tm-ink);
        margin: 10px 0 6px;
    }

    .tm-info-value {
        font-size: 1.05rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        color: var(--tm-ink);
        margin: 8px 0 0;
    }

    .tm-member-row {
        background: var(--tm-white);
        border: 1px solid var(--tm-border);
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px 16px;
        transition: border-color 150ms var(--tm-ease), background-color 150ms var(--tm-ease);
    }

    .tm-member-row:hover {
        border-color: var(--tm-border-strong);
        background: var(--tm-bg);
    }

    .tm-member-avatar {
        width: 38px;
        height: 38px;
        border-radius: 999px;
        overflow: hidden;
        background: var(--tm-bg);
        border: 1px solid var(--tm-border);
        color: var(--tm-ink);
        font-size: 0.8rem;
        font-weight: 700;
        display: inline-grid;
        place-items: center;
        flex-shrink: 0;
    }

    .tm-member-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .tm-member-avatar.is-leader {
        background: var(--tm-charcoal);
        border-color: var(--tm-charcoal);
        color: var(--tm-white);
    }

    .tm-member-email {
        font-size: 0.76rem;
        color: var(--tm-muted);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 2px;
    }

    .tm-invite-box {
        background: var(--tm-bg);
        border: 1px solid var(--tm-border);
        border-radius: 10px;
        padding: 14px 16px;
    }

    .tm-invite-code {
        font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 1.45rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        color: var(--tm-ink);
    }

    .tm-invite-url-row {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 6px;
    }

    .tm-invite-url {
        flex: 1;
        min-width: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        padding: 7px 10px;
        border-radius: 8px;
        background: var(--tm-white);
        border: 1px solid var(--tm-border);
        font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
        font-size: 0.76rem;
        color: var(--tm-secondary);
    }

    .tm-warn-banner {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        padding: 10px 12px;
        border-radius: 8px;
        background: #FFFBEB;
        border: 1px solid #FDE68A;
        border-left: 3px solid #D97706;
        color: #92400E;
        font-size: 0.8rem;
    }

    .tm-modal.fade {
        transition: opacity 160ms linear;
    }

    .tm-modal.fade .modal-dialog {
        transform: translate3d(0, 10px, 0) scale(0.985);
        transition: transform 180ms var(--tm-ease);
        will-change: transform;
    }

    .tm-modal.show .modal-dialog {
        transform: translate3d(0, 0, 0) scale(1);
    }

    .tm-modal .modal-content {
        background: var(--tm-white);
        border: 1px solid var(--tm-border);
        border-radius: 16px;
        box-shadow: 0 10px 28px rgba(28, 25, 23, 0.14);
    }

    .tm-modal .modal-header {
        padding: 20px 24px 16px;
        border-bottom: 1px solid var(--tm-divider);
    }

    .tm-modal .modal-title {
        font-size: 1.125rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        color: var(--tm-ink);
    }

    .tm-modal .modal-body {
        padding: 20px 24px;
    }

    .tm-modal .modal-footer {
        padding: 12px 24px 20px;
        border-top: 0;
    }

    .tm-modal .form-label {
        font-size: 0.84rem;
        font-weight: 600;
        color: var(--tm-ink);
        margin-bottom: 6px;
    }

    .tm-modal .form-control,
    .tm-modal .form-select {
        height: 42px;
        background: var(--tm-white);
        border: 1px solid var(--tm-border);
        border-radius: 8px;
        color: var(--tm-ink);
        font-size: 0.9rem;
        transition: border-color 160ms var(--tm-ease), box-shadow 160ms var(--tm-ease);
    }

    .tm-modal .form-control:focus,
    .tm-modal .form-select:focus {
        border-color: var(--tm-accent);
        box-shadow: 0 0 0 3px rgba(228, 35, 19, 0.12);
        outline: none;
    }

    #join-invite-code {
        height: 52px;
        font-family: 'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace;
        font-variant-numeric: tabular-nums;
        font-size: 1.15rem;
        font-weight: 700;
        letter-spacing: 0.2em;
        text-transform: uppercase;
        text-align: center;
    }
</style>
