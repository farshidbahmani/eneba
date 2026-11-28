import { useEffect, useState, type FormEvent } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { getUserFacingError } from '../api/problems';
import { useAuth } from '../auth/AuthContext';
import { validateAuthForm, validateEmail, validatePassword, type FieldErrors } from '../auth/validation';
import { LoadingState } from '../components/ui/LoadingState';
import { AuthLayout } from '../components/auth/AuthLayout';
import { AuthAlert, AuthSubmit, PasswordField, TextField } from '../components/auth/FormControls';

export function RegisterPage() {
  const { register, buyer, loading: authLoading } = useAuth();
  const navigate = useNavigate();
  const [params] = useSearchParams();
  const redirectTo = params.get('redirect') || '/products';

  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [fieldErrors, setFieldErrors] = useState<FieldErrors>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [touched, setTouched] = useState({ email: false, password: false });

  useEffect(() => {
    if (!authLoading && buyer) {
      navigate(redirectTo, { replace: true });
    }
  }, [authLoading, buyer, navigate, redirectTo]);

  const onSubmit = async (event: FormEvent) => {
    event.preventDefault();
    const errors = validateAuthForm(email, password);
    setFieldErrors(errors);
    setTouched({ email: true, password: true });
    if (errors.email || errors.password) return;

    setSubmitting(true);
    setFormError(null);
    try {
      await register(email.trim(), password);
      navigate(redirectTo, { replace: true });
    } catch (error) {
      setFormError(getUserFacingError(error));
    } finally {
      setSubmitting(false);
    }
  };

  if (authLoading) {
    return <LoadingState label="Checking session…" />;
  }

  return (
    <AuthLayout
      title="Create account"
      lead="Join the marketplace to buy games, save your cart, and unlock instant key delivery."
      footer={
        <p>
          Already registered? <Link to={`/login?redirect=${encodeURIComponent(redirectTo)}`}>Sign in</Link>
        </p>
      }
    >
      {formError ? <AuthAlert variant="error">{formError}</AuthAlert> : null}
      <form className="auth-form-stack" onSubmit={(e) => void onSubmit(e)} noValidate>
        <TextField
          label="Email"
          name="email"
          type="email"
          autoComplete="email"
          value={email}
          onChange={(e) => {
            setEmail(e.target.value);
            if (touched.email) setFieldErrors((prev) => ({ ...prev, email: validateEmail(e.target.value) }));
          }}
          onBlur={() => {
            setTouched((t) => ({ ...t, email: true }));
            setFieldErrors((prev) => ({ ...prev, email: validateEmail(email) }));
          }}
          error={touched.email ? fieldErrors.email : undefined}
        />
        <PasswordField
          label="Password"
          name="password"
          autoComplete="new-password"
          hint="At least 12 characters."
          value={password}
          onChange={(e) => {
            setPassword(e.target.value);
            if (touched.password) setFieldErrors((prev) => ({ ...prev, password: validatePassword(e.target.value) }));
          }}
          onBlur={() => {
            setTouched((t) => ({ ...t, password: true }));
            setFieldErrors((prev) => ({ ...prev, password: validatePassword(password) }));
          }}
          error={touched.password ? fieldErrors.password : undefined}
        />
        <AuthSubmit loading={submitting}>Create account</AuthSubmit>
      </form>
    </AuthLayout>
  );
}