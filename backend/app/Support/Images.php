<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * الصور المرفوعة بتنحفظ بـ public/uploads، وقيمتها بالداتابيز "uploads/xxx.jpg".
 * الروابط الخارجية (الصور المؤقتة من الـ seeder) بتضل متل ما هي.
 */
class Images
{
    public const RULES = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'];

    public static function store(UploadedFile $file): string
    {
        $path = $file->store('', 'uploads');
        throw_if($path === false, \RuntimeException::class, 'Could not write to public/uploads.');

        return 'uploads/'.$path;
    }

    public static function delete(?string $image): void
    {
        if (self::uploaded($image)) {
            Storage::disk('uploads')->delete(substr($image, 8));
        }
    }

    public static function uploaded(?string $image): bool
    {
        return str_starts_with((string) $image, 'uploads/');
    }

    public static function url(?string $image): string
    {
        return self::uploaded($image) ? asset($image) : (string) $image;
    }
}
