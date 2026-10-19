import { Head, Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { t } from '@/lib/i18n';
import { index, show } from '@/routes/tenants/applications';

type ApplicationRow = {
    id: number;
    uuid: string;
    name: string;
    phone: string;
    email: string | null;
    amount: string | null;
    currency: string;
    status: string;
    review_note: string | null;
    created_at: string;
    property: { id: number; name: string } | null;
    receipts_count: number;
};

type Paginator<T> = {
    data: T[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
    meta?: { total: number };
    total?: number;
};

const STATUS_STYLES: Record<string, string> = {
    pending:
        'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200',
    needs_info: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
    rejected: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
    converted:
        'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200',
};

export default function ApplicationsIndex({
    applications,
    filters,
    statuses,
}: {
    applications: Paginator<ApplicationRow>;
    filters: { status: string | null; search: string };
    statuses: Array<{ value: string; label: string }>;
}) {
    const [search, setSearch] = useState(filters.search ?? '');

    function apply(next: { status?: string; search?: string }) {
        router.get(
            index.url(),
            {
                status: next.status ?? filters.status ?? undefined,
                search: next.search ?? search,
            },
            { preserveState: true, replace: true },
        );
    }

    const total = applications.meta?.total ?? applications.total ?? 0;

    return (
        <>
            <Head title={t('Tenant applications')} />

            <div className="space-y-6">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {t('Tenant applications')}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {t(':count applications', { count: total })}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Select
                            value={filters.status ?? 'all'}
                            onValueChange={(v) =>
                                apply({ status: v === 'all' ? '' : v })
                            }
                        >
                            <SelectTrigger className="w-[180px]">
                                <SelectValue placeholder={t('All statuses')} />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">
                                    {t('All statuses')}
                                </SelectItem>
                                {statuses.map((s) => (
                                    <SelectItem key={s.value} value={s.value}>
                                        {s.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <form
                            className="relative"
                            onSubmit={(e) => {
                                e.preventDefault();
                                apply({});
                            }}
                        >
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                type="search"
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder={t('Search name, phone, email')}
                                className="pl-9"
                            />
                        </form>
                    </div>
                </div>

                {applications.data.length === 0 ? (
                    <Card className="border-dashed bg-muted/20">
                        <CardContent className="px-6 py-16 text-center text-sm text-muted-foreground">
                            {t('No applications match.')}
                        </CardContent>
                    </Card>
                ) : (
                    <div className="grid gap-4">
                        {applications.data.map((app) => (
                            <Link
                                key={app.id}
                                href={show.url({ application: app.id })}
                                className="block rounded-xl focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            >
                                <Card className="transition-colors hover:border-primary/40">
                                    <CardContent className="flex flex-wrap items-center justify-between gap-3 pt-6">
                                        <div className="min-w-0">
                                            <p className="truncate font-medium">
                                                {app.name}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {app.phone}
                                                {app.email
                                                    ? ` · ${app.email}`
                                                    : ''}
                                                {app.property
                                                    ? ` · ${app.property.name}`
                                                    : ''}
                                            </p>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            {!app.receipts_count && (
                                                <Badge variant="outline">
                                                    {t('No receipt')}
                                                </Badge>
                                            )}
                                            <Badge
                                                className={
                                                    STATUS_STYLES[app.status] ??
                                                    ''
                                                }
                                            >
                                                {statuses.find(
                                                    (s) =>
                                                        s.value === app.status,
                                                )?.label ?? app.status}
                                            </Badge>
                                        </div>
                                    </CardContent>
                                </Card>
                            </Link>
                        ))}
                    </div>
                )}

                {applications.links.length > 3 && (
                    <div className="flex flex-wrap gap-1">
                        {applications.links.map((link, i) => (
                            <Button
                                key={i}
                                variant={link.active ? 'default' : 'outline'}
                                size="sm"
                                disabled={!link.url}
                                onClick={() => link.url && router.get(link.url)}
                            >
                                <span
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            </Button>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}
