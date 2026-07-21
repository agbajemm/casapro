import { HQShell } from '@/Layouts';
import { GlassPanel, StatusChip, CasaButton } from '@/design';

interface Props {
  estate?: { id: number; name: string; slug: string };
  onboarding?: { step: string; completed_steps: string[] };
}

const STEPS = ['profile', 'plan', 'features', 'admin'] as const;
const LABELS: Record<string, string> = {
  profile: 'Estate profile',
  plan: 'Subscription plan',
  features: 'Feature flags',
  admin: 'First administrator',
};

/** HQ estate onboarding wizard (core.md 2.1). */
export default function Onboarding({ estate, onboarding }: Props) {
  const state = onboarding ?? { step: 'plan', completed_steps: ['profile'] };

  return (
    <HQShell title={estate ? `Onboarding ${estate.name}` : 'Onboarding'}>
      <GlassPanel tier={2} className="p-6">
        <ol className="flex flex-col gap-3">
          {STEPS.map((step) => {
            const done = state.completed_steps.includes(step);
            const current = state.step === step;
            return (
              <li key={step} className="flex items-center justify-between gap-4 border-b border-white/5 pb-3">
                <span className="text-cp-porcelain">{LABELS[step]}</span>
                <StatusChip
                  label={done ? 'Complete' : current ? 'In progress' : 'Pending'}
                  tone={done ? 'positive' : current ? 'pending' : 'neutral'}
                />
              </li>
            );
          })}
        </ol>
        <div className="mt-6 flex justify-end">
          <CasaButton disabled={state.step === 'done'}>
            {state.step === 'done' ? 'Onboarding complete' : `Continue: ${LABELS[state.step] ?? 'Next step'}`}
          </CasaButton>
        </div>
      </GlassPanel>
    </HQShell>
  );
}
