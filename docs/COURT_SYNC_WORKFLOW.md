# Court Sync Workflow — Phase 6A

## Link

1. Settings → Court Integrations → configure provider → Test Connection  
2. Open Court Case → Court Updates → select connection → Search provider  
3. Confirm match (ambiguous / low confidence requires `confirmed=true`)  
4. Store `court_case_external_links` without overwriting local case identity  

## Sync (manual)

1. **Check Court Updates** → `POST /court-cases/{id}/sync`  
2. Provider payload normalized → `external_source_records` snapshot  
3. Diff vs local → `court_sync_proposals` (pending)  
4. Missing provider fields never clear local data  
5. Nothing auto-applied (`meta.applied=false`)  

## Review

| Action | Effect |
|--------|--------|
| Accept `next_hearing_at` | `HearingService::update/create` — history kept; reminder caches invalidated |
| Accept `title` / `status` | Updates local court case |
| Accept `courtroom` / `bench` | Updates upcoming scheduled hearing listing fields |
| Accept `stage` | Stored on link metadata (non-destructive) |
| Accept `new_order:*` | Creates `court_orders` metadata row + `external_source_records` (no false PDF claim) |
| Reject | Preserves local data; audited |

## Scheduled sync

`DispatchScheduledCourtSyncs` hourly — only `auto_sync_enabled` + `connected` connections excluding manual/file. Not enabled by default for unconfigured external providers.

## Notifications

`CourtUpdateReviewRequired` in-app when proposals are created. Clients are not notified of unverified updates. Email only if separately configured (not claimed verified here).
