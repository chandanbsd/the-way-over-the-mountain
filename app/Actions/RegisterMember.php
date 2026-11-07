<?php

namespace App\Actions;

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\User;
use App\Rules\EmailCanRegister;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class RegisterMember
{
    public function __construct(private StoreProfilePhoto $storePhoto) {}

    /**
     * Create a pending member and queue the confirmation email.
     *
     * @param  array{first_name: string, last_name: string, age: int, email: string, password: string}  $data
     */
    public function handle(array $data, UploadedFile $photo): User
    {
        $email = Str::lower(trim($data['email']));

        // The same check the form runs, so no other caller can bypass the ban list.
        Validator::make(['email' => $email], ['email' => [new EmailCanRegister]])->validate();

        $user = (new User)->forceFill([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'age' => $data['age'],
            'email' => $email,
            'password' => $data['password'],
            'photo_path' => $this->storePhoto->handle($photo),
            'role' => Role::Member,
            'status' => MemberStatus::Pending,
        ]);
        $user->save();

        // A listener sends the confirmation email (queued).
        event(new Registered($user));

        return $user;
    }
}
