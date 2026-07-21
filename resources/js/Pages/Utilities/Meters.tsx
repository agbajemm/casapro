import { Head } from '@inertiajs/react';
import {
    AmountText,
    Column,
    DataTable,
    EmptyState,
    GlassPanel,
    StatusChip,
} from '@/design';

/*
 * Meter registry (M5). Prepaid balance renders through AmountText; a meter below
 * its low-balance threshold flags with a StatusChip (color plus icon plus word).
 */

interface MeterRow {
    id: number;
    unit_id: number | null;
    type: 'power' | 'water' | 'diesel' | 'gas';
    meter_number: string;
    label: string | null;
    status: 'active' | 'inactive';
    balance: number;
    low_balance: boolean;
}

interface Props {
    meters?: MeterRow[];
    loading?: boolean;
}

export default function Meters({ meters = [], loading = false }: Props) {
    const columns: Column<MeterRow>[] = [
        { key: 'meter', header: 'Meter', sticky: true, render: (r) => r.label ?? r.meter_number },
        { key: 'type', header: 'Type', render: (r) => <span className="capitalize">{r.type}</span> },
        { key: 'unit', header: 'Unit', render: (r) => (r.unit_id ? `Unit ${r.unit_id}` : 'Shared') },
        { key: 'balance', header: 'Balance', align: 'right', render: (r) => <AmountText kobo={r.balance} /> },
        {
            key: 'state',
            header: 'State',
            render: (r) =>
                r.low_balance ? (
                    <StatusChip label="Low balance" tone="critical" />
                ) : (
                    <StatusChip label={r.status === 'active' ? 'Active' : 'Inactive'} tone={r.status === 'active' ? 'positive' : 'neutral'} />
                ),
        },
    ];

    return (
        <>
            <Head title="Meters" />
            <main className="cp-ambient min-h-screen p-6">
                <div className="mx-auto max-w-6xl space-y-6">
                    <header>
                        <p className="font-mono text-xs uppercase tracking-[0.3em] text-cp-jade">Utilities</p>
                        <h1 className="font-display mt-1 text-3xl text-cp-porcelain">Meters</h1>
                    </header>

                    <GlassPanel tier={1} className="p-0">
                        <DataTable<MeterRow>
                            columns={columns}
                            rows={meters}
                            rowKey={(r) => String(r.id)}
                            loading={loading}
                            emptyState={
                                <EmptyState
                                    title="No meters registered"
                                    description="Add a power, water, or diesel meter to a unit to start tracking consumption and vending."
                                />
                            }
                        />
                    </GlassPanel>
                </div>
            </main>
        </>
    );
}
