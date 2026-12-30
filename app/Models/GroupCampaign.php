<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GroupCampaign extends Model
{
    use HasFactory;

    protected $fillable = [
        'club_id',
        'creator_id',
        'product_id',
        'design_id',
        'title',
        'slug',
        'description',
        'target_quantity',
        'current_quantity',
        'min_order_qty',
        'base_price',
        'tier_1_qty',
        'tier_1_price',
        'tier_2_qty',
        'tier_2_price',
        'tier_3_qty',
        'tier_3_price',
        'deadline',
        'status',
        'cover_image',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'tier_1_price' => 'decimal:2',
            'tier_2_price' => 'decimal:2',
            'tier_3_price' => 'decimal:2',
            'deadline' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function design(): BelongsTo
    {
        return $this->belongsTo(Design::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(GroupCampaignMember::class);
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(CampaignCandidate::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(CampaignVote::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(SupplierQuotation::class);
    }

    public function getProgressPercentageAttribute(): int
    {
        if ($this->target_quantity <= 0) return 0;
        return min(100, (int) round(($this->current_quantity / $this->target_quantity) * 100));
    }

    public function getCurrentTierPriceAttribute(): float
    {
        if ($this->current_quantity >= $this->tier_3_qty) {
            return (float) $this->tier_3_price;
        } elseif ($this->current_quantity >= $this->tier_2_qty) {
            return (float) $this->tier_2_price;
        } elseif ($this->current_quantity >= $this->tier_1_qty) {
            return (float) $this->tier_1_price;
        }
        return (float) $this->base_price;
    }

    public function isExpired(): bool
    {
        return $this->deadline ? $this->deadline->isPast() : false;
    }

    /**
     * Resolve a guaranteed valid cover image URL for campaign cards and detail views.
     * Prefers valid uploaded cover_image, then design preview, then photorealistic hero garment render.
     */
    public function getResolvedCoverImageAttribute(): string
    {
        $candidates = [
            $this->attributes['cover_image'] ?? null,
            $this->relationLoaded('design') ? ($this->design?->preview_image ?? null) : null,
        ];

        foreach ($candidates as $path) {
            if (!is_string($path) || trim($path) === '') {
                continue;
            }
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:')) {
                return $path;
            }
            $rel = ltrim((string) parse_url($path, PHP_URL_PATH), '/');
            // Upgrade plain generic flat SVG product thumbnails to photorealistic hero renders
            if (preg_match('#^images/products/(hoodie|tshirt|jersey|cap|tote)\.svg$#i', $rel, $m)) {
                $heroName = strtolower($m[1]) === 'tote' ? 'bag' : strtolower($m[1]);
                if (is_file(public_path("images/hero/{$heroName}.png"))) {
                    return "/images/hero/{$heroName}.png";
                }
            }
            if ($rel !== '' && is_file(public_path($rel))) {
                return '/' . $rel;
            }
        }

        // Map product archetype / slug to real hero studio cutout
        $slugOrType = strtolower((string) (($this->product?->model_type ?? '') . ' ' . ($this->product?->slug ?? '') . ' ' . $this->title));
        $heroFile = match (true) {
            str_contains($slugOrType, 'jersey') => 'jersey.png',
            str_contains($slugOrType, 'tshirt') || str_contains($slugOrType, 'tee') || str_contains($slugOrType, 'shirt') => 'tshirt.png',
            str_contains($slugOrType, 'cap') || str_contains($slugOrType, 'snapback') => 'cap.png',
            str_contains($slugOrType, 'tote') || str_contains($slugOrType, 'bag') => 'bag.png',
            default => 'hoodie.png',
        };

        if (is_file(public_path("images/hero/{$heroFile}"))) {
            return "/images/hero/{$heroFile}";
        }

        return '/images/products/hoodie.svg';
    }
}

