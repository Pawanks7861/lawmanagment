<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToChamber;

class TaskAttachment extends Model
{
    use HasFactory;
    use BelongsToChamber;

    protected $table = 'task_attachments';

    protected $fillable = ['chamber_id'];

    protected $guarded = ['id'];
}
