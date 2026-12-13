<?php

namespace App\Enums;

/**
 * Section images on the marketing website that the owner can replace from
 * Public Portal → Website. When a slot has no upload, the website keeps
 * showing the image bundled with its own build.
 */
enum WebsiteImageSlot: string
{
    case Hero = 'hero';
    case LifestyleDining = 'lifestyle-dining';
    case LifestyleBedroom = 'lifestyle-bedroom';
    case LifestyleSecurity = 'lifestyle-security';
    case LifestyleCoworking = 'lifestyle-coworking';
    case KitchenDishPrimary = 'kitchen-dish-primary';
    case KitchenDishSecondary = 'kitchen-dish-secondary';
    case KitchenBanner = 'kitchen-banner';

    public function label(): string
    {
        return match ($this) {
            self::Hero => 'Homepage hero',
            self::LifestyleDining => 'Lifestyle: dining',
            self::LifestyleBedroom => 'Lifestyle: bedroom',
            self::LifestyleSecurity => 'Lifestyle: security',
            self::LifestyleCoworking => 'Lifestyle: co-working',
            self::KitchenDishPrimary => 'Kitchen: featured dish',
            self::KitchenDishSecondary => 'Kitchen: second dish',
            self::KitchenBanner => 'Kitchen: banner',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Hero => 'Large image at the top of the website homepage.',
            self::LifestyleDining => 'First tile in the homepage “productive & peaceful” grid.',
            self::LifestyleBedroom => 'Second tile in the homepage lifestyle grid.',
            self::LifestyleSecurity => 'Third tile in the homepage lifestyle grid.',
            self::LifestyleCoworking => 'Fourth tile in the homepage lifestyle grid.',
            self::KitchenDishPrimary => 'Main dish photo on the homepage and Chef’s Table page.',
            self::KitchenDishSecondary => 'Second dish photo on the homepage and Chef’s Table page.',
            self::KitchenBanner => 'Background of the Chef’s Table banner on the homepage.',
        };
    }

    /**
     * Branding-asset key used by the upload action and the public asset route.
     */
    public function asset(): string
    {
        return 'website-'.$this->value;
    }

    public function settingKey(): string
    {
        return 'website_image_'.str_replace('-', '_', $this->value);
    }

    public static function fromAsset(string $asset): ?self
    {
        if (! str_starts_with($asset, 'website-')) {
            return null;
        }

        return self::tryFrom(substr($asset, strlen('website-')));
    }

    /**
     * @return array<int, string>
     */
    public static function assets(): array
    {
        return array_map(fn (self $slot): string => $slot->asset(), self::cases());
    }
}
