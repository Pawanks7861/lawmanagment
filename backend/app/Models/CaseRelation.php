<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToChamber;

class CaseRelation extends Model
{
    use HasFactory;
    use BelongsToChamber;

    protected $table = 'case_relations';

    protected $fillable = ['chamber_id'];

    protected $guarded = ['id'];
}
