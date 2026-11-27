<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\BelongsToChamber;

class ChamberBranch extends Model
{
    use HasFactory;
    use SoftDeletes;
    use BelongsToChamber;

    protected $table = 'chamber_branches';

    protected $fillable = ['chamber_id'];

    protected $guarded = ['id'];
}
