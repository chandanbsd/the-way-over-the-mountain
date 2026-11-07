<?php

namespace App\Livewire\Forms;

use App\Models\GroupSetting;
use Livewire\Form;

class GroupForm extends Form
{
    public string $name = '';

    public string $description = '';

    public string $default_timezone = 'UTC';

    public function load(GroupSetting $settings): void
    {
        $this->name = $settings->name;
        $this->description = (string) $settings->description;
        $this->default_timezone = $settings->default_timezone;
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'default_timezone' => ['required', 'timezone:all'],
        ];
    }
}
