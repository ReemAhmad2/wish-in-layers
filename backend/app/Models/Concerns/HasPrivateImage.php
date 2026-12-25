<?php

namespace App\Models\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** صور الزباين وطلباتهم: بـ storage/app/private، وما بتنفتح إلا من الداشبورد بعد الدخول. */
trait HasPrivateImage
{
    protected static function bootHasPrivateImage(): void
    {
        static::updated(function ($model) {
            if ($model->wasChanged('image') && $old = $model->getPrevious()['image'] ?? null) {
                Storage::disk('local')->delete($old);
            }
        });
        static::deleted(fn ($model) => $model->image && Storage::disk('local')->delete($model->image));
    }

    public function takeImage(Request $request): void
    {
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('customers', 'local');
            throw_if($path === false, \RuntimeException::class, 'Could not write to storage/app/private.');
            $this->image = $path;
        } elseif ($request->boolean('remove_image')) {
            $this->image = null;
        }
    }

    public function imageResponse()
    {
        abort_unless($this->image && Storage::disk('local')->exists($this->image), 404);

        return Storage::disk('local')->response($this->image, null, ['Cache-Control' => 'private, max-age=86400']);
    }
}
