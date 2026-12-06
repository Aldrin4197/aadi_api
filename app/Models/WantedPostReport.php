<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WantedPostReport extends Model
{
    use HasUlids;

    protected $fillable = ['wanted_post_id', 'reporter_id', 'reason', 'status', 'reviewed_by', 'reviewed_at'];

    protected $casts = ['reviewed_at' => 'datetime'];

    public function post(): BelongsTo
    {
        return $this->belongsTo(WantedPost::class, 'wanted_post_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }
}
