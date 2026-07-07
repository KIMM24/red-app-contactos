<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Image extends Model
{
    /** @use HasFactory<\Database\Factories\ImageFactory> */
    use HasFactory;

    protected $fillable = [
        'url',
        'imageable_id',
        'imageable_type',
    ];

  
    protected static function booted(): void
    {
        static::deleting(function (Image $image) {
            $image->deleteFile();
        });
    }

    public function imageable(): MorphTo
    {
        return $this->morphTo();
    }

  
    protected function url(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => static::resolveUrl($value),
        );
    }

    public static function resolveUrl(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        return Str::startsWith($value, ['http://', 'https://'])
            ? $value
            : asset('storage/'.$value);
    }


    public function deleteFile(): void
    {
        $raw = $this->getRawOriginal('url');

        if ($raw && ! Str::startsWith($raw, ['http://', 'https://'])) {
            Storage::disk('public')->delete($raw);
        }
    }
}
