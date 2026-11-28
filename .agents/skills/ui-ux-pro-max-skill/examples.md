# Form refactor examples

## Admin settings (target pattern)

**Before** — entire form widget blob:

```twig
{{ form_start(form, { attr: { class: 'admin-form' } }) }}
    {{ form_widget(form) }}
    <button type="submit" class="admin-btn admin-btn--primary">Save settings</button>
{{ form_end(form) }}
```

**After** — scannable rows + primary label:

```twig
{{ form_start(form, { attr: { class: 'admin-form' } }) }}
    {{ form_row(form.websiteName) }}
    {{ form_row(form.websiteTagline) }}
    {# …other fields in logical order… #}
    <button type="submit" class="admin-btn admin-btn--primary">Save website settings</button>
{{ form_end(form) }}
```

## Secret fields

```php
->add('secret_access_key', PasswordType::class, [
    'label' => 'Secret access key',
    'required' => false,
    'always_empty' => true,
    'help' => 'Leave blank to keep the current value. Never exposed via public APIs.',
])
```

## Login (do not break)

Keep structure in `admin/templates/security/login.html.twig`:

- `form_row(loginForm.email)` / `form_row(loginForm.password)`
- Submit: "Sign in"
- Class `admin-login__form` on `form_start`