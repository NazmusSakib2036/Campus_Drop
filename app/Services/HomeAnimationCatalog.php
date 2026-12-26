<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Catalog of Full-Page 3D Atmospheric Homepage Animations controllable from the Admin Panel.
 */
class HomeAnimationCatalog
{
    public static function all(): array
    {
        return [
            [
                'id' => 'snow',
                'name' => '3D Snowflakes',
                'emoji' => '❄️',
                'category' => 'Winter',
                'tagline' => 'Crystalline 6-point snowflakes & soft parallax bokeh motes.',
                'accent' => '#06B6D4',
            ],
            [
                'id' => 'rain',
                'name' => 'Cyber Rain',
                'emoji' => '🌧️',
                'category' => 'Atmospheric',
                'tagline' => 'Diagonal neon-frost rain streaks with multi-depth speed.',
                'accent' => '#38BDF8',
            ],
            [
                'id' => 'sakura',
                'name' => 'Sakura Petals',
                'emoji' => '🌸',
                'category' => 'Nature',
                'tagline' => 'Gentle drifting cherry blossom petals tumbling in a soft breeze.',
                'accent' => '#F472B6',
            ],
            [
                'id' => 'aurora_orbs',
                'name' => 'Aurora Bokeh Orbs',
                'emoji' => '🫧',
                'category' => 'Dreamy',
                'tagline' => 'Large translucent glowing violet, cyan & indigo floating orbs.',
                'accent' => '#8B5CF6',
            ],
            [
                'id' => 'shooting_stars',
                'name' => 'Shooting Stars',
                'emoji' => '🌠',
                'category' => 'Cosmic',
                'tagline' => 'Twinkling constellation dust with streaking diagonal meteors.',
                'accent' => '#6366F1',
            ],
            [
                'id' => 'fireflies',
                'name' => 'Glowing Fireflies',
                'emoji' => '✨',
                'category' => 'Magical',
                'tagline' => 'Warm wandering gold & emerald fireflies that softly pulse.',
                'accent' => '#FACC15',
            ],
            [
                'id' => 'confetti',
                'name' => 'Campus Confetti',
                'emoji' => '🎉',
                'category' => 'Celebration',
                'tagline' => 'Tumbling colorful fest ribbons & celebration drops.',
                'accent' => '#EC4899',
            ],
            [
                'id' => 'autumn_leaves',
                'name' => 'Autumn Leaves',
                'emoji' => '🍁',
                'category' => 'Nature',
                'tagline' => 'Swirling copper, amber & crimson maple leaves drifting down.',
                'accent' => '#F97316',
            ],
            [
                'id' => 'bubbles',
                'name' => 'Soap Bubbles',
                'emoji' => '🔮',
                'category' => 'Dreamy',
                'tagline' => 'Rising iridescent glass bubbles with crisp specular highlights.',
                'accent' => '#22D3EE',
            ],
            [
                'id' => 'matrix_sparks',
                'name' => 'Cyber Data Sparks',
                'emoji' => '⚡',
                'category' => 'Tech',
                'tagline' => 'Sleek vertical digital sparks & falling micro tech streams.',
                'accent' => '#10B981',
            ],
            [
                'id' => 'golden_dust',
                'name' => 'Golden Star Dust',
                'emoji' => '🌟',
                'category' => 'Luxury',
                'tagline' => 'Champagne-gold luxury shimmer particles & soft glints.',
                'accent' => '#F59E0B',
            ],
        ];
    }

    public static function ids(): array
    {
        return array_column(self::all(), 'id');
    }

    public static function currentConfig(): array
    {
        $enabledRaw = Setting::get('home_animation_enabled', '1');
        $enabled = in_array((string) $enabledRaw, ['1', 'true', 'yes', 'on'], true) || $enabledRaw === true;
        $type = (string) Setting::get('home_animation_type', 'snow');
        if ($type !== 'none' && !in_array($type, self::ids(), true)) {
            $type = 'snow';
        }
        $intensity = (string) Setting::get('home_animation_intensity', 'medium');
        if (!in_array($intensity, ['low', 'medium', 'high'], true)) {
            $intensity = 'medium';
        }
        $speed = (string) Setting::get('home_animation_speed', 'normal');
        if (!in_array($speed, ['slow', 'normal', 'fast'], true)) {
            $speed = 'normal';
        }

        return [
            'enabled' => $enabled && $type !== 'none',
            'raw_enabled' => $enabled,
            'type' => $type,
            'intensity' => $intensity,
            'speed' => $speed,
        ];
    }
}
