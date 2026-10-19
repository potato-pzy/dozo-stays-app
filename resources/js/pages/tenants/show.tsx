import { TenantOverview } from '@/components/features';
import TenantPendingPayments from '@/components/features/tenants/tenant-pending-payments';
import type { Payment, WorkspaceTenant } from '@/types';
import { TenantLayout } from './layout';

export default function TenantWorkspace({
    tenant,
    pendingPayments,
}: {
    tenant: WorkspaceTenant;
    pendingPayments?: Payment[];
}) {
    return (
        <TenantLayout tenant={tenant} activeTab="overview">
            <div className="space-y-6">
                <TenantOverview tenant={tenant} />
                <TenantPendingPayments payments={pendingPayments ?? []} />
            </div>
        </TenantLayout>
    );
}
