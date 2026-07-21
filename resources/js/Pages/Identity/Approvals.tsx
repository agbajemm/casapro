import { ConsoleShell } from '@/Layouts';
import { GlassPanel, CasaButton, EmptyState, StatusChip } from '@/design';

interface ApprovalRow {
  id: number;
  action: string;
  required_role: string;
  requires_step_up: boolean;
  created_at: string;
}

interface Props {
  approvals?: ApprovalRow[];
}

/**
 * Console Approvals inbox (PLAYBOOK 7A). One-tap approve/deny, with step-up where
 * SECURITY.md Section 3 demands it.
 */
export default function Approvals({ approvals = [] }: Props) {
  return (
    <ConsoleShell title="Approvals" role="manager" approvalsCount={approvals.length}>
      {approvals.length === 0 ? (
        <EmptyState title="Nothing to approve" description="Automated actions needing a human land here." />
      ) : (
        <div className="flex flex-col gap-3">
          {approvals.map((a) => (
            <GlassPanel key={a.id} tier={1} className="flex items-center justify-between gap-4 p-4">
              <div>
                <p className="text-cp-porcelain">{a.action}</p>
                <p className="text-xs text-cp-gold-soft">Approver: {a.required_role}</p>
              </div>
              <div className="flex items-center gap-2">
                {a.requires_step_up && <StatusChip label="Step-up" tone="pending" />}
                <CasaButton variant="ghost" size="sm">
                  Deny
                </CasaButton>
                <CasaButton variant="positive" size="sm">
                  Approve
                </CasaButton>
              </div>
            </GlassPanel>
          ))}
        </div>
      )}
    </ConsoleShell>
  );
}
