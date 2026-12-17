<?php

namespace App\Models;

use Database\Factories\SailaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('sailak')]
#[Fillable(['kodea', 'izena'])]
class Saila extends Model
{
    /** @use HasFactory<SailaFactory> */
    use HasFactory;

    /** @return HasMany<User, $this> */
    public function erabiltzaileak(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<Eskaria, $this> */
    public function jasotakoEskariak(): HasMany
    {
        return $this->hasMany(Eskaria::class, 'arduradun_saila_id');
    }

    /** @return HasMany<Eskaria, $this> */
    public function bidalitakoEskariak(): HasMany
    {
        return $this->hasMany(Eskaria::class, 'eskatzaile_saila_id');
    }
}
