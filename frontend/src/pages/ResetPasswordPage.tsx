import { useState, type FormEvent } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { confirmPasswordReset } from '../api/auth';
import { getUserFacingError } from '../api/problems';
import { validatePassword } from '../auth/validation';
import { AuthLayout } from '../components/auth/AuthLayout';
import { AuthAlert, AuthSubmit, PasswordField } from '../components/auth/FormControls';

export function ResetPasswordPage() {
  const [params] = useSearchParams();
  const token = params.get('token') ?? '';
  const navigate = useNavigate();

  const [password, setPassword] = useState('');
  const [passwordError, setPasswordError] = useState<string | undefined>();
  const [formError, setFormError] = useState<string | null>(null);
  const [done, setDone] = useState(false);
  const [submitting, setSubmitting] = useState(false);

  const onSubmit = async (event: FormEvent) => {
    event.preventDefault();
    if (!token) {
      setFormError('Reset link is invalid. Request a new one from the forgot password page.');
      return;
    }
    const error = validatePassword(password);
    setPasswordError(error);
    if (error) return;

    setSubmitting(true);
    setFormError(null);
    try {
      await confirmPasswordReset(token, password);
      setDone(true);
      window.setTimeout(() => navigate('/login', { replace: true }), 2000);
    } catch (err) {
      setFormError(getUserFacingError(err));
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <AuthLayout title="Choose a new password" lead="Enter a strong password you'll use to sign in.">
      {done ? <AuthAlert variant="success">Password updated. Redirecting to sign in…</AuthAlert> : null}
      {formError ? <AuthAlert variant="error">{formError}</AuthAlert> : null}
      {!token ? (
        <AuthAlert variant="info">
          Missing reset token. <Link to="/forgot-password">Request a new link</Link>.
        </AuthAlert>
      ) : null}
      {!done && token ? (
        <form className="auth-form-stack" onSubmit={(e) => void onSubmit(e)} noValidate>
          <PasswordField
            label="New password"
            name="password"
            autoComplete="new-password"
            hint="At least 12 characters."
            value={password}
            onChange={(e) => {
              setPassword(e.target.value);
              if (passwordError) setPasswordError(validatePassword(e.target.value));
            }}
            onBlur={() => setPasswordError(validatePassword(password))}
            error={passwordError}
          />
          <AuthSubmit loading={submitting}>Update password</AuthSubmit>
        </form>
      ) : (
        <p className="auth-card__footer">
          <Link to="/login">Sign in</Link>
        </p>
      )}
    </AuthLayout>
  );
}