<?php

/*
 * Shared (all members): picture uploads for events, clubs, facilities, equipment, fault reports and profiles.
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 *
 * Every upload is opened with GD and saved again as a new JPEG of at most 1600px. The stored file is
 * therefore always a real picture we made ourselves: hidden data (phone GPS tags, scripts appended to
 * the file) does not survive, and the name is random so nobody can guess or overwrite another file.
 */

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Images
{
    public const MAX_KB = 4096;

    public const MAX_SIDE = 1600;

    /** Validation rule for the optional picture field. */
    public static function rule(): array
    {
        return ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_KB, 'dimensions:max_width=8000,max_height=8000'];
    }

    /**
     * Apply the form's picture choice to the model: a new upload replaces the old picture,
     * and a ticked "remove_image" box clears it. Call after validation; saves the model.
     */
    public static function apply(Request $request, Model $model, string $folder, string $field = 'image'): void
    {
        $old = $model->image_path;
        if ($request->hasFile($field)) {
            $model->image_path = self::store($request->file($field), $folder, $field);
        } elseif ($request->boolean('remove_image')) {
            $model->image_path = null;
        } else {
            return;
        }
        $model->save();
        if ($old && $old !== $model->image_path) {
            self::delete($old);
        }
    }

    /** Re-encode the upload into public/uploads/{folder}; returns the path inside uploads. */
    public static function store(UploadedFile $file, string $folder, string $field = 'image'): string
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($image === false) {
            throw ValidationException::withMessages([$field => 'That file could not be read as a picture. Upload a JPG, PNG or WebP photo.']);
        }
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, self::MAX_SIDE / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255)); // transparent parts become white
        imagecopyresampled($out, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);

        $dir = public_path('uploads/'.$folder);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = $folder.'/'.Str::random(32).'.jpg';
        imagejpeg($out, public_path('uploads/'.$name), 82);
        imagedestroy($image);
        imagedestroy($out);

        return $name;
    }

    /** Remove a stored picture; only paths inside public/uploads are ever touched. */
    public static function delete(?string $path): void
    {
        if (! $path || ! preg_match('#^[a-z_]+/[A-Za-z0-9]{32}\.jpg$#', $path)) {
            return;
        }
        $full = public_path('uploads/'.$path);
        if (is_file($full)) {
            unlink($full);
        }
    }
}
