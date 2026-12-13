<?php

namespace App\Http\Controllers;

use App\Enums\TenantApplicationStatus;
use App\Http\Requests\TenantApplication\StoreTenantApplicationRequest;
use App\Http\Requests\TenantApplication\UploadApplicationReceiptRequest;
use App\Models\Property;
use App\Models\TenantApplication;
use App\Services\Media\MediaManager;
use App\Services\Payments\PaymentQrPayload;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class TenantApplicationController extends Controller
{
    public function __construct(private readonly PaymentQrPayload $qr) {}

    public function create(Request $request): Response
    {
        $properties = Property::query()
            ->publiclyVisible()
            ->orderBy('name')
            ->with(['unitTypes' => fn ($query) => $query
                ->viablePublicOffering()
                ->orderBy('name')
                ->select(['unit_types.id', 'unit_types.property_id', 'unit_types.name', 'unit_types.public_slug']),
            ])
            ->get(['id', 'name', 'public_slug']);

        return Inertia::render('public/apply/index', [
            'properties' => $properties->map(fn (Property $property): array => [
                'id' => $property->id,
                'name' => $property->name,
                'unit_types' => $property->unitTypes->map(fn ($unitType): array => [
                    'id' => $unitType->id,
                    'name' => $unitType->name,
                ])->values()->all(),
            ])->values()->all(),
            'payment' => $this->paymentInstructions(),
            'preselected' => $this->preselection($request, $properties),
        ]);
    }

    /**
     * Deep links from the marketing website: ?property={slug}&unit_type={slug}
     * preselect the listing, and ?intent=visit pre-fills a visit request.
     * Unknown or unpublished slugs are ignored.
     *
     * @param  Collection<int, Property>  $properties
     * @return array{property_id: string, unit_type_id: string, notes: string}
     */
    private function preselection(Request $request, Collection $properties): array
    {
        $property = $properties->firstWhere('public_slug', $this->queryString($request, 'property'));
        $unitType = $property?->unitTypes->firstWhere('public_slug', $this->queryString($request, 'unit_type'));

        return [
            'property_id' => $property === null ? '' : (string) $property->id,
            'unit_type_id' => $unitType === null ? '' : (string) $unitType->id,
            'notes' => $request->query('intent') === 'visit'
                ? __('I would like to schedule a visit before booking.')
                : '',
        ];
    }

    public function store(
        StoreTenantApplicationRequest $request,
        MediaManager $mediaManager,
    ): RedirectResponse {
        $payment = $this->paymentInstructions();

        $application = DB::transaction(function () use ($request, $mediaManager, $payment) {
            $application = TenantApplication::create([
                ...$request->safe()->except(['receipt', 'consent']),
                'uuid' => Str::uuid()->toString(),
                'access_token' => Str::random(40),
                'amount' => $payment['amount'],
                'currency' => $payment['currency'],
                'status' => 'pending',
            ]);

            if ($request->hasFile('receipt')) {
                $mediaManager->store($application, 'receipts', $request->file('receipt'), disk: 'local');
            }

            return $application;
        });

        return redirect()->route('tenant-applications.show', [
            'application' => $application->uuid,
            'token' => $application->access_token,
        ]);
    }

    public function show(Request $request, string $application): Response
    {
        $model = $this->findByToken($application, $request);

        $model->load(['property:id,name', 'unitType:id,name']);

        return Inertia::render('public/apply/status', [
            'application' => $this->payload($model),
            'payment' => $this->paymentInstructions(),
        ]);
    }

    public function uploadReceipt(
        UploadApplicationReceiptRequest $request,
        string $application,
        MediaManager $mediaManager,
    ): RedirectResponse {
        $model = $this->findByToken($application, $request);

        abort_if($model->status->isTerminal(), SymfonyResponse::HTTP_UNPROCESSABLE_ENTITY, 'This application is already closed.');

        DB::transaction(function () use ($model, $request, $mediaManager): void {
            $mediaManager->removeForOwner($model, 'receipts');
            $mediaManager->store($model, 'receipts', $request->file('receipt'), disk: 'local');

            if ($model->status === TenantApplicationStatus::NeedsInfo) {
                $model->update(['status' => 'pending', 'review_note' => null]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payment receipt uploaded.')]);

        return back();
    }

    /**
     * A query value as a string; arrays (?token[]=x) are treated as missing.
     */
    private function queryString(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? $value : '';
    }

    private function findByToken(string $uuid, Request $request): TenantApplication
    {
        $model = TenantApplication::query()->where('uuid', $uuid)->first();

        abort_if(
            $model === null || ! hash_equals($model->access_token, $this->queryString($request, 'token')),
            SymfonyResponse::HTTP_NOT_FOUND,
        );

        return $model;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(TenantApplication $model): array
    {
        $receipt = $model->receipt();

        return [
            'uuid' => $model->uuid,
            'reference' => $model->reference(),
            'name' => $model->name,
            'status' => $model->status->value,
            'status_label' => $model->status->label(),
            'property_name' => $model->property?->name,
            'unit_type_name' => $model->unitType?->name,
            'amount' => $model->amount === null ? null : (string) $model->amount,
            'currency' => $model->currency,
            'has_receipt' => $receipt !== null,
            'receipt_name' => $receipt?->original_name,
            'review_note' => $model->review_note,
            'qr_payload' => $this->qrPayload($model),
            'token' => $model->access_token,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentInstructions(): array
    {
        return $this->qr->instructions();
    }

    private function qrPayload(TenantApplication $model): string
    {
        $payment = $this->qr->instructions();
        $amount = $model->amount === null ? $payment['amount'] : (string) $model->amount;
        $currency = $model->currency ?: $payment['currency'];

        return $this->buildQrPayload($amount, $currency, $model->reference());
    }

    private function buildQrPayload(string $amount, string $currency, ?string $reference): string
    {
        return $this->qr->build($amount, $currency, $reference);
    }
}
