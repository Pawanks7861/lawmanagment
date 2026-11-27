# Roles & Permissions — Advocate Suite

Permissions are enforced via **Spatie Laravel Permission** plus Laravel Policies and matter-level checks. Role names alone are not sufficient.

## Platform

| Role | Access |
|------|--------|
| Platform Super Admin | Chambers, subscriptions/settings health, technical audit. **No default access to confidential legal documents.** |

## Chamber roles (seeded)

| Role | Typical access |
|------|----------------|
| Chamber Owner / Senior Advocate | Settings, team, clients, matters, fees, reports, permissions |
| Advocate | Assigned/authorized matters, hearings, documents, tasks |
| Junior Advocate | Assigned work, drafts, notes, tasks pending review |
| Clerk | Filing support, authorized uploads, cause lists, admin hearing data, physical files |
| Accounts | Fee records, invoices, receipts, expenses, financial reports |
| Client | Explicitly shared matters/documents only; portal |

## Example permissions

```
clients.view, clients.create, clients.update, clients.delete
matters.view, matters.create, matters.update, matters.assign
hearings.create, hearings.update
documents.upload, documents.download, documents.delete
invoices.create, invoices.approve
reports.view
settings.manage
```

Chamber owners can assign these to custom roles (API/seeded; UI role-builder continues to mature).

## Matter-level authorization

Belonging to a chamber does **not** automatically grant access to every confidential matter. Assignments and confidentiality classification further restrict visibility (see `MatterAccess` and policies).

## Client portal isolation

Clients must never retrieve another client's matter by changing URL/IDs. Portal controllers resolve access via share/portal access tables and return **404** when unauthorized.
