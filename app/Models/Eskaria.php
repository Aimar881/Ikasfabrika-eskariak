<?php

namespace App\Models;

use App\Enums\Egoera;
use App\Enums\Lehentasuna;
use Database\Factories\EskariaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Egoera $egoera
 * @property Lehentasuna $lehentasuna
 * @property Carbon $hasiera_data
 * @property Carbon $muga_data
 */
#[Table('eskariak')]
#[Fillable([
    'izenburua', 'deskribapena', 'arduradun_saila_id', 'estazioa_id',
    'lehentasuna', 'hasiera_data', 'muga_data',
])]
class Eskaria extends Model
{
    /** @use HasFactory<EskariaFactory> */
    use HasFactory;

    protected $attributes = [
        'egoera' => 'zain',
        'aurrerapena' => 0,
    ];

    protected function casts(): array
    {
        return [
            'egoera' => Egoera::class,
            'lehentasuna' => Lehentasuna::class,
            'hasiera_data' => 'date',
            'muga_data' => 'date',
            'itxiera_data' => 'datetime',
            'aurrerapena' => 'integer',
        ];
    }

    /** @return BelongsTo<Saila, $this> */
    public function eskatzaileSaila(): BelongsTo
    {
        return $this->belongsTo(Saila::class, 'eskatzaile_saila_id');
    }

    /** @return BelongsTo<Saila, $this> */
    public function arduradunSaila(): BelongsTo
    {
        return $this->belongsTo(Saila::class, 'arduradun_saila_id');
    }

    /** @return BelongsTo<User, $this> */
    public function sortzailea(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sortzailea_id');
    }

    /** @return BelongsTo<Estazioa, $this> */
    public function estazioa(): BelongsTo
    {
        return $this->belongsTo(Estazioa::class);
    }

    /** @return HasMany<Jarduera, $this> */
    public function jarduerak(): HasMany
    {
        return $this->hasMany(Jarduera::class)->oldest()->orderBy('id');
    }

    /** @return HasMany<Eranskina, $this> */
    public function eranskinak(): HasMany
    {
        return $this->hasMany(Eranskina::class);
    }

    /** Eskaria sortzean erantsitako fitxategiak (ez oharretakoak). */
    /** @return HasMany<Eranskina, $this> */
    public function eranskinNagusiak(): HasMany
    {
        return $this->eranskinak()->whereNull('jarduera_id');
    }

    /** Eskari hau zein eskariren zain dagoen. */
    /** @return BelongsToMany<Eskaria, $this> */
    public function aurrekoak(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'eskari_mendekotasunak', 'eskaria_id', 'aurrekoa_id');
    }

    /** Zein eskari dauden honen zain. */
    /** @return BelongsToMany<Eskaria, $this> */
    public function ondorengoak(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'eskari_mendekotasunak', 'aurrekoa_id', 'eskaria_id');
    }

    public function irekita(): bool
    {
        return $this->egoera->irekita();
    }

    public function atzeratuta(): bool
    {
        return $this->irekita() && $this->muga_data->lt(today());
    }

    /** Zenbat egun falta diren mugara (negatiboa: atzeratuta). */
    public function mugaraEgunak(): int
    {
        return (int) today()->diffInDays($this->muga_data, false);
    }

    /** @param Builder<self> $query */
    public function scopeIrekiak(Builder $query): void
    {
        $query->whereIn('egoera', array_map(fn (Egoera $e) => $e->value, Egoera::irekiak()));
    }

    /** @param Builder<self> $query */
    public function scopeAtzeratuak(Builder $query): void
    {
        $query->irekiak()->whereDate('muga_data', '<', today());
    }
}
