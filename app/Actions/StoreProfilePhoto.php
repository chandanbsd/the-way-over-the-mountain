<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Exceptions\DecoderException;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

class StoreProfilePhoto
{
    private const MAX_SIDE = 800;

    /** A decoded bitmap costs 4 bytes a pixel; this keeps decoding well inside PHP's memory limit. */
    private const MAX_PIXELS = 25_000_000;

    private const MAX_DIMENSION = 8000;

    /**
     * Resize so the longest side is at most 800 px, re-encode as JPEG (which also drops
     * any metadata in the original) and store on the private disk. Returns the path. Throws a
     * validation error for a file that cannot be read as an image.
     */
    public function handle(UploadedFile $file): string
    {
        $this->assertReasonableSize($file);

        try {
            $jpeg = ImageManager::usingDriver(Driver::class)
                ->decodePath($file->getRealPath())
                ->orient()
                ->scaleDown(self::MAX_SIDE, self::MAX_SIDE)
                ->encodeUsingFormat(Format::JPEG, quality: 85)
                ->toString();
        } catch (DecoderException) {
            throw ValidationException::withMessages(['photo' => 'That file is not a valid image.']);
        }

        $path = 'profile-photos/'.Str::uuid().'.jpg';

        Storage::disk('local')->put($path, $jpeg);

        return $path;
    }

    /** Reads only the header, so an image bomb is refused before it is decoded. */
    private function assertReasonableSize(UploadedFile $file): void
    {
        [$width, $height] = @getimagesize($file->getRealPath()) ?: [0, 0];

        if ($width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION || $width * $height > self::MAX_PIXELS) {
            throw ValidationException::withMessages(['photo' => 'That image is too large. Choose a smaller photo.']);
        }
    }
}
