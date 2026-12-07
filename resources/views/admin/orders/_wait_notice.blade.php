{{--
    « Prévenir le client » : message « merci de patienter » envoyé en notification
    (push + liste des notifications de l'app). $section = shipments, local-orders…
--}}
@php
    $waitNotices = $order->waitNotices()->with('sender:id,first_name,last_name')->latest('id')->get();
    $waitInput = 'w-full px-3 py-2 bg-dark-50 border border-dark-200 rounded-lg text-white focus:border-primary-500 focus:outline-none text-sm';
@endphp
<div class="bg-dark-100 rounded-xl border border-dark-200 p-6 text-sm text-gray-300" id="wait-notice">
    <h2 class="text-lg font-semibold text-white mb-1"><i class="fas fa-bell mr-2 text-primary-400"></i>Prévenir le client</h2>
    <p class="text-xs text-gray-400 mb-4">
        Étape actuelle : <span class="text-white font-medium">{{ \App\Services\OrderWaitNoticeService::currentStepLabel($order) }}</span>.
        Le client reçoit une notification sur son téléphone et dans ses notifications ; en la touchant, il arrive sur ses commandes.
    </p>

    @if($order->user)
        <form method="POST" action="{{ route("admin.{$section}.wait-notice", $order) }}" class="space-y-3"
              onsubmit="this.querySelector('button[type=submit]').disabled = true;">
            @csrf
            <div class="space-y-2">
                @foreach(\App\Services\OrderWaitNoticeService::TEMPLATES as $key => $label)
                    <label class="flex items-start gap-2 cursor-pointer">
                        <input type="radio" name="template" value="{{ $key }}" class="mt-1 accent-primary-500"
                               @checked(old('template', 'preparing') === $key) required>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
                @error('template')<p class="text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1" for="wait_notice_note">Phrase en plus (facultatif)</label>
                <textarea id="wait_notice_note" name="note" rows="2" maxlength="{{ \App\Services\OrderWaitNoticeService::NOTE_MAX }}"
                          class="{{ $waitInput }}" placeholder="Ex. : livraison prévue jeudi.">{{ old('note') }}</textarea>
                @error('note')<p class="text-xs text-red-400 mt-1">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="w-full px-4 py-2 bg-primary-500 hover:bg-primary-600 text-white rounded-lg font-medium">
                <i class="fas fa-paper-plane mr-1"></i>Envoyer au client
            </button>
        </form>
    @else
        <p class="text-gray-400">Cette commande n'a pas de client à prévenir.</p>
    @endif

    @if($waitNotices->isNotEmpty())
        <div class="mt-5 border-t border-dark-200 pt-4">
            <h3 class="text-sm font-semibold text-white mb-2">Déjà envoyés ({{ $waitNotices->count() }})</h3>
            <ul class="space-y-3">
                @foreach($waitNotices as $notice)
                    <li class="text-xs">
                        <div class="text-gray-400">
                            {{ $notice->created_at->format('d/m/Y H:i') }}
                            @if($notice->sender) · {{ trim($notice->sender->first_name . ' ' . $notice->sender->last_name) }} @endif
                        </div>
                        <div class="text-gray-200">{{ $notice->templateLabel() }}</div>
                        @if($notice->note)<div class="text-gray-300 italic">{{ $notice->note }}</div>@endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
