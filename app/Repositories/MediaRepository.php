<?php

namespace App\Repositories;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class MediaRepository extends Repository
{
    /**
     * base method
     *
     * @method model()
     */
    public static function model()
    {
        return Media::class;
    }

    /**
     * Store a file from a request.
     *
     * @param  UploadedFile  $file  The file to store
     * @param  string  $path  The path to store the file
     * @param  string|null  $type  The type of the file
     */
    public static function storeByRequest(UploadedFile $file, string $path, ?string $type = null): Media
    {
        $path = Storage::disk('public')->put('/' . trim($path, '/'), $file);

        $extension = $file->extension();

        if (! $type) {
            $type = in_array($extension, ['jpg', 'png', 'jpeg', 'gif']) ? 'image' : $extension;
        }

        $media = self::create([
            'type' => $type,
            'name' => $file->getClientOriginalName(),
            'src' => $path,
            'extension' => $extension,
        ]);

        return $media;
    }

    /**
     * Update a media file based on the request, or store a new one when no
     * existing Media record is attached yet.
     *
     * @param  UploadedFile  $file  The file to be uploaded
     * @param  string  $path  The path for the file
     * @param  ?string  $type  The type of the file
     * @param  ?Media  $media  The media object to be updated, or null to create a new record
     * @return Media The updated or newly created media object
     */
    public static function updateByRequest(UploadedFile $file, string $path, ?string $type, ?Media $media = null): Media
    {
        if ($media === null) {
            return self::storeByRequest($file, $path, $type);
        }

        $storedPath = Storage::disk('public')->put('/' . trim($path, '/'), $file);

        if ($storedPath === false) {
            throw new \RuntimeException('Failed to store uploaded media file.');
        }

        $extension = $file->extension();

        if (! $type) {
            $type = in_array($extension, ['jpg', 'png', 'jpeg', 'gif']) ? 'image' : $extension;
        }

        $oldSrc = $media->src;

        $media->update([
            'type' => $type,
            'name' => $file->getClientOriginalName(),
            'src' => $storedPath,
            'extension' => $extension,
        ]);

        if (filled($oldSrc) && $oldSrc !== $storedPath) {
            if (Storage::disk('public')->exists($oldSrc)) {
                Storage::disk('public')->delete($oldSrc);
            } elseif (Storage::exists($oldSrc)) {
                Storage::delete($oldSrc);
            }
        }

        return $media;
    }
}
