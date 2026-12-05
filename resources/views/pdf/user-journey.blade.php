<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Advocate Suite — User Journey</title>
    <style>
        @page { margin: 18mm 16mm 18mm 16mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #211C19; line-height: 1.45; margin: 0; }
        .brand { color: #B58A49; font-size: 10px; letter-spacing: 1.2px; text-transform: uppercase; }
        h1 { font-size: 20px; margin: 6px 0 4px; color: #211C19; }
        .subtitle { color: #5C534A; font-size: 11px; margin-bottom: 14px; }
        .meta { font-size: 9px; color: #80796F; margin-bottom: 16px; border-bottom: 2px solid #B58A49; padding-bottom: 10px; }
        h2 { font-size: 13px; color: #B58A49; margin: 16px 0 6px; border-bottom: 1px solid #E8E0D5; padding-bottom: 4px; }
        h3 { font-size: 11px; color: #211C19; margin: 12px 0 4px; }
        ol { margin: 4px 0 8px 18px; padding: 0; }
        li { margin-bottom: 3px; }
        .note { font-size: 9px; color: #5C534A; background: #F7F3EE; border-left: 3px solid #B58A49; padding: 6px 8px; margin: 8px 0; }
        .path { font-size: 9px; color: #80796F; }
        .footer { position: fixed; bottom: -8mm; left: 0; right: 0; font-size: 8px; color: #80796F; border-top: 1px solid #E8E0D5; padding-top: 4px; }
        .toc li { margin-bottom: 2px; }
    </style>
</head>
<body>
    <div class="brand">Advocate Suite</div>
    <h1>User Journey Guide</h1>
    <div class="subtitle">End-to-end chamber workflows for advocates, clerks, and clients</div>
    <div class="meta">Generated {{ $generatedAt }} &middot; Practice management reference (not legal advice)</div>

    <h2>At a glance</h2>
    <ol class="toc">
        <li>Journey A — New client to active court case</li>
        <li>Journey B — Daily hearing workflow</li>
        <li>Journey C — Client communication (portal)</li>
        <li>Journey D — Billing</li>
        <li>Journey E — Chamber collaboration</li>
        <li>Supporting flows — cause lists, templates, court sync, AI, analytics</li>
    </ol>

    <h2>Journey A — New client to active court case</h2>
    <p class="path">UI: Clients → Matters → Court Cases → Documents → Hearings → Tasks → Dashboard</p>
    <ol>
        <li>Advocate signs in to the chamber workspace.</li>
        <li>Creates a <strong>client</strong> (duplicate hints may appear).</li>
        <li>Optionally runs a <strong>conflict check</strong> — possible matches only; not automatic legal clearance.</li>
        <li>Opens a <strong>matter</strong> linked to the client (matter number auto-generated).</li>
        <li>Adds parties / advocate assignments as needed.</li>
        <li>Creates a <strong>court case</strong> under the matter (CNR optional).</li>
        <li>Uploads <strong>documents</strong> (drag-and-drop or browse).</li>
        <li>Schedules a <strong>hearing</strong>.</li>
        <li>Creates preparation <strong>tasks</strong> / deadlines.</li>
        <li>Work appears on dashboard KPIs, calendar, and upcoming hearings.</li>
    </ol>

    <h2>Journey B — Daily hearing workflow</h2>
    <p class="path">UI: My Legal Day → Hearing → Prepare → Complete outcome</p>
    <ol>
        <li>Open <strong>My Legal Day</strong> for today / tomorrow.</li>
        <li>Select a hearing and open preparation.</li>
        <li>Work the checklist: assign items, link documents, write case brief.</li>
        <li>Confirm <strong>Ready</strong> only after required items and advocate confirmation.</li>
        <li>After court: <strong>Record outcome</strong>.</li>
        <li>Set the next hearing date explicitly when creating the next listing.</li>
        <li>Optional follow-up tasks, fee, or expense (no auto-invoice).</li>
        <li>Optional client update as draft → approve before portal visibility.</li>
        <li>History is preserved on reschedule/complete (no silent overwrite).</li>
    </ol>

    <h2>Journey C — Client communication</h2>
    <p class="path">UI: Team / invitations → Client Portal</p>
    <ol>
        <li>Chamber invites the client with matter access.</li>
        <li>Client activates account and lands in the portal.</li>
        <li>Client sees shared matter and <strong>approved</strong> updates only.</li>
        <li>Client uploads requested documents.</li>
        <li>Advocate is notified and reviews uploads.</li>
        <li>Internal drafts stay hidden from the portal.</li>
    </ol>

    <h2>Journey D — Billing</h2>
    <p class="path">UI: Fees &amp; Accounts → Agreements / Entries / Invoices / Payments</p>
    <ol>
        <li>Create a fee agreement.</li>
        <li>Record fee entries and/or invoice line items.</li>
        <li>Finalize the invoice (tax from chamber settings).</li>
        <li>Record payment and allocate.</li>
        <li>Outstanding balance updates; reports/dashboard reflect totals.</li>
    </ol>
    <div class="note"><strong>Disclaimer:</strong> Fee tracking is practice management tooling, not certified trust accounting.</div>

    <h2>Journey E — Chamber collaboration</h2>
    <p class="path">UI: Team → Matters → Documents</p>
    <ol>
        <li>Owner invites a junior and assigns role/permissions.</li>
        <li>Assigns a matter (or tasks).</li>
        <li>Junior uploads a draft document version.</li>
        <li>Senior reviews; approved/shared artifacts become available to permitted users.</li>
        <li>Activity / audit records are retained.</li>
    </ol>

    <h2>Supporting flows</h2>

    <h3>Cause lists</h3>
    <ol>
        <li>Upload CSV/TXT → preview (nothing saved yet).</li>
        <li>Resolve unmatched rows with manual matches if needed.</li>
        <li>Confirm import (idempotent by import key).</li>
        <li>Entries appear under Cause Lists; cases stay unverified until reviewed.</li>
    </ol>
    <div class="note">Manual entry and authorized file import only. No unauthorized scraping.</div>

    <h3>Document templates</h3>
    <ol>
        <li>Documents → Templates → create or open a template.</li>
        <li>Select matter → Preview placeholders → Generate draft.</li>
        <li>Edit draft under Generated Drafts; review before use.</li>
    </ol>
    <div class="note">Templates are not court-universal; review with counsel before filing.</div>

    <h3>Court data integration</h3>
    <ol>
        <li>Settings → Court Integrations → configure provider → Test Connection.</li>
        <li>Court Case → Court Updates → search, link, Check Court Updates.</li>
        <li>Review proposals (accept/reject). Nothing auto-overwrites local data.</li>
        <li>Provider updates are not official court confirmation until reviewed.</li>
    </ol>

    <h3>AI Legal Assistant</h3>
    <ol>
        <li>Owner enables AI in Settings (off by default).</li>
        <li>Assistant / research / drafting produce <strong>reviewable drafts</strong> only.</li>
        <li>Existing modules work with AI disabled.</li>
    </ol>

    <h3>Settings (chamber &amp; profile)</h3>
    <ol>
        <li>Settings → edit chamber name, contact, address (owners).</li>
        <li>Update personal name, email, phone, designation.</li>
        <li>Manage courts, roles, integrations, and security from linked pages.</li>
    </ol>

    <div class="footer">
        Advocate Suite &middot; User Journey Guide &middot; Confidential practice reference
    </div>
</body>
</html>
