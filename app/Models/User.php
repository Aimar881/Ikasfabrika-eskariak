<?php

namespace App\Models;

use App\Enums\Rola;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'saila_id', 'rola', 'aktibo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'azken_saioa' => 'datetime',
            'password' => 'hashed',
            'rola' => Rola::class,
            'aktibo' => 'boolean',
        ];
    }

    /** @return BelongsTo<Saila, $this> */
    public function saila(): BelongsTo
    {
        return $this->belongsTo(Saila::class);
    }

    public function isAdmin(): bool
    {
        return $this->rola === Rola::Administratzailea;
    }

    public function sailekoaDa(?int $sailaId): bool
    {
        return $sailaId !== null && $this->saila_id === $sailaId;
    }

    /** Izenaren inizialak (abatarrerako). */
    public function inizialak(): string
    {
        $hitzak = preg_split('/\s+/u', trim($this->name)) ?: [];

        return mb_strtoupper(implode('', array_map(fn ($h) => mb_substr($h, 0, 1), array_slice($hitzak, 0, 2))));
    }
}
