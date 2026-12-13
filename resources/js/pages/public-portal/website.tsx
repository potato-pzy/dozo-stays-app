import { router } from '@inertiajs/react';
import { ExternalLink, ImageOff } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { InputError } from '@/components/shared';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';
import publicPortal from '@/routes/public-portal';
import type { PublicPortalWebsitePageProps, WebsiteImageSlot } from '@/types';

function SlotCard({ slot }: { slot: WebsiteImageSlot }) {
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | undefined>();

    function upload(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        const form = event.currentTarget;
        setBusy(true);
        setError(undefined);

        router.post(
            publicPortal.website.images.update.url({ asset: slot.asset }),
            new FormData(form),
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => form.reset(),
                onError: (errors) => setError(errors.file),
                onFinish: () => setBusy(false),
            },
        );
    }

    function restoreDefault(): void {
        setBusy(true);
        setError(undefined);

        router.delete(
            publicPortal.website.images.destroy.url({ asset: slot.asset }),
            {
                preserveScroll: true,
                onError: (errors) => setError(errors.file),
                onFinish: () => setBusy(false),
            },
        );
    }

    const inputId = `website-image-${slot.slot}`;

    return (
        <Card data-slot-card={slot.slot}>
            <CardHeader>
                <CardTitle className="text-base">{slot.label}</CardTitle>
                <CardDescription>{slot.description}</CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
                {slot.url ? (
                    <img
                        src={slot.url}
                        alt={slot.label}
                        className="aspect-video w-full rounded-md border object-cover"
                    />
                ) : (
                    <div className="flex aspect-video w-full flex-col items-center justify-center gap-2 rounded-md border border-dashed text-sm text-muted-foreground">
                        <ImageOff className="size-5" />
                        {t('Using the website’s built-in image')}
                    </div>
                )}
                <form onSubmit={upload} className="space-y-3">
                    <div className="grid gap-2">
                        <Label htmlFor={inputId}>
                            {slot.url ? t('Replace image') : t('Upload image')}
                        </Label>
                        <Input
                            id={inputId}
                            name="file"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp"
                            required
                        />
                        <InputError message={error} />
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button type="submit" size="sm" disabled={busy}>
                            {busy ? t('Saving...') : t('Upload')}
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            disabled={!slot.url || busy}
                            onClick={restoreDefault}
                        >
                            {t('Restore default')}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}

export default function Website({
    slots,
    websiteUrl,
    feedUrl,
}: PublicPortalWebsitePageProps) {
    return (
        <div className="p-4">
            <div className="max-w-6xl space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 className="text-lg font-medium">
                            {t('Website images')}
                        </h2>
                        <p className="mt-1 max-w-2xl text-sm text-muted-foreground">
                            {t(
                                'Images shown on the marketing website. Changes appear on the website within a minute, without redeploying it. Property photos come from each property’s gallery.',
                            )}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {websiteUrl && (
                            <Button variant="outline" size="sm" asChild>
                                <a
                                    href={websiteUrl}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <ExternalLink />
                                    {t('Open website')}
                                </a>
                            </Button>
                        )}
                        <Button variant="ghost" size="sm" asChild>
                            <a href={feedUrl} target="_blank" rel="noreferrer">
                                {t('View feed')}
                            </a>
                        </Button>
                    </div>
                </div>

                <p className="text-xs text-muted-foreground">
                    {t('JPG, PNG, or WebP, 5 MB maximum.')}
                </p>

                <div className="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                    {slots.map((slot) => (
                        <SlotCard key={slot.slot} slot={slot} />
                    ))}
                </div>
            </div>
        </div>
    );
}

Website.layout = {
    breadcrumbs: [
        { title: 'Public Portal', href: publicPortal.seo().url },
        { title: 'Website', href: publicPortal.website().url },
    ],
};
