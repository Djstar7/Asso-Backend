<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Support\LocationFormatter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shop extends Model
{
    use HasTranslations;

    /** Champs traduisibles (voir HasTranslations). */
    protected array $translatable = ['name', 'description'];

    /** Règles des traductions saisies par le vendeur (voir ContentLocale::rules). */
    public const TRANSLATION_RULES = [
        'name' => 'string|max:255',
        'description' => 'string|max:10000',
    ];

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'description',
        'categories',
        'logo',
        'cover',
        'shop_link',
        'address',
        'quarter',
        'city',
        'country',
        'phone',
        'email',
        'latitude',
        'longitude',
        'status',
        'verified_at',
        'verified_by',
        'rejection_reason',
        'rejected_at',
        'rejected_by',
        'is_certified',
        'certified_at',
        'certification_expires_at',
        'certified_by',
        'free_delivery',
    ];

    protected $casts = [
        'categories' => 'array',
        'verified_at' => 'datetime',
        'rejected_at' => 'datetime',
        'is_certified' => 'boolean',
        'free_delivery' => 'boolean',
        'certified_at' => 'datetime',
        'certification_expires_at' => 'datetime',
    ];

    /**
     * Attributes to append to model's array form
     */
    protected static function booted(): void
    {
        // Position ou adresse modifiée : on recalcule le quartier de livraison.
        static::saving(function (Shop $shop) {
            if ($shop->isDirty(['latitude', 'longitude', 'address', 'city'])) {
                // L'ancien quartier ne vaut plus, même quand la nouvelle ville n'a pas de
                // grille : il restait accolé au nouveau lieu (« Essengué, Bafoussam ») sur
                // la boutique, ses produits et le départ des devis de livraison.
                $shop->quarter = null;
                $shop->assignDeliveryQuarter();
            } elseif (blank($shop->quarter)) {
                $shop->assignDeliveryQuarter();
            }
        });
    }

    protected $appends = [
        'logo_url',
        'cover_url',
        'location_label',
    ];

    /**
     * « Quartier, Ville, Pays » (ex. « Akwa-Nord, Douala, Cameroun ») ; ville et pays
     * déduits de l'adresse pour les anciennes boutiques.
     */
    public function getLocationLabelAttribute(): ?string
    {
        $label = LocationFormatter::label($this->city, $this->country, $this->address);

        return $this->quarter && $label && ! str_contains($label, $this->quarter)
            ? "{$this->quarter}, {$label}"
            : ($label ?? $this->quarter);
    }

    /**
     * Quartier de livraison : le quartier géolocalisé le plus proche de la position de la
     * boutique sur sa carte, sinon un quartier cité dans son adresse.
     */
    public function assignDeliveryQuarter(): void
    {
        $city = $this->city ?: LocationFormatter::parse($this->address)[0];
        $grid = \App\Models\DeliveryCityGrid::forCity($city);
        if (! $grid) {
            return;
        }

        $nearest = $grid->nearestQuarter(
            $this->latitude !== null ? (float) $this->latitude : null,
            $this->longitude !== null ? (float) $this->longitude : null,
        );
        if ($nearest) {
            $this->quarter = $nearest['name'];

            return;
        }

        $zone = $grid->zoneFor($this->address);
        if ($zone) {
            foreach (\App\Models\DeliveryCityGrid::quartersOf($grid->zone($zone)) as $quarter) {
                if (str_contains(mb_strtolower((string) $this->address), mb_strtolower($quarter['name']))) {
                    $this->quarter = $quarter['name'];

                    return;
                }
            }
        }
    }

    /**
     * Renseigne ville/pays depuis l'adresse quand le client ne les a pas envoyés.
     */
    public function fillCityCountryFromAddress(): void
    {
        if (blank($this->city) && blank($this->country)) {
            [$this->city, $this->country] = LocationFormatter::parse($this->address);
        }
    }

    /**
     * Get the logo URL attribute
     */
    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo) {
            return null;
        }

        return media_url($this->logo);
    }

    /** Photo de couverture, bandeau de la fiche boutique. */
    public function getCoverUrlAttribute(): ?string
    {
        return $this->cover ? media_url($this->cover) : null;
    }

    /**
     * Photo de profil affichée pour la boutique : son logo, sinon la photo du
     * compte vendeur. Null s'il n'y a ni l'un ni l'autre (icône boutique).
     */
    public function profilePhotoUrl(): ?string
    {
        return $this->logo_url ?? media_url($this->user?->avatar);
    }

    /**
     * Boot method to auto-generate slug
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($shop) {
            if (empty($shop->slug)) {
                $shop->slug = \Str::slug($shop->name).'-'.\Str::random(6);
            }
        });
    }

    /**
     * Get the user that owns the shop
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all products for this shop
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Get all location change requests for this shop
     */
    public function locationRequests(): HasMany
    {
        return $this->hasMany(ShopLocationRequest::class);
    }

    /**
     * Boutique déjà placée sur la carte : son emplacement ne change plus que par
     * une demande validée par l'admin (le premier placement reste libre).
     */
    /** Coordonnées et adresse d'un emplacement réel (0, 0 = position non choisie). */
    public static function isPlaced(mixed $latitude, mixed $longitude, ?string $address): bool
    {
        return is_numeric($latitude) && is_numeric($longitude)
            && ((float) $latitude != 0 || (float) $longitude != 0)
            && trim((string) $address) !== '';
    }

    /** Règle de la latitude : refuse le point (0, 0) envoyé faute de position choisie. */
    public static function placedRule(string $longitudeField): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($longitudeField) {
            if ((float) $value == 0 && (float) request($longitudeField) == 0) {
                $fail(__('shops.location_required'));
            }
        };
    }

    /** Messages de validation de l'emplacement ($prefix : « shop_ » pour l'API). */
    public static function locationMessages(string $prefix = ''): array
    {
        return collect(['address', 'latitude', 'longitude'])
            ->mapWithKeys(fn ($field) => [$prefix.$field.'.required' => __('shops.location_required')])
            ->all();
    }

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null
            && ((float) $this->latitude != 0 || (float) $this->longitude != 0);
    }

    /**
     * Scope a query to only include pending shops (not verified, not rejected)
     */
    public function scopePending($query)
    {
        return $query->whereNull('verified_at')->whereNull('rejected_at');
    }

    /**
     * Scope a query to only include verified shops
     */
    public function scopeVerified($query)
    {
        return $query->whereNotNull('verified_at');
    }

    /**
     * Scope a query to only include rejected shops
     */
    public function scopeRejected($query)
    {
        return $query->whereNotNull('rejected_at');
    }

    /**
     * Check if shop is pending verification
     */
    public function isPending(): bool
    {
        return is_null($this->verified_at) && is_null($this->rejected_at);
    }

    /**
     * Check if shop is verified
     */
    public function isVerified(): bool
    {
        return ! is_null($this->verified_at);
    }

    /** Boutique ouverte au public : la même règle vaut pour sa page et ses produits. */
    public function isPubliclyVisible(): bool
    {
        return $this->status === 'active' && $this->isVerified();
    }

    public function scopePubliclyVisible($query)
    {
        return $query->where('status', 'active')->whereNotNull('verified_at');
    }

    /**
     * Check if shop is rejected
     */
    public function isRejected(): bool
    {
        return ! is_null($this->rejected_at);
    }

    /**
     * Get the verifier who approved the shop
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Get the admin who rejected the shop
     */
    public function rejector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    /**
     * Check if shop is certified
     */
    public function isCertified(): bool
    {
        if (! $this->is_certified) {
            return false;
        }

        // Check if certification has expired
        if ($this->certification_expires_at && $this->certification_expires_at->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Check if certification is expiring soon (within 30 days)
     */
    public function isCertificationExpiringSoon(): bool
    {
        if (! $this->is_certified || ! $this->certification_expires_at) {
            return false;
        }

        return $this->certification_expires_at->diffInDays(now()) <= 30;
    }

    /**
     * Get days until certification expires
     */
    public function daysUntilCertificationExpiry(): ?int
    {
        if (! $this->is_certified || ! $this->certification_expires_at) {
            return null;
        }

        return (int) $this->certification_expires_at->diffInDays(now());
    }

    /**
     * Get the admin who certified the shop
     */
    public function certifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'certified_by');
    }

    /**
     * Scope a query to only include certified shops
     */
    public function scopeCertified($query)
    {
        return $query->where('is_certified', true)
            ->where(function ($q) {
                $q->whereNull('certification_expires_at')
                    ->orWhere('certification_expires_at', '>', now());
            });
    }
}
