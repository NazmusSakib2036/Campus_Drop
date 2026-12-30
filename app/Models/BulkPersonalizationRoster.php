<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BulkPersonalizationRoster extends Model
{
    public const VALID_SIZES = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'];

    protected $fillable = [
        'order_id',
        'order_item_id',
        'user_id',
        'product_id',
        'title',
        'color',
        'print_width_in',
        'print_height_in',
        'design_json',
        'artwork_preview',
        'rows_json',
        'size_breakdown_json',
        'total_quantity',
        'warning_count',
    ];

    protected function casts(): array
    {
        return [
            'rows_json' => 'array',
            'size_breakdown_json' => 'array',
            'print_width_in' => 'float',
            'print_height_in' => 'float',
            'total_quantity' => 'integer',
            'warning_count' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Validate and normalize roster rows on server-side.
     * Leading zeros on numbers (e.g. "07") are strictly preserved as strings.
     */
    public static function validateRows(array $rawRows): array
    {
        $clean = [];
        $errors = [];
        $warnings = [];
        $sizeCounts = array_fill_keys(self::VALID_SIZES, 0);
        $seenNumbers = [];

        foreach ($rawRows as $idx => $row) {
            $rowNum = $idx + 1;
            $sl = trim((string) ($row['sl'] ?? $rowNum));
            if ($sl === '') {
                $sl = (string) $rowNum;
            }
            $name = trim((string) ($row['name'] ?? ''));
            // Preserve leading zeros strictly as string
            $number = trim((string) ($row['number'] ?? ''));
            $sizeRaw = strtoupper(trim((string) ($row['size'] ?? '')));

            if ($name === '') {
                $errors[] = "Row {$rowNum} (SL {$sl}): Name is required.";
            }
            if (!in_array($sizeRaw, self::VALID_SIZES, true)) {
                $errors[] = "Row {$rowNum} (SL {$sl}): Invalid size '{$sizeRaw}'. Allowed: " . implode(', ', self::VALID_SIZES) . '.';
            } else {
                $sizeCounts[$sizeRaw]++;
            }

            if ($number !== '') {
                if (isset($seenNumbers[$number])) {
                    $warnings[] = "Duplicate number '{$number}' on rows " . implode(', ', array_merge($seenNumbers[$number], [$rowNum])) . '.';
                }
                $seenNumbers[$number][] = $rowNum;
            }

            $clean[] = [
                'sl' => $sl,
                'name' => $name,
                'number' => $number,
                'size' => $sizeRaw,
            ];
        }

        // Remove zero-count sizes for clean summary display
        $nonZeroSizes = array_filter($sizeCounts, fn ($c) => $c > 0);

        return [
            'rows' => $clean,
            'errors' => $errors,
            'warnings' => array_values(array_unique($warnings)),
            'size_breakdown' => $nonZeroSizes,
            'total_quantity' => count($clean),
        ];
    }
}
