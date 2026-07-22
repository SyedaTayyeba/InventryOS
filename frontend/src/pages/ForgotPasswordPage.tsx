import { useState } from 'react';
import { Link } from 'react-router-dom';
import { api, extractErrorMessage } from '@/lib/api';

export default function ForgotPasswordPage() {
  const [companySlug, setCompanySlug] = useState('');
  const [email, setEmail] = useState('');
  const [sent, setSent] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  const onSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setSubmitting(true);
    setError(null);
    try {
      await api.post('/auth/forgot-password', { email, company_slug: companySlug });
      setSent(true);
    } catch (err) {
      setError(extractErrorMessage(err));
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="min-h-full flex items-center justify-center bg-floor-900 px-4">
      <div className="w-full max-w-sm">
        <h1 className="text-2xl font-semibold text-floor-50 text-center mb-6">Reset your password</h1>

        <div className="bg-floor-800 border border-floor-700 rounded-md p-6">
          {sent ? (
            <p className="text-sm text-floor-200">
              If that account exists, we've sent a reset link to <span className="font-mono">{email}</span>.
            </p>
          ) : (
            <form onSubmit={onSubmit} className="space-y-4">
              {error && <p className="text-sm text-brick-500 bg-brick-500/10 border border-brick-500/30 rounded-sm px-3 py-2">{error}</p>}
              <label className="block">
                <span className="block text-sm text-floor-300 mb-1">Workspace ID</span>
                <input value={companySlug} onChange={(e) => setCompanySlug(e.target.value)} className="input" />
              </label>
              <label className="block">
                <span className="block text-sm text-floor-300 mb-1">Email</span>
                <input value={email} onChange={(e) => setEmail(e.target.value)} type="email" className="input" />
              </label>
              <button type="submit" disabled={submitting} className="btn-primary w-full">
                {submitting ? 'Sending…' : 'Send reset link'}
              </button>
            </form>
          )}
          <p className="text-sm text-center text-floor-400 mt-4">
            <Link to="/login" className="text-steel-500 hover:underline">Back to sign in</Link>
          </p>
        </div>
      </div>
    </div>
  );
}
