import { Link } from '@inertiajs/react';
import { Check, RotateCcw, ScanLine } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import CameraScanner from '@/components/entry/camera-scanner';
import VisitTable from '@/components/entry/visit-table';
import {
    CatalogBadge,
    CatalogPage,
    CatalogPanel,
    FieldInput,
} from '@/components/membership/catalog';
import { Button } from '@/components/ui/button';
import { entryMessage } from '@/lib/entry';
import { timeLabel } from '@/lib/membership';
import { cn } from '@/lib/utils';
import { attempts, preview, store } from '@/routes/admin/check-in';
import { index as visits } from '@/routes/admin/visits';
import type {
    AdminVisit,
    CheckInMethod,
    EntryDecision,
    EntryPreview,
} from '@/types/entry';

type Submission = {
    method: CheckInMethod;
    identifier: string;
    request_id: string;
};

function requestId(): string {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const pieces = Array.from(bytes, (byte) =>
        byte.toString(16).padStart(2, '0'),
    );

    return [
        pieces.slice(0, 4),
        pieces.slice(4, 6),
        pieces.slice(6, 8),
        pieces.slice(8, 10),
        pieces.slice(10),
    ]
        .map((piece) => piece.join(''))
        .join('-');
}

async function send<T>(
    url: string,
    body: object,
    signal: AbortSignal,
): Promise<T> {
    const cookie = document.cookie
        .split('; ')
        .find((item) => item.startsWith('XSRF-TOKEN='));
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': cookie
                ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length))
                : '',
        },
        credentials: 'same-origin',
        body: JSON.stringify(body),
        signal,
    });

    if (response.ok) return response.json() as Promise<T>;
    if (response.status === 429)
        throw Error('Too many requests. Wait a minute and retry.');
    if (response.status === 401 || response.status === 419)
        throw Error('Your session expired. Reload the page and sign in again.');
    if (response.status === 403)
        throw Error('Your account cannot use admin check-in.');
    if (response.status === 422)
        throw Error('Enter a valid member number or scan a membership QR.');
    if (response.status === 409)
        throw Error(
            'This request was already used with other scan details. Clear it and scan again.',
        );
    throw Error(
        'The server could not complete the request. Check the connection and retry.',
    );
}

export default function CheckIn({
    visitCount,
    recent,
    policyReady,
}: {
    visitCount: number;
    recent: AdminVisit[];
    policyReady: boolean;
}) {
    const input = useRef<HTMLInputElement>(null);
    const inFlight = useRef<AbortController>(null);
    const [label, setLabel] = useState('');
    const [pending, setPending] = useState(false);
    const [draft, setDraft] = useState<Submission | null>(null);
    const [identity, setIdentity] = useState<EntryPreview | null>(null);
    const [decision, setDecision] = useState<EntryDecision | null>(null);
    const [error, setError] = useState('');
    const [activity, setActivity] = useState({ visitCount, recent });
    const [selection, setSelection] = useState('');

    useEffect(() => () => inFlight.current?.abort(), []);

    async function inspect(raw: string, forcedMethod?: CheckInMethod) {
        if (inFlight.current || draft || decision) return;
        const identifier = raw.trim();
        if (!identifier) return;

        const method =
            forcedMethod ??
            (/^JF-\d+$/i.test(identifier) ? 'member_number' : 'qr');
        const submission = { method, identifier, request_id: requestId() };
        const abort = new AbortController();

        inFlight.current = abort;
        setError('');
        setLabel('');
        setPending(true);
        setIdentity(null);
        setDecision(null);
        setDraft(submission);

        try {
            setIdentity(
                await send<EntryPreview>(
                    preview.url(),
                    { method, identifier },
                    abort.signal,
                ),
            );
        } catch (failure) {
            if (!abort.signal.aborted) {
                setDraft(null);
                setError(
                    failure instanceof Error
                        ? failure.message
                        : 'Could not load member details.',
                );
            }
        } finally {
            inFlight.current = null;
            if (!abort.signal.aborted) setPending(false);
        }
    }

    async function record() {
        if (!draft || inFlight.current) return;

        const abort = new AbortController();
        inFlight.current = abort;
        setError('');
        setPending(true);

        try {
            const result = await send<EntryDecision>(
                store.url(),
                draft,
                abort.signal,
            );
            setDecision(result);
            setActivity({
                visitCount: result.visitCount,
                recent: result.recent,
            });
            setDraft(null);
        } catch (failure) {
            if (!abort.signal.aborted)
                setError(
                    failure instanceof Error
                        ? failure.message
                        : 'Could not record the entry decision.',
                );
        } finally {
            inFlight.current = null;
            if (!abort.signal.aborted) setPending(false);
        }
    }

    const reset = () => {
        setDraft(null);
        setIdentity(null);
        setDecision(null);
        setError('');
        setLabel('');
        input.current?.focus();
    };

    const output = decision ?? identity;
    const heading = decision
        ? {
              granted: 'Access granted',
              denied: 'Access denied',
              duplicate: 'Visit already recorded',
          }[decision.decision]
        : 'Member preview';

    return (
        <CatalogPage
            title="Front-desk check-in"
            description="Scan a membership QR or look up a member before recording entry."
            action={
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" asChild>
                        <Link href={visits()}>Visit history</Link>
                    </Button>
                    <Button variant="outline" asChild>
                        <Link href={attempts()}>Entry decisions</Link>
                    </Button>
                </div>
            }
        >
            {!policyReady && (
                <p
                    role="status"
                    className="rounded-lg border bg-card p-4 text-sm"
                >
                    Live entry is disabled until the gym’s approved rules are
                    configured.
                </p>
            )}
            <div className="grid min-w-0 items-start gap-5 lg:grid-cols-2">
                <CatalogPanel title="Find member">
                    {!(draft || decision) ? (
                        <CameraScanner
                            selection={selection}
                            onSelection={setSelection}
                            onCode={(value) => void inspect(value, 'qr')}
                            busy={pending}
                        />
                    ) : (
                        <p className="rounded-md bg-muted p-3 text-sm">
                            Ready for staff review. Clear this result to scan
                            another card.
                        </p>
                    )}
                    <form
                        className="mt-5 grid items-end gap-3 border-t pt-5 sm:grid-cols-[minmax(0,1fr)_auto]"
                        onSubmit={(event) => {
                            event.preventDefault();
                            void inspect(label);
                        }}
                    >
                        <FieldInput
                            ref={input}
                            id="member-lookup"
                            label="Member number or USB scanner input"
                            value={label}
                            maxLength={256}
                            autoComplete="off"
                            autoCapitalize="off"
                            spellCheck={false}
                            placeholder="JF-…"
                            onChange={(event) =>
                                setLabel(event.currentTarget.value)
                            }
                            required
                        />
                        <Button
                            className="min-h-11"
                            disabled={pending || Boolean(draft || decision)}
                            type="submit"
                        >
                            <ScanLine aria-hidden /> Find member
                        </Button>
                    </form>
                    <p className="mt-3 text-sm text-muted-foreground">
                        Focus the field for a USB scanner and submit its input
                        with Enter.
                    </p>
                </CatalogPanel>
                <CatalogPanel title="Entry review">
                    {error && (
                        <p
                            role="alert"
                            className="mb-4 rounded-md border border-destructive/30 p-3 text-sm"
                        >
                            {error}
                        </p>
                    )}
                    {output ? (
                        <>
                            <div
                                className={cn(
                                    'rounded-md border p-4',
                                    decision?.decision === 'granted' &&
                                        'border-transparent bg-accent text-accent-foreground',
                                )}
                                aria-live="polite"
                            >
                                <h3 className="text-lg font-semibold">
                                    {heading}
                                </h3>
                                <p className="mt-2 text-sm leading-relaxed">
                                    {entryMessage(output.reason)}
                                </p>
                                {decision?.recorded_at && (
                                    <p className="mt-2 text-sm">
                                        {timeLabel(decision.recorded_at)} Manila
                                        time
                                    </p>
                                )}
                                {decision?.visit_id && (
                                    <p className="mt-1 font-mono text-xs">
                                        Visit #{decision.visit_id}
                                    </p>
                                )}
                            </div>
                            {output.member && (
                                <div className="mt-4">
                                    <p className="text-xl font-semibold break-words">
                                        {output.member.name}
                                    </p>
                                    <p className="font-mono text-sm text-muted-foreground">
                                        {output.member.number}
                                    </p>
                                </div>
                            )}
                            {output.term && (
                                <div className="mt-4 border-t pt-4">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <p className="text-sm font-semibold break-words">
                                            {output.term.name}
                                        </p>
                                        <CatalogBadge
                                            positive={
                                                output.term.status === 'active'
                                            }
                                        >
                                            <span className="capitalize">
                                                {output.term.status}
                                            </span>
                                        </CatalogBadge>
                                    </div>
                                    <p className="mt-2 text-sm text-muted-foreground">
                                        {timeLabel(output.term.starts_at)} to{' '}
                                        {timeLabel(output.term.expires_at)}{' '}
                                        Manila time
                                    </p>
                                </div>
                            )}
                            {!decision && output.member && (
                                <p className="mt-4 text-sm text-muted-foreground">
                                    Compare the member’s identity before
                                    checking entry. The server will recheck
                                    eligibility.
                                </p>
                            )}
                            <div className="mt-4 flex flex-wrap gap-2">
                                {draft && identity && (
                                    <Button
                                        className="min-h-11"
                                        disabled={pending}
                                        onClick={() => void record()}
                                    >
                                        <Check aria-hidden />{' '}
                                        {pending
                                            ? 'Checking entry…'
                                            : 'Check entry'}
                                    </Button>
                                )}
                                <Button
                                    className="min-h-11"
                                    variant="outline"
                                    onClick={reset}
                                    disabled={pending}
                                >
                                    <RotateCcw aria-hidden /> Clear result
                                </Button>
                            </div>
                        </>
                    ) : (
                        <p
                            role="status"
                            className="text-sm text-muted-foreground"
                        >
                            {pending
                                ? 'Looking up the member…'
                                : 'Member details and the entry decision will appear here.'}
                        </p>
                    )}
                </CatalogPanel>
            </div>
            <CatalogPanel title="Today’s authorized visits">
                <p className="mb-3 text-3xl font-semibold tabular-nums">
                    {activity.visitCount}
                </p>
                <VisitTable
                    visits={activity.recent}
                    empty="No authorized visits have been recorded today."
                />
            </CatalogPanel>
        </CatalogPage>
    );
}
