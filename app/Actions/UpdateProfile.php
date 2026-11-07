<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class UpdateProfile
{
    public function __construct(private StoreProfilePhoto $storePhoto) {}

    /**
     * Change a person's own name, age and (optionally) photo, if the policy allows it.
     *
     * @param  array{first_name: string, last_name: string, age: int|string}  $data
     */
    public function handle(User $actor, User $target, array $data, ?UploadedFile $photo = null): void
    {
        Gate::forUser($actor)->authorize('updateProfile', $target);

        // Store the new photo first: if it cannot be read nothing has changed yet.
        $newPath = $photo ? $this->storePhoto->handle($photo) : null;
        $oldPath = $target->photo_path;

        $target->forceFill([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'age' => $data['age'],
            ...($newPath ? ['photo_path' => $newPath] : []),
        ])->save();

        if ($newPath && $oldPath) {
            Storage::disk('local')->delete($oldPath);
        }
    }
}
