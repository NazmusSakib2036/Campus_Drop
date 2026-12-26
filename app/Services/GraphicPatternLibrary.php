<?php

namespace App\Services;

/**
 * Seamless All-Over Graphic Pattern Library for the 2D Design Studio,
 * All-Sections Production Sheet, PNG Export, and Adobe Illustrator (.AI) CMYK Generator.
 * Works uniformly across every garment type: Jersey, T-Shirt, Hoodie, Cap, and Tote Bag.
 */
class GraphicPatternLibrary
{
    public static function all(): array
    {
        return [
            [
                'id' => 'leaf_drop_jacquard',
                'name' => 'Leaf Drop Jacquard',
                'category' => 'Jacquard',
                'badge' => 'Featured',
                'width' => 84,
                'height' => 84,
                'svg_body' => '<path d="M12,18 C12,9 24,8 27,18 C30,29 22,36 14,32 C10,29 10,23 12,18 Z" fill="{ACCENT}" opacity="0.46"/>'
                    . '<path d="M46,12 C56,14 60,28 53,37 C46,44 37,37 39,24 C40,18 43,14 46,12 Z" fill="#000000" opacity="0.34"/>'
                    . '<path d="M22,52 C34,50 40,60 32,69 C23,76 13,68 15,59 C16,55 19,53 22,52 Z" fill="{ACCENT}" opacity="0.36"/>'
                    . '<path d="M62,54 C70,48 79,56 75,66 C71,74 60,72 58,63 C57,59 59,56 62,54 Z" fill="#000000" opacity="0.28"/>',
            ],
            [
                'id' => 'brush_jacquard',
                'name' => 'Brush Stroke Jacquard',
                'category' => 'Jacquard',
                'badge' => 'Popular',
                'width' => 80,
                'height' => 80,
                'svg_body' => '<path d="M6,18 Q20,10 34,20 T62,16" fill="none" stroke="{ACCENT}" stroke-width="6" stroke-linecap="round" opacity="0.40"/>'
                    . '<path d="M14,44 Q32,34 48,46 T78,40" fill="none" stroke="#000000" stroke-width="5.5" stroke-linecap="round" opacity="0.32"/>'
                    . '<path d="M-8,68 Q12,58 28,68 T68,66" fill="none" stroke="{ACCENT}" stroke-width="5" stroke-linecap="round" opacity="0.30"/>',
            ],
            [
                'id' => 'petal_cascade',
                'name' => 'Falling Petal Cascade',
                'category' => 'Organic',
                'badge' => '',
                'width' => 76,
                'height' => 76,
                'svg_body' => '<ellipse cx="18" cy="18" rx="11" ry="6" transform="rotate(-28 18 18)" fill="{ACCENT}" opacity="0.44"/>'
                    . '<ellipse cx="56" cy="20" rx="10" ry="5.5" transform="rotate(34 56 20)" fill="#000000" opacity="0.32"/>'
                    . '<ellipse cx="38" cy="50" rx="12" ry="6" transform="rotate(18 38 50)" fill="{ACCENT}" opacity="0.34"/>'
                    . '<ellipse cx="10" cy="64" rx="8" ry="4.5" transform="rotate(-40 10 64)" fill="#000000" opacity="0.26"/>'
                    . '<ellipse cx="68" cy="64" rx="8.5" ry="4.5" transform="rotate(-22 68 64)" fill="{ACCENT}" opacity="0.28"/>',
            ],
            [
                'id' => 'tropical_leaves',
                'name' => 'Botanical Leaf Print',
                'category' => 'Organic',
                'badge' => '',
                'width' => 92,
                'height' => 92,
                'svg_body' => '<path d="M22,42 C10,24 22,8 36,10 C38,24 34,36 22,42 Z" fill="{ACCENT}" opacity="0.36"/>'
                    . '<path d="M22,42 C32,26 42,18 36,10" fill="none" stroke="#000000" stroke-width="1.4" opacity="0.32"/>'
                    . '<path d="M68,80 C52,66 56,46 72,44 C82,56 78,72 68,80 Z" fill="#000000" opacity="0.30"/>'
                    . '<path d="M68,80 C66,64 68,54 72,44" fill="none" stroke="{ACCENT}" stroke-width="1.4" opacity="0.45"/>'
                    . '<path d="M12,78 C6,64 16,56 26,60 C24,70 18,76 12,78 Z" fill="{ACCENT}" opacity="0.28"/>',
            ],
            [
                'id' => 'honeycomb_dot_matrix',
                'name' => 'Honeycomb Dot Matrix',
                'category' => 'Jacquard',
                'badge' => '',
                'width' => 48,
                'height' => 42,
                'svg_body' => '<circle cx="12" cy="10" r="4.8" fill="{ACCENT}" opacity="0.44"/>'
                    . '<circle cx="36" cy="10" r="4.8" fill="#000000" opacity="0.32"/>'
                    . '<circle cx="24" cy="31" r="4.8" fill="{ACCENT}" opacity="0.34"/>'
                    . '<circle cx="0" cy="31" r="4.8" fill="#000000" opacity="0.28"/>'
                    . '<circle cx="48" cy="31" r="4.8" fill="#000000" opacity="0.28"/>',
            ],
            [
                'id' => 'topographic_waves',
                'name' => 'Topographic Contour',
                'category' => 'Organic',
                'badge' => 'New',
                'width' => 96,
                'height' => 96,
                'svg_body' => '<path d="M0,24 Q24,6 48,24 T96,24" fill="none" stroke="{ACCENT}" stroke-width="2" opacity="0.45"/>'
                    . '<path d="M0,44 Q24,26 48,44 T96,44" fill="none" stroke="#000000" stroke-width="1.8" opacity="0.34"/>'
                    . '<path d="M0,64 Q24,46 48,64 T96,64" fill="none" stroke="{ACCENT}" stroke-width="2" opacity="0.38"/>'
                    . '<path d="M0,84 Q24,66 48,84 T96,84" fill="none" stroke="#000000" stroke-width="1.8" opacity="0.28"/>'
                    . '<ellipse cx="48" cy="48" rx="18" ry="11" fill="none" stroke="{ACCENT}" stroke-width="1.6" opacity="0.35"/>',
            ],
            [
                'id' => 'liquid_marble',
                'name' => 'Liquid Marble Veins',
                'category' => 'Organic',
                'badge' => '',
                'width' => 100,
                'height' => 100,
                'svg_body' => '<path d="M0,30 C25,10 35,55 60,35 C80,20 88,52 100,30" fill="none" stroke="{ACCENT}" stroke-width="4.5" opacity="0.34"/>'
                    . '<path d="M0,72 C22,52 44,92 68,68 C84,52 92,76 100,72" fill="none" stroke="#000000" stroke-width="5" opacity="0.28"/>'
                    . '<path d="M10,0 C30,22 20,48 45,62 C68,75 58,92 78,100" fill="none" stroke="{ACCENT}" stroke-width="2.2" opacity="0.40"/>',
            ],
            [
                'id' => 'chevron_weave',
                'name' => 'Kinetic Chevron Weave',
                'category' => 'Athletic',
                'badge' => '',
                'width' => 64,
                'height' => 48,
                'svg_body' => '<polyline points="0,24 16,8 32,24 48,8 64,24" fill="none" stroke="{ACCENT}" stroke-width="6" stroke-linejoin="round" opacity="0.40"/>'
                    . '<polyline points="0,44 16,28 32,44 48,28 64,44" fill="none" stroke="#000000" stroke-width="5.5" stroke-linejoin="round" opacity="0.28"/>',
            ],
            [
                'id' => 'diamond_prism',
                'name' => '3D Diamond Prism',
                'category' => 'Geometric',
                'badge' => 'Popular',
                'width' => 64,
                'height' => 64,
                'svg_body' => '<polygon points="32,4 58,32 32,60 6,32" fill="{ACCENT}" opacity="0.18"/>'
                    . '<polygon points="32,4 58,32 32,32" fill="{ACCENT}" opacity="0.36"/>'
                    . '<polygon points="32,32 58,32 32,60" fill="#000000" opacity="0.28"/>'
                    . '<polygon points="6,32 32,32 32,60" fill="{ACCENT}" opacity="0.14"/>',
            ],
            [
                'id' => 'diagonal_halftone',
                'name' => 'Speed Halftone Fade',
                'category' => 'Athletic',
                'badge' => '',
                'width' => 56,
                'height' => 56,
                'svg_body' => '<circle cx="8" cy="8" r="6" fill="{ACCENT}" opacity="0.46"/>'
                    . '<circle cx="28" cy="8" r="4.6" fill="{ACCENT}" opacity="0.36"/>'
                    . '<circle cx="48" cy="8" r="3.2" fill="#000000" opacity="0.28"/>'
                    . '<circle cx="18" cy="28" r="5" fill="#000000" opacity="0.32"/>'
                    . '<circle cx="38" cy="28" r="3.8" fill="{ACCENT}" opacity="0.38"/>'
                    . '<circle cx="8" cy="48" r="3.2" fill="#000000" opacity="0.26"/>'
                    . '<circle cx="28" cy="48" r="4.4" fill="{ACCENT}" opacity="0.34"/>'
                    . '<circle cx="48" cy="48" r="5.6" fill="#000000" opacity="0.30"/>',
            ],
            [
                'id' => 'geometric_mosaic',
                'name' => 'Triangle Mosaic',
                'category' => 'Geometric',
                'badge' => '',
                'width' => 64,
                'height' => 56,
                'svg_body' => '<polygon points="0,56 32,0 64,56" fill="{ACCENT}" opacity="0.24"/>'
                    . '<polygon points="0,0 32,0 16,28" fill="#000000" opacity="0.26"/>'
                    . '<polygon points="32,0 64,0 48,28" fill="{ACCENT}" opacity="0.38"/>'
                    . '<polygon points="16,28 48,28 32,56" fill="#000000" opacity="0.20"/>',
            ],
            [
                'id' => 'slash_burst',
                'name' => 'Razor Speed Slash',
                'category' => 'Athletic',
                'badge' => '',
                'width' => 72,
                'height' => 72,
                'svg_body' => '<polygon points="6,64 26,8 36,8 16,64" fill="{ACCENT}" opacity="0.44"/>'
                    . '<polygon points="30,68 48,16 55,16 37,68" fill="#000000" opacity="0.32"/>'
                    . '<polygon points="52,60 66,22 72,22 58,60" fill="{ACCENT}" opacity="0.28"/>',
            ],
            [
                'id' => 'tiger_camo_pro',
                'name' => 'Tiger Stripe Camo',
                'category' => 'Athletic',
                'badge' => 'New',
                'width' => 96,
                'height' => 72,
                'svg_body' => '<path d="M0,12 Q18,2 34,14 Q20,18 0,24 Z" fill="{ACCENT}" opacity="0.42"/>'
                    . '<path d="M44,8 Q68,20 96,10 L96,20 Q72,30 40,18 Z" fill="#000000" opacity="0.34"/>'
                    . '<path d="M12,38 Q42,26 68,42 Q40,46 10,48 Z" fill="#000000" opacity="0.30"/>'
                    . '<path d="M56,56 Q78,44 96,58 L96,66 Q76,60 52,66 Z" fill="{ACCENT}" opacity="0.36"/>',
            ],
            [
                'id' => 'digital_glitch',
                'name' => 'Cyber Pixel Glitch',
                'category' => 'Tech',
                'badge' => '',
                'width' => 84,
                'height' => 64,
                'svg_body' => '<rect x="4" y="8" width="28" height="6" rx="1" fill="{ACCENT}" opacity="0.48"/>'
                    . '<rect x="42" y="12" width="18" height="5" rx="1" fill="#000000" opacity="0.36"/>'
                    . '<rect x="18" y="28" width="38" height="7" rx="1" fill="#000000" opacity="0.30"/>'
                    . '<rect x="64" y="28" width="14" height="7" rx="1" fill="{ACCENT}" opacity="0.42"/>'
                    . '<rect x="2" y="48" width="22" height="5" rx="1" fill="#000000" opacity="0.34"/>'
                    . '<rect x="34" y="46" width="42" height="6" rx="1" fill="{ACCENT}" opacity="0.38"/>',
            ],
            [
                'id' => 'electric_bolts',
                'name' => 'Lightning Voltage',
                'category' => 'Athletic',
                'badge' => '',
                'width' => 76,
                'height' => 76,
                'svg_body' => '<polygon points="24,6 10,36 22,36 16,62 38,28 25,28" fill="{ACCENT}" opacity="0.44"/>'
                    . '<polygon points="58,18 46,44 56,44 50,68 70,38 58,38" fill="#000000" opacity="0.30"/>',
            ],
            [
                'id' => 'carbon_crosshatch',
                'name' => 'Carbon Fiber Weave',
                'category' => 'Tech',
                'badge' => '',
                'width' => 36,
                'height' => 36,
                'svg_body' => '<rect x="0" y="0" width="18" height="18" fill="#000000" opacity="0.28"/>'
                    . '<rect x="18" y="18" width="18" height="18" fill="#000000" opacity="0.28"/>'
                    . '<rect x="18" y="0" width="18" height="9" fill="{ACCENT}" opacity="0.24"/>'
                    . '<rect x="0" y="18" width="18" height="9" fill="{ACCENT}" opacity="0.24"/>'
                    . '<line x1="0" y1="0" x2="36" y2="36" stroke="{ACCENT}" stroke-width="0.9" opacity="0.28"/>',
            ],
            [
                'id' => 'wave_crest',
                'name' => 'Ocean Wave Crest',
                'category' => 'Organic',
                'badge' => '',
                'width' => 64,
                'height' => 36,
                'svg_body' => '<path d="M0,36 A32,32 0 0 1 64,36" fill="none" stroke="{ACCENT}" stroke-width="3" opacity="0.44"/>'
                    . '<path d="M10,36 A22,22 0 0 1 54,36" fill="none" stroke="#000000" stroke-width="2.5" opacity="0.30"/>'
                    . '<path d="M20,36 A12,12 0 0 1 44,36" fill="none" stroke="{ACCENT}" stroke-width="2.2" opacity="0.36"/>',
            ],
            [
                'id' => 'varsity_stars',
                'name' => 'Varsity Star Dust',
                'category' => 'Geometric',
                'badge' => '',
                'width' => 72,
                'height' => 72,
                'svg_body' => '<path d="M18,6 L21,15 L30,18 L21,21 L18,30 L15,21 L6,18 L15,15 Z" fill="{ACCENT}" opacity="0.48"/>'
                    . '<path d="M54,38 L56.5,45.5 L64,48 L56.5,50.5 L54,58 L51.5,50.5 L44,48 L51.5,45.5 Z" fill="#000000" opacity="0.34"/>'
                    . '<circle cx="54" cy="14" r="3" fill="{ACCENT}" opacity="0.38"/>'
                    . '<circle cx="18" cy="54" r="2.6" fill="#000000" opacity="0.30"/>',
            ],
            [
                'id' => 'radial_cross',
                'name' => 'Minimal Plus Grid',
                'category' => 'Geometric',
                'badge' => '',
                'width' => 56,
                'height' => 56,
                'svg_body' => '<path d="M14,6 V22 M6,14 H22" stroke="{ACCENT}" stroke-width="3.6" stroke-linecap="round" opacity="0.46"/>'
                    . '<path d="M42,34 V50 M34,42 H50" stroke="#000000" stroke-width="3.4" stroke-linecap="round" opacity="0.34"/>'
                    . '<circle cx="42" cy="14" r="2.2" fill="{ACCENT}" opacity="0.35"/>'
                    . '<circle cx="14" cy="42" r="2.2" fill="#000000" opacity="0.28"/>',
            ],
            [
                'id' => 'soundwave_bars',
                'name' => 'Equalizer Soundwave',
                'category' => 'Tech',
                'badge' => '',
                'width' => 72,
                'height' => 64,
                'svg_body' => '<rect x="4" y="20" width="5" height="24" rx="2.5" fill="{ACCENT}" opacity="0.44"/>'
                    . '<rect x="14" y="10" width="5" height="44" rx="2.5" fill="#000000" opacity="0.32"/>'
                    . '<rect x="24" y="24" width="5" height="16" rx="2.5" fill="{ACCENT}" opacity="0.38"/>'
                    . '<rect x="34" y="6" width="5" height="52" rx="2.5" fill="{ACCENT}" opacity="0.46"/>'
                    . '<rect x="44" y="18" width="5" height="28" rx="2.5" fill="#000000" opacity="0.30"/>'
                    . '<rect x="54" y="12" width="5" height="40" rx="2.5" fill="{ACCENT}" opacity="0.36"/>'
                    . '<rect x="64" y="26" width="5" height="12" rx="2.5" fill="#000000" opacity="0.28"/>',
            ],
        ];
    }

    public static function ids(): array
    {
        return array_column(self::all(), 'id');
    }

    public static function find(?string $id): ?array
    {
        if (!$id) {
            return null;
        }
        foreach (self::all() as $pat) {
            if ($pat['id'] === $id) {
                return $pat;
            }
        }
        return null;
    }

    /**
     * Build SVG <pattern> definitions for a specific accent color, scale, and opacity.
     */
    public static function svgDefs(string $accentColor, string $prefix = 'aiGp', float $scale = 1.0): string
    {
        $scale = max(0.35, min(2.6, $scale));
        $acc = htmlspecialchars($accentColor, ENT_QUOTES, 'UTF-8');
        $out = '';
        foreach (self::all() as $pat) {
            $body = str_replace('{ACCENT}', $acc, $pat['svg_body']);
            $id = $prefix . '_' . $pat['id'];
            $w = $pat['width'];
            $h = $pat['height'];
            $out .= "<pattern id='{$id}' width='{$w}' height='{$h}' patternUnits='userSpaceOnUse' patternTransform='scale({$scale})'>{$body}</pattern>\n";
        }
        return $out;
    }

    public static function svgPatternMarkup(?string $patternId, string $prefix = 'aiGp', float $opacity = 0.85, int $w = 300, int $h = 365): string
    {
        $pat = self::find($patternId);
        if (!$pat) {
            return '';
        }
        $opacity = max(0.05, min(1.0, $opacity));
        $id = $prefix . '_' . $pat['id'];
        return "<rect x='0' y='0' width='{$w}' height='{$h}' fill='url(#{$id})' opacity='{$opacity}'/>";
    }
}
