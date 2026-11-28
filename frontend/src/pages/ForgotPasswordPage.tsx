import { useState, type FormEvent } from 'react';
import { Link } from 'react-router-dom';
import { requestPasswordReset } from '../api/auth';
import { getUserFacingError } from '../api/problems';
import { validateEmail } from '../auth/validation';
import { AuthLayout } from '../components/auth/AuthLayout';
import { AuthAlert, AuthSubmit, TextField } from '../components/auth/FormControls';

export function ForgotPasswordPage() {
  const [email, setEmail] = useState('');
  const [emailError, setEmailError] = useState<string | undefined>();
  const [formError, setFormError] = useState<string | null>(null);
  const [sent, setSent] = useState(false);
  const [submitting, setSubmitting] = useState(false);

  const onSubmit = async (event: FormEvent) => {
    event.preventDefault();
    const error = validateEmail(email);
    setEmailError(error);
    if (error) return;

    setSubmitting(true);
    setFormError(null);
    try {
      await requestPasswordReset(email.trim());
      setSent(true);
    } catch (err) {
      setFormError(getUserFacingError(err));
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <AuthLayout
      title="Reset password"
      lead="We'll email you a secure link to choose a new password."
      footer={
        <p>
          <Link to="/login">Back to sign in</Link>
        </p>
      }
    >
      {sent ? (
        <AuthAlert variant="success">If an account exists for that email, we've sent reset instructions.</AuthAlert>
      ) : null}
      {formError ? <AuthAlert variant="error">{formError}</AuthAlert> : null}
      {!sent ? (
        <form className="auth-form-stack" onSubmit={(e) => void onSubmit(e)} noValidate>
          <TextField
            label="Email"
            name="email"
            type="email"
            autoComplete="email"
            value={email}
            onChange={(e) => {
              setEmail(e.target.value);
              if (emailError) setEmailError(validateEmail(e.target.value));
            }}
            onBlur={() => setEmailError(validateEmail(email))}
            error={emailError}
          />
          <AuthSubmit loading={submitting}>Send reset link</AuthSubmit>
        </form>
      ) : null}
    </AuthLayout>
  );
}