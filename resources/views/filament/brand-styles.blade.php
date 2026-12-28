{{-- Brand accents for the admin panel, mirroring the cleaner app (docs/design.md, section 3). --}}
<style>
    .fi-badge.fi-color-success {
        background-color: #dbff00;
        color: #102c40;
        --tw-ring-color: #102c40;
        --tw-ring-shadow: inset 0 0 0 1.5px #102c40;
    }

    .fi-badge.fi-color-ready {
        background-color: #102c40;
        color: #dbff00;
        --tw-ring-color: #102c40;
    }

    .fi-badge.fi-color-success .fi-icon,
    .fi-badge.fi-color-ready .fi-icon {
        color: currentColor;
    }

    .ks-legal-links nav {
        display: flex;
        flex-wrap: wrap;
        gap: 0 24px;
        padding: 8px 32px 24px;
        font-size: 14px;
    }

    .ks-legal-links a {
        display: inline-flex;
        align-items: center;
        min-height: 44px;
        text-underline-offset: 4px;
    }

    .ks-legal-links a:hover {
        text-decoration: underline;
    }

    @media (max-width: 767px) {
        .ks-legal-links nav {
            padding-inline: 16px;
        }
    }
</style>
