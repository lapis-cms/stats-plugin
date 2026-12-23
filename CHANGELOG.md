# Changelog

## 1.1.1 – 2026-12-23

- Remove the Composer advisory exception and test with the patched Tempest 3.x branch.
- Audit dependencies weekly, pin GitHub Actions and verify Packagist updates after each release.

## 1.1.0 – 2026-12-22

- Added MCP support for Lapis 1.3+: read-only `stats_summary` tool (`period`: `7d`/`30d`/`12m`/`all`, optional `today`) and `lapis://stats/summary` JSON resource.

## 1.0.0 – 2026-12-01

The first release, for Lapis 1.0: cookie-free page views, daily visitors and referring sites, counted by a small script on the pages visitors see, shown in the toolbar (More → Statistics) for the last 7 or 30 days (day by day) or 12 months and all time (month by month). English and Hungarian texts.
