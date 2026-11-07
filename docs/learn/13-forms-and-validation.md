# 13. Forms and validation with Livewire

## What Livewire is

**Livewire** lets a page be a PHP class. The browser shows HTML; when the person types or clicks, a small request goes to the server, the PHP class changes its state, and only the changed parts of the page are updated. You write PHP and Blade, with no separate front-end program.

```mermaid
sequenceDiagram
    participant B as Browser
    participant L as Livewire component (PHP class)
    participant A as Action
    B->>L: GET /register (first visit: full HTML)
    B->>L: click "Register" (wire:submit="register")
    L->>L: validate the form
    alt invalid
        L-->>B: updated HTML with error messages
    else valid
        L->>A: RegisterMember::handle(...)
        A-->>L: the new User
        L-->>B: redirect to /
    end
```

## A component is two files

```
app/Livewire/Pages/Register.php                  state and what happens on click
resources/views/livewire/pages/register.blade.php   what it looks like
```

```php
#[Layout('components.layouts.app')]
#[Title('Register')]
class Register extends Component
{
    use WithFileUploads;

    public RegisterForm $form;     // public properties are the page's state

    public function register(RegisterMember $registerMember): void   // called by wire:submit
    {
        $data = $this->form->validate();
        ...
    }

    public function render(): View
    {
        return view('livewire.pages.register');
    }
}
```

- **Public properties** are sent to the browser and back; Livewire keeps them in sync.
- **Public methods** can be called from the page. Treat each like an HTTP request: validate and authorize inside it.
- `#[Layout]` and `#[Title]` wrap the page in our layout and set its title.
- A full page is routed with `Route::livewire('/register', Register::class)`.

([ADR 0014](../adr/0014-own-registration-page-and-class-based-livewire.md) explains why components are class-based.)

## Wiring the HTML

```blade
<form wire:submit="register">
    <x-input name="form.first_name" id="first_name" label="First name" wire:model="form.first_name" />
    <x-button type="submit">Register</x-button>
</form>
```

- `wire:submit="register"` calls the `register()` method.
- `wire:model="form.first_name"` binds the input to `$form->first_name`. By default the value is sent with the next request (use `.live` to send as you type).
- Our `<x-input>` reads errors using the *same* dotted name, `form.first_name`, so messages appear next to the right field.

## Form objects

A **form object** groups the fields and their rules in one class:

```php
class RegisterForm extends Form
{
    public string $first_name = '';
    public string $age = '';
    public ?TemporaryUploadedFile $photo = null;

    protected function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:60'],
            'age' => ['required', 'integer', 'min:22', 'max:120'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ...
        ];
    }
}
```

`$this->form->validate()` runs every rule. If one fails, Livewire stores the messages, re-renders, and stops. If all pass it returns the clean data.

### Validation rules we use

| Rule | Means |
|---|---|
| `required` | must be present and not empty |
| `integer`, `min:22`, `max:120` | a whole number in that range (age 22 passes, 21 fails) |
| `email` | looks like an email |
| `min:10` | at least 10 characters |
| `confirmed` | a matching `password_confirmation` field exists; a mismatch is reported on `password` |
| `image` | the file is really an image (checked by content, not just the name) |
| `mimes:jpg,jpeg,png,webp` | only these types, which excludes GIF and SVG |
| `max:5120` | at most 5120 KB (5 MB) |

## A custom rule that never reveals the ban

`EmailCanRegister` fails with **one message** when the email is banned or already registered:

```php
if ($registered || BannedEmail::isBanned($email)) {
    $fail("This email can't be used to register.");
}
```

If the two cases read differently, a stranger could learn whether someone is a member or was rejected. The email is lowercased and trimmed first, so `Foo@Example.com ` cannot dodge a ban on `foo@example.com`.

## The rule is checked again in the action

The form checks the rules for good feedback; `RegisterMember` checks the ban list **again** with the same rule. Anything else that registers people (a future mobile API) cannot skip it. A refusal inside the action is a `ValidationException` keyed by plain field names (`email`), so the page re-keys it to the form's names (`form.email`).

## Uploads

`WithFileUploads` adds upload support. The file arrives as a `TemporaryUploadedFile`, is validated, then `StoreProfilePhoto` (chapter 12) resizes and stores it. If the bytes cannot be decoded as an image, the action refuses with an error on the photo field instead of crashing: a name or type check can be fooled, so the real decoding is the final check.

## Testing a Livewire page

```php
Livewire::test(Register::class)
    ->set('form.first_name', 'Maya')
    ->set('form.age', 21)
    ->call('register')
    ->assertHasErrors(['form.age']);
```

`Livewire::test()` runs the component without a browser. Our tests cover the age boundary (21 fails, 22 passes), banned-email variants, hostile uploads (a text file named `x.jpg`, a GIF, 5121 KB, a corrupt PNG), and that every refusal of the email is word-for-word identical.

## Next

[14. Mail and queues](14-mail-and-queues.md)
