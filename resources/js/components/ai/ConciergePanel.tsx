import { useCallback, useEffect, useRef, useState } from 'react';
import {
  CasaButton,
  Composer,
  EmptyState,
  GlassPanel,
  MessageBubble,
  SanitizedHtml,
  Spinner,
  StatusChip,
  InfoIcon,
} from '@/design';

/**
 * ConciergePanel: the one embeddable AI chat surface other builders mount
 * (B6 owned). It fronts the concierge, manager_copilot and tour surfaces over the
 * ai.md SSE contract. Functional-degradable: with no key (or budget capped to
 * disabled) it renders the designed "Connect CasaPro Intelligence" state, never an
 * error. Model output is untrusted and rendered only through SanitizedHtml.
 */

type Surface = 'concierge' | 'manager_copilot' | 'tour';

type ToolFrame = { name: string; status: 'running' | 'done' | 'error' };

type ChatMessage = {
  id: string;
  role: 'user' | 'assistant';
  text: string;
  tools: ToolFrame[];
  pending?: boolean;
  deepLink?: string | null;
};

export interface ConciergePanelProps {
  /** The AI surface this panel drives. */
  surface?: Surface;
  /** Estate id sent as X-Estate-Id on every call. */
  estateId: number | string;
  /** API base, defaults to /api/v1. */
  apiBase?: string;
  /** Optional heading. */
  title?: string;
  className?: string;
}

type StatusState = 'loading' | 'enabled' | 'disabled';

function readCookie(name: string): string | null {
  const match = document.cookie.match(new RegExp('(^|; )' + name + '=([^;]*)'));
  return match ? decodeURIComponent(match[2]) : null;
}

export function ConciergePanel({
  surface = 'concierge',
  estateId,
  apiBase = '/api/v1',
  title = 'CasaPro Intelligence',
  className,
}: ConciergePanelProps) {
  const [status, setStatus] = useState<StatusState>('loading');
  const [notice, setNotice] = useState<string | null>(null);
  const [conversationId, setConversationId] = useState<number | null>(null);
  const [messages, setMessages] = useState<ChatMessage[]>([]);
  const [draft, setDraft] = useState('');
  const [sending, setSending] = useState(false);
  const scrollRef = useRef<HTMLDivElement>(null);

  const headers = useCallback(
    (extra: Record<string, string> = {}) => {
      const xsrf = readCookie('XSRF-TOKEN');
      return {
        'Content-Type': 'application/json',
        'X-Estate-Id': String(estateId),
        'X-Requested-With': 'XMLHttpRequest',
        ...(xsrf ? { 'X-XSRF-TOKEN': xsrf } : {}),
        ...extra,
      };
    },
    [estateId],
  );

  // Resolve status, then create a conversation when enabled.
  useEffect(() => {
    let active = true;
    (async () => {
      try {
        const res = await fetch(`${apiBase}/ai/status`, { headers: headers(), credentials: 'same-origin' });
        const body = await res.json();
        if (!active) return;
        if (body?.data?.status !== 'enabled') {
          setStatus('disabled');
          return;
        }
        setNotice(body?.data?.degradation?.notice ?? null);
        const created = await fetch(`${apiBase}/ai/conversations`, {
          method: 'POST',
          headers: headers(),
          credentials: 'same-origin',
          body: JSON.stringify({ surface }),
        });
        const conv = await created.json();
        if (!active) return;
        if (conv?.data?.status === 'disabled') {
          setStatus('disabled');
          return;
        }
        setConversationId(conv?.data?.id ?? null);
        setStatus('enabled');
      } catch {
        if (active) setStatus('disabled');
      }
    })();
    return () => {
      active = false;
    };
  }, [apiBase, headers, surface]);

  useEffect(() => {
    scrollRef.current?.scrollTo({ top: scrollRef.current.scrollHeight, behavior: 'smooth' });
  }, [messages]);

  const send = useCallback(async () => {
    const content = draft.trim();
    if (!content || !conversationId || sending) return;
    setDraft('');
    setSending(true);

    const userMsg: ChatMessage = { id: `u-${Date.now()}`, role: 'user', text: content, tools: [] };
    const assistantId = `a-${Date.now()}`;
    setMessages((m) => [...m, userMsg, { id: assistantId, role: 'assistant', text: '', tools: [], pending: true }]);

    const patch = (fn: (msg: ChatMessage) => ChatMessage) =>
      setMessages((m) => m.map((msg) => (msg.id === assistantId ? fn(msg) : msg)));

    try {
      const res = await fetch(`${apiBase}/ai/conversations/${conversationId}/messages`, {
        method: 'POST',
        headers: headers({ Accept: 'text/event-stream' }),
        credentials: 'same-origin',
        body: JSON.stringify({ content }),
      });

      if (!res.body) {
        patch((msg) => ({ ...msg, pending: false, text: 'No response stream.' }));
        return;
      }

      const reader = res.body.getReader();
      const decoder = new TextDecoder();
      let buffer = '';

      // Parse the CONVENTIONS.md SSE frames: delta, tool, done, error.
      // eslint-disable-next-line no-constant-condition
      while (true) {
        const { done, value } = await reader.read();
        if (done) break;
        buffer += decoder.decode(value, { stream: true });
        let sep;
        while ((sep = buffer.indexOf('\n\n')) !== -1) {
          const frame = buffer.slice(0, sep);
          buffer = buffer.slice(sep + 2);
          handleFrame(frame, patch);
        }
      }
    } catch {
      patch((msg) => ({ ...msg, pending: false, text: msg.text || 'Sorry, something went wrong.' }));
    } finally {
      setSending(false);
      patch((msg) => ({ ...msg, pending: false }));
    }
  }, [apiBase, conversationId, draft, headers, sending]);

  function handleFrame(frame: string, patch: (fn: (msg: ChatMessage) => ChatMessage) => void) {
    let event = 'message';
    let dataLine = '';
    for (const line of frame.split('\n')) {
      if (line.startsWith('event:')) event = line.slice(6).trim();
      if (line.startsWith('data:')) dataLine += line.slice(5).trim();
    }
    if (!dataLine) return;
    let data: Record<string, unknown> = {};
    try {
      data = JSON.parse(dataLine);
    } catch {
      return;
    }

    if (event === 'delta' && typeof data.text === 'string') {
      patch((msg) => ({ ...msg, text: msg.text + data.text }));
    } else if (event === 'tool') {
      const frameTool = { name: String(data.name), status: data.status as ToolFrame['status'] };
      patch((msg) => {
        const tools = [...msg.tools];
        const idx = tools.findIndex((t) => t.name === frameTool.name);
        if (idx >= 0) tools[idx] = frameTool;
        else tools.push(frameTool);
        return { ...msg, tools };
      });
    } else if (event === 'done') {
      patch((msg) => ({ ...msg, pending: false, deepLink: (data.deep_link as string) ?? null }));
    } else if (event === 'error') {
      patch((msg) => ({ ...msg, pending: false, text: msg.text || 'Sorry, please try again in a moment.' }));
    }
  }

  if (status === 'loading') {
    return (
      <GlassPanel tier={1} className={className}>
        <div className="flex items-center justify-center p-10">
          <Spinner label="Connecting" />
        </div>
      </GlassPanel>
    );
  }

  if (status === 'disabled') {
    return (
      <GlassPanel tier={1} className={className}>
        <EmptyState
          icon={<InfoIcon />}
          title="Connect CasaPro Intelligence"
          description="AI features light up once CasaPro Intelligence is connected for your estate."
        />
      </GlassPanel>
    );
  }

  return (
    <GlassPanel tier={1} className={className}>
      <div className="flex items-center justify-between border-b border-white/10 px-4 py-3">
        <div className="flex items-center gap-2 text-cp-porcelain">
          <InfoIcon />
          <span className="font-semibold">{title}</span>
        </div>
        {notice ? <StatusChip label="Lighter mode" tone="pending" /> : null}
      </div>

      <div ref={scrollRef} className="flex max-h-[28rem] min-h-[16rem] flex-col gap-3 overflow-y-auto p-4">
        {messages.length === 0 ? (
          <EmptyState
            icon={<InfoIcon />}
            title="Ask me anything"
            description="Access codes, tickets, your balance, amenities, WiFi, announcements."
          />
        ) : (
          messages.map((msg) => (
            <div key={msg.id} className="flex flex-col gap-1">
              <MessageBubble variant={msg.role === 'user' ? 'sent' : 'received'} pending={msg.pending}>
                {msg.role === 'assistant' ? <SanitizedHtml html={textToHtml(msg.text)} /> : msg.text}
              </MessageBubble>
              {msg.tools.length > 0 && (
                <div className="flex flex-wrap gap-1.5 px-1">
                  {msg.tools.map((tool) => (
                    <StatusChip
                      key={tool.name}
                      size="sm"
                      label={toolLabel(tool)}
                      tone={tool.status === 'done' ? 'positive' : tool.status === 'error' ? 'critical' : 'pending'}
                    />
                  ))}
                </div>
              )}
              {msg.deepLink && (
                <div className="px-1">
                  <CasaButton size="sm" href={msg.deepLink}>
                    Open
                  </CasaButton>
                </div>
              )}
            </div>
          ))
        )}
      </div>

      <div className="border-t border-white/10 p-3">
        <Composer
          value={draft}
          onChange={setDraft}
          onSend={send}
          disabled={sending || !conversationId}
          placeholder="Type a message"
        />
      </div>
    </GlassPanel>
  );
}

function toolLabel(tool: ToolFrame): string {
  const name = tool.name.replace(/_/g, ' ');
  if (tool.status === 'running') return `${name}...`;
  if (tool.status === 'error') return `${name} failed`;
  return name;
}

// Minimal, safe text -> HTML (paragraph + line breaks). The result still passes
// through SanitizedHtml, the only legal rich-text renderer.
function textToHtml(text: string): string {
  const escaped = text
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');
  return escaped.replace(/\n/g, '<br />');
}

export default ConciergePanel;
