<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

class StoreProfilePhoto
{
    private const MAX_SIDE = 800;

    /**
     * Resize so the longest side is at most 800 px, re-encode as JPEG (which also drops
     * any metadata in the original) and store on the private disk. Returns the path.
     */
    public function handle(UploadedFile $file): string
    {
        $jpeg = ImageManager::usingDriver(Driver::class)
            ->decodePath($file->getRealPath())
            ->orient()
            ->scaleDown(self::MAX_SIDE, self::MAX_SIDE)
            ->encodeUsingFormat(Format::JPEG, quality: 85)
            ->toString();

        $path = 'profile-photos/'.Str::uuid().'.jpg';

        Storage::disk('local')->put($path, $jpeg);

        return $path;
    }
}
