<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderWaitNoticeService;
use App\Support\AssoScope;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * « Prévenir le client » depuis une fiche commande. Une route par section
 * (shipments, local-orders…) : la permission de la section s'applique, et la
 * commande doit appartenir à cette section, comme sur sa fiche.
 */
class OrderWaitNoticeController extends Controller
{
    public function store(Request $request, Order $order, OrderWaitNoticeService $notices)
    {
        $section = $request->route()->defaults['section'] ?? null;
        abort_unless($this->belongsToSection($order, $section), 404);

        $validated = $request->validate([
            'template' => ['required', Rule::in(array_keys(OrderWaitNoticeService::TEMPLATES))],
            'note' => ['nullable', 'string', 'max:' . OrderWaitNoticeService::NOTE_MAX],
        ]);

        if (! $order->user) {
            return back()->with('error', "Cette commande n'a pas de client à prévenir.");
        }

        $notices->send($order, $request->user(), $validated['template'], $validated['note'] ?? null);

        return back()->with('success', 'Notification envoyée au client.');
    }

    private function belongsToSection(Order $order, ?string $section): bool
    {
        return match ($section) {
            'shipments' => $order->isCarrierDelivery(),
            'local-orders' => (bool) $order->has_local_products,
            'asso-orders' => AssoScope::shopOrders()->whereKey($order->id)->exists(),
            'wholesale-orders' => (bool) $order->is_wholesale,
            'deposit-orders' => $order->isDepositOrder(),
            default => false,
        };
    }
}
