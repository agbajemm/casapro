import { Head } from '@inertiajs/react';
import { AmbientField, DesignProvider } from '@/design';
import { ConciergePanel } from '@/components/ai/ConciergePanel';

/**
 * Resident Concierge page (PLAYBOOK 7 feature 1). Mounts the embeddable
 * ConciergePanel on the concierge surface. Renders the designed disabled state
 * automatically when AI is off.
 */
export interface ConciergePageProps {
  estateId: number | string;
}

export default function Concierge({ estateId }: ConciergePageProps) {
  return (
    <DesignProvider>
      <Head title="Concierge" />
      <AmbientField />
      <main className="relative mx-auto w-full max-w-2xl px-4 py-8">
        <h1 className="mb-4 text-2xl font-semibold text-cp-porcelain">Concierge</h1>
        <ConciergePanel surface="concierge" estateId={estateId} title="Resident Concierge" />
      </main>
    </DesignProvider>
  );
}
