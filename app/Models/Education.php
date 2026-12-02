<?php

namespace App\Models;

use App\Models\Concerns\HasCustomId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['title', 'slug', 'category', 'excerpt', 'content', 'image', 'id_author', 'is_published'])]
class Education extends Model
{
    use HasCustomId;

    protected $table = 'ref_edukasi';

    protected $primaryKey = 'id_edukasi';

    public $timestamps = true;

    protected $fillable = [
        'title',
        'slug',
        'category',
        'excerpt',
        'content',
        'image',
        'id_author',
        'is_published',
    ];

    protected $casts = [
        'is_published' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Education $education): void {
            if ($education->isDirty('title') || blank($education->slug)) {
                $baseSlug = Str::slug($education->title);
                $slug = $baseSlug;
                $suffix = 2;

                while (static::query()
                    ->where('slug', $slug)
                    ->when($education->exists, fn ($query) => $query->whereKeyNot($education->getKey()))
                    ->exists()) {
                    $slug = $baseSlug.'-'.$suffix++;
                }

                $education->slug = $slug;
            }
        });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_author', 'id_user');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->imageUrlFor();
    }

    public function imageUrlFor(?string $baseUrl = null): ?string
    {
        $path = $this->image;

        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $parsedUrl = parse_url(trim($path));

        if (is_array($parsedUrl) && isset($parsedUrl['scheme'])) {
            if (! in_array(strtolower($parsedUrl['scheme']), ['http', 'https'], true)) {
                return null;
            }

            $host = strtolower($parsedUrl['host'] ?? '');

            if (! in_array($host, ['127.0.0.1', 'localhost', 'localhost.localdomain', '0.0.0.0', '::1'], true)) {
                return trim($path);
            }
        }

        $cleanPath = $this->storedImagePath();

        if ($cleanPath === null) {
            return null;
        }

        return rtrim($baseUrl ?? url('/'), '/').'/storage/'.$cleanPath;
    }

    public function storedImagePath(): ?string
    {
        $path = $this->image;

        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $parsedUrl = parse_url(trim($path));

        if (is_array($parsedUrl) && isset($parsedUrl['scheme'])) {
            if (! in_array(strtolower($parsedUrl['scheme']), ['http', 'https'], true)) {
                return null;
            }

            $host = strtolower($parsedUrl['host'] ?? '');
            if (! in_array($host, ['127.0.0.1', 'localhost', 'localhost.localdomain', '0.0.0.0', '::1'], true)) {
                return null;
            }

            $path = $parsedUrl['path'] ?? '';
        }

        $cleanPath = preg_replace('~^(?:(?:public/)?storage/)+~', '', ltrim($path, '/')) ?? $path;
        $cleanPath = preg_replace('~^public/~', '', $cleanPath) ?? $cleanPath;
        $cleanPath = ltrim($cleanPath, '/');

        if (
            $cleanPath === ''
            || str_contains($cleanPath, '\\')
            || in_array('..', explode('/', rawurldecode($cleanPath)), true)
        ) {
            return null;
        }

        return $cleanPath;
    }
}
