import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { useNavigate, Link } from 'react-router-dom';
import { loginSchema, LoginInput } from '@/lib/schemas';
import { api, extractErrorMessage } from '@/lib/api';
import { useAuthStore } from '@/store/authStore';

export default function LoginPage() {
  const navigate = useNavigate();
  const setSession = useAuthStore((s) => s.setSession);
  const [serverError, setServerError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<LoginInput>({ resolver: zodResolver(loginSchema) });

  const onSubmit = async (values: LoginInput) => {
    setServerError(null);
    setSubmitting(true);
    try {
      const { data } = await api.post('/auth/login', {
        email: values.email,
        password: values.password,
        company_slug: values.companySlug,
        device_name: 'web',
      });
      setSession(data.token, data.user, values.companySlug);
      navigate('/');
    } catch (err) {
      setServerError(extractErrorMessage(err));
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="min-h-full flex items-center justify-center bg-floor-900 px-4">
      <div className="w-full max-w-sm">
        <div className="mb-8 text-center">
          <span className="sku-tag !text-sm !px-2 !py-1 text-amber-400 border-amber-500/60 bg-transparent">
            INVENTORYOS
          </span>
          <h1 className="mt-4 text-2xl font-semibold text-floor-50">Sign in to your workspace</h1>
        </div>

        <form onSubmit={handleSubmit(onSubmit)} className="bg-floor-800 border border-floor-700 rounded-md p-6 space-y-4">
          {serverError && (
            <p role="alert" className="text-sm text-brick-500 bg-brick-500/10 border border-brick-500/30 rounded-sm px-3 py-2">
              {serverError}
            </p>
          )}

          <Field label="Workspace ID" error={errors.companySlug?.message}>
            <input
              {...register('companySlug')}
              placeholder="acme-traders"
              className="input"
              autoComplete="organization"
            />
          </Field>

          <Field label="Email" error={errors.email?.message}>
            <input {...register('email')} type="email" className="input" autoComplete="email" />
          </Field>

          <Field label="Password" error={errors.password?.message}>
            <input {...register('password')} type="password" className="input" autoComplete="current-password" />
          </Field>

          <button type="submit" disabled={submitting} className="btn-primary w-full">
            {submitting ? 'Signing in…' : 'Sign in'}
          </button>

          <div className="flex items-center justify-between text-sm pt-1">
            <Link to="/register" className="text-steel-500 hover:underline">
              Create a workspace
            </Link>
            <Link to="/forgot-password" className="text-floor-400 hover:underline">
              Forgot password?
            </Link>
          </div>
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
