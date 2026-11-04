<?php

namespace App\Support;

/**
 * The app's icons are Phosphor (regular for normal use, fill for a state such as "done" or "active"),
 * loaded in each layout. Views write `ph ph-name` directly. Names that arrive as data, such as an
 * activity feed entry's icon, may still be the old Bootstrap Icons names; classes() turns either
 * kind into the Phosphor class string.
 */
class Icons
{
    /** Old Bootstrap Icons name (without "bi-" and "-fill") => Phosphor name. */
    public const FROM_BOOTSTRAP = [
        'activity' => 'pulse',
        'arrow-clockwise' => 'arrow-clockwise',
        'arrow-counterclockwise' => 'arrow-counter-clockwise',
        'arrow-left' => 'arrow-left',
        'arrow-left-right' => 'arrows-left-right',
        'arrow-repeat' => 'arrows-clockwise',
        'arrow-right' => 'arrow-right',
        'arrows-fullscreen' => 'arrows-out',
        'award' => 'medal',
        'bag-check' => 'bag',
        'bandaid' => 'bandaids',
        'bar-chart' => 'chart-bar',
        'bell' => 'bell',
        'binoculars' => 'binoculars',
        'box-arrow-in-down' => 'tray-arrow-down',
        'box-arrow-right' => 'sign-out',
        'box-arrow-up' => 'tray-arrow-up',
        'box-seam' => 'package',
        'broadcast' => 'broadcast',
        'building' => 'buildings',
        'building-check' => 'building-office',
        'calendar' => 'calendar-blank',
        'calendar-check' => 'calendar-check',
        'calendar-event' => 'calendar-dots',
        'calendar-heart' => 'calendar-heart',
        'calendar-plus' => 'calendar-plus',
        'calendar-x' => 'calendar-x',
        'calendar3' => 'calendar-blank',
        'camera' => 'camera',
        'card-checklist' => 'list-checks',
        'chat-left-text' => 'chat-text',
        'check' => 'check',
        'check-circle' => 'check-circle',
        'check-lg' => 'check',
        'check2' => 'check',
        'chevron-left' => 'caret-left',
        'chevron-right' => 'caret-right',
        'chevron-up' => 'caret-up',
        'circle' => 'circle',
        'clipboard-check' => 'clipboard-text',
        'clipboard-data' => 'clipboard-text',
        'clipboard2-check' => 'clipboard-text',
        'clipboard2-plus' => 'file-plus',
        'clipboard2-pulse' => 'clipboard-text',
        'clock' => 'clock',
        'clock-history' => 'clock-counter-clockwise',
        'cloud-arrow-up' => 'cloud-arrow-up',
        'credit-card-2-front' => 'identification-card',
        'crosshair' => 'crosshair',
        'cup-straw' => 'beer-bottle',
        'cursor' => 'cursor',
        'dash-circle' => 'minus-circle',
        'dash-lg' => 'minus',
        'download' => 'download-simple',
        'drop' => 'drop',
        'droplet' => 'drop',
        'droplet-half' => 'drop-half',
        'egg-fried' => 'fork-knife',
        'envelope' => 'envelope-simple',
        'envelope-check' => 'envelope-open',
        'exclamation-circle' => 'warning-circle',
        'exclamation-octagon' => 'warning-octagon',
        'exclamation-triangle' => 'warning',
        'eye' => 'eye',
        'eye-slash' => 'eye-slash',
        'file-earmark-pdf' => 'file-pdf',
        'file-earmark-plus' => 'file-plus',
        'file-earmark-text' => 'file-text',
        'filetype-csv' => 'file-csv',
        'flag' => 'flag',
        'funnel' => 'funnel',
        'gear' => 'gear',
        'geo-alt' => 'map-pin',
        'graph-up' => 'chart-line',
        'graph-up-arrow' => 'chart-line-up',
        'grid-1x2' => 'squares-four',
        'hash' => 'hash',
        'heart' => 'heart',
        'heart-pulse' => 'heartbeat',
        'hospital' => 'hospital',
        'hourglass-split' => 'hourglass-medium',
        'inbox' => 'tray',
        'info-circle' => 'info',
        'journal-text' => 'notebook',
        'key' => 'key',
        'lightbulb' => 'lightbulb',
        'lightning-charge' => 'lightning',
        'list' => 'list',
        'lock' => 'lock',
        'megaphone' => 'megaphone',
        'moon-stars' => 'moon-stars',
        'patch-check' => 'seal-check',
        'pencil' => 'pencil-simple',
        'pencil-square' => 'note-pencil',
        'people' => 'users',
        'person' => 'user',
        'person-arms-up' => 't-shirt',
        'person-badge' => 'identification-badge',
        'person-check' => 'user-check',
        'person-circle' => 'user-circle',
        'person-dash' => 'user-minus',
        'person-exclamation' => 'user-focus',
        'person-gear' => 'user-gear',
        'person-heart' => 'hand-heart',
        'person-lines' => 'user-list',
        'person-plus' => 'user-plus',
        'person-vcard' => 'identification-card',
        'person-x' => 'user-minus',
        'pie-chart' => 'chart-pie-slice',
        'pin-map' => 'map-trifold',
        'plus-circle' => 'plus-circle',
        'plus-lg' => 'plus',
        'qr-code' => 'qr-code',
        'qr-code-scan' => 'scan',
        'question-circle' => 'question',
        'rocket-takeoff' => 'rocket-launch',
        'search' => 'magnifying-glass',
        'send' => 'paper-plane-tilt',
        'send-check' => 'paper-plane-right',
        'share' => 'share-network',
        'shield' => 'shield',
        'shield-check' => 'shield-check',
        'shield-lock' => 'lock-key',
        'shield-x' => 'shield-warning',
        'signpost-split' => 'signpost',
        'slash-circle' => 'prohibit',
        'telephone' => 'phone',
        'thermometer-snow' => 'thermometer-cold',
        'trash' => 'trash',
        'trash3' => 'trash',
        'universal-access-circle' => 'person-arms-spread',
        'unlock' => 'lock-open',
        'upc-scan' => 'barcode',
        'x' => 'x',
        'x-circle' => 'x-circle',
        'x-lg' => 'x',
        'x-octagon' => 'x-circle',
    ];

    /**
     * The only icons drawn filled: ones that mark a state (done, rejected, a warning, verified).
     * Everything else is the regular outline, so the set looks even.
     */
    public const STATE_FILL = ['check-circle', 'x-circle', 'warning', 'warning-circle', 'warning-octagon', 'seal-check'];

    /**
     * "droplet-fill", "bi-x-circle-fill" or "drop" => "ph ph-drop" / "ph-fill ph-x-circle".
     * A "-fill" name stays filled only when it is a state icon (STATE_FILL).
     */
    public static function classes(string $name): string
    {
        $name = preg_replace('/^bi-/', '', trim($name));
        $fill = str_ends_with($name, '-fill');
        $base = $fill ? substr($name, 0, -5) : $name;
        $icon = self::FROM_BOOTSTRAP[$base] ?? $base;

        return ($fill && in_array($icon, self::STATE_FILL, true) ? 'ph-fill' : 'ph').' ph-'.$icon;
    }
}
