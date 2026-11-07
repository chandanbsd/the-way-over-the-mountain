<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves profile photos after a policy check (ADR 0006).
 *
 * Every refusal, including "no such user" and "file missing", returns the same placeholder with
 * the same status and headers, so nobody can tell whether a person exists or has a photo.
 */
class ProfilePhotoController extends Controller
{
    private const HEADERS = ['Cache-Control' => 'private, no-store'];

    public function __invoke(Request $request, string $user): Response
    {
        $owner = ctype_digit($user) ? User::query()->find($user) : null;

        $visible = $owner !== null
            && $owner->photo_path !== null
            && Gate::forUser($request->user())->allows('viewPhoto', $owner)
            && Storage::disk('local')->exists($owner->photo_path);

        if (! $visible) {
            return $this->placeholder();
        }

        return Storage::disk('local')->response($owner->photo_path, null, self::HEADERS);
    }

    private function placeholder(): Response
    {
        $response = response()->file(
            public_path('images/placeholder-avatar.svg'),
            ['Content-Type' => 'image/svg+xml'],
        );
        $response->headers->set('Cache-Control', self::HEADERS['Cache-Control']);

        return $response;
    }
}
