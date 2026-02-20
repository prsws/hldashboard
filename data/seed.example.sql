-- php/seed.example.sql
-- Example data (safe to commit). Replace placeholders after copying.

INSERT INTO tiles (section, name, description, icon, href, ping_ip, sort_order, wol, enabled) VALUES
('local', 'router', 'Router/Firewall', 'images/opnsense.png', 'http://<router-host>/', NULL, 10, 0, 1),
('local', 'switch1', 'Backbone Switch', 'images/switchlogo.png', 'http://<switch1-host>/', NULL, 20, 0, 1),
('local', 'switch2', 'Switch 2', 'images/switchlogo.png', 'http://<switch2-host>/', NULL, 30, 0, 1),

('cloud', 'Uptime Kuma', 'Status Monitor', 'images/uptimekuma.svg', 'https://<uptime-kuma-host>/', NULL, 10, 0, 1),
('cloud', 'Mail Admin', 'Email/DNS Management', 'images/miablogo.png', 'https://<mail-host>/admin', NULL, 20, 0, 1),
('cloud', 'DigitalOcean', 'Cloud Server Management', 'images/digitalocean.png', 'https://cloud.digitalocean.com', NULL, 30, 0, 1),

('nodes', 'nas', 'Storage', 'images/synology.png', 'http://<nas-host>/', NULL, 10, 1, 1),
('nodes', 'ha', 'Home Assistant', 'images/home-assistant.png', 'http://<ha-host>/', NULL, 20, 0, 1),

('apps', 'paperless-ngx', 'Document Management', 'images/paperless-ng.png', 'http://<paperless-host>/', NULL, 10, 0, 1),
('apps', 'jellyfin', 'Media Server', 'images/jellyfin.png', 'http://<jellyfin-host>/', NULL, 20, 0, 1);
