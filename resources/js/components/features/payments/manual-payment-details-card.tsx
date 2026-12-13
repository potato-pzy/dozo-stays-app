import { useForm } from '@inertiajs/react';
import { InputError } from '@/components/shared';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { t } from '@/lib/i18n';
import type { ManualPaymentSettings } from '@/types/settings';

/**
 * UPI / bank details behind the payment QR shown to applicants (booking fee)
 * and to tenants paying invoices in the portal.
 */
export default function ManualPaymentDetailsCard({
    settings,
}: {
    settings: ManualPaymentSettings;
}) {
    const form = useForm(settings);

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('UPI and bank details')}</CardTitle>
                <CardDescription>
                    {t(
                        'Shown with the payment QR on the public application form and in the tenant portal. With a UPI ID set, the QR opens any UPI app with the amount filled in.',
                    )}
                </CardDescription>
            </CardHeader>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    form.patch('/settings/payment-gateway/manual', {
                        preserveScroll: true,
                    });
                }}
            >
                <CardContent className="grid gap-4 sm:grid-cols-2">
                    <div className="grid gap-2">
                        <Label htmlFor="manual_upi_id">{t('UPI ID')}</Label>
                        <Input
                            id="manual_upi_id"
                            placeholder="dozostays@okaxis"
                            value={form.data.upi_id}
                            onChange={(e) =>
                                form.setData('upi_id', e.target.value)
                            }
                        />
                        <InputError message={form.errors.upi_id} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="manual_account_name">
                            {t('Payee name')}
                        </Label>
                        <Input
                            id="manual_account_name"
                            value={form.data.account_name}
                            onChange={(e) =>
                                form.setData('account_name', e.target.value)
                            }
                        />
                        <InputError message={form.errors.account_name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="manual_account_number">
                            {t('Bank account number')}
                        </Label>
                        <Input
                            id="manual_account_number"
                            value={form.data.account_number}
                            onChange={(e) =>
                                form.setData('account_number', e.target.value)
                            }
                        />
                        <InputError message={form.errors.account_number} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="manual_booking_amount">
                            {t('Booking fee for new applications')}
                        </Label>
                        <Input
                            id="manual_booking_amount"
                            type="number"
                            min={0}
                            step="0.01"
                            value={form.data.booking_amount}
                            onChange={(e) =>
                                form.setData('booking_amount', e.target.value)
                            }
                        />
                        <InputError message={form.errors.booking_amount} />
                    </div>
                    <div className="grid gap-2 sm:col-span-2">
                        <Label htmlFor="manual_instructions">
                            {t('Instructions for applicants')}
                        </Label>
                        <Textarea
                            id="manual_instructions"
                            rows={3}
                            value={form.data.instructions}
                            onChange={(e) =>
                                form.setData('instructions', e.target.value)
                            }
                        />
                        <InputError message={form.errors.instructions} />
                    </div>
                </CardContent>
                <CardFooter className="mt-4">
                    <Button type="submit" disabled={form.processing}>
                        {t('Save payment details')}
                    </Button>
                </CardFooter>
            </form>
        </Card>
    );
}
