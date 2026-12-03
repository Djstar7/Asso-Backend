@extends('admin.layouts.app')

@section('content')
@php
    $statusLabels = [
        'live' => ['En cours', 'bg-green-500/20 text-green-300 border-green-500/50'],
        'scheduled' => ['Programmée', 'bg-blue-500/20 text-blue-300 border-blue-500/50'],
        'processing' => ['Vidéo en préparation', 'bg-yellow-500/20 text-yellow-300 border-yellow-500/50'],
        'target_unavailable' => ['Destination indisponible', 'bg-red-500/20 text-red-300 border-red-500/50'],
        'ended' => ['Terminée', 'bg-gray-500/20 text-gray-400 border-gray-500/50'],
        'inactive' => ['Désactivée', 'bg-gray-500/20 text-gray-400 border-gray-500/50'],
    ];
    $selectClass = 'px-3 py-2 bg-dark-50 border border-dark-300 rounded-lg text-white text-sm';
@endphp
<div class="p-6">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Publicités</h1>
            <p class="text-gray-400">Affiches et vidéos promo de l’accueil et de la rubrique Immobilier</p>
        </div>
        <a href="{{ route('admin.banners.create') }}"
           class="px-4 py-2 bg-gradient-to-r from-primary-500 to-primary-600 text-white rounded-lg hover:shadow-lg transition-all">
            <i class="fas fa-plus mr-2"></i>Nouvelle publicité
        </a>
    </div>


    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <select name="placement" class="{{ $selectClass }}" onchange="this.form.submit()">
            <option value="">Tous les emplacements</option>
            @foreach (\App\Models\Banner::PLACEMENTS as $value => $label)
                <option value="{{ $value }}" @selected(request('placement') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="status" class="{{ $selectClass }}" onchange="this.form.submit()">
            <option value="">Tous les statuts</option>
            @foreach (['live' => 'En cours', 'scheduled' => 'Programmées', 'ended' => 'Terminées', 'inactive' => 'Désactivées'] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </form>

    <div class="bg-dark-100 rounded-xl shadow-lg border border-dark-200">
        @if ($banners->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-dark-200">
                    <thead class="bg-dark-50">
                        <tr>
                            @foreach (['Aperçu', 'Publicité', 'Emplacement', 'Période', 'Statut', 'Résultats', ''] as $head)
                                <th class="px-4 py-3 text-left text-xs font-semibold text-white uppercase tracking-wider">{{ $head }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dark-200">
                        @foreach ($banners as $banner)
                            @php
                                $thumb = $banner->image_url ?? ($banner->video?->poster_path ? route('admin.product-videos.media', [$banner->video, 'poster']) : null);
                                [$statusLabel, $statusClass] = $statusLabels[$banner->campaignStatus()];
                            @endphp
                            <tr class="hover:bg-dark-50 transition-colors">
                                <td class="px-4 py-4">
                                    <div class="relative h-16 w-28 rounded-lg overflow-hidden bg-dark-200 flex items-center justify-center">
                                        @if ($thumb)
                                            <img src="{{ $thumb }}" alt="" class="w-full h-full object-cover">
                                        @else
                                            <i class="fas fa-film text-gray-500"></i>
                                        @endif
                                        @if ($banner->isVideo())
                                            <span class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded bg-black/70 text-white text-[10px]"><i class="fas fa-play mr-1"></i>Vidéo</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-sm">
                                    <div class="font-medium {{ $banner->title ? 'text-white' : 'text-gray-500 italic' }}">{{ $banner->title ?: 'Sans titre' }}</div>
                                    <div class="text-xs text-gray-400 mt-1">
                                        <i class="fas fa-hand-pointer mr-1"></i>{{ \App\Models\Banner::TARGETS[$banner->target_type] ?? 'Aucune' }}
                                        @if ($banner->target_id) #{{ $banner->target_id }} @endif
                                    </div>
                                </td>
                                <td class="px-4 py-4 text-sm text-gray-300">
                                    {{ \App\Models\Banner::PLACEMENTS[$banner->placement] ?? $banner->placement }}
                                    @if ($banner->show_popup)
                                        <div class="mt-1"><span class="px-2 py-0.5 text-xs rounded-full bg-primary-500/20 text-primary-300">+ pop-up</span></div>
                                    @endif
                                    <div class="text-xs text-gray-500 mt-1">Ordre {{ $banner->position }}</div>
                                </td>
                                <td class="px-4 py-4 text-xs text-gray-300 whitespace-nowrap">
                                    <div>Du {{ $banner->starts_at?->format('d/m/Y H:i') ?? 'dès la création' }}</div>
                                    <div>Au {{ $banner->ends_at?->format('d/m/Y H:i') ?? 'sans fin' }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <form action="{{ route('admin.banners.toggle-status', $banner) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" title="{{ $banner->is_active ? 'Désactiver' : 'Activer' }}"
                                                class="px-3 py-1 text-xs font-semibold rounded-full border {{ $statusClass }}">
                                            {{ $statusLabel }}
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-4 text-xs text-gray-300 whitespace-nowrap">
                                    <div><i class="fas fa-eye mr-1 text-gray-500"></i>{{ number_format($banner->impressions_count, 0, ',', ' ') }} vues</div>
                                    <div><i class="fas fa-hand-pointer mr-1 text-gray-500"></i>{{ number_format($banner->clicks_count, 0, ',', ' ') }} touchers</div>
                                    @if ($banner->clickRate() !== null)
                                        <div class="text-primary-300">{{ number_format($banner->clickRate(), 1, ',', ' ') }} % de clic</div>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('admin.banners.edit', $banner) }}" title="Modifier"
                                           class="px-3 py-1.5 bg-gradient-to-r from-primary-500 to-primary-600 text-white rounded-lg">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('admin.banners.destroy', $banner) }}" method="POST"
                                              data-confirm="Supprimer cette publicité ? Son image et sa vidéo seront effacées.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Supprimer" class="px-3 py-1.5 bg-red-600 text-white rounded-lg hover:bg-red-700">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-dark-200">{{ $banners->withQueryString()->links() }}</div>
        @else
            <div class="text-center py-12 text-gray-400">
                <i class="fas fa-bullhorn text-6xl text-gray-600 mb-4"></i>
                <p class="text-lg">Aucune publicité</p>
                <p class="text-sm mt-2">Créez une affiche ou une vidéo promo pour l’accueil ou l’Immobilier</p>
            </div>
        @endif
    </div>
</div>
@endsection
