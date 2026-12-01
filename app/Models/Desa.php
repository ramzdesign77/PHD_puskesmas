<?php

namespace App\Models;

use App\Models\Concerns\HasCustomId;
use Illuminate\Database\Eloquent\Model;

class Desa extends Model
{
    use HasCustomId;

    protected $table = 'ref_desa';

    protected $primaryKey = 'id_desa';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = true;

    protected $fillable = [
        'nama_desa',
        'kode_pos',
        'latitude',
        'longitude',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];

    public static function resolveByIdentifierOrName(mixed $idDesa, mixed $namaDesa = null): ?self
    {
        if (is_string($idDesa) && trim($idDesa) !== '') {
            $village = static::query()->whereKey(trim($idDesa))->first();

            if ($village !== null) {
                return $village;
            }
        }

        foreach ([$idDesa, $namaDesa] as $villageName) {
            if (! is_string($villageName) || trim($villageName) === '') {
                continue;
            }

            $village = static::query()
                ->whereRaw('LOWER(nama_desa) = LOWER(?)', [trim($villageName)])
                ->first();

            if ($village !== null) {
                return $village;
            }
        }

        return null;
    }
}
