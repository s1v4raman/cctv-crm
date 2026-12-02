<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'sku',
        'name',
        'name_key',
        'status',
        'created_by',
        'category',
        'brand',
        'model_no',
        'ean',
        'description',
        'unit',
        'cost_price',
        'unit_price',
        'stock_quantity',
        'track_serial',
        'min_stock_alert',
        'hsn_code',
        'tax_rate',
        'default_warranty_months',
        'is_active',
    ];

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            if (!empty($product->name)) {
                $product->name = self::cleanName($product->name);
                if (empty($product->name_key)) {
                    $baseKey = self::normalizeNameKey($product->name);
                    if ($baseKey === '') {
                        $baseKey = 'product';
                    }
                    $candidate = $baseKey;
                    $counter = 1;
                    while (self::where('name_key', $candidate)->where('id', '!=', $product->id ?? 0)->exists()) {
                        $suffix = $product->sku ? strtolower($product->sku) : ($product->id ?: $counter);
                        $candidate = ($counter === 1) ? "{$baseKey}-{$suffix}" : "{$baseKey}-{$counter}";
                        $counter++;
                    }
                    $product->name_key = $candidate;
                }
            }
        });
    }

    public static function normalizeNameKey(?string $name): string
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', $name ?? '')));
    }

    public static function cleanName(?string $name): string
    {
        return trim(preg_replace('/\s+/', ' ', $name ?? ''));
    }

    /**
     * Determine whether a product or line item represents a non-physical service/labor charge
     * (e.g. Installation and Testing, Service Charge, Worker Charge) rather than physical stock.
     */
    public static function isServiceItem(?self $product = null, ?string $itemName = null, ?string $unit = null): bool
    {
        if ($product !== null) {
            $cat = strtolower(trim((string) $product->category));
            $prodUnit = strtolower(trim((string) $product->unit));
            if (in_array($cat, ['service', 'services', 'labor', 'labour'], true) || in_array($prodUnit, ['job', 'service', 'visit'], true)) {
                return true;
            }
        }

        $cleanUnit = strtolower(trim((string) $unit));
        if (in_array($cleanUnit, ['job', 'service', 'visit'], true)) {
            return true;
        }

        $name = trim((string) ($itemName ?? $product?->name ?? ''));
        if ($name !== '' && preg_match('/\b(installation(?:\s*(?:&|and)\s*testing)?|service\s*charge|installation\s*charge|labour|labor|worker\s*charge|maintenance\s*charge|visit\s*charge|commissioning\s*charge)\b/i', $name)) {
            // Only treat as service when no physical product category is explicitly set, or category is generic/service
            $cat = strtolower(trim((string) ($product?->category ?? '')));
            if ($product === null || $cat === '' || in_array($cat, ['service', 'services', 'other', 'labor', 'labour'], true)) {
                return true;
            }
        }

        return false;
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function creator(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function projectMaterials(): HasMany
    {
        return $this->hasMany(ProjectMaterial::class);
    }

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'stock_quantity' => 'integer',
            'track_serial' => 'boolean',
            'min_stock_alert' => 'integer',
            'default_warranty_months' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function quotationItems(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest();
    }

    public function goodsReceiptSerials(): HasMany
    {
        return $this->hasMany(GoodsReceiptSerial::class);
    }

    public function installedEquipment(): HasMany
    {
        return $this->hasMany(InstalledEquipment::class);
    }

    public function taskConsumptions(): HasMany
    {
        return $this->hasMany(TaskMaterialConsumption::class);
    }

    public function isLowStock(): bool
    {
        return $this->stock_quantity > 0 && $this->stock_quantity <= $this->min_stock_alert;
    }

    public function isOutOfStock(): bool
    {
        return $this->stock_quantity <= 0;
    }

    /**
     * Check whether this product represents a labor, installation, AMC, or service item.
     * Service items do not track physical warehouse inventory and are excluded from Purchase Orders.
     */
    public function isService(): bool
    {
        $cat = strtolower(trim($this->category ?? ''));
        if ($cat === 'service' || str_contains($cat, 'service')) {
            return true;
        }

        $unit = strtolower(trim($this->unit ?? ''));
        if ($unit === 'job' || $unit === 'service') {
            return true;
        }

        $hsn = trim($this->hsn_code ?? '');
        if ($hsn !== '' && str_starts_with($hsn, '99')) {
            return true;
        }

        $name = strtolower($this->name ?? '');
        if (preg_match('/\b(installation|testing|commissioning|labour|labor|service charge|amc service|wiring charges|cabling charges|alignment charges)\b/i', $name)) {
            return true;
        }

        return false;
    }
}
