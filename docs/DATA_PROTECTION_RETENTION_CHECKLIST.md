# Data Protection & Retention Checklist (India / DPDP awareness)

**Not legal advice. Not a DPDP compliance certification.**

| Topic | Engineering status | Operator / counsel action |
|-------|--------------------|---------------------------|
| Privacy notice | Placeholder — product should surface chamber notice | Draft with counsel |
| Purpose limitation | App modules map to practice management | Confirm lawful purposes |
| Access controls | Roles + matter policies | Periodic access reviews |
| Retention | Configurable policy **not fully productized** | Define matter/invoice/audit retention |
| Export / correction | Partial via UI/APIs | Define subject-request SOP |
| Deletion vs legal hold | Do **not** auto-delete invoices/audit/court records on account close | Written retention schedule |
| Processors (SMTP, AI, court, hosting) | Documented optional | DPAs / contracts |
| Cross-border AI | Acknowledgement flag for openai_compatible | Counsel review before enable |
| Incident response | `docs/INCIDENT_RESPONSE.md` | Name contacts |

Legal records may outlive ordinary user accounts — deletion requests must be reviewed against lawful retention.
