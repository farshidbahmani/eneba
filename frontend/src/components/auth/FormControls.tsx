import { useState, type InputHTMLAttributes, type ReactNode } from 'react';

interface TextFieldProps extends Omit<InputHTMLAttributes<HTMLInputElement>, 'className'> {
  label: string;
  error?: string;
  hint?: string;
}

export function TextField({ label, error, hint, id, ...props }: TextFieldProps) {
  const fieldId = id ?? props.name ?? label.toLowerCase().replace(/\s+/g, '-');
  return (
    <div className={`form-field ${error ? 'form-field--error' : ''}`}>
      <label className="form-field__label" htmlFor={fieldId}>
        {label}
      </label>
      <input className="form-field__input" id={fieldId} aria-invalid={error ? true : undefined} {...props} />
      {hint ? <p className="form-field__hint">{hint}</p> : null}
      {error ? (
        <p className="form-field__error" role="alert">
          {error}
        </p>
      ) : null}
    </div>
  );
}

interface PasswordFieldProps extends Omit<TextFieldProps, 'type'> {}

export function PasswordField(props: PasswordFieldProps) {
  const [visible, setVisible] = useState(false);
  const fieldId = props.id ?? props.name ?? 'password';

  return (
    <div className={`form-field ${props.error ? 'form-field--error' : ''}`}>
      <label className="form-field__label" htmlFor={fieldId}>
        {props.label}
      </label>
      <div className="form-field__password">
        <input
          className="form-field__input"
          id={fieldId}
          type={visible ? 'text' : 'password'}
          aria-invalid={props.error ? true : undefined}
          value={props.value}
          onChange={props.onChange}
          onBlur={props.onBlur}
          name={props.name}
          autoComplete={props.autoComplete}
          required={props.required}
          minLength={props.minLength}
          disabled={props.disabled}
        />
        <button
          type="button"
          className="form-field__toggle"
          onClick={() => setVisible((v) => !v)}
          aria-pressed={visible}
          aria-label={visible ? 'Hide password' : 'Show password'}
        >
          {visible ? 'Hide' : 'Show'}
        </button>
      </div>
      {props.hint ? <p className="form-field__hint">{props.hint}</p> : null}
      {props.error ? (
        <p className="form-field__error" role="alert">
          {props.error}
        </p>
      ) : null}
    </div>
  );
}

interface AuthAlertProps {
  variant: 'error' | 'success' | 'info';
  children: ReactNode;
}

export function AuthAlert({ variant, children }: AuthAlertProps) {
  return (
    <div className={`auth-alert auth-alert--${variant}`} role={variant === 'error' ? 'alert' : 'status'}>
      {children}
    </div>
  );
}

interface AuthSubmitProps {
  children: ReactNode;
  loading?: boolean;
  disabled?: boolean;
}

export function AuthSubmit({ children, loading, disabled }: AuthSubmitProps) {
  return (
    <button type="submit" className="auth-submit" disabled={disabled || loading}>
      {loading ? 'Please wait…' : children}
    </button>
  );
}