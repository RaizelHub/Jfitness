import { Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { CatalogBadge, CatalogPage } from '@/components/membership/catalog';
import QrActions from '@/components/entry/qr-actions';
import { Button } from '@/components/ui/button';
import { timeLabel } from '@/lib/membership';
import { replace, revoke } from '@/routes/member/qr-card';
import { index as visits } from '@/routes/member/visits';
import type { EntryTerm } from '@/types/entry';

export default function MemberQrCard({
    member,
    payload,
    membership,
}: {
    member: { name: string; number: string };
    payload: string | null;
    membership: EntryTerm | null;
}) {
    return (
        <CatalogPage
            title="Membership QR"
            action={
                <Button asChild variant="outline">
                    <Link href={visits()}>Visit history</Link>
                </Button>
            }
        >
            <section className="overflow-hidden rounded-lg border border-panel-border bg-panel text-panel-foreground">
                <div className="border-b border-panel-border p-5 sm:p-7">
                    <p className="font-mono text-sm text-brand">
                        {member.number}
                    </p>
                    <h2 className="mt-2 text-2xl font-semibold tracking-tight break-words">
                        {member.name}
                    </h2>
                </div>
                <div className="grid gap-5 p-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] sm:items-center sm:p-7">
                    {payload ? (
                        <QrImage payload={payload} />
                    ) : (
                        <p className="rounded-md border border-panel-border p-4 text-sm">
                            This card has no active QR. Replace it to show a new
                            code.
                        </p>
                    )}
                    <dl className="space-y-3 text-sm leading-relaxed">
                        <div>
                            <dt className="text-panel-muted">
                                Membership plan
                            </dt>
                            <dd className="font-semibold break-words">
                                {membership?.name ?? 'No membership'}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-panel-muted">
                                Membership status
                            </dt>
                            <dd className="mt-1">
                                <CatalogBadge
                                    positive={membership?.status === 'active'}
                                >
                                    <span className="capitalize">
                                        {membership?.status ?? 'No membership'}
                                    </span>
                                </CatalogBadge>
                            </dd>
                        </div>
                        {membership && (
                            <>
                                <div>
                                    <dt className="text-panel-muted">
                                        Effective
                                    </dt>
                                    <dd>
                                        {timeLabel(membership.starts_at)} Manila
                                        time
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-panel-muted">
                                        Expires
                                    </dt>
                                    <dd>
                                        {timeLabel(membership.expires_at)}{' '}
                                        Manila time
                                    </dd>
                                </div>
                            </>
                        )}
                    </dl>
                </div>
            </section>
            <p className="text-sm leading-relaxed text-muted-foreground">
                Show your QR and member number to front-desk staff. Staff check
                your identity and current entry eligibility.
            </p>
            <QrActions
                replace={replace.form()}
                revoke={payload ? revoke.form() : undefined}
            />
        </CatalogPage>
    );
}

function QrImage({ payload }: { payload: string }) {
    const [image, setImage] = useState<{ payload: string; source: string }>();
    const [failed, setFailed] = useState<string>();

    useEffect(() => {
        let active = true;
        void import('@zxing/browser')
            .then(({ BrowserQRCodeSvgWriter }) => {
                if (!active) return;
                const svg = new BrowserQRCodeSvgWriter().write(
                    payload,
                    384,
                    384,
                );
                setImage({
                    payload,
                    source:
                        'data:image/svg+xml;charset=utf-8,' +
                        encodeURIComponent(
                            new XMLSerializer().serializeToString(svg),
                        ),
                });
            })
            .catch(() => {
                if (active) setFailed(payload);
            });

        return () => {
            active = false;
        };
    }, [payload]);

    return image?.payload === payload ? (
        <div className="mx-auto w-full max-w-60 rounded-lg bg-white p-1">
            <img
                src={image.source}
                alt="Personal membership QR code"
                width="384"
                height="384"
                className="h-auto w-full"
            />
        </div>
    ) : (
        <p
            role="status"
            className="rounded-md border border-panel-border p-4 text-sm"
        >
            {failed === payload
                ? 'Could not render the QR. Ask staff to use your member number.'
                : 'Preparing the membership QR…'}
        </p>
    );
}
