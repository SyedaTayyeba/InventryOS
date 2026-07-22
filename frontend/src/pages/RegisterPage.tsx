import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { useNavigate, Link } from 'react-router-dom';
import { registerSchema, RegisterInput } from '@/lib/schemas';
import { api, extractErrorMessage, extractFieldErrors } from '@/lib/api';
import { useAuthStore } from '@/store/authStore';

export default function RegisterPage() {
  const navigate = useNavigate();
  const setSession = useAuthStore((s) => s.setSession);
  const [serverError, setServerError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  const {
    register,
    handleSubmit,
    setError,
    formState: { errors },
  } = useForm<RegisterInput>({ resolver: zodResolver(registerSchema) });

  const onSubmit = async (values: RegisterInput) => {
    setServerError(null);
    setSubmitting(true);
    try {
      const { data } = await api.post('/auth/register', {
        company_name: values.companyName,
        owner_name: values.ownerName,
        owner_email: values.ownerEmail,
        password: values.password,
        password_confirmation: values.passwordConfirmation,
        device_name: 'web',
      });
      setSession(data.token, data.user, data.company.slug);
      navigate('/');
    } catch (err) {
      const fieldErrors = extractFieldErrors(err);
      if (Object.keys(fieldErrors).length) {
        // Backend field names -> our camelCase form fields.
        const map: Record<string, keyof RegisterInput> = {
          company_name: 'companyName',
          owner_name: 'ownerName',
          owner_email: 'ownerEmail',
          password: 'password',
        };
        Object.entries(fieldErrors).forEach(([key, message]) => {
          const field = map[key];
          if (field) setError(field, { message });
        });
      } else {
        setServerError(extractErrorMessage(err));
      }
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="min-h-full flex items-center justify-center bg-floor-900 px-4 py-10">
      <div className="w-full max-w-sm">
        <div className="mb-8 text-center">
          <span className="sku-tag !text-sm !px-2 !py-1 text-amber-400 border-amber-500/60 bg-transparent">
            INVENTORYOS
          </span>
          <h1 className="mt-4 text-2xl font-semibold text-floor-50">Set up your workspace</h1>
          <p className="text-sm text-floor-400 mt-1">14-day trial. No card required.</p>
        </div>

        <form onSubmit={handleSubmit(onSubmit)} className="bg-floor-800 border border-floor-700 rounded-md p-6 space-y-4">
          {serverError && (
            <p role="alert" className="text-sm text-brick-500 bg-brick-500/10 border border-brick-500/30 rounded-sm px-3 py-2">
              {serverError}
            </p>
          )}

          <Field label="Company name" error={errors.companyName?.message}>
            <input {...register('companyName')} className="input" placeholder="Acme Traders" />
          </Field>
          <Field label="Your name" error={errors.ownerName?.message}>
            <input {...register('ownerName')} className="input" autoComplete="name" />
          </Field>
          <Field label="Email" error={errors.ownerEmail?.message}>
            <input {...register('ownerEmail')} type="email" className="input" autoComplete="email" />
          </Field>
          <Field label="Password" error={errors.password?.message}>
            <input {...register('password')} type="password" className="input" autoComplete="new-password" />
          </Field>
          <Field label="Confirm password" error={errors.passwordConfirmation?.message}>
            <input {...register('passwordConfirmation')} type="password" className="input" autoComplete="new-password" />
          </Field>

          <button type="submit" disabled={submitting} className="btn-primary w-full">
            {submitting ? 'Creating workspace…' : 'Create workspace'}
          </button>

          <p className="text-sm text-center text-floor-400 pt-1">
            Already have a workspace?{' '}
            <Link to="/login" className="text-steel-500 hover:underline">
              Sign in
            </Link>
          </p>
        </form>
      </div>
    </div>
  );
}

function Field({ label, error, children }: { label: string; error?: string; children: React.ReactNode }) {
  return (
    <label className="block">
      <span className="block text-sm text-floor-300 mb-1">{label}</span>
      {children}
      {error && <span className="block text-xs text-brick-500 mt-1">{error}</span>}
    </label>
  );
}
