-- php/schema.sql
-- Casa Delta Homelab Dashboard - SQLite schema (public-safe)

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS tiles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    section TEXT NOT NULL,              -- e.g. local, cloud, nodes, apps
    name TEXT NOT NULL,                 -- short label
    description TEXT NOT NULL DEFAULT '',
    icon TEXT NOT NULL DEFAULT '',       -- relative path like images/opnsense.png
    href TEXT NOT NULL DEFAULT '',       -- e.g. http://<host>/
    ping_ip TEXT NULL,                  -- IPv4 for ping.php (optional)
    sort_order INTEGER NOT NULL DEFAULT 0,
    wol INTEGER NOT NULL DEFAULT 0,  -- wake on lan enabled 1=true, 0=false
    enabled INTEGER NOT NULL DEFAULT 1,  -- 1=true, 0=false
    created_at INTEGER NOT NULL DEFAULT (unixepoch()),
    updated_at INTEGER NOT NULL DEFAULT (unixepoch())
);

CREATE INDEX IF NOT EXISTS idx_tiles_section_order
ON tiles(section, sort_order, id);

CREATE INDEX IF NOT EXISTS idx_tiles_enabled
ON tiles(enabled);

-- (Optional) lightweight key/value settings for non-secret config
CREATE TABLE IF NOT EXISTS settings (
    k TEXT PRIMARY KEY,
    v TEXT NOT NULL,
    updated_at INTEGER NOT NULL DEFAULT (unixepoch())
);
