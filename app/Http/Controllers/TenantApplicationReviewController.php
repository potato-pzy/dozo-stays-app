<?php

namespace App\Http\Controllers;

use App\Actions\Tenants\CreateTenant;
use App\Actions\Tenants\InviteTenant;
use App\Enums\TenantApplicationStatus;
use App\Models\Media;
use App\Models\Tenant;
use App\Models\TenantApplication;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantApplicationReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('search', ''));

        $query = TenantApplication::query()
            ->with(['property:id,name'])
            ->withCount(['media as receipts_count' => fn ($q) => $q->where('collection', 'receipts')])
            ->orderByDesc('created_at');

        if (! $request->user()->isOwner()) {
            $propertyIds = $request->user()->properties()->pluck('properties.id');
            $query->whereIn('property_id', $propertyIds);
        }

        if (is_string($status) && $status !== '' && TenantApplicationStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('email', 'like', $like));
        }

        $applications = $query->paginate(15)->withQueryString();

        return Inertia::render('tenants/applications/index', [
            'applications' => $applications,
            'filters' => ['status' => $status, 'search' => $search],
            'statuses' => array_map(fn (TenantApplicationStatus $s): array => [
                'value' => $s->value,
                'label' => $s->label(),
            ], TenantApplicationStatus::cases()),
        ]);
    }

    public function show(TenantApplication $application): Response
    {
        $this->authorize('view', $application);

        $application->load(['property:id,name', 'unitType:id,name', 'reviewer:id,name', 'convertedTenant:id,name']);

        $receipt = $application->receipt();

        return Inertia::render('tenants/applications/show', [
            'application' => [
                'id' => $application->id,
                'uuid' => $application->uuid,
                'reference' => $application->reference(),
                'name' => $application->name,
                'phone' => $application->phone,
                'email' => $application->email,
                'id_card_number' => $application->id_card_number,
                'emergency_contact_name' => $application->emergency_contact_name,
                'emergency_contact_phone' => $application->emergency_contact_phone,
                'notes' => $application->notes,
                'amount' => $application->amount === null ? null : (string) $application->amount,
                'currency' => $application->currency,
                'status' => $application->status->value,
                'status_label' => $application->status->label(),
                'property_name' => $application->property?->name,
                'unit_type_name' => $application->unitType?->name,
                'review_note' => $application->review_note,
                'reviewer_name' => $application->reviewer?->name,
                'reviewed_at' => $application->reviewed_at?->toIso8601String(),
                'converted_tenant_id' => $application->converted_tenant_id,
                'has_receipt' => $receipt !== null,
                'receipt_name' => $receipt?->original_name,
                'receipt_mime_type' => $receipt?->mime_type,
                'created_at' => $application->created_at?->toIso8601String(),
            ],
            'duplicates' => $this->duplicates($application),
        ]);
    }

    public function receipt(TenantApplication $application): StreamedResponse
    {
        $this->authorize('view', $application);

        $media = $application->receipt();

        abort_if($media === null, 404);
        abort_if(
            $media->mediable_type !== $application->getMorphClass()
                || (string) $media->mediable_id !== (string) $application->getKey()
                || $media->collection !== 'receipts',
            404,
        );

        $storage = Storage::disk($media->disk);
        abort_unless($storage->exists($media->path), 404);

        return $storage->response($media->path, $media->original_name, [
            'Content-Type' => $media->mime_type,
        ]);
    }

    public function requestInfo(Request $request, TenantApplication $application): RedirectResponse
    {
        $this->authorize('review', $application);
        abort_if($application->status->isTerminal(), 422, 'This application is already closed.');

        $validated = $request->validate(['review_note' => ['required', 'string', 'max:2000']]);

        $application->update([
            'status' => TenantApplicationStatus::NeedsInfo,
            'review_note' => $validated['review_note'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Info requested from applicant.')]);

        return back();
    }

    public function reject(Request $request, TenantApplication $application): RedirectResponse
    {
        $this->authorize('review', $application);
        abort_if($application->status->isTerminal(), 422, 'This application is already closed.');

        $validated = $request->validate(['review_note' => ['nullable', 'string', 'max:2000']]);

        $application->update([
            'status' => TenantApplicationStatus::Rejected,
            'review_note' => $validated['review_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Application rejected.')]);

        return back();
    }

    public function convert(Request $request, TenantApplication $application, CreateTenant $createTenant, InviteTenant $invite): RedirectResponse
    {
        $this->authorize('review', $application);
        abort_if($application->status->isTerminal(), 422, 'This application is already closed.');
        abort_unless($application->hasReceipt(), 422, 'A payment receipt is required before creating the tenant.');

        if ($application->email && User::query()->where('email', $application->email)->exists()) {
            return back()->withErrors([
                'email' => __('A user account already uses :email. Change the email on that account, or create the tenant manually with another email.', ['email' => $application->email]),
            ]);
        }

        $sendInvite = $request->boolean('send_invite');

        $tenant = DB::transaction(function () use ($application, $request, $createTenant, $invite, $sendInvite) {
            $tenant = $createTenant->execute([
                'name' => $application->name,
                'phone' => $application->phone,
                'id_card_number' => $application->id_card_number,
                'emergency_contact_name' => $application->emergency_contact_name,
                'emergency_contact_phone' => $application->emergency_contact_phone,
                'notes' => $application->notes,
                'is_active' => true,
            ]);

            if ($application->email) {
                $invite->execute($tenant, $application->email, $sendInvite);
            }

            $this->transferReceipt($application, $tenant);

            $application->update([
                'status' => TenantApplicationStatus::Converted,
                'review_note' => null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'converted_tenant_id' => $tenant->id,
            ]);

            return $tenant;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tenant created from application.')]);

        return to_route('tenants.show', $tenant);
    }

    private function transferReceipt(TenantApplication $application, Tenant $tenant): void
    {
        $media = Media::query()
            ->where('mediable_type', $application->getMorphClass())
            ->where('mediable_id', $application->getKey())
            ->where('collection', 'receipts')
            ->orderBy('id')
            ->get();

        foreach ($media as $item) {
            $item->forceFill([
                'mediable_type' => $tenant->getMorphClass(),
                'mediable_id' => $tenant->getKey(),
                'collection' => 'documents',
            ])->saveOrFail();

            $tenant->documents()->make([
                'media_id' => $item->getKey(),
                'type' => 'supporting',
                'original_name' => $item->original_name,
                'mime_type' => $item->mime_type,
                'size' => $item->size,
            ])->forceFill(['file_path' => $item->path])->saveOrFail();
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function duplicates(TenantApplication $application): array
    {
        return Tenant::query()
            ->where(fn ($q) => $q->where('phone', $application->phone)
                ->when($application->email, fn ($q) => $q->orWhereHas('user', fn ($q) => $q->where('email', $application->email))))
            ->limit(5)
            ->get(['id', 'name', 'phone'])
            ->map(fn (Tenant $tenant): array => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'phone' => $tenant->phone,
            ])->all();
    }
}
