# Phase 6D — Implementation Plan

**Date:** 2026-11-27  
**Pre-6D baseline (Phase 6C):** Laravel **97 / 442** · Playwright **24** · webpack pass · tsc pass

## Audit summary

| Area | Existing | Gap for 6D |
|------|----------|------------|
| Dashboard | Aggregates + charts | Richer filters, clickable cards, inactive matters, prep/follow-ups |
| Reports | Category/advocate/fees/CSV/PDF | Daily diary, inactive cases, adjournments, task/deadline lists, invoice register, team workload UI |
| My Legal Day | Phase 6B aggregate | Mobile home polish + quick actions |
| Mobile | Responsive pages | Bottom nav, compact diary/hearing actions |
| PWA | None | Manifest + installable shell; **no confidential offline cache** |
| Quick actions | Dashboard subset | Expand links to existing create flows |
| Team | Settings/team members | Workload board with reassignment via existing task APIs |

## Reuse

`ReportService`, `DashboardController`, `MyLegalDayService`, `HearingService`, DomPDF exports, Money helpers, Spatie policies. No duplicate finance math. No new frontend framework.

## Additive work (no DB reset)

- Extend report APIs (diary, inactive matters, adjournments, pending/overdue tasks, invoice register, monthly income, team productivity)
- Dashboard analytics endpoint with date/advocate filters
- UI: Daily Court Diary, Reports hub expansion, Team Workload, mobile bottom nav, PWA manifest
- Optional indexes migration only if query plans justify

## Explicit non-claims

Operational reports ≠ statutory accounting. PWA ≠ offline case vault. No productivity “rankings” of advocate competence.
