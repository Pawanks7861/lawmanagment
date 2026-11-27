@extends('pdf.layout')

@section('content')
    <div class="section">
        <div class="label">Internal generated draft</div>
        <div style="margin-top:4px;">
            @if($document->matter)
                Matter {{ $document->matter->matter_number }}
                @if($document->matter->client)
                    &middot; {{ $document->matter->client->name }}
                @endif
            @endif
            @if($document->template)
                &middot; Template: {{ $document->template->name }}
            @endif
            &middot; Status: {{ is_object($document->status) ? $document->status->value : $document->status }}
        </div>
    </div>

    <div class="section" style="white-space: pre-wrap; line-height: 1.55; font-size: 12px;">
{!! nl2br(e($document->body)) !!}
    </div>

    <div class="section" style="margin-top: 24px; font-size: 9px; color: #80796F;">
        Template drafts are internal chamber work product until expressly approved and shared.
        This export is generated from saved draft content and is not a scanned upload.
    </div>
@endsection
