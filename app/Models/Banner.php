<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\RealEstate\Cabinet;
use App\Models\RealEstate\Listing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Publicité affichée dans l'app : affiche ou vidéo, à un emplacement donné,
 * pendant une période, avec une destination au toucher.
 *
 * La vidéo réutilise la chaîne des vidéos produits (envoi par morceaux,
 * conversion ffmpeg, affiche, aperçu muet) : c'est une ProductVideo sans
 * produit, rattachée ici par `video_id`.
 */
class Banner extends Model
{
    use HasTranslations;

    public const MEDIA_IMAGE = 'image';

    public const MEDIA_VIDEO = 'video';

    /** Emplacements, avec leur libellé admin. */
    public const PLACEMENTS = [
        'home_carousel' => 'Accueil — carrousel du haut',
        'home_feed' => 'Accueil — bandeau dans le fil',
        'immo_top' => 'Immobilier — haut de la rubrique',
        'immo_feed' => 'Immobilier — bandeau dans la liste',
    ];

    /** Destinations au toucher, avec leur libellé admin. */
    public const TARGETS = [
        'none' => 'Aucune (pub seule)',
        'product' => 'Produit à commander',
        'shop' => 'Boutique',
        'immo_home' => 'Rubrique Immobilier (sa page d’accueil)',
        'diaspo_home' => 'Rubrique Diaspo (sa page d’accueil)',
        'immo_listing' => 'Annonce immobilière précise (terrain, maison, location)',
        'immo_cabinet' => 'Cabinet immobilier',
        'url' => 'Lien web',
    ];

    /** Destinations qui visent une fiche par son identifiant. */
    public const TARGETS_WITH_ID = ['product', 'shop', 'immo_listing', 'immo_cabinet'];

    /** Champs traduisibles (voir HasTranslations). */
    protected array $translatable = ['title', 'description', 'cta_label'];

    protected $fillable = [
        'title',
        'description',
        'image_path',
        'media_type',
        'video_id',
        'placement',
        'show_popup',
        'starts_at',
        'ends_at',
        'link',
        'target_type',
        'target_id',
        'cta_label',
        'position',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'show_popup' => 'boolean',
        'position' => 'integer',
        'target_id' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'impressions_count' => 'integer',
        'clicks_count' => 'integer',
    ];

    /**
     * Fiches d'un type de destination que l'app sait ouvrir : produit
     * commandable (voir Product::openableInApp), boutique ouverte au public,
     * annonce publiée, cabinet non supprimé.
     */
    public static function targetQuery(string $type): ?Builder
    {
        return match ($type) {
            'product' => Product::query()->openableInApp(),
            'shop' => Shop::query()->publiclyVisible(),
            'immo_listing' => Listing::query()->published(),
            'immo_cabinet' => Cabinet::query(),
            default => null,
        };
    }

    /**
     * La destination s'ouvre-t-elle encore dans l'app ? Une pub dont le
     * produit n'est plus commandable (ou l'annonce plus publiée) n'est plus
     * servie : un toucher ne doit jamais mener à une impasse.
     */
    public function targetAvailable(): bool
    {
        if (! in_array($this->target_type, self::TARGETS_WITH_ID, true)) {
            return true;
        }

        return (bool) $this->target_id
            && (bool) self::targetQuery($this->target_type)?->whereKey($this->target_id)->exists();
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(ProductVideo::class, 'video_id');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? media_url($this->image_path) : null;
    }

    public function isVideo(): bool
    {
        return $this->media_type === self::MEDIA_VIDEO;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('position')->orderBy('created_at', 'desc');
    }

    /** Actives et dans leurs dates : ce que l'app affiche maintenant. */
    public function scopeLive(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $now));
    }

    /**
     * État affiché dans l'admin : désactivée, programmée, terminée, en cours.
     * Une pub vidéo pas encore convertie n'est pas servie à l'app.
     */
    public function campaignStatus(): string
    {
        if (! $this->is_active) {
            return 'inactive';
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'scheduled';
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return 'ended';
        }
        if ($this->isVideo() && ! $this->video?->isReady()) {
            return 'processing';
        }
        if (! $this->targetAvailable()) {
            return 'target_unavailable';
        }

        return 'live';
    }

    /** Taux de clic en %, ou null sans vue. */
    public function clickRate(): ?float
    {
        return $this->impressions_count > 0
            ? round($this->clicks_count * 100 / $this->impressions_count, 1)
            : null;
    }

    /**
     * Forme exposée à l'app, ou null si la pub n'est pas affichable
     * (vidéo pas prête et pas d'affiche de repli).
     */
    public function toApi(): ?array
    {
        $video = $this->isVideo() ? $this->video?->toApi() : null;
        $image = $this->image_url ?? $video['poster_url'] ?? null;

        if (! $video && ! $image) {
            return null;
        }

        return [
            'id' => $this->id,
            'title' => $this->title,
            'subtitle' => $this->description,
            'media_type' => $video ? self::MEDIA_VIDEO : self::MEDIA_IMAGE,
            'image' => $image,
            'video' => $video,
            'placement' => $this->placement,
            'show_popup' => $this->show_popup,
            'link' => $this->target_type === 'url' ? $this->link : null,
            'target_type' => $this->target_type ?: 'none',
            'target_id' => in_array($this->target_type, self::TARGETS_WITH_ID, true) ? $this->target_id : null,
            'cta_label' => $this->cta_label,
            'position' => $this->position,
            'ends_at' => $this->ends_at?->toIso8601String(),
        ];
    }

    protected static function booted(): void
    {
        // La vidéo n'appartient qu'à cette pub : elle part avec elle (fichiers compris).
        static::deleting(function (Banner $banner) {
            $banner->video?->delete();
        });
    }
}
