<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    /**
     * Statuts de paiement (colonne enum `payment_status`). Transitions autorisées :
     *   pending → paid | failed
     *   paid    → refunded (annulation/refus d'une commande déjà encaissée)
     * Aucun retour arrière : un statut final (failed, refunded) ne change plus.
     */
    public const PAYMENT_PENDING = 'pending';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_FAILED = 'failed';

    public const PAYMENT_REFUNDED = 'refunded';

    /** Plan de paiement : unique (classique) ou acompte + solde après vérification ASSO. */
    public const PLAN_FULL = 'full';

    public const PLAN_DEPOSIT = 'deposit';

    /** Solde d'une commande avec acompte : bloqué tant que la vérification n'est pas validée. */
    public const BALANCE_LOCKED = 'locked';

    public const BALANCE_UNLOCKED = 'unlocked';

    public const BALANCE_PAID = 'paid';

    public const BALANCE_CANCELLED = 'cancelled';

    /** Vérification conjointe client + employé ASSO, à la présentation du produit. */
    public const VERIFICATION_PENDING = 'pending';

    public const VERIFICATION_TO_CONTACT = 'to_contact';

    public const VERIFICATION_CONTACTED = 'contacted';

    public const VERIFICATION_VERIFIED = 'verified';

    public const VERIFICATION_ISSUE = 'issue';

    /**
     * Part vendeur : bloquée sur son Wallet dès le règlement, débloquée à la fin de la
     * fenêtre de contrôle (client conforme, 48 h sans action, réclamation non fondée).
     */
    public const VENDOR_FUNDS_HELD = 'held';

    public const VENDOR_FUNDS_RELEASED = 'released';

    /** Fenêtre de contrôle du client après la livraison. */
    public const CONTROL_WINDOW_HOURS = 48;

    /** Rails encaissés hors solde wallet (Mobile Money / carte). */
    public const DIRECT_PAYMENT_METHODS = ['kpay_direct', 'paypal_direct', 'stripe_direct'];

    protected $fillable = [
        'order_number', 'user_id', 'status', 'subtotal', 'delivery_fee', 'import_shipping_fee', 'import_freight_margin', 'base_delivery_price', 'delivery_commission', 'free_delivery', 'free_delivery_amount', 'total',
        'sale_commission_rate', 'sale_commission', 'vendor_net_amount', 'settled_at', 'refunded_at',
        'is_wholesale', 'has_local_products', 'import_country_code', 'shipping_mode', 'shipping_option_id',
        'delivery_address',
        'delivery_address_details',
        'customer_phone', 'recipient_name', 'delivery_postal_code',
        'delivery_latitude',
        'delivery_longitude',
        'tracking_number', 'confirmation_code',
        'delivery_person_id', 'delivery_company_id', 'delivery_zone_id',
        'delivery_mode', 'delivery_route_id', 'delivery_city_grid_id', 'delivery_vehicle', 'shipping_weight_kg', 'delivery_vat_amount', 'delivery_breakdown',
        'carrier_tracking_number', 'tracking_status', 'carrier_courier_requested_at', 'carrier_handover_code',
        'collection_agency_id', 'collection_completed_at', 'delivery_agency_id', 'pickup_agency_snapshot', 'agency_collected_at', 'agency_collected_by',
        'payment_method', 'payment_reference', 'payment_currency', 'payment_amount', 'payment_status',
        'payment_plan', 'deposit_amount', 'balance_amount', 'balance_status',
        'balance_payment_method', 'balance_payment_reference', 'balance_payment_currency', 'balance_payment_amount',
        'balance_unlocked_at', 'balance_paid_at',
        'verification_status', 'verified_by', 'verified_at', 'verification_note',
        'deposit_refund_amount', 'deposit_vendor_amount',
        'notes', 'cancel_reason',
        'confirmed_at', 'shipped_at', 'delivered_at', 'cancelled_at',
        'confirmed_by_client_at', 'confirmed_by_deliverer_at', 'rated_at',
        'vendor_funds_status', 'vendor_funds_holder_id', 'vendor_funds_held_amount',
        'vendor_funds_released_at', 'conformity_confirmed_at', 'auto_validate_at',
    ];

    protected $casts = [
        'carrier_courier_requested_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'import_shipping_fee' => 'decimal:2',
        'base_delivery_price' => 'decimal:2',
        'delivery_commission' => 'decimal:2',
        'free_delivery' => 'boolean',
        'has_local_products' => 'boolean',
        'free_delivery_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'sale_commission_rate' => 'decimal:2',
        'sale_commission' => 'decimal:2',
        'vendor_net_amount' => 'decimal:2',
        'settled_at' => 'datetime',
        'refunded_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'shipped_at' => 'datetime',
        'delivered_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'confirmed_by_client_at' => 'datetime',
        'confirmed_by_deliverer_at' => 'datetime',
        'rated_at' => 'datetime',
        'shipping_weight_kg' => 'float',
        'delivery_vat_amount' => 'decimal:2',
        'delivery_breakdown' => 'array',
        'pickup_agency_snapshot' => 'array',
        'agency_collected_at' => 'datetime',
        'deposit_amount' => 'decimal:2',
        'balance_amount' => 'decimal:2',
        'balance_payment_amount' => 'decimal:2',
        'balance_unlocked_at' => 'datetime',
        'balance_paid_at' => 'datetime',
        'verified_at' => 'datetime',
        'deposit_refund_amount' => 'decimal:2',
        'deposit_vendor_amount' => 'decimal:2',
        'vendor_funds_held_amount' => 'decimal:2',
        'vendor_funds_released_at' => 'datetime',
        'collection_completed_at' => 'datetime',
        'conformity_confirmed_at' => 'datetime',
        'auto_validate_at' => 'datetime',
    ];

    /** local = livreur ASSO à domicile (code de confirmation) ; carrier = SOLEX, DHL, FedEx… */
    public const DELIVERY_LOCAL = 'local';

    public const DELIVERY_CARRIER = 'carrier';

    protected $hidden = ['carrier_handover_code'];

    public function collectionAgency()
    {
        return $this->belongsTo(DeliveryAgency::class, 'collection_agency_id');
    }

    public function scopeOfferedToCourier($query, User $user)
    {
        $syncs = DelivererCodeSync::where('user_id', $user->id)->active()->where('is_online', true)->get();

        return $query->where(fn ($q) => $q
            ->where(fn ($normal) => $normal->whereNull('collection_agency_id')->whereIn('delivery_company_id', $syncs->pluck('company_id')))
            ->orWhere(fn ($collection) => $collection->whereIn('collection_agency_id', $syncs->pluck('delivery_agency_id')->filter())
                ->whereHas('collectionAgency', fn ($agency) => $agency->where('is_active', true)->whereHas('company', fn ($company) => $company->where('is_active', true)))));
    }

    public function scopeCourierVisible($query)
    {
        return $query->where(fn ($q) => $q->where('delivery_mode', self::DELIVERY_LOCAL)
            ->orWhere(fn ($carrier) => $carrier->where('delivery_mode', self::DELIVERY_CARRIER)->whereNotNull('carrier_courier_requested_at')));
    }

    /**
     * Exclut les commandes dont le colis fournisseur (CJ…) n'est pas encore
     * arrivé à l'entrepôt de Douala : aucun livreur ne peut les prendre avant.
     */
    public function scopeNotAwaitingSupplier($query)
    {
        return $query->whereNotExists(fn ($q) => $q->selectRaw('1')->from('supplier_orders')
            ->whereColumn('supplier_orders.order_id', 'orders.id')
            ->whereIn('supplier_orders.status', \App\Models\SupplierOrder::RECEIVABLE));
    }

    /** Commande fournisseur pas encore payée : la commande se valide depuis Fournisseurs > Commandes CJ. */
    public function awaitsSupplierValidation(): bool
    {
        return \App\Models\SupplierOrder::where('order_id', $this->id)
            ->whereIn('status', \App\Models\SupplierOrder::UNPAID)->exists();
    }

    public function scopeAwaitingCourier($query)
    {
        return $query->where(fn ($q) => $q->where(fn ($local) => $local->where('delivery_mode', self::DELIVERY_LOCAL)->whereIn('status', ['confirmed', 'preparing'])->notAwaitingSupplier())
            ->orWhere(fn ($carrier) => $carrier->where('delivery_mode', self::DELIVERY_CARRIER)
                ->whereNotNull('carrier_courier_requested_at')->whereNull('delivery_person_id')
                ->whereHas('deliveryCompany', fn ($company) => $company->where('is_active', true))
                ->where('payment_status', self::PAYMENT_PAID)->where('status', 'shipped')
                ->whereIn('tracking_status', \App\Services\CarrierCourierService::OPEN_STEPS)));
    }

    public function isInternationalExport(): bool
    {
        return (bool) ($this->delivery_breakdown['international_export'] ?? false);
    }

    public function isCarrierDelivery(): bool
    {
        return $this->delivery_mode === self::DELIVERY_CARRIER;
    }

    public function isAgencyPickup(): bool
    {
        if (! $this->isCarrierDelivery() || $this->hasLastMileDelivery()) {
            return false;
        }

        return ($this->delivery_breakdown['delivery_option'] ?? null) === 'agency_pickup'
            || (! isset($this->delivery_breakdown['delivery_option'])
                && ($this->delivery_breakdown['service_mode'] ?? $this->deliveryCompany?->service_mode) === DelivererCompany::MODE_AGENCY);
    }

    public function deliveryAgency(): BelongsTo
    {
        return $this->belongsTo(DeliveryAgency::class);
    }

    public function canConfirmReception(): bool
    {
        return $this->isCarrierDelivery() && $this->status === 'delivered'
            && ! $this->confirmed_by_client_at && $this->payment_status === self::PAYMENT_PAID
            && $this->canBeHandedOver();
    }

    /**
     * Transporteur + livraison à domicile depuis l'agence d'arrivée (ex. SOLEX) : le
     * devis comprend un dernier kilomètre. Son suivi reste renseigné par ASSO.
     */
    /** Commande trop lourde pour SOLEX : le client la récupère à l'entrepôt de Douala. */
    public function isWarehousePickup(): bool
    {
        return ($this->delivery_breakdown['delivery_option'] ?? null) === 'warehouse_pickup';
    }

    public function hasLastMileDelivery(): bool
    {
        return $this->isCarrierDelivery()
            && ($this->delivery_breakdown['delivery_option'] ?? null) !== 'agency_pickup'
            && ($this->delivery_zone_id !== null || $this->delivery_city_grid_id !== null);
    }

    /**
     * Import en gros livré dans Douala : SOLEX part de l'entrepôt ASSO, sans trajet
     * interurbain. Ailleurs au Cameroun, le colis passe d'abord par un trajet SOLEX.
     */
    public function leavesFromImportHub(): bool
    {
        return $this->is_wholesale && $this->delivery_route_id === null;
    }

    protected static function boot()
    {
        parent::boot();

        // Commissions des chefs de rubrique : règlement, déblocage de la part
        // vendeur, remboursement ou annulation (rattrapé aussi par division:sync-commissions).
        static::updated(function (Order $order) {
            if ($order->wasChanged(['settled_at', 'vendor_funds_status', 'refunded_at', 'payment_status', 'status'])) {
                \App\Services\DivisionCommissionService::syncOrderAfterCommit($order->id);
            }
        });

        static::creating(function ($order) {
            if (empty($order->order_number)) {
                $order->order_number = 'CMD'.str_pad(random_int(1, 999999), 6, '0', STR_PAD_LEFT);
            }
            if (empty($order->tracking_number)) {
                $order->tracking_number = 'TRK'.strtoupper(substr(md5(uniqid()), 0, 10));
            }
            if (empty($order->confirmation_code)) {
                $order->confirmation_code = static::generateConfirmationCode();
            }
        });
    }

    /**
     * Générer un code secret de confirmation à 6 chiffres
     */
    public static function generateConfirmationCode(): string
    {
        return str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Vérifier si la livraison est confirmée par les deux parties
     */
    public function isDeliveryFullyConfirmed(): bool
    {
        return $this->confirmed_by_client_at !== null && $this->confirmed_by_deliverer_at !== null;
    }

    /** Payée hors solde wallet (Mobile Money / carte) ? */
    public function isDirectPayment(): bool
    {
        return in_array($this->payment_method, self::DIRECT_PAYMENT_METHODS, true);
    }

    /**
     * Prix de la course tel qu'affiché à l'acheteur, qu'il l'ait payé ou que le
     * vendeur l'offre (livraison gratuite) : c'est ce que voit le livreur.
     */
    public function deliveryPriceShown(): float
    {
        return (float) $this->delivery_fee + (float) $this->free_delivery_amount;
    }

    /**
     * Payée par carte (Stripe), acompte ou solde ? En cas de litige, ASSO peut alors
     * virer le remboursement (ou la part du vendeur) sur l'IBAN Stripe Connect.
     */
    public function isPaidByCard(): bool
    {
        return $this->payment_method === 'stripe_direct' || $this->balance_payment_method === 'stripe_direct';
    }

    /** Payée depuis le solde Wallet ASSO (fonds bloqués en escrow à la création) ? */
    public function isWalletPayment(): bool
    {
        return str_starts_with((string) $this->payment_method, 'wallet_');
    }

    /** Commande avec acompte (solde payé après livraison et vérification ASSO) ? */
    public function isDepositOrder(): bool
    {
        return $this->payment_plan === self::PLAN_DEPOSIT;
    }

    /** Remise finale possible ? Une commande avec acompte exige le solde payé. */
    public function canBeHandedOver(): bool
    {
        return ! $this->isDepositOrder() || $this->balance_status === self::BALANCE_PAID;
    }

    /** Montant attendu au premier paiement : l'acompte, ou le total d'une commande classique. */
    public function upfrontAmount(): float
    {
        return $this->isDepositOrder() ? (float) $this->deposit_amount : (float) $this->total;
    }

    /**
     * Montant encaissé auprès de l'acheteur, ventilé par rail : wallet (fonds bloqués
     * en escrow) et direct (Mobile Money / carte, sur le compte marchand ASSO).
     *
     * @return array{wallet: float, direct: float}
     */
    /**
     * Part de l'encaissement payée par carte (Stripe), entre 0 et 1. La part vendeur
     * libérée en hérite : elle se vire alors automatiquement vers un IBAN Stripe.
     */
    public function cardPaidRatio(): float
    {
        $card = 0.0;
        $total = 0.0;

        if ($this->payment_status === self::PAYMENT_PAID) {
            $upfront = $this->upfrontAmount();
            $total += $upfront;
            if ($this->payment_method === 'stripe_direct') {
                $card += $upfront;
            }
        }

        if ($this->isDepositOrder() && $this->balance_status === self::BALANCE_PAID) {
            $balance = (float) $this->balance_amount;
            $total += $balance;
            if (str_contains((string) $this->balance_payment_method, 'stripe')) {
                $card += $balance;
            }
        }

        return $total > 0 ? min(1.0, $card / $total) : 0.0;
    }

    public function collectedAmounts(): array
    {
        $amounts = ['wallet' => 0.0, 'direct' => 0.0];

        if ($this->payment_status === self::PAYMENT_PAID) {
            $rail = $this->isWalletPayment() ? 'wallet' : ($this->isDirectPayment() ? 'direct' : null);
            if ($rail) {
                $amounts[$rail] += $this->upfrontAmount();
            }
        }

        if ($this->isDepositOrder() && $this->balance_status === self::BALANCE_PAID) {
            $rail = str_starts_with((string) $this->balance_payment_method, 'wallet_') ? 'wallet' : 'direct';
            $amounts[$rail] += (float) $this->balance_amount;
        }

        return $amounts;
    }

    // Relations

    /**
     * Prévient chaque vendeur ayant des articles dans la commande.
     */
    public function notifySellers(string $title, string $body, array $data = []): void
    {
        $sellerIds = $this->items()->pluck('seller_id')->filter()->unique();
        foreach (User::whereIn('id', $sellerIds)->get() as $seller) {
            app(\App\Services\FirebaseMessagingService::class)->sendToUser($seller, $title, $body, $data + [
                'order_id' => (string) $this->id,
                'order_number' => (string) $this->order_number,
            ]);
        }
    }

    /**
     * Comme notifySellers, mais chaque vendeur reçoit le titre et le texte dans
     * sa propre langue (clés de traduction + paramètres).
     */
    public function notifySellersTranslated(string $titleKey, string $bodyKey, array $replace = [], array $data = []): void
    {
        $sellerIds = $this->items()->pluck('seller_id')->filter()->unique();
        foreach (User::whereIn('id', $sellerIds)->get() as $seller) {
            app(\App\Services\FirebaseMessagingService::class)->sendToUser(
                $seller,
                $seller->localized($titleKey, $replace),
                $seller->localized($bodyKey, $replace),
                $data + [
                    'order_id' => (string) $this->id,
                    'order_number' => (string) $this->order_number,
                ]
            );
        }
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deliveryPerson(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_person_id');
    }

    public function deliveryCompany(): BelongsTo
    {
        return $this->belongsTo(DelivererCompany::class, 'delivery_company_id');
    }

    public function deliveryZone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class, 'delivery_zone_id');
    }

    public function deliveryRoute(): BelongsTo
    {
        return $this->belongsTo(DeliveryRoute::class, 'delivery_route_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Messages « merci de patienter » envoyés au client depuis le back-office. */
    public function waitNotices(): HasMany
    {
        return $this->hasMany(OrderWaitNotice::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(OrderTrackingEvent::class)->orderBy('occurred_at')->orderBy('id');
    }

    public function rating(): HasOne
    {
        return $this->hasOne(OrderRating::class);
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class);
    }

    /** Livrée, part vendeur encore bloquée et fenêtre de 48 h ouverte : réclamation possible. */
    public function isInControlWindow(): bool
    {
        return $this->status === 'delivered'
            && $this->vendor_funds_status === self::VENDOR_FUNDS_HELD
            && $this->conformity_confirmed_at === null
            && $this->auto_validate_at !== null
            && $this->auto_validate_at->isFuture();
    }

    public function getFormattedTotalAttribute(): string
    {
        return number_format($this->total, 0, ',', ' ').' FCFA';
    }

    /** Ce que touche le vendeur : hors commission ASSO, livraison offerte déduite. */
    public function getFormattedVendorNetAttribute(): string
    {
        return number_format((float) ($this->vendor_net_amount ?? $this->subtotal), 0, ',', ' ').' FCFA';
    }
}
