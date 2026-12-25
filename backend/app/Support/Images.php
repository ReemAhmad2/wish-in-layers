<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * الصور المرفوعة بتنحفظ بـ public/uploads، وقيمتها بالداتابيز "uploads/xxx.jpg".
 * الصور المؤقتة من الـ seeder: رابط خارجي، أو ملف من public/img. هودي ما بينمحوا أبداً.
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
        return blank($image) || str_starts_with($image, 'http') ? (string) $image : asset($image);
    }

    /** خلفية الصورة شفافة؟ منشوف الزاويتين اللي فوق. */
    public static function isCutout(UploadedFile $file): bool
    {
        if ($file->guessExtension() === 'jpg' || ! function_exists('imagecreatefromstring')) {
            return false;
        }
        $image = @imagecreatefromstring($file->getContent());
        if (! $image) {
            return false;
        }
        imagepalettetotruecolor($image);
        $clear = fn (int $x) => (imagecolorat($image, $x, 0) >> 24 & 127) > 100;

        return $clear(0) && $clear(imagesx($image) - 1);
    }
}
