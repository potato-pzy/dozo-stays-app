<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Settings\UpdateBranding;
use App\Enums\WebsiteImageSlot;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateBrandingRequest;
use App\Services\PublicPortal\WebsiteImages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public Portal → Website: section images shown on the marketing website.
 * Property photos are managed per property; this page covers the images
 * that are not tied to a listing (hero, lifestyle tiles, kitchen).
 */
final class WebsiteImageController extends Controller
{
    public function __construct(
        private UpdateBranding $updateBranding,
        private WebsiteImages $images,
    ) {}

    public function edit(): Response
    {
        return Inertia::render('public-portal/website', [
            'slots' => array_map(fn (WebsiteImageSlot $slot): array => [
                'slot' => $slot->value,
                'asset' => $slot->asset(),
                'label' => __($slot->label()),
                'description' => __($slot->description()),
                'url' => $this->images->url($slot),
            ], WebsiteImageSlot::cases()),
            'websiteUrl' => config('services.website.url') ?: null,
            'feedUrl' => route('api.v1.website.site'),
        ]);
    }

    public function update(UpdateBrandingRequest $request, string $asset): RedirectResponse
    {
        $slot = WebsiteImageSlot::fromAsset($asset) ?? abort(404);

        $this->updateBranding->execute($slot->asset(), $request->file('file'), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Website image updated.')]);

        return back();
    }

    public function destroy(Request $request, string $asset): RedirectResponse
    {
        $slot = WebsiteImageSlot::fromAsset($asset) ?? abort(404);

        $this->updateBranding->remove($slot->asset(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Website default image restored.')]);

        return back();
    }
}
