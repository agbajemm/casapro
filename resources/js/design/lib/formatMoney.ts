/**
 * Money is integer kobo (CLAUDE.md). All display formatting happens client-side
 * from the integer; never trust a server-formatted string. USD requires an
 * explicit rate (kobo per 1 USD, stored per report per PLAYBOOK M12) so a
 * converted figure is never shown without its rate context (R3 Section 5).
 */
export interface FormatKoboOptions {
  currency?: 'NGN' | 'USD';
  /** kobo per 1 USD, required when currency is USD. */
  rate?: number;
  showSymbol?: boolean;
  signed?: boolean;
  /** Force minor units even for whole amounts. Default true. */
  minorUnits?: boolean;
}

const SYMBOL: Record<'NGN' | 'USD', string> = { NGN: '₦', USD: '$' };

export function formatKobo(kobo: number, opts: FormatKoboOptions = {}): string {
  const { currency = 'NGN', rate, showSymbol = true, signed = false, minorUnits = true } = opts;

  let majorUnits = kobo / 100;
  if (currency === 'USD') {
    if (!rate || rate <= 0) {
      // No rate context: refuse to fabricate a conversion.
      return 'USD rate unavailable';
    }
    majorUnits = kobo / rate;
  }

  const negative = majorUnits < 0;
  const abs = Math.abs(majorUnits);
  const body = abs.toLocaleString('en-NG', {
    minimumFractionDigits: minorUnits ? 2 : 0,
    maximumFractionDigits: 2,
  });

  const sign = negative ? '-' : signed ? '+' : '';
  const symbol = showSymbol ? SYMBOL[currency] : '';
  return `${sign}${symbol}${body}`;
}
