<?php

namespace App\Livewire\Concerns;

use Illuminate\Validation\ValidationException;

trait MapsActionErrors
{
    /**
     * Actions report errors by plain field name ("email"); a Livewire form shows them under
     * its own names ("form.email"). Re-key an action's exception for the form.
     */
    protected function rethrowForForm(ValidationException $exception, string $form = 'form'): never
    {
        throw ValidationException::withMessages(
            collect($exception->errors())->mapWithKeys(fn ($messages, $field) => ["$form.$field" => $messages])->all()
        );
    }
}
