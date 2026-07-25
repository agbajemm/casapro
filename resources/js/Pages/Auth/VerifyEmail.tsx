import { Head } from '@inertiajs/react';
import { AmbientField, GlassPanel } from '@/design';

/**
 * Email verification notice. The web console requires a verified account
 * (auth + verified). Invitation acceptance verifies the email automatically, so
 * this is the fallback for an unverified session.
 */
export default function VerifyEmail() {
  return (
    <div className="relative flex min-h-screen items-center justify-center p-4">
      <Head title="Verify your email" />
      <AmbientField />
      <GlassPanel tier={3} className="w-full max-w-md p-8 text-center">
        <h1 className="mb-1 font-display text-2xl text-cp-porcelain">Verify your email</h1>
        <p className="text-sm text-cp-gold-soft">
          Please confirm your email address to reach the console. Accepting your estate invitation verifies it
          automatically.
        </p>
      </GlassPanel>
    </div>
  );
}
