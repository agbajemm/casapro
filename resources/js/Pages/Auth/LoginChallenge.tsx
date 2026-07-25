import { Head, useForm } from '@inertiajs/react';
import { AmbientField, GlassPanel, OtpField, CasaButton } from '@/design';

/**
 * Web 2FA challenge. Posts to POST /login/challenge; the server holds the pending
 * user in the session until the TOTP (or recovery) code verifies, then completes
 * the session login and redirects to the role landing.
 */
export default function LoginChallenge() {
  const form = useForm({ code: '' });

  function verify(value?: string) {
    if (value) {
      form.setData('code', value);
    }
    form.post('/login/challenge');
  }

  return (
    <div className="relative flex min-h-screen items-center justify-center p-4">
      <Head title="Two-factor verification" />
      <AmbientField />
      <GlassPanel tier={3} className="w-full max-w-sm p-8 text-center">
        <h1 className="mb-1 font-display text-2xl text-cp-porcelain">Verify it is you</h1>
        <p className="mb-6 text-sm text-cp-gold-soft">Enter the 6-digit code from your authenticator app.</p>
        <div className="mb-4 flex justify-center">
          <OtpField value={form.data.code} onChange={(v) => form.setData('code', v)} onComplete={verify} autoFocus />
        </div>
        {form.errors.code && <p className="mb-4 text-sm text-cp-coral">{form.errors.code}</p>}
        <CasaButton fullWidth loading={form.processing} onClick={() => verify()}>
          Verify
        </CasaButton>
      </GlassPanel>
    </div>
  );
}
