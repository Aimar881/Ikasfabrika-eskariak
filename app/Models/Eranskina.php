<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('eranskinak')]
#[Fillable(['eskaria_id', 'jarduera_id', 'user_id', 'jatorrizko_izena', 'bidea', 'mime', 'tamaina'])]
#[Hidden(['bidea'])]
class Eranskina extends Model
{
    /** Nabigatzailean aurrebista gisa erakutsi daitezkeen irudi-motak (SVG ez: script-ak izan ditzake). */
    public const AURREBISTA_MOTAK = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    protected function casts(): array
    {
        return ['tamaina' => 'integer'];
    }

    /** @return BelongsTo<Eskaria, $this> */
    public function eskaria(): BelongsTo
    {
        return $this->belongsTo(Eskaria::class);
    }

    /** @return BelongsTo<User, $this> */
    public function igotzailea(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function irudiaDa(): bool
    {
        return in_array($this->mime, self::AURREBISTA_MOTAK, true);
    }

    public function luzapena(): string
    {
        return mb_strtoupper(mb_substr(pathinfo($this->jatorrizko_izena, PATHINFO_EXTENSION), 0, 4));
    }

    /** Tamaina irakurgarria, euskal formatuan (koma hamartarra). */
    public function tamainaTestua(): string
    {
        if ($this->tamaina >= 1048576) {
            return number_format($this->tamaina / 1048576, 1, ',', '.').' MB';
        }

        return max(1, (int) round($this->tamaina / 1024)).' KB';
    }
}
