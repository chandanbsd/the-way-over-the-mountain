<?php

namespace App\Livewire\Forms;

use App\Models\User;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Form;

class ProfileForm extends Form
{
    public string $first_name = '';

    public string $last_name = '';

    public string $age = '';

    public ?TemporaryUploadedFile $photo = null;

    public function setUser(User $user): void
    {
        $this->first_name = $user->first_name;
        $this->last_name = $user->last_name;
        $this->age = (string) $user->age;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'age' => ['required', 'integer', 'min:'.config('hiking.minimum_age'), 'max:120'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
