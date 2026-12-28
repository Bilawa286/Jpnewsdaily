# JP News Daily (jpnewsdaily.com) — Dockerized Japanese WordPress News Portal

Production-ready, 100% Japanese-language WordPress news website inspired by Yahoo! Japan News, built for Render's Free Hobby plan (`runtime: docker`).

## Features
- **Docker + Render Ready:** Built on `wordpress:php8.2-apache`, binds dynamically to `0.0.0.0:${PORT:-80}`, handles Render HTTPS reverse-proxy headers, and includes `render.yaml`.
- **Zero-Config Boot + Seamless MySQL Upgrade:** Runs immediately out of the box with the official WordPress Performance Team `sqlite-database-integration` plugin when `WORDPRESS_DB_HOST` is unset, and switches automatically to external MySQL/MariaDB (with optional TLS via `WORDPRESS_DB_SSL=true`) when configured.
- **100% Japanese Frontend UI:** Strictly Japanese navigation, search bar, `新着` / `速報` badges, JST dates, comment form, pagination, validation messages, and 404 page — zero English strings visible on the frontend.
- **Modern Animated News Theme (`jpnewsdaily`):** Ken Burns slow-zoom featured story carousel, scrolling breaking-news ticker, Yahoo-style Top Headlines & Trending Ranking sidebar, interactive Photo Gallery lightbox, and multi-column category blocks.
- **Auto-Seeded Content:** Automatically installs WordPress in Japanese (`ja`, `Asia/Tokyo`), creates 8 Japanese news categories, imports 14 local editorial JPEG images, and seeds 14 realistic Japanese news articles + reader comments on first boot.

For a beginner-friendly step-by-step deployment guide in Roman Urdu/Hindi, see **`README_URDU_HINDI.md`**.
