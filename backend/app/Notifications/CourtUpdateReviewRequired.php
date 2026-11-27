<?php

namespace App\Notifications;

use App\Models\CourtCase;
use App\Models\CourtSyncProposal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class CourtUpdateReviewRequired extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  list<CourtSyncProposal>  $proposals */
    public function __construct(
        private readonly CourtCase $case,
        private readonly array $proposals,
    ) {}

    public function via(object $notifiable): array
    {
        return ['app_database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $first = $this->proposals[0] ?? null;

        return [
            'type' => 'court_update_review_required',
            'title' => 'Court Update — Review Required',
            'message' => sprintf(
                'Case %s: provider reported changes (%s). Review before applying.',
                $this->case->case_number,
                $first?->field_key ?? 'updates'
            ),
            'court_case_id' => $this->case->id,
            'matter_id' => $this->case->matter_id,
            'proposal_ids' => array_map(fn (CourtSyncProposal $p) => $p->id, $this->proposals),
            'existing' => $first?->existing_value,
            'proposed' => $first?->proposed_value,
            'action' => 'Review Court Update',
            'is_official_confirmation' => false,
        ];
    }
}
