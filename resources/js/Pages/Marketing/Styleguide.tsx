import { useState, type ReactNode } from 'react';
import { Head } from '@inertiajs/react';
import { motion } from 'framer-motion';
import {
  AmbientField,
  AmountText,
  BadgeCard,
  CasaButton,
  Composer,
  ConfettiOnce,
  DataTable,
  DeliveryStatusTracker,
  DesignProvider,
  EmptyState,
  GateDeliveryCard,
  Field,
  GlassModal,
  GlassPanel,
  MessageBubble,
  OtpField,
  QrCard,
  ReactionBar,
  SanitizedHtml,
  SegmentedControl,
  SelectField,
  Sheet,
  Spinner,
  StatCard,
  StatusChip,
  Tabs,
  Timeline,
  UnreadDivider,
  WifiCard,
  useTheme,
  useToast,
  type Column,
  type Reaction,
  gateCodeDigit,
  listContainer,
  listItem,
  pageTransition,
  toastMotion,
  BellIcon,
  CarIcon,
  KeyIcon,
  ShieldIcon,
} from '@/design';

/* --------------------------------------------------------------- helpers --- */

function Section({ id, title, note, children }: { id: string; title: string; note?: string; children: ReactNode }) {
  return (
    <section id={id} className="scroll-mt-6">
      <div className="mb-4">
        <h2 className="font-display text-2xl text-cp-porcelain">{title}</h2>
        {note && <p className="mt-1 text-sm text-cp-porcelain/60">{note}</p>}
      </div>
      {children}
    </section>
  );
}

function Row({ children }: { children: ReactNode }) {
  return <div className="flex flex-wrap items-center gap-3">{children}</div>;
}

/** A deliberately bright gradient zone: the worst case for glass contrast (R1). */
function BrightZone({ children }: { children: ReactNode }) {
  return (
    <div className="relative overflow-hidden rounded-2xl p-6">
      <div className="cp-bright-zone pointer-events-none absolute inset-0" aria-hidden="true" />
      <div className="relative flex flex-wrap gap-4">{children}</div>
    </div>
  );
}

const TABLE_COLS: Column<{ id: string; unit: string; resident: string; kobo: number; state: 'positive' | 'pending' | 'critical' }>[] = [
  { key: 'unit', header: 'Unit', sticky: true, sortable: true },
  { key: 'resident', header: 'Resident' },
  { key: 'amount', header: 'Balance', align: 'right', render: (r) => <AmountText kobo={r.kobo} /> },
  {
    key: 'state',
    header: 'Status',
    render: (r) => <StatusChip label={r.state === 'positive' ? 'Paid' : r.state === 'pending' ? 'Due' : 'Overdue'} tone={r.state} />,
  },
];

const TABLE_ROWS = [
  { id: '1', unit: 'A-101', resident: 'Adaeze O.', kobo: 0, state: 'positive' as const },
  { id: '2', unit: 'A-102', resident: 'Bola K.', kobo: 4500000, state: 'pending' as const },
  { id: '3', unit: 'B-204', resident: 'Chidi N.', kobo: 12800000, state: 'critical' as const },
];

/* ----------------------------------------------------------------- inner --- */

function StyleguideInner() {
  const { theme, setTheme, density, setDensity, reduceMotion, setReduceMotion } = useTheme();
  const { toast } = useToast();

  const [modalOpen, setModalOpen] = useState(false);
  const [sheetOpen, setSheetOpen] = useState(false);
  const [confetti, setConfetti] = useState(false);
  const [tab, setTab] = useState('all');
  const [seg, setSeg] = useState('ngn');
  const [text, setText] = useState('');
  const [otp, setOtp] = useState('');
  const [amount, setAmount] = useState(4500000);
  const [selected, setSelected] = useState<string[]>([]);
  const [composer, setComposer] = useState('');
  const [replay, setReplay] = useState(0);
  const [minting, setMinting] = useState(false);
  const [reactions, setReactions] = useState<Reaction[]>([
    { emoji: '👍', count: 3, reacted: false },
    { emoji: '🔥', count: 1, reacted: true },
  ]);

  const mintDigits = '480216'.split('');

  return (
    <div className="relative min-h-screen">
      <Head title="Design styleguide" />
      <AmbientField />

      {/* Control bar */}
      <div className="cp-glass-2 sticky top-0 z-40 flex flex-wrap items-center gap-3 p-3">
        <span className="font-display text-lg text-cp-porcelain">CasaPro Styleguide</span>
        <div className="ml-auto flex flex-wrap items-center gap-3">
          <SegmentedControl
            aria-label="Theme"
            size="sm"
            value={theme}
            onChange={(v) => setTheme(v as 'dark' | 'light' | 'gate')}
            options={[
              { value: 'dark', label: 'Dusk' },
              { value: 'light', label: 'Light' },
              { value: 'gate', label: 'Gate' },
            ]}
          />
          <SegmentedControl
            aria-label="Density"
            size="sm"
            value={density}
            onChange={setDensity}
            options={[
              { value: 'comfortable', label: 'Comfortable' },
              { value: 'compact', label: 'Compact' },
            ]}
          />
          <label className="flex items-center gap-2 text-sm text-cp-porcelain/80">
            <input type="checkbox" checked={reduceMotion} onChange={(e) => setReduceMotion(e.target.checked)} className="accent-cp-gold" />
            Reduce motion
          </label>
        </div>
      </div>

      <div className="mx-auto max-w-5xl space-y-12 p-6">
        <p className="text-sm text-cp-porcelain/60">
          The QA visual oracle. Every primitive in its states, all three glass tiers over the brightest gradient zone, the gate theme,
          the console-density variant, the motion presets with a reduced-motion toggle, and the badge liveness loop.
        </p>

        <Section id="glass" title="Glass tiers over the brightest zone" note="Worst-case contrast: tiers 1, 2, 3 and a nested (inset) surface over a bright jade and gold glow.">
          <BrightZone>
            <GlassPanel tier={1} className="w-56 p-4">
              <p className="text-sm font-medium text-cp-porcelain">Tier 1 inline</p>
              <p className="mt-1 text-sm text-cp-porcelain/70">Cards, tiles, rows. Blur 12px.</p>
            </GlassPanel>
            <GlassPanel tier={2} className="w-56 p-4">
              <p className="text-sm font-medium text-cp-porcelain">Tier 2 floating</p>
              <p className="mt-1 text-sm text-cp-porcelain/70">Nav, toolbars, popovers. Blur 20px, specular rim.</p>
            </GlassPanel>
            <GlassPanel tier={3} className="w-56 p-4">
              <p className="text-sm font-medium text-cp-porcelain">Tier 3 modal</p>
              <p className="mt-1 text-sm text-cp-porcelain/70">Modals, sheets, badge. Blur 24px, scrim.</p>
              <GlassPanel inset className="mt-3 p-2.5">
                <p className="text-xs text-cp-porcelain/80">Nested drops blur to a flat fill.</p>
              </GlassPanel>
            </GlassPanel>
          </BrightZone>
        </Section>

        <Section id="buttons" title="CasaButton" note="Gold primary (sheen + press 0.97), jade positive, coral destructive, glass ghost. Loading and disabled.">
          <Row>
            <CasaButton>Pay service charge</CasaButton>
            <CasaButton variant="positive">Approve</CasaButton>
            <CasaButton variant="destructive">Refund</CasaButton>
            <CasaButton variant="ghost">Cancel</CasaButton>
            <CasaButton loading>Working</CasaButton>
            <CasaButton disabled>Disabled</CasaButton>
          </Row>
          <div className="mt-3">
            <Row>
              <CasaButton size="sm">Small</CasaButton>
              <CasaButton size="md">Medium</CasaButton>
              <CasaButton size="lg">Large</CasaButton>
              <CasaButton size="gate" icon={<KeyIcon />}>Verify code</CasaButton>
            </Row>
          </div>
        </Section>

        <Section id="money" title="AmountText and StatCard" note="Kobo-aware mono, tabular. Ticker animates on change (calm, no confetti). Positive tint only at large sizes.">
          <Row>
            <AmountText kobo={0} />
            <AmountText kobo={4500000} />
            <AmountText kobo={-12800000} signed />
            <AmountText kobo={98000000} size="lg" tone="positive" />
            <AmountText kobo={250000000} size="display" />
            <AmountText kobo={4500000} currency="USD" rate={168000} />
          </Row>
          <div className="mt-3 flex items-center gap-3">
            <AmountText kobo={amount} size="lg" ticker />
            <CasaButton size="sm" variant="ghost" onClick={() => setAmount((a) => a + 1750000)}>
              Add a payment
            </CasaButton>
          </div>
          <div className="mt-4 grid gap-3 sm:grid-cols-3">
            <StatCard label="Collections this month" value={<AmountText kobo={148500000} size="lg" />} delta={{ value: '+12% vs last month', direction: 'up' }} tone="positive" icon={<ShieldIcon size={18} />} />
            <StatCard label="Arrears over 90 days" value="14 units" delta={{ value: '-3 this week', direction: 'down' }} tone="warning" icon={<BellIcon size={18} />} />
            <StatCard label="Open tickets" value="7" loading />
          </div>
        </Section>

        <Section id="status" title="StatusChip" note="Never color alone: color + icon + word. Coral is never text on glass. Outline and solid.">
          <Row>
            <StatusChip label="Active" tone="positive" />
            <StatusChip label="Pending" tone="pending" />
            <StatusChip label="Overdue" tone="critical" />
            <StatusChip label="Draft" tone="neutral" />
            <StatusChip label="Official" tone="info" />
          </Row>
          <div className="mt-3">
            <Row>
              <StatusChip label="Verified" tone="positive" solid />
              <StatusChip label="Waiting" tone="pending" solid />
              <StatusChip label="Denied" tone="critical" solid />
            </Row>
          </div>
        </Section>

        <Section id="table" title="DataTable" note="Sticky header and first column, skeleton rows, density toggle (control bar), multi-select with a persistent bulk-action bar.">
          <DataTable
            columns={TABLE_COLS}
            rows={TABLE_ROWS}
            rowKey={(r) => r.id}
            selectable
            selectedKeys={selected}
            onSelectionChange={setSelected}
            bulkActions={
              <>
                <CasaButton size="sm" variant="ghost">Remind</CasaButton>
                <CasaButton size="sm">Invoice</CasaButton>
              </>
            }
          />
          <div className="mt-4">
            <DataTable columns={TABLE_COLS} rows={[]} rowKey={(r) => r.id} loading />
          </div>
        </Section>

        <Section id="forms" title="Fields, Select, OTP, Segmented, Tabs" note="Floating labels, error and hint states, numeric one-time-code OTP.">
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="Full name" name="name" value={text} onChange={setText} hint="As it appears on your ID" />
            <Field label="Email" name="email" value="" onChange={() => {}} type="email" error="Enter a valid email" />
            <SelectField label="Role" name="role" value="exco" onChange={() => {}} options={[{ value: 'exco', label: 'Estate exco' }, { value: 'dev', label: 'Developer' }]} />
            <Field label="Notes" name="notes" value="" onChange={() => {}} multiline />
          </div>
          <div className="mt-4 max-w-xs">
            <OtpField value={otp} onChange={setOtp} onComplete={() => toast({ tone: 'positive', title: 'Code complete' })} />
          </div>
          <div className="mt-4 flex flex-wrap items-center gap-4">
            <SegmentedControl value={seg} onChange={setSeg} options={[{ value: 'ngn', label: 'NGN' }, { value: 'usd', label: 'USD' }]} aria-label="Currency" />
            <Tabs items={[{ id: 'all', label: 'All' }, { id: 'due', label: 'Due', badge: 5 }, { id: 'paid', label: 'Paid' }]} value={tab} onChange={setTab} />
          </div>
        </Section>

        <Section id="overlays" title="Modal, Sheet, Toast, Confetti" note="240ms modal choreography, 320ms sheet, toast fade-rise, and the single payment-success confetti.">
          <Row>
            <CasaButton onClick={() => setModalOpen(true)}>Open modal</CasaButton>
            <CasaButton variant="ghost" onClick={() => setSheetOpen(true)}>Open sheet</CasaButton>
            <CasaButton variant="ghost" onClick={() => toast({ tone: 'positive', title: 'Payment received', description: 'Receipt sent to your email.' })}>
              Fire toast
            </CasaButton>
            <CasaButton variant="positive" onClick={() => { setConfetti(false); requestAnimationFrame(() => setConfetti(true)); }}>
              Payment success
            </CasaButton>
          </Row>
          <GlassModal open={modalOpen} onClose={() => setModalOpen(false)} title="Confirm refund" footer={<><CasaButton variant="ghost" onClick={() => setModalOpen(false)}>Cancel</CasaButton><CasaButton variant="destructive">Refund ₦45,000</CasaButton></>}>
            This returns the deposit to the resident and is recorded in the audit trail. Refunds require step-up authentication.
          </GlassModal>
          <Sheet open={sheetOpen} onClose={() => setSheetOpen(false)} title="Quick actions">
            <div className="space-y-2">
              <CasaButton fullWidth>Invite a guest</CasaButton>
              <CasaButton fullWidth variant="ghost">Report an issue</CasaButton>
            </div>
          </Sheet>
          <ConfettiOnce fire={confetti} onDone={() => setConfetti(false)} />
        </Section>

        <Section id="credentials" title="Badge, QR, WiFi" note="Badge gold sweep on open plus 6-8s liveness loop (toggle Reduce motion or use the offline variant to see it suppressed). Reveal-on-hold WiFi.">
          <div className="flex flex-wrap gap-6">
            <BadgeCard name="Adaeze Okafor" unit="A-101" role="Owner" estate="Harbour Point" status="active" validUntil="31 Dec 2026" />
            <BadgeCard name="Guest Pass" unit="B-204" role="Stayer" estate="Harbour Point" status="expired" offline lastValidAt="08:04 today" />
            <div className="space-y-4">
              <QrCard value="https://casapro.example/v/demo-token" label="Visitor code" caption="480 216" expiry="today, 6:00pm" />
            </div>
            <WifiCard ssid="HarbourPoint_Guest" password="dusk-emerald-42" instructions="<p>Join <strong>HarbourPoint_Guest</strong>, then open any page to accept the house rules.</p>" expiry="at checkout, 21 Jul" />
          </div>
        </Section>

        <Section id="deliveries" title="Deliveries (M15)" note="DeliveryStatusTracker (glass, animated step advance, food/priority variant) and GateDeliveryCard (opaque gate card, 64px targets, amber food accent). Flip the control bar to Gate to see the gate card in its real context.">
          <div className="grid gap-5 lg:grid-cols-2">
            <DeliveryStatusTracker
              current="custody"
              steps={[
                { status: 'expected', time: '08:10', actor: 'Adaeze O.' },
                { status: 'arrived', time: '09:02', actor: 'Guard Musa' },
                { status: 'custody', time: '09:04', actor: 'Guard Musa' },
              ]}
            />
            <DeliveryStatusTracker
              current="arrived"
              priority
              steps={[
                { status: 'expected', time: '12:30', actor: 'Chidi N.' },
                { status: 'arrived', time: '12:47', actor: 'Guard Musa' },
              ]}
            />
            <DeliveryStatusTracker current="expected" />
            <DeliveryStatusTracker current="collected" steps={[{ status: 'collected', time: '18:20', actor: 'Adaeze O.' }]} />
          </div>
          <div className="mt-5 grid gap-4 lg:grid-cols-2">
            <GateDeliveryCard unit="A-102" vendor="Chowdeck" courierName="Emeka (rider)" status="arrived" onArrive={() => {}} onCustody={() => {}} />
            <GateDeliveryCard unit="B-204" vendor="GIG Logistics" status="custody" onHandover={() => {}} />
            <GateDeliveryCard unit="A-101" vendor="Chowdeck" courierName="Tunde" status="arrived" priority onArrive={() => {}} onCustody={() => {}} onHandover={() => {}} />
          </div>
        </Section>

        <Section id="gatecode" title="Gate-code mint" note="Six digits stamp in with a 90ms stagger and a jade glow. Under reduced motion the full code appears at once.">
          <CasaButton onClick={() => { setMinting(false); requestAnimationFrame(() => setMinting(true)); }}>Mint a code</CasaButton>
          <div className="mt-4 flex gap-2">
            {mintDigits.map((d, i) => (
              <motion.span
                key={`${replay}-${minting}-${i}`}
                variants={gateCodeDigit(i)}
                initial="initial"
                animate={minting ? 'animate' : 'initial'}
                className="grid h-14 w-11 place-items-center rounded-xl bg-cp-jade/15 font-mono text-2xl text-cp-porcelain shadow-[0_0_18px_rgba(47,191,143,0.35)]"
              >
                {d}
              </motion.span>
            ))}
          </div>
        </Section>

        <Section id="messaging" title="Messaging (M14)" note="No blur on bubbles: sent gradient-solid, received flat translucent, system quiet. Composer is tier-2 glass. Reaction glow bloom.">
          <div className="max-w-md space-y-2 rounded-2xl border border-white/8 p-4">
            <MessageBubble variant="received" author="Estate manager" time="09:12">
              The water tanker arrives at 2pm today.
            </MessageBubble>
            <MessageBubble variant="sent" time="09:14">
              Noted, thank you.
            </MessageBubble>
            <MessageBubble variant="system">Chidi joined the channel</MessageBubble>
            <UnreadDivider />
            <MessageBubble variant="received" author="Security" time="09:20">
              Gate B intercom is back online.
            </MessageBubble>
            <ReactionBar reactions={reactions} onReact={(emoji) => setReactions((rs) => rs.map((r) => (r.emoji === emoji ? { ...r, count: r.count + 1, reacted: true } : r)))} />
          </div>
          <div className="mt-3 max-w-md">
            <Composer value={composer} onChange={setComposer} onSend={() => setComposer('')} canMentionEveryone />
          </div>
        </Section>

        <Section id="richtext" title="SanitizedHtml" note="The only legal rich-text renderer. The payload below contains a script tag and a javascript: link; both render inert.">
          <GlassPanel tier={1} className="max-w-md p-4">
            <SanitizedHtml html={'<h3>House rules</h3><p>Quiet hours after <strong>10pm</strong>.</p><script>alert(1)</script><p><a href="javascript:alert(2)">malicious</a> and a <a href="https://casapro.example">safe link</a>.</p>'} />
          </GlassPanel>
        </Section>

        <Section id="empty" title="EmptyState and Spinner">
          <div className="grid gap-4 sm:grid-cols-2">
            <GlassPanel tier={1}>
              <EmptyState icon={<CarIcon size={40} />} title="No vehicles yet" description="Add a vehicle to speed up gate entry for your household." action={<CasaButton size="sm">Add vehicle</CasaButton>} />
            </GlassPanel>
            <GlassPanel tier={1} className="flex items-center justify-center p-10">
              <Spinner size={28} />
            </GlassPanel>
          </div>
        </Section>

        <Section id="timeline" title="Timeline">
          <GlassPanel tier={1} className="max-w-md p-5">
            <Timeline
              items={[
                { id: '1', title: 'Code minted', time: '08:40', tone: 'positive', description: 'Visitor: Emeka. Valid until 6pm.' },
                { id: '2', title: 'Verified at gate', time: '08:52', tone: 'neutral' },
                { id: '3', title: 'Code expired', time: '18:00', tone: 'pending' },
              ]}
            />
          </GlassPanel>
        </Section>

        <Section id="motion" title="Motion presets" note="Replay entrances. Toggle Reduce motion in the control bar: transforms collapse to opacity fades and all loops stop.">
          <CasaButton variant="ghost" onClick={() => setReplay((r) => r + 1)}>Replay motion</CasaButton>
          <motion.div key={replay} variants={listContainer} initial="initial" animate="animate" className="mt-4 grid gap-3 sm:grid-cols-3">
            {['pageTransition', 'listItem', 'toast', 'stagger 1', 'stagger 2', 'stagger 3'].map((label, i) => (
              <motion.div key={label} variants={i === 0 ? pageTransition : i === 2 ? toastMotion : listItem} className="cp-glass-1 p-4 text-sm text-cp-porcelain/80">
                {label}
              </motion.div>
            ))}
          </motion.div>
        </Section>

        <div className="h-12" />
      </div>
    </div>
  );
}

/**
 * /styleguide (mounted by the orchestrator at Marketing/Styleguide). Self-wraps in
 * DesignProvider so it works standalone as QA's oracle.
 */
export default function Styleguide() {
  return (
    <DesignProvider defaultTheme="dark">
      <StyleguideInner />
    </DesignProvider>
  );
}
