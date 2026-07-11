<?php
/**
 * Floating Customer Support Widget
 * Compact circular Telegram button. Permanently icon-only — the label
 * text is never expanded (see the Vertex Group Team-page redesign:
 * the previous scroll-aware expand/collapse behavior showed a
 * "Contact Support" pill at rest that could overlap page content, so
 * it has been removed for every page that includes this widget).
 *
 * Usage: <?php include 'support-widget.php'; ?>
 */

$telegram_username = 'VertexGroup_Support';
$widget_config = [
    'telegram_url' => ' https://t.me/' . $telegram_username,
    'label_text'   => 'Contact Support',
    'pulse_enabled'=> true,
];
?>
<!-- Support Widget -->
<link rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
      crossorigin="anonymous"
      referrerpolicy="no-referrer" />

<div id="fsw-root" data-config='<?php echo json_encode($widget_config); ?>'>
<style>
/* ── Reset & containment ── */
#fsw-root {
    all: initial;
    display: block;
    position: fixed;
    bottom: calc(80px + env(safe-area-inset-bottom, 0px));
    right: 24px;
    z-index: 50;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}
#fsw-root * { box-sizing: border-box; margin: 0; padding: 0; }

/* ── Outer clickable button ── */
.fsw-btn {
    display: inline-flex;
    align-items: center;
    cursor: pointer;
    border: none;
    background: transparent;
    padding: 0;
    outline: none;
    -webkit-tap-highlight-color: transparent;
    text-decoration: none;
    /* entrance animation */
    opacity: 0;
    transform: translateY(20px);
    transition: opacity 0.4s ease, transform 0.4s cubic-bezier(0.34,1.56,0.64,1);
}
.fsw-btn.fsw-loaded {
    opacity: 1;
    transform: translateY(0);
}
.fsw-btn:active .fsw-circle { transform: scale(0.94); }

/* ── Circular icon ── */
.fsw-circle {
    position: relative;
    z-index: 2;
    width: 52px;
    height: 52px;
    border-radius: 50%;
    background: #2CA5E0;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 4px 18px rgba(44,165,224,0.45), 0 2px 6px rgba(0,0,0,0.10);
    transition: transform 0.22s cubic-bezier(0.4,0,0.2,1),
                box-shadow 0.22s ease;
}
.fsw-btn:hover .fsw-circle {
    transform: scale(1.07);
    box-shadow: 0 8px 26px rgba(44,165,224,0.55), 0 3px 8px rgba(0,0,0,0.14);
}

/* Pulse glow */
@keyframes fsw-pulse {
    0%,100% { box-shadow: 0 4px 18px rgba(44,165,224,0.45), 0 2px 6px rgba(0,0,0,0.10); }
    50%      { box-shadow: 0 6px 28px rgba(44,165,224,0.65), 0 4px 10px rgba(0,0,0,0.16); }
}
.fsw-circle.fsw-pulse { animation: fsw-pulse 2.8s ease-in-out infinite; }

/* Font Awesome icon */
.fsw-circle i {
    font-size: 24px;
    color: #fff;
    line-height: 1;
    pointer-events: none;
    transition: transform 0.2s ease;
}
.fsw-btn:hover .fsw-circle i { transform: scale(1.1) rotate(-5deg); }

/* ── Label pill — permanently hidden.
   The widget is icon-only by design (see file header): this element
   and its text are kept in the DOM only for the button's discoverable
   accessible name via aria-label on .fsw-btn, never shown visually,
   on any page, at any scroll position. ── */
.fsw-label-wrap {
    overflow: hidden;
    max-width: 0;
    opacity: 0;
    margin-left: 0;
}

.fsw-label-pill {
    display: flex;
    align-items: center;
    height: 52px;
    padding: 0 18px 0 14px;
    background: #2CA5E0;
    border-radius: 0 100px 100px 0;
    white-space: nowrap;
    box-shadow: 4px 0 18px rgba(44,165,224,0.30), 2px 2px 6px rgba(0,0,0,0.08);
}

.fsw-label-pill span {
    font-size: 13px;
    font-weight: 600;
    color: #fff;
    letter-spacing: 0.02em;
    pointer-events: none;
    transform: translateX(0);
    transition: transform 0.42s cubic-bezier(0.4,0,0.2,1);
}

/* ── Mobile ── */
@media (max-width: 768px) {
    #fsw-root { bottom: calc(80px + env(safe-area-inset-bottom, 0px)); right: 18px; }
    .fsw-circle { width: 46px; height: 46px; }
    .fsw-circle i { font-size: 21px; }
    .fsw-label-pill { height: 46px; padding: 0 14px 0 12px; }
    .fsw-label-pill span { font-size: 12px; }
}

/* ── Reduced motion ── */
@media (prefers-reduced-motion: reduce) {
    .fsw-btn, .fsw-circle, .fsw-label-wrap, .fsw-label-pill span {
        transition: none !important;
        animation: none !important;
    }
}

/* ── High contrast ── */
@media (prefers-contrast: high) {
    .fsw-circle, .fsw-label-pill { border: 2px solid #fff; }
}
</style>

<button
    class="fsw-btn"
    id="fsw-trigger"
    aria-label="Contact Support on Telegram"
    title="Contact Support"
>
    <!-- Circular Telegram icon -->
    <span class="fsw-circle" id="fsw-circle">
        <i class="fa-brands fa-telegram" aria-hidden="true"></i>
    </span>

    <!-- Collapsible label that slides in/out on scroll -->
    <span class="fsw-label-wrap" id="fsw-label-wrap">
        <span class="fsw-label-pill">
            <span><?php echo htmlspecialchars($widget_config['label_text']); ?></span>
        </span>
    </span>
</button>

<script>
(function () {
    'use strict';

    const root   = document.getElementById('fsw-root');
    const config = JSON.parse(root.dataset.config);

    let TELEGRAM_URL    = config.telegram_url;
    const PULSE_ENABLED = config.pulse_enabled;

    const btn       = document.getElementById('fsw-trigger');
    const circle    = document.getElementById('fsw-circle');
    const labelWrap = document.getElementById('fsw-label-wrap');

    /* ── Open Telegram ── */
    function openTelegram() {
        window.open(TELEGRAM_URL, '_blank', 'noopener,noreferrer');
        if (typeof window.trackSupportClick === 'function') {
            window.trackSupportClick('telegram');
        }
    }

    /* ── Pulse ── */
    function enablePulse()  { if (PULSE_ENABLED) circle.classList.add('fsw-pulse'); }
    function disablePulse() { circle.classList.remove('fsw-pulse'); }

    /* ── Label expand/collapse — permanently disabled.
       No-ops kept only so window.FintechSupportWidget.expand()/collapse()
       remain safe to call if anything ever does (nothing in this
       codebase currently calls them). The label stays hidden via CSS
       (.fsw-label-wrap { max-width:0; opacity:0 }) regardless. ── */
    function collapse() {}
    function expand() {}

    /* ── Click ── */
    btn.addEventListener('click', function (e) {
        e.preventDefault();
        disablePulse();
        openTelegram();
    });

    /* ── Keyboard ── */
    btn.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            openTelegram();
        }
    });

    /* ── Init ── */
    function init() {
        requestAnimationFrame(() => btn.classList.add('fsw-loaded'));
        enablePulse();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    /* ── Public API ── */
    window.FintechSupportWidget = {
        show:      () => { root.style.display = 'block'; },
        hide:      () => { root.style.display = 'none'; },
        updateUrl: (u) => { TELEGRAM_URL = u; },
        trigger:   ()  => { openTelegram(); },
        expand:    ()  => { expand(); },
        collapse:  ()  => { collapse(); },
    };
})();
</script>
</div>
<!-- End Support Widget -->
