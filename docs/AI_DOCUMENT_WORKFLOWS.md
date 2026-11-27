# AI Document Workflows

## Court order summary

`POST /api/v1/ai/court-orders/{id}/summarize`  
Uses order summary text and/or an authorized `document_id`. Never overwrites the court order. Output is a generation request draft for review.

## Document analysis

`POST /api/v1/ai/documents/{id}/analyze`  
Respects document policies and quarantine. TXT / DOCX / text-layer PDF supported; scanned PDFs fail explicitly without OCR.

## Drafting

`POST /api/v1/ai/drafts`  
Integrates `GenerateDocumentService` / `generated_documents` as **draft**. No auto-approve, auto-share, or auto-file.

## Hearing assistance

Uses Phase 6B hearing preparation records. AI brief is a draft; checklist/task suggestions require advocate confirmation (`confirm=true`). Deadlines remain unverified.
