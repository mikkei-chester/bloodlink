<?php

namespace App\Support;

use App\Models\User;

/**
 * A person's display choices (Account Settings > Appearance). The signed-in layouts put them on the
 * <html> tag as data attributes, and resources/css/app.scss styles the page from those.
 * The option keys must match the enums in the users table migration.
 */
class Appearance
{
    public const TEXT_SIZES = [
        'normal' => 'Normal',
        'large' => 'Large',
        'larger' => 'Larger',
    ];

    public const SIDEBAR_THEMES = [
        'dark_crimson' => ['Dark crimson', '#7A231D'],
        'crimson' => ['Crimson', '#A6322F'],
        'charcoal' => ['Charcoal', '#1F1B1B'],
    ];

    /**
     * The browser's theme colour (phone status bar, installed app's title bar): the colour of the
     * person's sidebar and top bar, so the two match. Dark crimson for a guest.
     */
    public static function themeColor(?User $user): string
    {
        $theme = $user && array_key_exists($user->sidebar_theme, self::SIDEBAR_THEMES) ? $user->sidebar_theme : 'dark_crimson';

        return self::SIDEBAR_THEMES[$theme][1];
    }

    /**
     * The data attributes for the <html> tag, already escaped. Empty for a guest.
     */
    public static function attributes(?User $user): string
    {
        if (! $user) {
            return '';
        }

        $attributes = [
            'data-text-size' => array_key_exists($user->text_size, self::TEXT_SIZES) ? $user->text_size : 'normal',
            'data-sidebar' => array_key_exists($user->sidebar_theme, self::SIDEBAR_THEMES) ? $user->sidebar_theme : 'dark_crimson',
            'data-motion' => $user->reduce_motion ? 'reduce' : 'full',
            'data-contrast' => $user->high_contrast ? 'high' : 'normal',
        ];

        return collect($attributes)->map(fn ($value, $name) => $name.'="'.e($value).'"')->join(' ');
    }
}
