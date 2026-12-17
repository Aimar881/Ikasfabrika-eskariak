<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('estazioak')]
#[Fillable(['izena', 'ordena', 'aktibo'])]
class Estazioa extends Model
{
    protected function casts(): array
    {
        return ['aktibo' => 'boolean', 'ordena' => 'integer'];
    }

    /** @return HasMany<Eskaria, $this> */
    public function eskariak(): HasMany
    {
        return $this->hasMany(Eskaria::class);
    }

    /** @param Builder<self> $query */
    public function scopeOrdenatuta(Builder $query): void
    {
        $query->orderBy('ordena')->orderBy('izena');
    }
}
