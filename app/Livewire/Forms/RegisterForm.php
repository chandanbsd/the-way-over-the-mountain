<?php

namespace App\Livewire\Forms;

use App\Rules\EmailCanRegister;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Form;

class RegisterForm extends Form
{
    public string $first_name = '';

    public string $last_name = '';

    public string $age = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public ?TemporaryUploadedFile $photo = null;

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'age' => ['required', 'integer', 'min:'.config('hiking.minimum_age'), 'max:120'],
            'email' => ['required', 'email', 'max:255', new EmailCanRegister],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
