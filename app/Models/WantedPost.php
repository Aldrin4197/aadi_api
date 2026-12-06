<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WantedPost extends Model
{
    use HasUlids;

    protected $fillable = ['user_id', 'service', 'title', 'details', 'city', 'needed_on', 'budget', 'status'];

    protected $casts = ['needed_on' => 'date:Y-m-d'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(WantedPostPhoto::class)->orderBy('position');
    }

    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'wanted_post_likes');
    }
}
