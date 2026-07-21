import { Head } from '@inertiajs/react';
import { AmbientField, DesignProvider } from '@/design';
import { ConciergePanel } from '@/components/ai/ConciergePanel';

/**
 * Manager Copilot page (PLAYBOOK 7 feature 8). Read-only tools over the estate's
 * own data; native tables render from tool JSON. Manager role gated server-side.
 */
export interface ManagerCopilotPageProps {
  estateId: number | string;
}

export default function ManagerCopilot({ estateId }: ManagerCopilotPageProps) {
  return (
    <DesignProvider>
      <Head title="Manager Copilot" />
      <AmbientField />
      <main className="relative mx-auto w-full max-w-3xl px-4 py-8">
        <h1 className="mb-4 text-2xl font-semibold text-cp-porcelain">Manager Copilot</h1>
        <ConciergePanel surface="manager_copilot" estateId={estateId} title="Manager Copilot" />
      </main>
    </DesignProvider>
  );
}
