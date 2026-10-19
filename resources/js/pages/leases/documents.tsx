import { useState } from 'react';
import type { TableColumn } from '@/components/data-table';
import { DocumentPreview } from '@/components/shared';
import { PluginRegion } from '@/components/shared/plugin-region';
import { WorkspaceTable } from '@/components/shared/workspace-table';
import { formatDate, formatPeriod } from '@/lib/formatters';
import paymentRoutes from '@/routes/payments';
import type {
    PaginatedData,
    ProofRow,
    TableMeta,
    WorkspaceLease,
} from '@/types';
import { LeaseLayout } from './layout';

export default function LeaseDocuments({
    lease,
    documents,
    sort = '-created_at',
    search = '',
    payment_status = '',
    per_page = 15,
    table,
}: {
    lease: WorkspaceLease;
    documents: PaginatedData<ProofRow>;
    sort?: string;
    search?: string;
    payment_status?: string;
    per_page?: number;
    table: TableMeta;
}) {
    const [preview, setPreview] = useState<ProofRow | null>(null);

    const columns: TableColumn<ProofRow>[] = [
        {
            key: 'original_name',
            label: 'Name',
            sortable: true,
            className: 'font-medium',
            render: (d) => (
                <button
                    type="button"
                    onClick={(e) => {
                        e.stopPropagation();
                        setPreview(d);
                    }}
                    className="hover:underline"
                >
                    {d.original_name}
                </button>
            ),
        },
        {
            key: '_period',
            label: 'Payment period',
            className: 'text-muted-foreground',
            render: (d) =>
                d.payment?.invoice?.period_start
                    ? formatPeriod(d.payment.invoice.period_start)
                    : '—',
        },
        {
            key: 'mime_type',
            label: 'Type',
            sortable: true,
            className: 'text-xs text-muted-foreground',
        },
        {
            key: 'created_at',
            label: 'Uploaded',
            sortable: true,
            className: 'text-muted-foreground tabular-nums',
            render: (d) => formatDate(d.created_at),
        },
    ];

    return (
        <LeaseLayout lease={lease} activeTab="documents">
            <PluginRegion name="workspace-tab-documents">
                <WorkspaceTable
                    url={`/leases/${lease.id}/documents`}
                    noun="documents"
                    rows={documents}
                    columns={columns}
                    tableMeta={table}
                    sort={sort}
                    search={search}
                    perPage={per_page}
                    filterValues={{ payment_status }}
                    defaultSort="-created_at"
                    searchPlaceholder="Search by file name..."
                    emptyMessage="No payment proofs uploaded yet."
                />
            </PluginRegion>

            {preview && (
                <DocumentPreview
                    src={paymentRoutes.proof.url({
                        payment: preview.payment_id,
                        proof: preview.id,
                    })}
                    mimeType={preview.mime_type}
                    title={preview.original_name}
                    onClose={() => setPreview(null)}
                />
            )}
        </LeaseLayout>
    );
}
