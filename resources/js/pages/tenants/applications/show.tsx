import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { DocumentPreview } from '@/components/shared';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { formatPrice } from '@/lib/formatters';
import { t } from '@/lib/i18n';
import {
    convert,
    index,
    receipt,
    reject,
    requestInfo,
} from '@/routes/tenants/applications';

type Application = {
    id: number;
    uuid: string;
    reference: string;
    name: string;
    phone: string;
    email: string | null;
    id_card_number: string | null;
    emergency_contact_name: string | null;
    emergency_contact_phone: string | null;
    notes: string | null;
    amount: string | null;
    currency: string;
    status: string;
    status_label: string;
    property_name: string | null;
    unit_type_name: string | null;
    review_note: string | null;
    reviewer_name: string | null;
    reviewed_at: string | null;
    converted_tenant_id: number | null;
    has_receipt: boolean;
    receipt_name: string | null;
    receipt_mime_type: string | null;
    created_at: string | null;
};

function Field({ label, value }: { label: string; value: string | null }) {
    return (
        <div className="grid gap-1">
            <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                {label}
            </p>
            <p className="text-sm">{value || '—'}</p>
        </div>
    );
}

export default function ApplicationShow({
    application: app,
    duplicates,
}: {
    application: Application;
    duplicates: Array<{ id: number; name: string; phone: string }>;
}) {
    const [action, setAction] = useState<'info' | 'reject' | 'convert' | null>(
        null,
    );
    const [confirmName, setConfirmName] = useState('');
    const [receiptPreview, setReceiptPreview] = useState(false);
    const reviewForm = useForm({ review_note: '' });
    const convertForm = useForm<{ send_invite: boolean; email?: string }>({
        send_invite: app.email !== null,
    });

    const terminal = ['rejected', 'converted'].includes(app.status);

    function submitReview(kind: 'info' | 'reject') {
        reviewForm.post(
            kind === 'info'
                ? requestInfo.url({ application: app.id })
                : reject.url({ application: app.id }),
            { onSuccess: () => setAction(null) },
        );
    }

    return (
        <>
            <Head title={`${t('Application')} ${app.reference}`} />

            <div className="space-y-6">
                <div>
                    <Link
                        href={index.url()}
                        className="text-sm text-muted-foreground hover:text-foreground"
                    >
                        ← {t('All applications')}
                    </Link>
                    <h1 className="mt-1 text-2xl font-semibold tracking-tight">
                        {app.name} · {app.reference}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {app.status_label}
                        {app.property_name ? ` · ${app.property_name}` : ''}
                        {app.unit_type_name ? ` · ${app.unit_type_name}` : ''}
                    </p>
                </div>

                {duplicates.length > 0 && (
                    <Alert>
                        <AlertTitle>
                            {t('Possible duplicate tenants')}
                        </AlertTitle>
                        <AlertDescription>
                            {duplicates.map((d) => (
                                <span key={d.id} className="mr-3">
                                    {d.name} ({d.phone})
                                </span>
                            ))}
                        </AlertDescription>
                    </Alert>
                )}

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('Applicant details')}</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4 sm:grid-cols-2">
                            <Field label={t('Phone')} value={app.phone} />
                            <Field label={t('Email')} value={app.email} />
                            <Field
                                label={t('ID card number')}
                                value={app.id_card_number}
                            />
                            <Field
                                label={t('Emergency contact')}
                                value={
                                    app.emergency_contact_name
                                        ? `${app.emergency_contact_name}${app.emergency_contact_phone ? ` · ${app.emergency_contact_phone}` : ''}`
                                        : null
                                }
                            />
                            <div className="sm:col-span-2">
                                <Field label={t('Notes')} value={app.notes} />
                            </div>
                            <Field
                                label={t('Booking fee')}
                                value={
                                    app.amount
                                        ? formatPrice(app.amount, app.currency)
                                        : null
                                }
                            />
                            <Field
                                label={t('Submitted')}
                                value={app.created_at}
                            />
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>{t('Payment receipt')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {app.has_receipt ? (
                                app.receipt_mime_type?.startsWith('image/') ? (
                                    <button
                                        type="button"
                                        onClick={() => setReceiptPreview(true)}
                                        className="block w-full overflow-hidden rounded-lg border text-left"
                                        title={t('View full size')}
                                    >
                                        <img
                                            src={receipt.url({
                                                application: app.id,
                                            })}
                                            alt={
                                                app.receipt_name ??
                                                t('Payment receipt')
                                            }
                                            className="max-h-72 w-full bg-muted object-contain transition hover:opacity-90"
                                        />
                                    </button>
                                ) : (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() => setReceiptPreview(true)}
                                    >
                                        {app.receipt_name ?? t('View receipt')}
                                    </Button>
                                )
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    {t('No receipt uploaded yet.')}
                                </p>
                            )}
                            {app.has_receipt && app.receipt_name && (
                                <p className="text-xs text-muted-foreground">
                                    {app.receipt_name} ·{' '}
                                    <button
                                        type="button"
                                        onClick={() => setReceiptPreview(true)}
                                        className="font-medium text-primary hover:underline"
                                    >
                                        {t('View full size')}
                                    </button>
                                </p>
                            )}
                            {app.review_note && (
                                <div className="grid gap-1">
                                    <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                                        {t('Review note')}
                                    </p>
                                    <p className="text-sm">{app.review_note}</p>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>

                {!terminal && (
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('Review')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="flex flex-wrap gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() =>
                                        setAction(
                                            action === 'info' ? null : 'info',
                                        )
                                    }
                                >
                                    {t('Request info')}
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() =>
                                        setAction(
                                            action === 'reject'
                                                ? null
                                                : 'reject',
                                        )
                                    }
                                >
                                    {t('Reject')}
                                </Button>
                                <Button
                                    type="button"
                                    disabled={!app.has_receipt}
                                    title={
                                        app.has_receipt
                                            ? undefined
                                            : t('A payment receipt is required')
                                    }
                                    onClick={() =>
                                        setAction(
                                            action === 'convert'
                                                ? null
                                                : 'convert',
                                        )
                                    }
                                >
                                    {t('Create tenant')}
                                </Button>
                            </div>

                            {(action === 'info' || action === 'reject') && (
                                <div className="grid max-w-xl gap-2">
                                    <Label htmlFor="review_note">
                                        {action === 'info'
                                            ? t('What do you need?')
                                            : t('Reason (optional)')}
                                    </Label>
                                    <Textarea
                                        id="review_note"
                                        value={reviewForm.data.review_note}
                                        onChange={(e) =>
                                            reviewForm.setData(
                                                'review_note',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <div>
                                        <Button
                                            type="button"
                                            disabled={reviewForm.processing}
                                            onClick={() => submitReview(action)}
                                        >
                                            {action === 'info'
                                                ? t('Send request')
                                                : t('Confirm reject')}
                                        </Button>
                                    </div>
                                </div>
                            )}

                            {action === 'convert' && (
                                <div className="max-w-xl space-y-3 rounded-xl border p-4">
                                    <p className="text-sm text-muted-foreground">
                                        {t(
                                            'Creates the tenant from these details and moves the receipt into their documents.',
                                        )}
                                    </p>
                                    {app.email && (
                                        <label className="flex items-center gap-2 text-sm">
                                            <input
                                                type="checkbox"
                                                checked={
                                                    convertForm.data.send_invite
                                                }
                                                onChange={(e) =>
                                                    convertForm.setData(
                                                        'send_invite',
                                                        e.target.checked,
                                                    )
                                                }
                                                className="rounded border-input"
                                            />
                                            {t('Send portal activation invite')}
                                        </label>
                                    )}
                                    <div className="grid gap-2">
                                        <Label htmlFor="confirm_name">
                                            {t(
                                                'Type the applicant name to confirm',
                                            )}
                                        </Label>
                                        <Input
                                            id="confirm_name"
                                            placeholder={app.name}
                                            value={confirmName}
                                            onChange={(e) =>
                                                setConfirmName(e.target.value)
                                            }
                                        />
                                    </div>
                                    <Button
                                        type="button"
                                        disabled={
                                            convertForm.processing ||
                                            confirmName.trim() !== app.name
                                        }
                                        onClick={() => {
                                            convertForm.transform((d) => ({
                                                send_invite: d.send_invite
                                                    ? '1'
                                                    : '0',
                                            }));
                                            convertForm.post(
                                                convert.url({
                                                    application: app.id,
                                                }),
                                            );
                                        }}
                                    >
                                        {t('Confirm — create tenant')}
                                    </Button>
                                    {convertForm.errors.email && (
                                        <p className="text-sm text-destructive">
                                            {convertForm.errors.email}
                                        </p>
                                    )}
                                </div>
                            )}
                        </CardContent>
                    </Card>
                )}
            </div>

            {app.has_receipt && receiptPreview && (
                <DocumentPreview
                    src={receipt.url({ application: app.id })}
                    mimeType={app.receipt_mime_type ?? 'image/png'}
                    title={app.receipt_name ?? t('Payment receipt')}
                    subtitle={t('Payment receipt')}
                    onClose={() => setReceiptPreview(false)}
                />
            )}
        </>
    );
}
