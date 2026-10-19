import { router, usePage } from '@inertiajs/react';
import { Check, FileText, X } from 'lucide-react';
import { useState } from 'react';
import { DocumentPreview } from '@/components/shared';
import { StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { PAYMENT_METHOD_LABELS } from '@/lib/constants/billing';
import { formatDate, formatPeriod, formatPrice } from '@/lib/formatters';
import { t } from '@/lib/i18n';
import paymentRoutes from '@/routes/payments';
import type { Payment, PaymentProof } from '@/types';

/**
 * Staff-facing review of tenant-submitted portal payments: shows the uploaded
 * proof image and lets authorised users (admin / staff / property manager)
 * approve or reject it. Approval applies the payment to the invoice, which
 * then flows into the finance dashboard.
 */
export default function TenantPendingPayments({
    payments,
}: {
    payments: Payment[];
}) {
    const { auth } = usePage<{ auth: { permissions: string[] } }>().props;
    const [verifyingId, setVerifyingId] = useState<number | null>(null);
    const [preview, setPreview] = useState<{
        src: string;
        mimeType: string;
        name: string;
    } | null>(null);
    const canVerify = auth.permissions.includes('payments.verify');

    if (payments.length === 0) {
        return null;
    }

    function handlePreview(payment: Payment, proof: PaymentProof) {
        setPreview({
            src: paymentRoutes.proof.url([payment, proof]),
            mimeType: proof.mime_type,
            name: proof.original_name,
        });
    }

    function handleVerify(payment: Payment, action: 'confirm' | 'reject') {
        setVerifyingId(payment.id);
        router.post(
            paymentRoutes.verify.url(payment),
            { action },
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => setVerifyingId(null),
            },
        );
    }

    return (
        <div className="space-y-3">
            <div>
                <h2 className="text-lg font-semibold">
                    {t('Payment Verification')}
                </h2>
                <p className="text-sm text-muted-foreground">
                    {t(
                        'Payment screenshots submitted by the tenant. Approving applies the payment to the invoice.',
                    )}
                </p>
            </div>

            <div className="divide-y rounded-lg border">
                {payments.map((payment) => (
                    <article
                        key={payment.id}
                        className="flex flex-wrap items-start justify-between gap-3 p-4"
                    >
                        <div className="min-w-0 flex-1 space-y-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <p className="font-medium">
                                    {payment.invoice?.reference
                                        ? `${t('Invoice')} ${payment.invoice.reference}`
                                        : formatPeriod(
                                              payment.invoice?.period_start ??
                                                  payment.payment_date,
                                          )}
                                </p>
                                <StatusBadge
                                    domain="payment"
                                    value={payment.status}
                                />
                            </div>
                            <p className="text-sm text-muted-foreground">
                                {t('Paid on')}{' '}
                                {formatDate(payment.payment_date)} ·{' '}
                                {PAYMENT_METHOD_LABELS[
                                    payment.payment_method
                                ] ?? payment.payment_method}
                                {payment.invoice?.period_start && (
                                    <>
                                        {' · '}
                                        {formatPeriod(
                                            payment.invoice.period_start,
                                        )}{' '}
                                        {t('rent')}
                                    </>
                                )}
                            </p>

                            <div className="flex flex-wrap items-center gap-2 pt-1">
                                {payment.proofs.length > 0 ? (
                                    payment.proofs.map((proof) =>
                                        proof.mime_type.startsWith('image/') ? (
                                            <button
                                                key={proof.id}
                                                type="button"
                                                title={proof.original_name}
                                                onClick={() =>
                                                    handlePreview(
                                                        payment,
                                                        proof,
                                                    )
                                                }
                                                className="overflow-hidden rounded-lg border"
                                            >
                                                <img
                                                    src={paymentRoutes.proof.url(
                                                        [payment, proof],
                                                    )}
                                                    alt={proof.original_name}
                                                    className="size-20 object-cover transition hover:opacity-90"
                                                />
                                            </button>
                                        ) : (
                                            <Button
                                                key={proof.id}
                                                type="button"
                                                variant="outline"
                                                size="xs"
                                                onClick={() =>
                                                    handlePreview(
                                                        payment,
                                                        proof,
                                                    )
                                                }
                                            >
                                                <FileText className="size-3" />
                                                {proof.original_name}
                                            </Button>
                                        ),
                                    )
                                ) : (
                                    <p className="text-sm text-muted-foreground">
                                        {t('No proofs uploaded.')}
                                    </p>
                                )}
                            </div>
                        </div>

                        <div className="flex flex-col items-end gap-2">
                            <span className="font-medium tabular-nums">
                                {formatPrice(payment.amount, payment.currency)}
                            </span>
                            {canVerify && payment.status === 'pending' && (
                                <div className="flex gap-2">
                                    <Button
                                        type="button"
                                        size="sm"
                                        disabled={verifyingId === payment.id}
                                        onClick={() =>
                                            handleVerify(payment, 'confirm')
                                        }
                                    >
                                        <Check className="size-4" />
                                        {t('Approve')}
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="destructive"
                                        size="sm"
                                        disabled={verifyingId === payment.id}
                                        onClick={() =>
                                            handleVerify(payment, 'reject')
                                        }
                                    >
                                        <X className="size-4" />
                                        {t('Reject')}
                                    </Button>
                                </div>
                            )}
                        </div>
                    </article>
                ))}
            </div>

            {preview && (
                <DocumentPreview
                    src={preview.src}
                    mimeType={preview.mimeType}
                    title={preview.name}
                    subtitle={t('Payment Proof')}
                    onClose={() => setPreview(null)}
                />
            )}
        </div>
    );
}
