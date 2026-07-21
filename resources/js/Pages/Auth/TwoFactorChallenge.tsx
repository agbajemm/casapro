import { useState } from 'react';
import { Head } from '@inertiajs/react';
import { AmbientField, GlassPanel, OtpField, CasaButton } from '@/design';

/**
 * TOTP step-up challenge. Privileged roles (hq_admin, estate_admin, manager,
 * accountant) complete this before privileged surfaces load (SECURITY.md 4.2).
 */
export default function TwoFactorChallenge() {
  const [code, setCode] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | undefined>();

  async function verify(value: string) {
    setLoading(true);
    setError(undefined);
    const token = window.localStorage.getItem('cp_token');
    const res = await fetch('/api/v1/auth/step-up', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        Authorization: token ? `Bearer ${token}` : '',
      },
      body: JSON.stringify({ method: 'totp', code: value }),
    });
    setLoading(false);
    if (!res.ok) {
      setError('That code is incorrect. Try again.');
      return;
    }
    window.location.assign('/');
  }

  return (
    <div className="relative flex min-h-screen items-center justify-center p-4">
      <Head title="Two-factor verification" />
      <AmbientField />
      <GlassPanel tier={3} className="w-full max-w-sm p-8 text-center">
        <h1 className="mb-1 font-display text-2xl text-cp-porcelain">Verify it is you</h1>
        <p className="mb-6 text-sm text-cp-gold-soft">Enter the 6-digit code from your authenticator app.</p>
        <div className="mb-4 flex justify-center">
          <OtpField value={code} onChange={setCode} onComplete={verify} autoFocus />
        </div>
        {error && <p className="mb-4 text-sm text-cp-coral">{error}</p>}
        <CasaButton fullWidth loading={loading} onClick={() => verify(code)}>
          Verify
        </CasaButton>
      </GlassPanel>
    </div>
  );
}
