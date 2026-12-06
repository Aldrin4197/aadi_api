<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WantedPostPhoto extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $fillable = ['path', 'position'];

    public function post(): BelongsTo
    {
        return $this->belongsTo(WantedPost::class, 'wanted_post_id');
    }
}
