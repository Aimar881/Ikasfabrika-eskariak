<?php

namespace App\Models;

use App\Enums\Egoera;
use App\Enums\JardueraMota;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('jarduerak')]
#[Fillable(['user_id', 'mota', 'egoera_aurrekoa', 'egoera_berria', 'aurrerapena', 'testua'])]
class Jarduera extends Model
{
    protected function casts(): array
    {
        return [
            'mota' => JardueraMota::class,
            'egoera_aurrekoa' => Egoera::class,
            'egoera_berria' => Egoera::class,
            'aurrerapena' => 'integer',
        ];
    }

    /** @return BelongsTo<Eskaria, $this> */
    public function eskaria(): BelongsTo
    {
        return $this->belongsTo(Eskaria::class);
    }

    /** @return BelongsTo<User, $this> */
    public function egilea(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<Eranskina, $this> */
    public function eranskinak(): HasMany
    {
        return $this->hasMany(Eranskina::class);
    }
}
