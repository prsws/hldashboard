# Casa Delta Homelab Dashboard

A lightweight, single-page homelab dashboard designed to run inside an OPNsense appliance's nginx web server. It provides at-a-glance status for local network devices, nodes, cloud services, and applications — all without depending on any other host being up.

## Stack

- **[Pico.css](https://picocss.com/)** v2.1.1 — Minimal classless CSS framework (self-hosted)
- **[HTMX](https://htmx.org/)** v2.0.8 — Lightweight HTML-over-the-wire interactivity (self-hosted)
- **PHP 8.3** — Server-side helpers for API calls and ping checks
- **SQLite** — Optional caching layer for API responses

## Features

- **Live clock** — Client-side date/time updated every second
- **OPNsense uptime** — Polled every second via the OPNsense API with a 10-second SQLite cache
- **WAN IP & VPN IP** — Polled every minute from ifconfig.me and MIAB DNS API
- **Ping status** — ICMP ping checks for local network devices and nodes, polled every 60 seconds with emoji indicators (🟢 ▲ Up / 🔴 ▼ Down)
- **Dark/Light theme** — Toggle with persistence in localStorage
- **Responsive** — Works on desktop, iPad, and iPhone

## Project Structure
dashboard/
├── css/
│   ├── pico.min.css # Pico.css framework (self-hosted)
│   └── styles.css # Custom dashboard styles
├── images/ # Service logos and icons
├── js/
│   ├── htmx.min.js # HTMX framework (self-hosted)
│   └── scripts.js # Theme toggle, clock, ping event handle
├── php/
│   ├── data/ # SQLite cache database (auto-created)
│   ├── get-opnsense-uptime.php
│   ├── get-wan-ip.php
│   ├── get-vpn-ip.php
│   ├── ping.php
│   ├── phpinfo.php
├── .env.example # Template of required environment variables (safe to commit)
├── .env # API credentials (not committed to public repos)
├── index.html # Main dashboard page
└── README.md

## Configuration

1. Copy `.env.example` to `.env`
2. Fill in the values in `.env`

`.env` contains secrets and must never be committed to source control.


PHP scripts fall back to hardcoded defaults if `.env` is not readable. Credential hardening is planned for a future iteration.

## Deployment

1. Copy the entire `dashboard/` directory to the OPNsense nginx web root (typically `/var/www/`)
2. Ensure PHP 8.3+ is available with the `curl` and `sqlite3` extensions
3. Place the `.env` file alongside the PHP scripts' parent directory
4. Verify the nginx configuration serves `.php` files through PHP-FPM

## Authors

- **José F. Reyes Santana** — Project creator, design, and ongoing development
- **Claude (Anthropic AI Assistant)** — Code development, architecture guidance, and implementation

## License

Private project — All rights reserved © 2026 José F. Reyes Santana
