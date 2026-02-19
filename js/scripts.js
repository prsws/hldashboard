/**
 * @file scripts.js
 * @description Client-side logic for the Casa Delta Homelab Dashboard.
 *              Handles theme toggling (dark/light) with localStorage persistence,
 *              a live clock updated every second, and a ping result event listener that
 *              updates tile data-status attributes for CSS-driven status coloring.
 *
 * @version 1.1 — 2026-02-19
 */

// Function to update the clock
function updateClock() {
    const now = new Date();
    const displayElement = document.getElementById('currentDateTimeDisplay');
    if (displayElement) {
        const dateStr = now.toLocaleDateString('en-US', {
            weekday: 'short',
            year: 'numeric',
            month: 'short',
            day: 'numeric',
        });
        const timeStr = now.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit',
            hour12: true,
        });
        displayElement.textContent = `${dateStr} ${timeStr}`;
    }
}

// Function to get current theme
function getCurrentTheme() {
    return localStorage.getItem('theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
}

// Function to apply theme
function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    const toggle = document.getElementById('theme-toggle');
    if (toggle) {
        toggle.textContent = theme === 'dark' ? '☀︎' : '☾';
    }
}

// Function to toggle theme
function toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-theme') || getCurrentTheme();
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    applyTheme(newTheme);
    localStorage.setItem('theme', newTheme);
}

// Initialize theme and clock on load
(function init() {
    applyTheme(getCurrentTheme());
    updateClock();
    setInterval(updateClock, 1000);
})();

// Listen for ping results from HTMX and update parent tile's data-status
document.body.addEventListener('pingResult', function (evt) {
    const detail = evt.detail;
    if (!detail || !detail.ip || !detail.status) return;

    document.querySelectorAll('.tile-status-indicator[hx-get*="ip=' + detail.ip + '"]').forEach(function (indicator) {
        const tile = indicator.closest('.tile');
        if (tile) {
            tile.setAttribute('data-status', detail.status);
        }
    });
});

/**
 * Compare WAN IP and VPN IP after HTMX swaps.
 * The VPN is ingress-only: its DNS A record should always match the current WAN IP.
 * If they differ (and both are resolved), highlight the VPN IP as stale/mismatched.
 * Skips comparison if either value is still loading ("--") or "unknown".
 */
function checkVpnWanMismatch() {
    const wanEl = document.getElementById('wanIpDisplay');
    const vpnEl = document.getElementById('vpnIpDisplay');
    if (!wanEl || !vpnEl) return;

    const wanIp = (wanEl.textContent || '').trim();
    const vpnIp = (vpnEl.textContent || '').trim();

    const unresolved = ['--', 'unknown', ''];
    if (unresolved.includes(wanIp) || unresolved.includes(vpnIp)) {
        vpnEl.classList.remove('vpn-mismatch');
        vpnEl.title = '';
        return;
    }

    if (vpnIp !== wanIp) {
        vpnEl.classList.add('vpn-mismatch');
        vpnEl.title = 'VPN DNS record (' + vpnIp + ') does not match WAN IP (' + wanIp + ') — inbound VPN may be unreachable';
    } else {
        vpnEl.classList.remove('vpn-mismatch');
        vpnEl.title = '';
    }
}

// Run the check after every HTMX swap that updates WAN or VPN display
document.body.addEventListener('htmx:afterSwap', function (evt) {
    const targetId = evt.detail && evt.detail.target ? evt.detail.target.id : null;
    if (targetId === 'wanIpDisplay' || targetId === 'vpnIpDisplay') {
        checkVpnWanMismatch();
    }
});