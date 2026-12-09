# sakthivelraja.com

Website files live in `site/` (mirror of the server's `public_html`).

## How changes go live
1. Changes are made on a `claude/...` branch → auto-deployed to **preview.sakthivelraja.com**.
2. After approval, the branch is merged into `main` → auto-deployed to **www.sakthivelraja.com**.

## Pulling the current live site into the repo
Actions tab → "Import from live server" → Run workflow.

## Required GitHub settings (Settings → Secrets and variables → Actions)
Secrets: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`
Optional variables: `LIVE_DIR` (default `public_html/`), `PREVIEW_DIR` (default `preview.sakthivelraja.com/`)
