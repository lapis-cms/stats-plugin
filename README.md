# Lapis statistics

Open **More → Statistics** in [Lapis CMS](https://lapis-cms.dev) to see page views, visitor counts and the sites that sent visitors to you. Choose daily totals for the last 7 or 30 days, or monthly totals for the last 12 months or all time.

```bash
composer require lapis/stats
```

Nothing to set up: counting starts with the next visit.

## How it counts

Every page a visitor sees gets a tiny script (about 300 bytes) before `</body>`. Once the page has loaded, it sends the path and the referring site to `/lapis-stats/hit`. That way pages served from the page cache are counted too, and most bots are not, as they run no scripts. Browsers driven by a program (`navigator.webdriver`) send nothing, and neither do signed-in editors, who get no script.

A path is only counted when it is a page of the site, since anyone can send one. The query string is not stored.

## Without cookies, without IP addresses

The plugin uses `SIGNING_KEY` to calculate a daily identifier from the date, IP address and browser. It counts each identifier once per day and deletes it the next day. It does not store the IP address, set cookies or save data in the browser.

Check which privacy notices and consent rules apply to your site.

Someone who visits on two days counts twice. Two people who share an IP address and use the same browser on the same day may count as one visitor.

## What is stored

| Table | What |
|---|---|
| `stats_days` | views and visitors per day |
| `stats_pages` | views per page and day |
| `stats_referrers` | views per referring site and day (the host only, e.g. `google.com`) |
| `stats_seen` | the day's visitor hashes, deleted the next day |

The counts per day are kept for good (they are small), so every period can be shown later: the panel adds them up per day or per month. They come from a Tempest migration, on SQLite, MySQL and PostgreSQL.

The plugin includes English and Hungarian translations. To change the wording, override `stats.*` in `app/localization.<locale>.yml`.

## MCP

With Lapis 1.3+, the plugin registers read-only MCP capabilities automatically over both stdio (`./lapis mcp`) and remote HTTP (`/_lapis/mcp`):

- **Tool `stats_summary`:** returns views, daily visitors, per-day or per-month series, top pages and top referrers. Accepts optional `period` (`7d`, `30d` default, `12m`, or `all`) and `today` (`YYYY-MM-DD`).
- **Resource `lapis://stats/summary`:** returns the last 30 days summary as `application/json`.
