import { Head, useForm } from '@inertiajs/react';
import { AmbientField, GlassPanel, Field, CasaButton } from '@/design';

/**
 * CasaPro web sign-in. Posts to the session login (POST /login) via Inertia so
 * the browser gets a Sanctum session and the consoles become reachable. On a
 * 2FA-enrolled account the server redirects to the challenge. Enumeration-safe:
 * every failure returns one uniform message on the email field.
 */
export default function Login() {
  const form = useForm({ email: '', password: '' });

  function submit(e: React.FormEvent) {
    e.preventDefault();
    form.post('/login');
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
            value={form.data.email}
            onChange={(v) => form.setData('email', v)}
            error={form.errors.email}
            autoComplete="email"
            inputMode="email"
            required
          />
          <Field
            label="Password"
            name="password"
            type="password"
            value={form.data.password}
            onChange={(v) => form.setData('password', v)}
            error={form.errors.password}
            autoComplete="current-password"
            required
          />
          <CasaButton type="submit" loading={form.processing} fullWidth>
            Sign in
          </CasaButton>
        </form>
      </GlassPanel>
    </div>
  );
}
