---
name: ui-ux-pro-max-skill
description: Refactor all input forms for consistent UI/UX, accessibility, and Symfony/Twig form patterns. Use when the user asks to refactor input forms, improve form layout or styling, standardize admin or frontend forms, fix form UX, or mentions ui-ux-pro-max-skill.
---

# UI/UX Pro Max

refactor all input forms

## When to apply

Read this skill **before** editing any form-related code when the task involves refactoring, restyling, or standardizing inputs (Symfony `FormType`, Twig `form_*` helpers, raw HTML forms, login/settings/media/SEO screens).

## Scope

- **Admin** (`admin/templates/`, `admin/src/Form/`, `admin/public/styles/admin.css`)
- **Frontend** (`frontend/`) when the task includes forms (search, filters, checkout-adjacent inputs)
- Do **not** change validation rules, security (CSRF, roles), or business logic unless the user explicitly asks

## Process

1. **Inventory** — List every form touched: Twig template, `FormType` (if any), controller submit action, tests.
2. **Baseline** — Compare against [reference.md](reference.md) (layout, classes, a11y, CSRF).
3. **Refactor** — Apply the checklist below; keep diffs minimal per form.
4. **Verify** — Run affected PHPUnit/browser tests; load pages if dev server is up; confirm keyboard tab order and error display.

## Refactor checklist (every form)

- [ ] One clear **`<h1 class="admin-page-title">`** (or frontend equivalent) above the form
- [ ] Wrapper: `form_start(..., { attr: { class: 'admin-form' } })` (admin) or project BEM pattern (frontend)
- [ ] **Labels** visible, associated with controls (`form_row` or explicit `for`/`id`)
- [ ] **Help text** for secrets, optional fields, and non-obvious APIs (`help` option or `admin-page-lead`)
- [ ] **Errors** visible: Symfony `form_errors` / flash messages; do not rely on color alone
- [ ] **Primary action** one obvious submit: `admin-btn admin-btn--primary` with concrete label ("Save settings", not generic "Submit")
- [ ] **CSRF**: `form_end(form)` includes token; login uses `LoginFormType` + security `csrf_token_id` (no stateless JS-only tokens without Asset Mapper)
- [ ] **Accessibility**: `autocomplete` on login/credentials; `required` only when truly required; focus styles not removed
- [ ] **Mobile**: full-width inputs in admin via `.admin-form` styles; no horizontal scroll from fixed widths
- [ ] **Consistency**: replace `form_widget(form)` dump with grouped rows/sections when the form has more than ~5 fields

## Admin patterns (default)

```twig
<h1 class="admin-page-title">…</h1>
{% if lead %}<p class="admin-page-lead">…</p>{% endif %}
{{ form_start(form, { attr: { class: 'admin-form' } }) }}
    {{ form_row(form.field) }}
    <button type="submit" class="admin-btn admin-btn--primary">Save …</button>
{{ form_end(form) }}
```

- Login: keep `admin-login__*` layout in `security/login.html.twig`
- Destructive/inline POST: hidden `_token`, `admin-inline-form`, confirm in `onsubmit` only when already used in that area

## Out of scope (unless requested)

- Visual rebrand / new color system
- Replacing Symfony Forms with React
- Changing field names wired to security or API contracts

## Additional resources

- Project form/CSS detail: [reference.md](reference.md)
- Before/after examples: [examples.md](examples.md)