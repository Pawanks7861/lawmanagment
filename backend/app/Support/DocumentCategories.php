<?php

namespace App\Support;

class DocumentCategories
{
    public const ALL = [
        'petitions',
        'applications',
        'affidavits',
        'replies',
        'written_statements',
        'evidence',
        'orders',
        'judgments',
        'contracts',
        'notices',
        'client_documents',
        'internal_drafts',
    ];

    public const TEMPLATE_DISCLAIMER = 'Generated templates are not legally sufficient for every court or case. Review with qualified counsel before filing.';
}