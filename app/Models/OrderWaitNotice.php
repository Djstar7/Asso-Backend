<?php

namespace App\Models;

use App\Services\OrderWaitNoticeService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Message « merci de patienter » envoyé au client d'une commande. */
class OrderWaitNotice extends Model
{
    protected $fillable = ['order_id', 'sent_by', 'template', 'note', 'step', 'notification_id'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function templateLabel(): string
    {
        return OrderWaitNoticeService::TEMPLATES[$this->template] ?? $this->template;
    }
}
