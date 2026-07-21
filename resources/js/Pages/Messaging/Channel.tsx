import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Head, usePage } from '@inertiajs/react';
import {
  AmbientField,
  CasaButton,
  Composer,
  DesignProvider,
  EmptyState,
  MessageBubble,
  ReactionBar,
  Spinner,
  UnreadDivider,
} from '@/design';
import {
  createMessagingApi,
  GLYPH_REACTION,
  REACTION_GLYPH,
  type ChannelDetail,
  type MessageItem,
} from './api';

interface SharedProps {
  estate: { id: number; name: string } | null;
  auth: { user: { id: number; name: string } | null };
  [key: string]: unknown;
}

export interface ChannelPageProps {
  channelId: number;
}

/**
 * M14 resident chat screen. Non-blurred bubbles for 60fps scroll (R1 8); the
 * unread divider marks where you left off; optimistic send reconciles against
 * the Idempotency-Key; polling every 8s tails new messages when realtime is off.
 */
export default function Channel({ channelId }: ChannelPageProps) {
  const { estate, auth } = usePage<SharedProps>().props;
  const myId = auth.user?.id ?? 0;

  const [channel, setChannel] = useState<ChannelDetail | null>(null);
  const [messages, setMessages] = useState<MessageItem[]>([]);
  const [draft, setDraft] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [catchUp, setCatchUp] = useState<string | null>(null);
  const lastIdRef = useRef(0);
  const bottomRef = useRef<HTMLDivElement>(null);

  const api = useMemo(() => (estate ? createMessagingApi(estate.id) : null), [estate]);

  const firstUnreadId = useMemo(() => {
    const pointer = channel?.my_membership?.last_read_message_id ?? 0;
    return messages.find((m) => m.id > pointer && m.sender?.user_id !== myId)?.id ?? null;
  }, [messages, channel, myId]);

  const load = useCallback(async () => {
    if (!api) return;
    try {
      const [detail, history] = await Promise.all([api.getChannel(channelId), api.listMessages(channelId)]);
      const ascending = [...history].reverse();
      setChannel(detail);
      setMessages(ascending);
      lastIdRef.current = ascending.length ? ascending[ascending.length - 1].id : 0;
      if (lastIdRef.current) await api.advanceRead(channelId, lastIdRef.current);
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Could not open this channel.');
    } finally {
      setLoading(false);
    }
  }, [api, channelId]);

  const poll = useCallback(async () => {
    if (!api || !lastIdRef.current) return;
    const deltas = await api.listMessages(channelId, lastIdRef.current).catch(() => [] as MessageItem[]);
    if (deltas.length) {
      setMessages((prev) => {
        const known = new Set(prev.map((m) => m.id));
        return [...prev, ...deltas.filter((m) => !known.has(m.id))];
      });
      lastIdRef.current = deltas[deltas.length - 1].id;
      await api.advanceRead(channelId, lastIdRef.current);
    }
  }, [api, channelId]);

  useEffect(() => {
    void load();
  }, [load]);

  useEffect(() => {
    const t = setInterval(() => void poll(), 8_000);
    return () => clearInterval(t);
  }, [poll]);

  useEffect(() => {
    bottomRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [messages.length]);

  const send = useCallback(async () => {
    if (!api || !draft.trim()) return;
    const body = draft.trim();
    setDraft('');
    try {
      const created = await api.postMessage(channelId, body, { idempotencyKey: crypto.randomUUID() });
      setMessages((prev) => (prev.some((m) => m.id === created.id) ? prev : [...prev, created]));
      lastIdRef.current = Math.max(lastIdRef.current, created.id);
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Message failed to send.');
      setDraft(body);
    }
  }, [api, channelId, draft]);

  const react = useCallback(
    async (messageId: number, glyph: string) => {
      if (!api) return;
      const code = GLYPH_REACTION[glyph];
      if (!code) return;
      await api.react(messageId, code).catch(() => undefined);
      await poll();
      void load();
    },
    [api, poll, load],
  );

  const runCatchUp = useCallback(async () => {
    if (!api) return;
    const res = await api.catchUp(channelId);
    setCatchUp(res.summary ?? res.message ?? 'Nothing to catch up on.');
  }, [api, channelId]);

  if (!estate) {
    return (
      <DesignProvider>
        <Head title="Channel" />
        <AmbientField />
        <main className="relative mx-auto max-w-2xl px-4 py-8">
          <EmptyState title="Select an estate" description="Open this channel from your estate context." />
        </main>
      </DesignProvider>
    );
  }

  const isAdmin = channel?.my_membership?.role === 'channel_admin';

  return (
    <DesignProvider>
      <Head title={channel?.name ?? 'Channel'} />
      <AmbientField />
      <main className="relative mx-auto flex h-screen w-full max-w-2xl flex-col px-4 py-4">
        <header className="cp-glass-2 mb-3 flex items-center justify-between rounded-2xl px-4 py-3">
          <div>
            <h1 className="text-lg font-semibold text-cp-porcelain">{channel?.name ?? 'Channel'}</h1>
            {channel?.slow_mode_seconds ? (
              <p className="text-xs text-cp-amber">Slow mode: {channel.slow_mode_seconds}s</p>
            ) : null}
          </div>
          <div className="flex items-center gap-2">
            <CasaButton size="sm" variant="ghost" onClick={runCatchUp}>
              Catch me up
            </CasaButton>
            <CasaButton size="sm" variant="ghost" onClick={() => api?.mute(channelId, '8h').then(() => load())}>
              Mute 8h
            </CasaButton>
          </div>
        </header>

        {catchUp && (
          <div className="cp-glass-1 mb-3 rounded-xl px-4 py-2 text-sm text-cp-porcelain/80">{catchUp}</div>
        )}
        {error && <div className="mb-3 rounded-xl bg-cp-coral/10 px-4 py-2 text-sm text-cp-porcelain">{error}</div>}

        <div className="flex-1 space-y-1 overflow-y-auto pb-2">
          {loading && (
            <div className="flex justify-center py-10">
              <Spinner />
            </div>
          )}
          {!loading && messages.length === 0 && (
            <EmptyState title="No messages yet" description="Say hello to your neighbours." />
          )}
          {messages.map((m) => {
            const mine = m.sender?.user_id === myId;
            const variant = m.kind === 'system' ? 'system' : mine ? 'sent' : 'received';
            return (
              <div key={m.id}>
                {firstUnreadId === m.id && <UnreadDivider />}
                <MessageBubble
                  variant={variant}
                  author={m.sender?.name ?? undefined}
                  time={m.created_at ? new Date(m.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : undefined}
                >
                  {m.reply_to && (
                    <span className="mb-1 block border-l-2 border-cp-gold/40 pl-2 text-xs text-cp-porcelain/50">
                      {m.reply_to.author}: {m.reply_to.snippet}
                    </span>
                  )}
                  {m.deleted ? <em className="text-cp-porcelain/40">message deleted</em> : m.body}
                  {m.edited_at && <span className="ml-1 text-[11px] text-cp-porcelain/40">(edited)</span>}
                  {m.pinned_at && <span className="ml-1 text-[11px] text-cp-gold-soft">pinned</span>}
                </MessageBubble>
                {!m.deleted && (
                  <div className={mine ? 'flex justify-end pr-1' : 'flex justify-start pl-1'}>
                    <ReactionBar
                      reactions={m.reactions.map((r) => ({
                        emoji: REACTION_GLYPH[r.emoji] ?? r.emoji,
                        count: r.count,
                        reacted: r.me,
                      }))}
                      onReact={(glyph) => react(m.id, glyph)}
                    />
                  </div>
                )}
              </div>
            );
          })}
          <div ref={bottomRef} />
        </div>

        <Composer
          value={draft}
          onChange={setDraft}
          onSend={send}
          slowModeSeconds={channel?.slow_mode_seconds || undefined}
          canMentionEveryone={isAdmin}
        />
      </main>
    </DesignProvider>
  );
}
