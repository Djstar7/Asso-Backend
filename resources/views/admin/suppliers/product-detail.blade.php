@extends('admin.layouts.app')

@section('content')
<div class="w-full min-h-full p-4 sm:p-6 xl:p-8">
    <a href="{{ route('admin.suppliers.cj.products') }}" class="text-sm text-primary-400 hover:text-primary-300">← Retour aux produits importés</a>
    <h1 class="text-2xl font-bold text-white mt-4">Aperçu du produit CJ</h1>
    <p class="text-gray-400 mb-6">Consultez les données enregistrées à l’import avant de publier la fiche.</p>
    <div class="grid grid-cols-1 gap-4 sm:gap-6 lg:grid-cols-3 items-start">
        <div class="min-w-0 bg-dark-100 rounded-xl border border-dark-200 p-4 sm:p-5">
            @if($row->main_image_url)
                <img src="{{ $row->main_image_url }}" alt="" referrerpolicy="no-referrer" class="w-full max-h-96 aspect-square object-contain rounded mb-4 bg-dark-200">
            @endif
            <h2 class="text-lg text-white font-semibold">{{ $row->name }}</h2>
            <p class="text-sm text-gray-400 mt-2">Référence CJ : {{ $row->external_sku ?? $row->external_id }}</p>
            <p class="text-sm text-gray-400">Statut d’import : {{ $row->statusLabel() }}</p>
            <p class="text-sm text-gray-400">Fiche ASSO : {{ $product ? ($product->status === 'active' ? 'En ligne' : 'Inactive') : 'Non créée' }}</p>
            @if($product)
                <p class="text-sm text-gray-400">Catégorie : {{ $product->category?->name ?? 'Non renseignée' }}@if($product->subcategory) &gt; {{ $product->subcategory->name }}@endif</p>
                <a href="{{ route('admin.products.edit', $product) }}" class="inline-block mt-4 text-primary-400 hover:text-primary-300">Modifier la fiche ASSO #{{ $product->id }} →</a>
            @endif
            @if($row->last_error)<p class="text-sm text-red-300 mt-3">{{ $row->last_error }}</p>@endif
        </div>
        <div class="min-w-0 lg:col-span-2 space-y-4 sm:space-y-6">
            <div class="bg-dark-100 rounded-xl border border-dark-200 p-5">
                <h2 class="text-lg font-semibold text-white mb-4">Coût et prix de vente</h2>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-gray-400">Coût CJ minimum du produit</dt><dd class="text-white">{{ $row->cost_usd !== null ? number_format((float) $row->cost_usd, 2, ',', ' ').' USD' : 'Indisponible' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-gray-400">Transport international estimé</dt><dd class="text-white">{{ $row->freight_usd !== null ? number_format((float) $row->freight_usd, 2, ',', ' ').' USD' : 'Indisponible' }}</dd></div>
                    @if($row->cost_usd !== null && $row->freight_usd !== null)
                        <div class="flex justify-between gap-4 border-t border-dark-200 pt-3"><dt class="text-gray-300">Total indicatif produit + transport</dt><dd class="text-white">{{ number_format((float) $row->cost_usd + (float) $row->freight_usd, 2, ',', ' ') }} USD</dd></div>
                    @endif
                    <div class="flex justify-between gap-4 border-t border-dark-200 pt-3"><dt class="text-white font-semibold">Prix de vente ASSO enregistré</dt><dd class="text-white font-semibold">{{ $product ? number_format((float) $product->price, 0, ',', ' ').' FCFA' : 'Indisponible' }}</dd></div>
                </dl>
                <p class="text-sm text-gray-400 mt-4">À l’import, le prix de chaque déclinaison est calculé ainsi : (coût CJ + transport) × taux USD/FCFA × (1 + marge de change) × (1 + marge ASSO), puis arrondi aux 50 FCFA supérieurs. Le prix de base est le plus bas des prix des déclinaisons.</p>
                <p class="text-sm text-gray-400 mt-2">Réglages actuels : marge ASSO {{ $cj->setting('margin_percent', 0) }} % ; marge de change {{ $cj->setting('fx_buffer_percent', 0) }} %. Le taux et les marges utilisés lors de l’import ne sont pas conservés : ces réglages actuels ne permettent pas forcément de reconstituer le prix enregistré, qui peut aussi avoir été modifié.</p>
                <p class="text-sm text-gray-400 mt-2">La livraison locale jusqu’au client peut s’ajouter à la commande. Le montant final facturé par CJ peut évoluer.</p>
            </div>
            <div class="bg-dark-100 rounded-xl border border-dark-200 p-5">
                <h2 class="text-lg font-semibold text-white mb-3">Transport vers l’entrepôt</h2>
                <p class="text-sm text-gray-300">Ligne CJ : {{ $row->logistic_name ?: 'Indisponible' }} · Délai annoncé : {{ $row->logistic_aging ? $row->logistic_aging.' jours' : 'indisponible' }} · Poids retenu : {{ $row->weight_g ? $row->weight_g.' g' : 'indisponible' }}</p>
                <p class="text-sm text-gray-400 mt-2">CJ calcule ce tarif selon le pays de départ, le pays d’arrivée et la déclinaison la plus lourde. La position GPS précise de l’entrepôt n’entre pas dans ce calcul. La ligne préférée est choisie si disponible, sinon la moins chère.</p>
                @if($row->last_synced_at)<p class="text-xs text-gray-500 mt-2">Dernière synchronisation : {{ $row->last_synced_at->format('d/m/Y H:i') }}</p>@endif
            </div>
            @if($row->variants->isNotEmpty())
                <div class="bg-dark-100 rounded-xl border border-dark-200 p-5 overflow-x-auto">
                    <h2 class="text-lg font-semibold text-white mb-3">Déclinaisons enregistrées</h2>
                    <table class="w-full min-w-[560px] text-sm text-left"><thead class="text-gray-400"><tr><th class="py-2">Déclinaison</th><th>Coût CJ</th><th>Prix calculé à l’import</th><th>Stock CJ</th></tr></thead><tbody class="text-gray-300 divide-y divide-dark-200">
                        @foreach($row->variants as $variant)
                            <tr><td class="py-2 pr-3">{{ collect($variant->attributes ?? [])->map(fn ($value, $key) => $key.': '.$value)->implode(', ') ?: ($variant->external_sku ?: $variant->external_id) }}@if(! $variant->is_active) (inactive)@endif</td><td>{{ $variant->cost_usd !== null ? number_format((float) $variant->cost_usd, 2, ',', ' ').' USD' : '—' }}</td><td>{{ $variant->price_xaf !== null ? number_format((float) $variant->price_xaf, 0, ',', ' ').' FCFA' : '—' }}</td><td>{{ $variant->stock ?? '—' }}</td></tr>
                        @endforeach
                    </tbody></table>
                    <p class="text-xs text-gray-500 mt-3">Coûts, prix et stocks correspondent aux dernières données enregistrées ; ils peuvent avoir changé chez CJ.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
