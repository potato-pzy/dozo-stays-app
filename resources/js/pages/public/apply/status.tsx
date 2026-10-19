import { Head, useForm } from '@inertiajs/react';
import { CheckCircle2, Clock, Copy, Download, Upload } from 'lucide-react';
import { QRCodeSVG } from 'qrcode.react';
import { useRef, useState } from 'react';
import { InputError } from '@/components/shared';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatPrice } from '@/lib/formatters';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

type Application = {
    uuid: string;
    reference: string;
    name: string;
    status: string;
    status_label: string;
    property_name: string | null;
    unit_type_name: string | null;
    amount: string | null;
    currency: string;
    has_receipt: boolean;
    receipt_name: string | null;
    review_note: string | null;
    qr_payload: string;
    token: string;
};

type PaymentInfo = {
    amount: string;
    currency: string;
    upi_id: string | null;
    account_name: string | null;
    account_number: string | null;
    instructions: string;
};

const STEPS = ['pending', 'receipt', 'review', 'done'];

function stepIndex(app: Application): number {
    if (app.status === 'converted') {
        return 3;
    }

    if (app.status === 'rejected') {
        return -1;
    }

    if (!app.has_receipt) {
        return 1;
    }

    return 2;
}

export default function Status({
    application: app,
    payment,
}: {
    application: Application;
    payment: PaymentInfo;
}) {
    const qrRef = useRef<HTMLDivElement>(null);
    const [copied, setCopied] = useState(false);
    const receiptForm = useForm({ receipt: null as File | null });

    const activeStep = stepIndex(app);
    const terminal = ['rejected', 'converted'].includes(app.status);
    const uploadUrl = `/apply/${app.uuid}/receipt?token=${encodeURIComponent(app.token)}`;
    const statusUrl =
        typeof window === 'undefined'
            ? ''
            : `${window.location.origin}/apply/${app.uuid}?token=${app.token}`;

    function downloadQr() {
        const svg = qrRef.current?.querySelector('svg');

        if (!svg) {
            return;
        }

        const data = new XMLSerializer().serializeToString(svg);
        const blob = new Blob([data], { type: 'image/svg+xml;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const img = new Image();

        img.onload = () => {
            const canvas = document.createElement('canvas');
            canvas.width = 512;
            canvas.height = 512;
            const ctx = canvas.getContext('2d');

            if (!ctx) {
                return;
            }

            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, 512, 512);
            ctx.drawImage(img, 0, 0, 512, 512);
            URL.revokeObjectURL(url);

            const a = document.createElement('a');
            a.download = `${app.reference}-payment-qr.png`;
            a.href = canvas.toDataURL('image/png');
            a.click();
        };

        img.src = url;
    }

    async function copyLink() {
        try {
            await navigator.clipboard.writeText(statusUrl);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } catch {
            setCopied(false);
        }
    }

    return (
        <>
            <Head title={`${t('Application')} ${app.reference}`} />

            <div className="mx-auto w-full max-w-[960px] space-y-6 px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
                <div>
                    <p className="text-sm font-medium tracking-wide text-brand uppercase">
                        {t('Application')} {app.reference}
                    </p>
                    <h1 className="text-3xl font-semibold tracking-tight">
                        {t('Thanks')}, {app.name}
                    </h1>
                    <p className="mt-1 text-muted-foreground">
                        {app.status_label}
                        {app.property_name ? ` · ${app.property_name}` : ''}
                        {app.unit_type_name ? ` · ${app.unit_type_name}` : ''}
                    </p>
                </div>

                {app.status === 'rejected' && (
                    <Alert variant="destructive">
                        <AlertTitle>{t('Application not approved')}</AlertTitle>
                        <AlertDescription>
                            {app.review_note ??
                                t('Please contact us for details.')}
                        </AlertDescription>
                    </Alert>
                )}

                {app.status === 'needs_info' && app.review_note && (
                    <Alert>
                        <AlertTitle>
                            {t('Our team needs more information')}
                        </AlertTitle>
                        <AlertDescription>{app.review_note}</AlertDescription>
                    </Alert>
                )}

                {app.status === 'converted' && (
                    <Alert>
                        <CheckCircle2 className="size-4" />
                        <AlertTitle>{t('Welcome aboard!')}</AlertTitle>
                        <AlertDescription>
                            {t(
                                'Your tenant profile is ready. Our team will contact you with next steps.',
                            )}
                        </AlertDescription>
                    </Alert>
                )}

                {activeStep >= 0 && (
                    <ol className="flex flex-wrap items-center gap-2 text-sm">
                        {[
                            t('Submitted'),
                            t('Receipt'),
                            t('Review'),
                            t('Done'),
                        ].map((label, i) => (
                            <li key={label} className="flex items-center gap-2">
                                <span
                                    className={cn(
                                        'flex size-6 items-center justify-center rounded-full border text-xs font-medium',
                                        i < activeStep &&
                                            'border-primary bg-primary text-primary-foreground',
                                        i === activeStep &&
                                            'border-primary text-primary',
                                        i > activeStep &&
                                            'text-muted-foreground',
                                    )}
                                >
                                    {i < activeStep ? '✓' : i + 1}
                                </span>
                                <span
                                    className={cn(
                                        i === activeStep
                                            ? 'font-medium'
                                            : 'text-muted-foreground',
                                    )}
                                >
                                    {label}
                                </span>
                                {i < STEPS.length - 1 && (
                                    <span className="mx-1 text-muted-foreground">
                                        →
                                    </span>
                                )}
                            </li>
                        ))}
                    </ol>
                )}

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('Pay the booking fee')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <p className="text-2xl font-semibold">
                                {formatPrice(
                                    app.amount ?? payment.amount,
                                    app.currency,
                                )}
                            </p>
                            <div
                                ref={qrRef}
                                className="flex justify-center rounded-2xl border bg-white p-6"
                            >
                                <QRCodeSVG value={app.qr_payload} size={200} />
                            </div>
                            <pre className="rounded-xl bg-muted p-3 text-xs whitespace-pre-wrap">
                                {app.qr_payload}
                            </pre>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={downloadQr}
                                className="w-full"
                            >
                                <Download className="size-4" />
                                {t('Download QR code')}
                            </Button>
                            <p className="text-xs text-muted-foreground">
                                {t('Reference')}: {app.reference} ·{' '}
                                {t('mention it in your payment note')}
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>{t('Payment receipt')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {app.has_receipt ? (
                                <p className="flex items-center gap-2 text-sm">
                                    <CheckCircle2 className="size-4 text-emerald-600" />
                                    {app.receipt_name ?? t('Receipt received')}
                                </p>
                            ) : (
                                <p className="flex items-center gap-2 text-sm text-muted-foreground">
                                    <Clock className="size-4" />
                                    {t('No receipt yet — upload it below.')}
                                </p>
                            )}

                            {!terminal && (
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        receiptForm.post(uploadUrl);
                                    }}
                                    className="space-y-3"
                                >
                                    <div className="grid gap-2">
                                        <Label htmlFor="receipt">
                                            {app.has_receipt
                                                ? t('Replace receipt')
                                                : t('Upload receipt')}
                                        </Label>
                                        <label
                                            htmlFor="receipt"
                                            className="flex cursor-pointer items-center gap-3 rounded-xl border border-dashed p-4 transition-colors hover:bg-muted/50"
                                        >
                                            <Upload className="size-5 shrink-0 text-muted-foreground" />
                                            <span className="text-sm text-muted-foreground">
                                                {receiptForm.data.receipt
                                                    ? receiptForm.data.receipt
                                                          .name
                                                    : t(
                                                          'JPG, PNG or PDF, max 10MB',
                                                      )}
                                            </span>
                                        </label>
                                        <Input
                                            id="receipt"
                                            type="file"
                                            accept=".jpg,.jpeg,.png,.pdf"
                                            className="hidden"
                                            onChange={(e) =>
                                                receiptForm.setData(
                                                    'receipt',
                                                    e.target.files?.[0] ?? null,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={receiptForm.errors.receipt}
                                        />
                                    </div>
                                    <Button
                                        type="submit"
                                        disabled={receiptForm.processing}
                                    >
                                        {t('Upload')}
                                    </Button>
                                </form>
                            )}
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardContent className="flex flex-wrap items-center justify-between gap-3 pt-6">
                        <p className="text-sm text-muted-foreground">
                            {t(
                                'Save this link to come back and check your application:',
                            )}
                        </p>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={copyLink}
                        >
                            <Copy className="size-4" />
                            {copied ? t('Copied!') : t('Copy my link')}
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
