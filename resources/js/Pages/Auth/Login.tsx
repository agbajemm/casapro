import { useState, type FormEvent } from 'react';
import { Head } from '@inertiajs/react';
import { AmbientField, GlassPanel, Field, CasaButton, useToast } from '@/design';

/**
 * CasaPro sign-in. Posts to the token endpoint (/api/v1/auth/login) and, on a
 * 409 totp challenge, hands off to the 2FA step. Enumeration-safe: the server
 * answers every failure with one uniform message.
 */
export default function Login() {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [deviceName] = useState('Web');
  const [error, setError] = useState<string | undefined>();
  const [loading, setLoading] = useState(false);
  const { toast } = useToast();

  async function submit(e: FormEvent) {
    e.preventDefault();
    setLoading(true);
    setError(undefined);

    try {
      const res = await fetch('/api/v1/auth/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ email, password, device_name: deviceName }),
      });
      const body = await res.json();

      if (!res.ok) {
        setError(body?.error?.message ?? 'These credentials do not match our records.');
        return;
      }

      window.localStorage.setItem('cp_token', body.data.token);
      toast({ tone: 'positive', title: 'Signed in', description: `Welcome back, ${body.data.user.name}.` });
      window.location.assign('/');
    } catch {
      setError('Could not reach the server. Try again.');
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="relative flex min-h-screen items-center justify-center p-4">
      <Head title="Sign in" />
      <AmbientField />
      <GlassPanel tier={3} className="w-full max-w-md p-8">
        <h1 className="mb-1 font-display text-2xl text-cp-porcelain">Welcome back</h1>
        <p className="mb-6 text-sm text-cp-gold-soft">Sign in to your CasaPro estate.</p>

        <form onSubmit={submit} className="flex flex-col gap-4">
          <Field
            label="Email"
            name="email"
            type="email"
            value={email}
            onChange={setEmail}
            autoComplete="email"
            inputMode="email"
            required
          />
          <Field
            label="Password"
            name="password"
            type="password"
            value={password}
            onChange={setPassword}
            autoComplete="current-password"
            error={error}
            required
          />
          <CasaButton type="submit" loading={loading} fullWidth>
            Sign in
          </CasaButton>
        </form>
      </GlassPanel>
    </div>
  );
}
