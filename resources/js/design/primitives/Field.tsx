import { useId, useRef, type ChangeEvent, type ReactNode } from 'react';
import { cn } from '../lib/cn';

/* ------------------------------------------------------------------ Field --- */

export interface FieldProps {
  label: string;
  name: string;
  value: string;
  onChange: (value: string) => void;
  type?: string;
  error?: string;
  hint?: string;
  required?: boolean;
  icon?: ReactNode;
  multiline?: boolean;
  autoComplete?: string;
  inputMode?: 'text' | 'numeric' | 'tel' | 'email' | 'decimal';
  disabled?: boolean;
  className?: string;
}

/** Floating-label text field. Error and hint render as text. */
export function Field({
  label,
  name,
  value,
  onChange,
  type = 'text',
  error,
  hint,
  required,
  icon,
  multiline,
  autoComplete,
  inputMode,
  disabled,
  className,
}: FieldProps) {
  const id = useId();
  const describedBy = error ? `${id}-error` : hint ? `${id}-hint` : undefined;

  const shared = cn(
    'peer w-full rounded-xl border bg-white/5 px-3.5 pt-5 pb-1.5 text-cp-porcelain outline-none transition-colors placeholder-transparent',
    'focus:border-cp-gold/60',
    Boolean(icon) && 'pl-10',
    error ? 'border-cp-coral/60' : 'border-white/15',
    disabled && 'opacity-50',
  );

  return (
    <div className={cn('w-full', className)}>
      <div className="relative">
        {icon && <span className="pointer-events-none absolute left-3 top-3.5 text-cp-porcelain/50">{icon}</span>}
        {multiline ? (
          <textarea
            id={id}
            name={name}
            value={value}
            onChange={(e: ChangeEvent<HTMLTextAreaElement>) => onChange(e.target.value)}
            placeholder={label}
            required={required}
            disabled={disabled}
            aria-invalid={error ? true : undefined}
            aria-describedby={describedBy}
            rows={4}
            className={cn(shared, 'resize-y')}
          />
        ) : (
          <input
            id={id}
            name={name}
            type={type}
            value={value}
            onChange={(e: ChangeEvent<HTMLInputElement>) => onChange(e.target.value)}
            placeholder={label}
            required={required}
            disabled={disabled}
            autoComplete={autoComplete}
            inputMode={inputMode}
            aria-invalid={error ? true : undefined}
            aria-describedby={describedBy}
            className={shared}
          />
        )}
        <label
          htmlFor={id}
          className={cn(
            'pointer-events-none absolute left-3.5 top-1.5 text-xs text-cp-porcelain/50 transition-all',
            Boolean(icon) && 'left-10',
            'peer-placeholder-shown:top-3.5 peer-placeholder-shown:text-base peer-focus:top-1.5 peer-focus:text-xs peer-focus:text-cp-gold-soft',
          )}
        >
          {label}
          {required && <span className="text-cp-coral"> *</span>}
        </label>
      </div>
      {error ? (
        <p id={`${id}-error`} className="mt-1 text-xs text-cp-coral">
          {error}
        </p>
      ) : hint ? (
        <p id={`${id}-hint`} className="mt-1 text-xs text-cp-porcelain/50">
          {hint}
        </p>
      ) : null}
    </div>
  );
}

/* ------------------------------------------------------------ SelectField --- */

export interface SelectFieldProps {
  label: string;
  name: string;
  value: string;
  onChange: (value: string) => void;
  options: { value: string; label: string }[];
  error?: string;
  hint?: string;
  required?: boolean;
  disabled?: boolean;
  className?: string;
}

export function SelectField({ label, name, value, onChange, options, error, hint, required, disabled, className }: SelectFieldProps) {
  const id = useId();
  return (
    <div className={cn('w-full', className)}>
      <label htmlFor={id} className="mb-1 block text-xs text-cp-porcelain/60">
        {label}
        {required && <span className="text-cp-coral"> *</span>}
      </label>
      <select
        id={id}
        name={name}
        value={value}
        onChange={(e) => onChange(e.target.value)}
        required={required}
        disabled={disabled}
        aria-invalid={error ? true : undefined}
        className={cn(
          'w-full rounded-xl border bg-white/5 px-3.5 py-2.5 text-cp-porcelain outline-none focus:border-cp-gold/60',
          error ? 'border-cp-coral/60' : 'border-white/15',
          disabled && 'opacity-50',
        )}
      >
        {options.map((o) => (
          <option key={o.value} value={o.value} className="bg-cp-canopy text-cp-porcelain">
            {o.label}
          </option>
        ))}
      </select>
      {error ? (
        <p className="mt-1 text-xs text-cp-coral">{error}</p>
      ) : hint ? (
        <p className="mt-1 text-xs text-cp-porcelain/50">{hint}</p>
      ) : null}
    </div>
  );
}

/* --------------------------------------------------------------- OtpField --- */

export interface OtpFieldProps {
  length?: number;
  value: string;
  onChange: (value: string) => void;
  onComplete?: (value: string) => void;
  autoFocus?: boolean;
  disabled?: boolean;
  label?: string;
  className?: string;
}

/**
 * Single numeric input for one-time codes (R3 Section 6): inputMode numeric,
 * one-time-code autofill, auto-submit on completion, digit count shown. A single
 * field (not multi-box) so paste and autofill work.
 */
export function OtpField({ length = 6, value, onChange, onComplete, autoFocus, disabled, label = 'Enter the code we sent you', className }: OtpFieldProps) {
  const id = useId();
  const completed = useRef(false);

  const handle = (raw: string) => {
    const digits = raw.replace(/\D/g, '').slice(0, length);
    onChange(digits);
    if (digits.length === length && !completed.current) {
      completed.current = true;
      onComplete?.(digits);
    }
    if (digits.length < length) completed.current = false;
  };

  return (
    <div className={cn('w-full', className)}>
      <label htmlFor={id} className="mb-2 block text-sm text-cp-porcelain/70">
        {label}
      </label>
      <input
        id={id}
        name="otp"
        value={value}
        onChange={(e) => handle(e.target.value)}
        inputMode="numeric"
        autoComplete="one-time-code"
        pattern="[0-9]*"
        maxLength={length}
        autoFocus={autoFocus}
        disabled={disabled}
        aria-describedby={`${id}-count`}
        className="w-full rounded-xl border border-white/15 bg-white/5 px-4 py-3 text-center font-mono text-3xl tracking-[0.5em] text-cp-porcelain outline-none focus:border-cp-gold/60"
      />
      <p id={`${id}-count`} className="mt-2 text-center text-xs text-cp-porcelain/50">
        {value.length} of {length} digits
      </p>
    </div>
  );
}
