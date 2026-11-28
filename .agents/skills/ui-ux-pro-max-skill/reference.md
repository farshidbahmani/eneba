# Form refactor reference (eneba-marketplace)

## Admin CSS tokens

Defined in `admin/public/styles/admin.css`:

| Class | Use |
| --- | --- |
| `admin-page-title` | Page `<h1>` |
| `admin-page-lead` | Short intro / warning under title |
| `admin-form` | Symfony form wrapper |
| `admin-btn`, `admin-btn--primary` | Submit actions |
| `admin-flash--success`, `--error`, `--warning` | Feedback |
| `admin-login__form`, `admin-login__card` | Public login only |

Form controls under `.admin-form input, select, textarea` share border, radius, padding.

## Symfony forms

- Types live in `admin/src/Form/`
- Prefer `form_row()` for labeled fields with errors
- Use `PasswordType` with `always_empty: true` for rotatable secrets; help text: "Leave blank to keep current"
- `EntityType` placeholders: `'— None —'` (match `SiteSettingsFormType`)

## Security-sensitive forms

- **Login**: `config/packages/security.yaml` must match field names `login_form[email]`, `login_form[password]`; `check_path: /login`
- **CSRF**: session-backed (`config/packages/csrf.yaml`); do not require Stimulus `csrf-protection` on Twig-only pages
- **Secrets** (e.g. Cloudflare R2): never echo decrypted values in HTML; empty inputs + merge-on-save

## Controllers

- `handleRequest` + `isSubmitted() && isValid()` + flash + redirect PRG pattern (see `SiteSettingsController`, `CloudflareR2SettingsController`)

## Tests

- After refactor, run relevant `admin/tests/` (Security, Cms, Form-heavy controllers)
- Functional tests use `selectButton('…')` with the **visible button label** you preserve or improve