<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderWaitNotice;
use App\Models\User;

/**
 * « Prévenir le client » : l'admin ou un gestionnaire autorisé demande au client
 * de patienter, depuis la fiche de sa commande. Aucune limite de fréquence :
 * c'est la personne du back-office qui décide quand envoyer.
 */
class OrderWaitNoticeService
{
    /** Messages tout prêts, avec leur libellé dans le back-office. */
    public const TEMPLATES = [
        'preparing' => 'Votre commande est en préparation, merci de patienter un peu.',
        'on_the_way' => 'Votre colis est en route, il arrive bientôt.',
        'carrier_delay' => 'Petit retard chez le transporteur ou en douane, nous suivons votre colis.',
        'awaiting_supplier' => 'Votre commande attend le fournisseur, nous vous tenons informé.',
    ];

    public const NOTE_MAX = 300;

    public function __construct(private FirebaseMessagingService $fcm)
    {
    }

    /** Dernière étape du suivi (code), à défaut le statut de la commande. */
    public static function currentStep(Order $order): ?string
    {
        $event = $order->relationLoaded('trackingEvents')
            ? $order->trackingEvents->last()
            : $order->trackingEvents()->reorder()->latest('occurred_at')->latest('id')->first();

        return $event?->step ?? $order->status;
    }

    /** Libellé de l'étape en cours, pour le back-office. */
    public static function currentStepLabel(Order $order): string
    {
        $step = self::currentStep($order);

        return OrderTrackingService::stepLabel($step, $order) ?? ucfirst((string) $step);
    }

    public function send(Order $order, User $sender, string $template, ?string $note = null): OrderWaitNotice
    {
        abort_unless(isset(self::TEMPLATES[$template]), 422);
        $buyer = $order->user ?? abort(422, 'Commande sans client.');
        $note = trim((string) $note) ?: null;
        $step = self::currentStep($order);

        $notice = OrderWaitNotice::create([
            'order_id' => $order->id,
            'sent_by' => $sender->id,
            'template' => $template,
            'note' => $note,
            'step' => $step,
        ]);

        $result = $this->fcm->sendToUser(
            $buyer,
            $buyer->localized('notifications.order_wait.title', ['order_number' => $order->order_number]),
            $buyer->localized(
                'notifications.order_wait.' . $template . ($note ? '_note' : ''),
                array_filter(['order_number' => $order->order_number, 'note' => $note])
            ),
            [
                // Type déjà connu des apps installées : le toucher ouvre « Mes commandes ».
                'type' => 'order_update',
                'order_id' => (string) $order->id,
                'order_number' => $order->order_number,
                'step' => (string) $step,
                // Clé propre à chaque envoi : deux messages identiques partent tous les deux.
                'notification_key' => 'order_wait:' . $notice->id,
            ]
        );

        if (isset($result['notification_id'])) {
            $notice->update(['notification_id' => $result['notification_id']]);
        }

        return $notice;
    }
}
