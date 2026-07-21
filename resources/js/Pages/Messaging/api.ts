/**
 * Thin M14 API client (messaging.md). Same-origin fetch with the X-Estate-Id
 * tenant header, mirroring the AI ConciergePanel pattern. All bodies use the
 * shared { data, meta } envelope.
 */

export const API_BASE = '/api/v1';

/** Server reaction codes (fixed v1 set) mapped to their display glyphs. */
export const REACTION_GLYPH: Record<string, string> = {
  thumbs_up: '👍',
  heart: '❤️',
  clap: '👏',
  laugh: '😂',
  sad: '😢',
  fire: '🔥',
};

export const GLYPH_REACTION: Record<string, string> = Object.fromEntries(
  Object.entries(REACTION_GLYPH).map(([code, glyph]) => [glyph, code]),
);

export interface ChannelListItem {
  id: number;
  type: 'estate' | 'building' | 'group';
  name: string;
  official: boolean;
  unread: number;
  last_message_at: string | null;
  muted_until: string | null;
}

export interface MessageReactionDto {
  emoji: string;
  count: number;
  me: boolean;
}

export interface MessageItem {
  id: number;
  sender: { user_id: number; name: string | null; unit: string | null } | null;
  body: string | null;
  deleted: boolean;
  kind: 'user' | 'system';
  reply_to: { id: number; snippet: string; author: string | null } | null;
  mentions: Array<{ user_id?: number; is_everyone?: boolean }>;
  attachments: Array<{ id: number; mime: string; bytes: number; url: string }>;
  reactions: MessageReactionDto[];
  edited_at: string | null;
  pinned_at: string | null;
  created_at: string | null;
}

export interface ChannelDetail extends ChannelListItem {
  slow_mode_seconds: number;
  building_id: number | null;
  my_membership: {
    role: 'channel_admin' | 'member';
    notify_level: string;
    muted_until: string | null;
    last_read_message_id: number | null;
  } | null;
}

export interface ReportItem {
  id: number;
  message_id: number;
  reporter_id: number;
  reason: string;
  ai_triage: { status?: string; category?: string; severity?: string } | null;
  status: string;
  created_at: string | null;
}

function headers(estateId: number | string, extra: Record<string, string> = {}): HeadersInit {
  return {
    'Content-Type': 'application/json',
    Accept: 'application/json',
    'X-Estate-Id': String(estateId),
    ...extra,
  };
}

async function unwrap<T>(res: Response): Promise<T> {
  const json = await res.json().catch(() => ({}));
  if (!res.ok) {
    const message = json?.error?.message ?? `Request failed (${res.status})`;
    throw new Error(message);
  }
  return json.data as T;
}

export function createMessagingApi(estateId: number | string) {
  return {
    async listChannels(): Promise<ChannelListItem[]> {
      const res = await fetch(`${API_BASE}/channels`, { headers: headers(estateId), credentials: 'same-origin' });
      return unwrap<ChannelListItem[]>(res);
    },

    async getChannel(channelId: number): Promise<ChannelDetail> {
      const res = await fetch(`${API_BASE}/channels/${channelId}`, { headers: headers(estateId), credentials: 'same-origin' });
      return unwrap<ChannelDetail>(res);
    },

    async listMessages(channelId: number, afterId?: number): Promise<MessageItem[]> {
      const q = afterId ? `?after_id=${afterId}` : '';
      const res = await fetch(`${API_BASE}/channels/${channelId}/messages${q}`, {
        headers: headers(estateId),
        credentials: 'same-origin',
      });
      return unwrap<MessageItem[]>(res);
    },

    async postMessage(
      channelId: number,
      body: string,
      opts: { replyToId?: number; mentions?: number[]; everyone?: boolean; idempotencyKey?: string } = {},
    ): Promise<MessageItem> {
      const res = await fetch(`${API_BASE}/channels/${channelId}/messages`, {
        method: 'POST',
        headers: headers(estateId, opts.idempotencyKey ? { 'Idempotency-Key': opts.idempotencyKey } : {}),
        credentials: 'same-origin',
        body: JSON.stringify({
          data: {
            body,
            reply_to_id: opts.replyToId ?? null,
            mentions: (opts.mentions ?? []).map((id) => ({ user_id: id })),
            everyone: opts.everyone ?? false,
          },
        }),
      });
      return unwrap<MessageItem>(res);
    },

    async react(messageId: number, emoji: string): Promise<MessageReactionDto> {
      const res = await fetch(`${API_BASE}/messages/${messageId}/reactions`, {
        method: 'POST',
        headers: headers(estateId),
        credentials: 'same-origin',
        body: JSON.stringify({ data: { emoji } }),
      });
      return unwrap<MessageReactionDto>(res);
    },

    async advanceRead(channelId: number, lastReadMessageId: number): Promise<void> {
      await fetch(`${API_BASE}/channels/${channelId}/read`, {
        method: 'POST',
        headers: headers(estateId),
        credentials: 'same-origin',
        body: JSON.stringify({ data: { last_read_message_id: lastReadMessageId } }),
      });
    },

    async mute(channelId: number, duration: '8h' | '1w' | 'forever' | 'off'): Promise<void> {
      await fetch(`${API_BASE}/channels/${channelId}/mute`, {
        method: 'POST',
        headers: headers(estateId),
        credentials: 'same-origin',
        body: JSON.stringify({ data: { duration } }),
      });
    },

    async searchMembers(channelId: number, search: string): Promise<Array<{ user_id: number; name: string; role: string }>> {
      const res = await fetch(`${API_BASE}/channels/${channelId}/members?search=${encodeURIComponent(search)}`, {
        headers: headers(estateId),
        credentials: 'same-origin',
      });
      return unwrap<Array<{ user_id: number; name: string; role: string }>>(res);
    },

    async catchUp(channelId: number): Promise<{ status: string; summary?: string; message?: string }> {
      const res = await fetch(`${API_BASE}/channels/${channelId}/catch-up`, {
        method: 'POST',
        headers: headers(estateId),
        credentials: 'same-origin',
      });
      return unwrap<{ status: string; summary?: string; message?: string }>(res);
    },

    async listReports(status = 'open'): Promise<ReportItem[]> {
      const res = await fetch(`${API_BASE}/moderation/reports?status=${status}`, {
        headers: headers(estateId),
        credentials: 'same-origin',
      });
      return unwrap<ReportItem[]>(res);
    },

    async resolveReport(reportId: number, status: 'actioned' | 'dismissed' | 'reviewing'): Promise<void> {
      await fetch(`${API_BASE}/moderation/reports/${reportId}/resolve`, {
        method: 'POST',
        headers: headers(estateId),
        credentials: 'same-origin',
        body: JSON.stringify({ data: { status } }),
      });
    },
  };
}

export type MessagingApi = ReturnType<typeof createMessagingApi>;
