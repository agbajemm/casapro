import { useEffect, useState, type FormEvent, type ReactNode } from 'react';
import { Head } from '@inertiajs/react';
import { AnimatePresence, motion } from 'framer-motion';
import {
  AmbientField,
  AmountText,
  CasaButton,
  DesignProvider,
  Field,
  GlassPanel,
  SelectField,
  StatusChip,
  useAppReducedMotion,
  CheckIcon,
  KeyIcon,
  ShieldIcon,
} from '@/design';

/* ---------------------------------------------- the living console fragment --- */

const SCENES = ['reconcile', 'mint', 'verify'] as const;
type Scene = (typeof SCENES)[number];

/**
 * The hero's signature moment (SYNTHESIS 2.4): a compact loop of the real console
 * doing real work. Transform and opacity only, one tier-2 blur (the panel), so it
 * stays smooth on mid-range Android. Under reduced motion it settles to three calm
 * stills and never cycles.
 */
function LivingConsole() {
  const reduced = useAppReducedMotion();
  const [scene, setScene] = useState<Scene>('reconcile');

  useEffect(() => {
    if (reduced) return;
    const id = setInterval(() => {
      setScene((s) => SCENES[(SCENES.indexOf(s) + 1) % SCENES.length]);
    }, 2600);
    return () => clearInterval(id);
  }, [reduced]);

  const active = (s: Scene) => reduced || scene === s;

  return (
    <GlassPanel tier={2} className="w-full max-w-md p-5">
      <div className="mb-4 flex items-center justify-between">
        <span className="font-display text-sm text-cp-porcelain">Estate console</span>
        <span className="font-mono text-[11px] text-cp-porcelain/50">live</span>
      </div>

      <div className="space-y-3">
        {/* Reconcile */}
        <div className="cp-glass-inset flex items-center gap-3 p-3">
          <span className="grid h-9 w-9 place-items-center rounded-lg bg-cp-jade/15 text-cp-jade">
            <CheckIcon size={18} />
          </span>
          <div className="min-w-0 flex-1">
            <p className="text-sm text-cp-porcelain">Payment reconciled</p>
            <p className="text-xs text-cp-porcelain/50">A-102 service charge</p>
          </div>
          <AmountText kobo={4500000} tone="positive" size="md" />
          <AnimatePresence>
            {active('reconcile') && (
              <motion.span
                initial={{ scale: reduced ? 1 : 0.6, opacity: reduced ? 1 : 0 }}
                animate={{ scale: 1, opacity: 1 }}
                exit={{ opacity: 0 }}
                className="text-cp-jade"
              >
                <CheckIcon size={18} />
              </motion.span>
            )}
          </AnimatePresence>
        </div>

        {/* Mint */}
        <div className="cp-glass-inset flex items-center gap-3 p-3">
          <span className="grid h-9 w-9 place-items-center rounded-lg bg-cp-gold/15 text-cp-gold">
            <KeyIcon size={18} />
          </span>
          <div className="min-w-0 flex-1">
            <p className="text-sm text-cp-porcelain">Gate code minted</p>
            <p className="text-xs text-cp-porcelain/50">Visitor: Emeka</p>
          </div>
          <div className="flex gap-1">
            {'480216'.split('').map((d, i) => (
              <motion.span
                key={`${scene}-${i}`}
                initial={{ opacity: reduced ? 1 : 0, scale: reduced ? 1 : 0.8 }}
                animate={active('mint') ? { opacity: 1, scale: 1 } : { opacity: 0.4, scale: 1 }}
                transition={{ delay: reduced ? 0 : i * 0.09 }}
                className="font-mono text-sm text-cp-porcelain"
              >
                {d}
              </motion.span>
            ))}
          </div>
        </div>

        {/* Verify */}
        <div className="cp-glass-inset flex items-center gap-3 p-3">
          <span className="grid h-9 w-9 place-items-center rounded-lg bg-cp-jade/15 text-cp-jade">
            <ShieldIcon size={18} />
          </span>
          <div className="min-w-0 flex-1">
            <p className="text-sm text-cp-porcelain">Badge verified</p>
            <p className="text-xs text-cp-porcelain/50">Adaeze O. at Gate A</p>
          </div>
          <motion.span
            animate={active('verify') && !reduced ? { opacity: [0.6, 1, 0.6] } : { opacity: 1 }}
            transition={{ duration: 2.2, repeat: active('verify') && !reduced ? Infinity : 0 }}
          >
            <StatusChip label="Active" tone="positive" solid size="sm" />
          </motion.span>
        </div>
      </div>
    </GlassPanel>
  );
}

/* ----------------------------------------------------------- section blocks --- */

function BuyerTrack({ tag, title, points }: { tag: string; title: string; points: string[] }) {
  return (
    <GlassPanel tier={1} className="p-6">
      <p className="font-mono text-xs uppercase tracking-[0.2em] text-cp-gold-soft">{tag}</p>
      <h3 className="mt-2 font-display text-2xl text-cp-porcelain">{title}</h3>
      <ul className="mt-4 space-y-2.5">
        {points.map((p) => (
          <li key={p} className="flex items-start gap-2.5 text-sm text-cp-porcelain/80">
            <CheckIcon size={16} className="mt-0.5 shrink-0 text-cp-jade" />
            <span>{p}</span>
          </li>
        ))}
      </ul>
    </GlassPanel>
  );
}

function CapabilityCard({ title, body }: { title: string; body: string }) {
  return (
    <GlassPanel tier={1} className="p-5">
      <h4 className="font-display text-lg text-cp-porcelain">{title}</h4>
      <p className="mt-2 text-sm text-cp-porcelain/70">{body}</p>
    </GlassPanel>
  );
}

function SecurityPoint({ title, body }: { title: string; body: string }) {
  return (
    <div className="flex items-start gap-3">
      <ShieldIcon size={18} className="mt-0.5 shrink-0 text-cp-gold" />
      <div>
        <p className="text-sm font-medium text-cp-porcelain">{title}</p>
        <p className="text-sm text-cp-porcelain/65">{body}</p>
      </div>
    </div>
  );
}

/* ----------------------------------------------------------------- waitlist --- */

function WaitlistForm() {
  const [name, setName] = useState('');
  const [company, setCompany] = useState('');
  const [email, setEmail] = useState('');
  const [role, setRole] = useState('exco');
  const [units, setUnits] = useState('');
  const [website, setWebsite] = useState(''); // honeypot, must stay empty
  const [status, setStatus] = useState<'idle' | 'sending' | 'done' | 'error'>('idle');

  const submit = async (e: FormEvent) => {
    e.preventDefault();
    setStatus('sending');
    try {
      const res = await fetch('/api/v1/leads', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
        body: JSON.stringify({
          name,
          company,
          email,
          role,
          unit_count: units ? Number(units) : null,
          website, // honeypot: server silently drops if filled
        }),
      });
      // Never echo submitted PII back to the page (b7 checklist 18).
      setStatus(res.ok ? 'done' : 'error');
    } catch {
      setStatus('error');
    }
  };

  if (status === 'done') {
    return (
      <GlassPanel tier={2} className="p-6">
        <div className="flex items-center gap-3">
          <span className="grid h-10 w-10 place-items-center rounded-full bg-cp-jade text-cp-ink">
            <CheckIcon />
          </span>
          <div>
            <p className="font-display text-lg text-cp-porcelain">You are on the list.</p>
            <p className="text-sm text-cp-porcelain/70">We will reach out as we onboard founding estates.</p>
          </div>
        </div>
      </GlassPanel>
    );
  }

  return (
    <GlassPanel tier={2} className="p-6">
      <form onSubmit={submit} className="space-y-4">
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label="Your name" name="name" value={name} onChange={setName} required autoComplete="name" />
          <Field label="Estate or company" name="company" value={company} onChange={setCompany} required autoComplete="organization" />
        </div>
        <Field label="Work email" name="email" value={email} onChange={setEmail} type="email" required autoComplete="email" />
        <div className="grid gap-4 sm:grid-cols-2">
          <SelectField
            label="You are a"
            name="role"
            value={role}
            onChange={setRole}
            options={[
              { value: 'exco', label: 'Estate exco or manager' },
              { value: 'developer', label: 'Property developer' },
              { value: 'other', label: 'Something else' },
            ]}
          />
          <Field label="Units (optional)" name="unit_count" value={units} onChange={(v) => setUnits(v.replace(/\D/g, ''))} inputMode="numeric" />
        </div>

        {/* Honeypot: hidden from humans, catches bots. Never shown, never focusable. */}
        <div aria-hidden="true" className="pointer-events-none absolute -left-[9999px] h-0 w-0 overflow-hidden">
          <label>
            Website
            <input type="text" name="website" tabIndex={-1} autoComplete="off" value={website} onChange={(e) => setWebsite(e.target.value)} />
          </label>
        </div>

        <CasaButton type="submit" fullWidth loading={status === 'sending'}>
          Request early access
        </CasaButton>
        {status === 'error' && <p className="text-sm text-cp-coral">Something went wrong. Please try again.</p>}
        <p className="text-center text-xs text-cp-porcelain/50">Five fields, no obligation. We never share your details.</p>
      </form>
    </GlassPanel>
  );
}

/* -------------------------------------------------------------------- shell --- */

function Container({ children, className }: { children: ReactNode; className?: string }) {
  return <div className={`mx-auto w-full max-w-6xl px-5 ${className ?? ''}`}>{children}</div>;
}

function LandingInner() {
  return (
    <div className="relative min-h-screen">
      <Head title="Your estate, expertly run" />
      <AmbientField />

      <header className="py-5">
        <Container className="flex items-center justify-between">
          <div className="flex items-center gap-2.5">
            <span className="grid h-8 w-8 place-items-center rounded-lg bg-cp-gold font-display text-lg font-semibold text-cp-ink">C</span>
            <span className="font-display text-lg text-cp-porcelain">CasaPro OS</span>
          </div>
          <CasaButton size="sm" variant="ghost" href="#waitlist">Request access</CasaButton>
        </Container>
      </header>

      {/* Hero: problem-first Fraunces headline + living console proof. */}
      <section className="pt-8 pb-16 sm:pt-14">
        <Container className="grid items-center gap-10 lg:grid-cols-2">
          <div>
            <p className="font-mono text-xs uppercase tracking-[0.28em] text-cp-jade">Automation-first estate OS</p>
            <h1 className="mt-4 font-display text-4xl leading-[1.08] text-cp-porcelain sm:text-5xl">
              Six in ten naira of service charge never gets collected.
            </h1>
            <p className="mt-5 max-w-lg text-lg text-cp-porcelain/75">
              CasaPro runs collections, gate access, and the diaspora owner report for premium Nigerian estates, so your books
              balance and your gate holds without the WhatsApp chaos.
            </p>
            <div className="mt-7 flex flex-wrap gap-3">
              <CasaButton href="#waitlist">Request early access</CasaButton>
              <CasaButton variant="ghost" href="#how-it-works">See how it works</CasaButton>
            </div>
          </div>
          <div className="flex justify-center lg:justify-end">
            <LivingConsole />
          </div>
        </Container>
      </section>

      {/* Two buyer tracks. */}
      <section className="py-14">
        <Container>
          <h2 className="font-display text-3xl text-cp-porcelain">Built for both sides of the gate.</h2>
          <div className="mt-8 grid gap-5 lg:grid-cols-2">
            <BuyerTrack
              tag="For estate excos"
              title="Collect more, chase less."
              points={[
                'Service charge invoicing with automatic reconciliation from bank transfers and cards.',
                'Gate access that mints and verifies visitor codes and resident badges in seconds.',
                'One community space with the parts of WhatsApp you rely on, minus the noise.',
                'Arrears down and transparency up, with a full audit trail behind every action.',
              ]}
            />
            <BuyerTrack
              tag="For developers and towers"
              title="A branded operating system for your asset."
              points={[
                'White-label the console and resident app with your tower branding.',
                'The diaspora owner report as a sales asset: an executive monthly verdict, NGN and USD.',
                'Shortlet-ready check-in: app-free badge, gate code, and WiFi in the first five minutes.',
                'Multi-estate visibility across your whole portfolio from one HQ.',
              ]}
            />
          </div>
        </Container>
      </section>

      {/* How it works. */}
      <section id="how-it-works" className="py-14">
        <Container>
          <p className="font-mono text-xs uppercase tracking-[0.2em] text-cp-gold-soft">How it works</p>
          <h2 className="mt-2 max-w-2xl font-display text-3xl text-cp-porcelain">Not another feature list. One record the whole estate runs on.</h2>
          <div className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <CapabilityCard title="Collections" body="Invoices, payments and arrears in one ledger, with every exception routed to the person who can clear it." />
            <CapabilityCard title="Gate access" body="Single-use and recurring visitor passes, plate lookup and a full entry log, verified at the gate in seconds." />
            <CapabilityCard title="Owner reports" body="A monthly statement your diaspora owners actually read: occupancy, collections and open issues at a glance." />
            <CapabilityCard title="Audit trail" body="Every money, access and occupancy action lands in a hash-chained log you can verify end to end." />
          </div>
        </Container>
      </section>

      {/* Security and NDPR, adjacent to the CTA. */}
      <section id="waitlist" className="py-16">
        <Container className="grid gap-10 lg:grid-cols-2">
          <div>
            <p className="font-mono text-xs uppercase tracking-[0.2em] text-cp-jade">Security and NDPR</p>
            <h2 className="mt-2 font-display text-3xl text-cp-porcelain">Your residents' money and data, held to a bank's standard.</h2>
            <p className="mt-4 text-cp-porcelain/70">
              For an exco handling residents' money and identity, safety is the deciding question. It is answered in the product, not the footer.
            </p>
            <div className="mt-6 space-y-4">
              <SecurityPoint title="Append-only audit trail" body="Every money, access, and credential action is recorded in a tamper-evident chain." />
              <SecurityPoint title="Step-up on consequence" body="Refunds, payouts, and role changes require a second authentication at the moment of consequence." />
              <SecurityPoint title="Tenant isolation" body="One estate can never read another's data. It is enforced at the database, not by convention." />
              <SecurityPoint title="NDPR by design" body="Data minimization, retention schedules, and self-service export and deletion are built in." />
            </div>
          </div>
          <div>
            <h3 className="mb-4 font-display text-2xl text-cp-porcelain">Join the founding estates.</h3>
            <WaitlistForm />
          </div>
        </Container>
      </section>

      <footer className="border-t border-white/8 py-8">
        <Container className="flex flex-col items-center justify-between gap-3 text-sm text-cp-porcelain/50 sm:flex-row">
          <span>CasaPro OS. Your estate, expertly run.</span>
          <span className="font-mono text-xs">Built for premium Nigerian estates.</span>
        </Container>
      </footer>
    </div>
  );
}

export default function Landing() {
  return (
    <DesignProvider defaultTheme="dark">
      <LandingInner />
    </DesignProvider>
  );
}
