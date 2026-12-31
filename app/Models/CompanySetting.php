<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanySetting extends Model
{
    protected $fillable = [

        'company_name',
        'company_name_kh',
        'owner_name',

        'logo',
        'favicon',

        'address',

        'phone',
        'mobile',

        'email',
        'website',

        'telegram',
        'facebook',

        'tax_number',
        'business_registration',

        'invoice_prefix',
        'purchase_prefix',
        'quotation_prefix',

        'currency',
        'currency_symbol',

        'timezone',

        'invoice_footer',
        'warranty_policy',
        'receipt_note',

        'is_active',

        'updated_by',
    ];

    protected $casts = [

        'is_active' => 'boolean',

    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Helper
    |--------------------------------------------------------------------------
    */

    public static function current(): self
    {
        return static::firstOrCreate(
            ['id' => 1],
            [
                'company_name' => 'My CCTV Shop',
                'invoice_prefix' => 'INV',
                'purchase_prefix' => 'PUR',
                'quotation_prefix' => 'QT',
                'currency' => 'USD',
                'currency_symbol' => '$',
                'timezone' => 'Asia/Phnom_Penh',
                'is_active' => true,
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo) {
            return null;
        }

        return route('storage.file', ['path' => $this->logo]);
    }

    public function getFaviconUrlAttribute(): ?string
    {
        if (! $this->favicon) {
            return null;
        }

        return route('storage.file', ['path' => $this->favicon]);
    }

    /**
     * Real filesystem path, for PDF generation (dompdf) which needs
     * an actual file path rather than a URL. Reads directly from
     * storage/app/public - bypasses the public/storage symlink
     * entirely, so PDFs render correctly even when that symlink is
     * missing or was never created.
     */
    public function getLogoPathAttribute(): ?string
    {
        if (! $this->logo) {
            return null;
        }

        $path = storage_path('app/public/'.$this->logo);

        return file_exists($path) ? $path : null;
    }

    public function getFaviconPathAttribute(): ?string
    {
        if (! $this->favicon) {
            return null;
        }

        $path = storage_path('app/public/'.$this->favicon);

        return file_exists($path) ? $path : null;
    }
}
