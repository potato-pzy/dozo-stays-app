import { router } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { QRCodeSVG } from 'qrcode.react';
import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { InputError } from '@/components/shared';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, formatPrice, todayISO } from '@/lib/formatters';
import { t } from '@/lib/i18n';
import { store } from '@/routes/portal/billing';
import type { Invoice } from '@/types';

export default function SubmitPortalPaymentForm({
    invoice,
    onSuccess,
    onCancel,
}: {
    invoice: Invoice;
    onSuccess?: () => void;
    onCancel?: () => void;
}) {
    const payableAmount = invoice.payable_amount ?? invoice.outstanding ?? '0';
    const qrPayload = invoice.payment_qr_payload ?? null;
    const [processing, setProcessing] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [fileName, setFileName] = useState<string | null>(null);
    const formRef = useRef<HTMLFormElement>(null);
    const qrRef = useRef<HTMLDivElement>(null);

    function downloadQr() {
        const svg = qrRef.current?.querySelector('svg');

        if (!svg) {
            return;
        }

        const data = new XMLSerializer().serializeToString(svg);
        const blob = new Blob([data], {
            type: 'image/svg+xml;charset=utf-8',
        });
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

            const anchor = document.createElement('a');
            anchor.download = `${invoice.reference ?? `invoice-${invoice.id}`}-payment-qr.png`;
            anchor.href = canvas.toDataURL('image/png');
            anchor.click();
        };

        img.src = url;
    }

    function handleSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        const formData = new FormData(event.currentTarget);
        formData.append('invoice_id', String(invoice.id));

        setProcessing(true);
        setErrors({});

        router.post(store.url(), formData, {
            preserveState: true,
            replace: true,
            onSuccess: () => {
                formRef.current?.reset();
                setFileName(null);
                onSuccess?.();
            },
            onError: setErrors,
            onFinish: () => setProcessing(false),
        });
    }

    return (
        <form
            ref={formRef}
            onSubmit={handleSubmit}
            className="flex flex-1 flex-col justify-between gap-6 overflow-y-auto px-4 pt-4 pb-6"
        >
            <div className="grid gap-4">
                <div className="grid gap-2 rounded-lg border bg-muted/30 p-4 text-sm">
                    <DetailRow
                        label={t('Rent amount')}
                        value={formatPrice(invoice.total, invoice.currency)}
                    />
                    <DetailRow
                        label={t('Outstanding balance')}
                        value={formatPrice(payableAmount, invoice.currency)}
                    />
                    <DetailRow
                        label={t('Due date')}
                        value={formatDate(invoice.due_date)}
                    />
                    <DetailRow
                        label={t('Current date')}
                        value={formatDate(todayISO())}
                    />
                </div>

                <InputError message={errors.invoice_id} />
                <InputError message={errors.amount} />

                {qrPayload && (
                    <div className="grid justify-items-center gap-3 rounded-lg border p-4">
                        <div>
                            <p className="text-center text-sm font-medium">
                                {t('Scan to pay')}
                            </p>
                            <p className="text-center text-xs text-muted-foreground">
                                {t(
                                    'Scan with any UPI app, then upload your payment screenshot below.',
                                )}
                            </p>
                        </div>
                        <div ref={qrRef} className="rounded-lg bg-white p-3">
                            <QRCodeSVG value={qrPayload} size={180} />
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={downloadQr}
                        >
                            <Download className="size-4" />
                            {t('Download QR')}
                        </Button>
                    </div>
                )}

                <div className="grid gap-2">
                    <Label htmlFor="proof">{t('Payment Proof')}</Label>
                    <Input
                        id="proof"
                        name="proof"
                        type="file"
                        accept=".jpg,.jpeg,.png,.pdf"
                        aria-describedby="proof-help"
                        required
                        className="file:mr-3 file:rounded file:border-0 file:bg-primary file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-primary-foreground hover:file:bg-primary/90"
                        onChange={(event) =>
                            setFileName(event.target.files?.[0]?.name ?? null)
                        }
                    />
                    <p
                        id="proof-help"
                        className="text-sm text-muted-foreground"
                    >
                        {t('JPG, PNG, or PDF up to 10 MB.')}
                    </p>
                    {fileName && (
                        <p className="truncate text-xs text-muted-foreground">
                            {t('Selected:')} {fileName}
                        </p>
                    )}
                    <InputError message={errors.proof} />
                </div>

                <input type="hidden" name="amount" value={payableAmount} />
                <input type="hidden" name="paid_at" value={todayISO()} />
                <input type="hidden" name="payment_method" value="upi" />
            </div>

            <div className="flex flex-wrap items-center justify-end gap-4">
                {onCancel && (
                    <Button
                        variant="outline"
                        type="button"
                        onClick={onCancel}
                        disabled={processing}
                    >
                        {t('Cancel')}
                    </Button>
                )}
                <Button disabled={processing}>
                    {processing ? t('Submitting...') : t('Submit Payment')}
                </Button>
            </div>
        </form>
    );
}

function DetailRow({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex items-center justify-between gap-4">
            <span className="text-muted-foreground">{label}</span>
            <span className="font-medium tabular-nums">{value}</span>
        </div>
    );
}
