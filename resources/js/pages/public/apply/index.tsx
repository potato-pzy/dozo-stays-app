import { Head, useForm } from '@inertiajs/react';
import { InputError, PhoneInput } from '@/components/shared';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { formatPrice } from '@/lib/formatters';
import { t } from '@/lib/i18n';

type UnitTypeOption = { id: number; name: string };
type PropertyOption = {
    id: number;
    name: string;
    unit_types: UnitTypeOption[];
};
type PaymentInfo = {
    amount: string;
    currency: string;
    upi_id: string | null;
    account_name: string | null;
    account_number: string | null;
    instructions: string;
};

type Preselection = {
    property_id: string;
    unit_type_id: string;
    notes: string;
};

export default function Apply({
    properties,
    payment,
    preselected,
}: {
    properties: PropertyOption[];
    payment: PaymentInfo;
    preselected?: Preselection;
}) {
    const { data, setData, post, processing, errors } = useForm({
        property_id: preselected?.property_id ?? '',
        unit_type_id: preselected?.unit_type_id ?? '',
        name: '',
        phone: '',
        email: '',
        id_card_number: '',
        emergency_contact_name: '',
        emergency_contact_phone: '',
        notes: preselected?.notes ?? '',
        consent: false,
    });

    const selectedProperty = properties.find(
        (p) => String(p.id) === data.property_id,
    );

    function handleSubmit(e: React.FormEvent) {
        e.preventDefault();
        post('/apply');
    }

    return (
        <>
            <Head title={t('Apply for a stay')} />

            <div className="mx-auto w-full max-w-[960px] px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
                <div className="grid gap-6 lg:grid-cols-[1fr_320px]">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-2xl">
                                {t('Apply for a stay')}
                            </CardTitle>
                            <p className="text-sm text-muted-foreground">
                                {t(
                                    'Fill in your details and pay the booking fee. Our team reviews every application and creates your tenant profile.',
                                )}
                            </p>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={handleSubmit} className="space-y-5">
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="property_id">
                                            {t('Preferred property')}
                                        </Label>
                                        <Select
                                            value={data.property_id}
                                            onValueChange={(v) => {
                                                setData('property_id', v);
                                                setData('unit_type_id', '');
                                            }}
                                        >
                                            <SelectTrigger id="property_id">
                                                <SelectValue
                                                    placeholder={t(
                                                        'Select a property',
                                                    )}
                                                />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {properties.map((p) => (
                                                    <SelectItem
                                                        key={p.id}
                                                        value={String(p.id)}
                                                    >
                                                        {p.name}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <InputError
                                            message={errors.property_id}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="unit_type_id">
                                            {t('Preferred unit type')}
                                        </Label>
                                        <Select
                                            value={data.unit_type_id}
                                            onValueChange={(v) =>
                                                setData('unit_type_id', v)
                                            }
                                            disabled={!selectedProperty}
                                        >
                                            <SelectTrigger id="unit_type_id">
                                                <SelectValue
                                                    placeholder={t(
                                                        'Select a unit type',
                                                    )}
                                                />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {(
                                                    selectedProperty?.unit_types ??
                                                    []
                                                ).map((u) => (
                                                    <SelectItem
                                                        key={u.id}
                                                        value={String(u.id)}
                                                    >
                                                        {u.name}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <InputError
                                            message={errors.unit_type_id}
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-5 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">
                                            {t('Full name')} *
                                        </Label>
                                        <Input
                                            id="name"
                                            required
                                            value={data.name}
                                            onChange={(e) =>
                                                setData('name', e.target.value)
                                            }
                                            placeholder={t('e.g. Budi Santoso')}
                                        />
                                        <InputError message={errors.name} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="phone">
                                            {t('Phone')} *
                                        </Label>
                                        <PhoneInput
                                            value={data.phone}
                                            onChange={(v) =>
                                                setData('phone', v)
                                            }
                                        />
                                        <InputError message={errors.phone} />
                                    </div>
                                </div>

                                <div className="grid gap-5 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="email">
                                            {t('Email')}
                                        </Label>
                                        <Input
                                            id="email"
                                            type="email"
                                            value={data.email}
                                            onChange={(e) =>
                                                setData('email', e.target.value)
                                            }
                                            placeholder={t(
                                                'For portal access and notifications',
                                            )}
                                        />
                                        <InputError message={errors.email} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="id_card_number">
                                            {t('ID card number')}
                                        </Label>
                                        <Input
                                            id="id_card_number"
                                            value={data.id_card_number}
                                            onChange={(e) =>
                                                setData(
                                                    'id_card_number',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={errors.id_card_number}
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-5 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="emergency_contact_name">
                                            {t('Emergency contact name')}
                                        </Label>
                                        <Input
                                            id="emergency_contact_name"
                                            value={data.emergency_contact_name}
                                            onChange={(e) =>
                                                setData(
                                                    'emergency_contact_name',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={
                                                errors.emergency_contact_name
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="emergency_contact_phone">
                                            {t('Emergency contact phone')}
                                        </Label>
                                        <PhoneInput
                                            value={data.emergency_contact_phone}
                                            onChange={(v) =>
                                                setData(
                                                    'emergency_contact_phone',
                                                    v,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={
                                                errors.emergency_contact_phone
                                            }
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="notes">{t('Notes')}</Label>
                                    <Textarea
                                        id="notes"
                                        value={data.notes}
                                        onChange={(e) =>
                                            setData('notes', e.target.value)
                                        }
                                        placeholder={t(
                                            'Move-in date, preferences, anything we should know',
                                        )}
                                    />
                                    <InputError message={errors.notes} />
                                </div>

                                <label className="flex cursor-pointer items-start gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        required
                                        checked={data.consent}
                                        onChange={(e) =>
                                            setData('consent', e.target.checked)
                                        }
                                        className="mt-1 rounded border-input"
                                    />
                                    <span className="text-muted-foreground">
                                        {t(
                                            'I agree that my details and receipt are used only for tenancy verification and booking.',
                                        )}
                                    </span>
                                </label>

                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="w-full sm:w-auto"
                                >
                                    {processing
                                        ? t('Submitting…')
                                        : t('Submit application')}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    <Card className="h-fit">
                        <CardHeader>
                            <CardTitle>{t('Booking fee')}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            <p className="text-2xl font-semibold">
                                {formatPrice(payment.amount, payment.currency)}
                            </p>
                            <p className="text-muted-foreground">
                                {payment.instructions}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                {t(
                                    'After submitting you get a payment QR code plus a link to upload your receipt.',
                                )}
                            </p>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}
