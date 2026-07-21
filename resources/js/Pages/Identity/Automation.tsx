import { ConsoleShell } from '@/Layouts';
import { GlassPanel, StatusChip, SegmentedControl, CasaButton, EmptyState } from '@/design';
import { useState } from 'react';

interface RuleRow {
  id: number;
  name: string;
  trigger: string;
  status: string;
  is_stock: boolean;
}

interface Props {
  rules?: RuleRow[];
  approvalsCount?: number;
}

/**
 * Estate automation rules screen (PLAYBOOK 7A). Stock rules toggle on/off; the
 * simple builder and advanced JSON mode are switched here.
 */
export default function Automation({ rules = [], approvalsCount = 0 }: Props) {
  const [mode, setMode] = useState('simple');

  return (
    <ConsoleShell title="Automations" role="manager" approvalsCount={approvalsCount}>
      <div className="mb-4 flex items-center justify-between gap-4">
        <SegmentedControl
          options={[
            { value: 'simple', label: 'Simple builder' },
            { value: 'advanced', label: 'Advanced JSON' },
          ]}
          value={mode}
          onChange={setMode}
        />
        <CasaButton>New rule</CasaButton>
      </div>

      {rules.length === 0 ? (
        <EmptyState title="No automations" description="Turn on a stock rule or build your own." />
      ) : (
        <div className="flex flex-col gap-3">
          {rules.map((rule) => (
            <GlassPanel key={rule.id} tier={1} className="flex items-center justify-between gap-4 p-4">
              <div>
                <p className="text-cp-porcelain">{rule.name}</p>
                <p className="text-xs text-cp-gold-soft">
                  Trigger: {rule.trigger}
                  {rule.is_stock ? ' · stock' : ''}
                </p>
              </div>
              <StatusChip
                label={rule.status === 'active' ? 'Active' : 'Paused'}
                tone={rule.status === 'active' ? 'positive' : 'neutral'}
              />
            </GlassPanel>
          ))}
        </div>
      )}
    </ConsoleShell>
  );
}
