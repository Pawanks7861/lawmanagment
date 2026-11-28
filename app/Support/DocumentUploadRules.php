<?php

namespace App\Support;

class DocumentUploadRules
{
    public const MAX_BYTES = 25 * 1024 * 1024;

    public const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png', 'rtf'];

    public const ALLOWED_MIMES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'text/plain',
        'image/jpeg',
        'image/png',
        'application/rtf',
        'text/rtf',
    ];
}