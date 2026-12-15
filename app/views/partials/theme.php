<style>
    :root {
        --ps-primary: #7C57A7;
        --ps-primary-dark: #64448A;
        --ps-accent: #D8CBE8;
        --ps-accent-soft: #F7E0E3;
        --ps-ink: #2F2438;
        --ps-muted: #6F6578;
        --ps-line: #EADFF0;
    }

    body {
        background: #F7F3F8;
        color: var(--ps-ink);
    }

    h1, h2, h3 {
        color: var(--ps-ink);
    }

    .card, .filters {
        border: 1px solid var(--ps-line);
        border-radius: 12px;
        box-shadow: 0 8px 24px rgba(124, 87, 167, .08);
    }

    .btn, .button, button[type="submit"], button[type="button"],
    .ps-nav__login, .ps-nav__logout, a.primary, a.secondary {
        display: inline-flex;
        min-height: 40px;
        box-sizing: border-box;
        align-items: center;
        justify-content: center;
        padding: 9px 14px;
        border: 1px solid transparent;
        border-radius: 8px;
        font: inherit;
        font-weight: 600;
        line-height: 1.2;
        text-align: center;
        text-decoration: none;
        cursor: pointer;
        transition: background-color .15s ease, color .15s ease, border-color .15s ease;
    }

    .btn:not(.secondary):not(.btn-secondary):not(.danger):not(.btn-danger):not(.success),
    .button:not(.secondary):not(.danger),
    button[type="submit"]:not(.secondary):not(.danger):not(.success):not(.btn-danger):not(.ps-nav__logout),
    button[type="button"]:not(.secondary):not(.danger):not(.success):not(.btn-danger),
    a.primary, .ps-nav__login,
    .btn.success, .button.success, button.success {
        border-color: transparent;
        background: var(--ps-primary);
        color: #fff;
    }

    .btn:not(.secondary):not(.btn-secondary):not(.danger):not(.btn-danger):not(.success):hover,
    .button:not(.secondary):not(.danger):hover,
    button[type="submit"]:not(.secondary):not(.danger):not(.success):not(.btn-danger):not(.ps-nav__logout):hover,
    button[type="button"]:not(.secondary):not(.danger):not(.success):not(.btn-danger):hover,
    a.primary:hover, .ps-nav__login:hover,
    .btn.success:hover, .button.success:hover, button.success:hover {
        background: var(--ps-primary-dark);
    }

    .secondary, .btn-secondary, .button.secondary, .btn.secondary,
    button.secondary, .ps-nav__logout, a.secondary {
        border-color: transparent;
        background: var(--ps-accent);
        color: #433454;
    }

    .secondary:hover, .btn-secondary:hover, .button.secondary:hover, .btn.secondary:hover,
    button.secondary:hover, .ps-nav__logout:hover, a.secondary:hover {
        background: #C8B5DC;
        color: #352345;
    }

    .btn.danger, .btn-danger, .button.danger, button.danger, a.danger {
        border-color: transparent;
        background: #B42332;
        color: #fff;
    }

    .btn.danger:hover, .btn-danger:hover, .button.danger:hover, button.danger:hover, a.danger:hover {
        background: #8E1C28;
        color: #fff;
    }

    .ps-nav {
        border-color: var(--ps-line);
        box-shadow: 0 2px 8px rgba(47, 36, 56, .05);
    }

    .ps-nav__brand {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        color: var(--ps-primary);
    }

    .ps-nav__logo {
        display: inline-grid;
        width: 34px;
        height: 34px;
        place-items: center;
        border-radius: 11px;
        background: linear-gradient(135deg, var(--ps-accent-soft), var(--ps-accent));
        color: var(--ps-primary-dark);
        font-size: 17px;
        font-weight: 800;
    }

    .ps-nav__link { color: #4A3F56; }
    .ps-nav__link:hover { background: #F6F1FA; color: var(--ps-primary-dark); }
    .ps-nav__link.is-active { background: #EFE7F6; color: #6A4295; }
    .ps-nav__login { background: var(--ps-primary); }
    .ps-nav__login:hover { background: var(--ps-primary-dark); }

    input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]),
    select, textarea {
        width: 100%;
        min-height: 40px;
        box-sizing: border-box;
        padding: 9px 11px;
        border: 1px solid #CBBBD6;
        border-radius: 7px;
        background: #fff;
        color: var(--ps-ink);
        font: inherit;
    }

    input[type="checkbox"], input[type="radio"] { accent-color: var(--ps-primary); }

    input:focus, select:focus, textarea:focus {
        border-color: var(--ps-primary);
        outline: 3px solid rgba(124, 87, 167, .16);
    }

    table {
        width: 100%;
        border-collapse: collapse;
        background: #fff;
    }

    .table-wrap {
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    th, td {
        padding: 11px 12px;
        border-bottom: 1px solid var(--ps-line);
        text-align: left;
        vertical-align: top;
    }

    th { background: #EFE7F6; color: #433454; }

    .message, .success:not(button):not(.btn), p.success {
        border: 1px solid #B7DEC6;
        background: #E8F5E9;
        color: #245B39;
    }

    .error:not(strong):not(span), .error-box {
        border-color: #F0C3CA;
        background: #FFF1F2;
        color: #8F2634;
    }

    .field-error { color: #9F2938; }
    .muted { color: var(--ps-muted); }
    main a:not(.btn):not(.button):not(.primary):not(.secondary):not(.ps-nav__link) {
        color: var(--ps-primary-dark);
    }

    main a:not(.btn):not(.button):not(.primary):not(.secondary):not(.ps-nav__link):hover {
        color: var(--ps-primary);
    }

    button[type="submit"]:disabled:not(.secondary):not(.danger):not(.success):not(.btn-danger),
    .btn:disabled:not(.secondary):not(.btn-secondary):not(.danger):not(.btn-danger):not(.success),
    .button:disabled:not(.secondary):not(.danger) {
        background: #B7AFC0;
        color: #fff;
        cursor: not-allowed;
    }

    @media (max-width: 700px) {
        .ps-nav__inner { padding-left: 14px; padding-right: 14px; }
        .top, .header { flex-wrap: wrap; align-items: flex-start; }
    }
</style>
