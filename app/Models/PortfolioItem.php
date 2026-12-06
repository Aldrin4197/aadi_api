<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PortfolioItem extends Model
{
    use HasUlids;

    protected $fillable = ['user_id', 'service', 'title', 'description', 'availability'];

    public function photos(): HasMany
    {
        return $this->hasMany(PortfolioPhoto::class)->orderBy('created_at')->orderBy('id');
    }
}
