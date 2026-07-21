import type { ReactNode } from 'react';
import { Head } from '@inertiajs/react';
import { AmbientField, DesignProvider } from '@/design';
import { Brand } from './shellChrome';

export interface StayerShellProps {
  children: ReactNode;
  title?: string;
  estateName?: string;
}

/**
 * Shortlet stayer shell (R3 Section 5). Web-first, minimal chrome, no app gate.
 * A branded, low-friction frame for the OTP and the stacked Welcome pack.
 */
export function StayerShell({ children, title, estateName }: StayerShellProps) {
  return (
    <DesignProvider defaultTheme="dark">
      <div className="relative flex min-h-screen flex-col">
        {title && <Head title={title} />}
        <AmbientField />
        <header className="flex items-center justify-center p-5">
          <Brand subtitle={estateName ? `Welcome to ${estateName}` : 'Guest check-in'} />
        </header>
        <main className="mx-auto w-full max-w-md flex-1 px-4 pb-10 pt-2">{children}</main>
        <footer className="p-4 text-center text-xs text-cp-porcelain/40">
          Need help? Contact the estate front desk.
        </footer>
      </div>
    </DesignProvider>
  );
}

export default StayerShell;
