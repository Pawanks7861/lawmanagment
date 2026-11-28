<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToChamber;

class MatterClient extends Model
{
    use HasFactory;
    use BelongsToChamber;

    protected $table = 'matter_clients';

    protected $fillable = ['chamber_id'];

    protected $guarded = ['id'];
}
