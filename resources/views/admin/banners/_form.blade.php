{{--
    Formulaire commun création / modification d'une publicité.
    $banner : la publicité modifiée, ou null en création.
--}}
@php
    $isEdit = $banner !== null;
    $mediaType = old('media_type', $banner->media_type ?? 'image');
    $targetType = old('target_type', $banner->target_type ?? 'none');
    $placement = old('placement', $banner->placement ?? 'home_carousel');
    // Pop-up activé par défaut sur une nouvelle publicité (choix du propriétaire).
    $showPopup = old('show_popup', $isEdit ? $banner->show_popup : true);
    $isActive = old('is_active', $isEdit ? $banner->is_active : true);
    $fmt = fn ($date) => $date?->format('Y-m-d\TH:i');
    $inputClass = 'w-full px-4 py-3 bg-dark-50 border border-dark-300 rounded-lg text-white placeholder-gray-500 focus:ring-2 focus:ring-primary-500 focus:border-transparent transition-all';
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        {{-- Type de média --}}
        <div class="bg-dark-100 rounded-xl shadow-lg border border-dark-200 p-6">
            <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                <i class="fas fa-photo-video text-primary-500 mr-2"></i>
                Support de la publicité
            </h3>
            <div class="grid grid-cols-2 gap-3">
                @foreach (['image' => ['fa-image', 'Affiche', 'Une image fixe'], 'video' => ['fa-film', 'Vidéo', 'Lue sans le son, bouton pour l’activer']] as $value => [$icon, $label, $hint])
                    <label class="flex items-start gap-3 p-4 rounded-lg border border-dark-300 bg-dark-50 cursor-pointer has-[:checked]:border-primary-500 has-[:checked]:bg-primary-500/10">
                        <input type="radio" name="media_type" value="{{ $value }}" class="mt-1" {{ $mediaType === $value ? 'checked' : '' }} data-media-type>
                        <span>
                            <span class="block text-white font-medium"><i class="fas {{ $icon }} mr-1 text-primary-400"></i>{{ $label }}</span>
                            <span class="block text-xs text-gray-400">{{ $hint }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('media_type') <p class="mt-2 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>

        {{-- Affiche --}}
        <div class="bg-dark-100 rounded-xl shadow-lg border border-dark-200 p-6">
            <h3 class="text-lg font-semibold text-white mb-1 flex items-center">
                <i class="fas fa-image text-primary-500 mr-2"></i>
                <span data-show-for="image">Affiche <span class="text-red-500 ml-1">*</span></span>
                <span data-show-for="video">Image d’attente <span class="ml-2 text-sm text-gray-400 font-normal">(optionnelle)</span></span>
            </h3>
            <p class="text-xs text-gray-400 mb-4" data-show-for="video">
                Affichée pendant le chargement de la vidéo. Sans image, une image tirée de la vidéo est utilisée.
            </p>

            @if ($isEdit && $banner->image_path)
                <div class="mb-4">
                    <p class="text-sm text-gray-400 mb-2">Image actuelle :</p>
                    <img src="{{ $banner->image_url }}" alt="" class="rounded-lg border-2 border-dark-300 max-h-64">
                </div>
            @endif

            <input type="file" name="image" id="image" accept="image/*"
                   class="w-full px-4 py-2 bg-dark-50 border border-dark-300 rounded-lg text-white file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-primary-500 file:text-white hover:file:bg-primary-600 transition-all"
                   onchange="bannerPreviewImage(event)">
            <p class="mt-2 text-xs text-gray-400">
                <i class="fas fa-info-circle mr-1"></i>
                JPEG, PNG, WEBP, GIF · 5 Mo max · format conseillé 1200 × 675 (16/9) ; 1080 × 1350 pour le pop-up
                @if ($isEdit) · laissez vide pour garder l’image actuelle @endif
            </p>
            @error('image') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            <div id="imagePreview" class="mt-4 hidden">
                <img id="preview" class="rounded-lg border-2 border-primary-500 max-h-64" alt="Aperçu">
            </div>
        </div>

        {{-- Vidéo : même envoi par morceaux que les vidéos produits --}}
        <div data-show-for="video">
            @include('admin.products._video', [
                'currentVideo' => $banner?->video,
                'videoTitle' => 'Vidéo de la publicité',
                'videoHint' => 'Lue sans le son dans l’app, avec un bouton pour activer le son. Format paysage 16/9 conseillé pour le carrousel, 60 secondes au plus',
                'videoFrameRatio' => '16 / 9',
            ])
            @error('video_id') <p class="mt-2 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>

        {{-- Textes --}}
        <div class="bg-dark-100 rounded-xl shadow-lg border border-dark-200 p-6">
            <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                <i class="fas fa-align-left text-primary-500 mr-2"></i>
                Textes
            </h3>
            <div class="space-y-4">
                <x-admin.translatable name="title" label="Titre (optionnel)" :model="$banner"
                    placeholder="Ex : Les promos de Noël" help="Affiché sur la publicité" />
                <x-admin.translatable name="description" label="Texte (optionnel)" :model="$banner" type="textarea" :rows="2"
                    placeholder="Ex : Jusqu’à -30 % sur une sélection de boutiques" />
                <x-admin.translatable name="cta_label" label="Texte du bouton (optionnel)" :model="$banner"
                    placeholder="Ex : Voir l’offre" help="Par défaut : « Découvrir »" />
            </div>
        </div>

        {{-- Destination --}}
        <div class="bg-dark-100 rounded-xl shadow-lg border border-dark-200 p-6"
             id="target_picker" data-search-url="{{ route('admin.banners.targets') }}">
            <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                <i class="fas fa-hand-pointer text-primary-500 mr-2"></i>
                Au toucher, ouvrir
            </h3>
            <p class="text-xs text-gray-400 -mt-2 mb-4">
                Choisissez ce que la pub met en avant : au toucher, l’app ouvre directement le produit (le client peut le commander),
                l’annonce (terrain, maison…), la page Immobilier ou la page Diaspo. Seuls les produits commandables et les annonces publiées sont proposés ;
                si la fiche n’est plus disponible, la pub est masquée automatiquement.
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="target_type" class="block text-sm font-medium text-gray-300 mb-2">Destination</label>
                    <select name="target_type" id="target_type" class="{{ $inputClass }}">
                        @foreach (\App\Models\Banner::TARGETS as $value => $label)
                            <option value="{{ $value }}" @selected($targetType === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('target_type') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <div data-target-for="id" class="relative">
                    <label for="target_search" class="block text-sm font-medium text-gray-300 mb-2">Rechercher</label>
                    <input type="hidden" name="target_id" id="target_id" value="{{ old('target_id', $banner->target_id ?? '') }}">
                    <input type="text" id="target_search" autocomplete="off" class="{{ $inputClass }}"
                           value="{{ old('target_label', $targetLabel ?? '') }}" placeholder="Nom ou numéro">
                    <input type="hidden" name="target_label" id="target_label" value="{{ old('target_label', $targetLabel ?? '') }}">
                    <div id="target_results" class="hidden absolute z-20 mt-1 w-full max-h-64 overflow-y-auto rounded-lg border border-dark-300 bg-dark-100 shadow-xl"></div>
                    @error('target_id') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <div data-target-for="url">
                    <label for="link" class="block text-sm font-medium text-gray-300 mb-2">Lien web</label>
                    <input type="url" name="link" id="link" value="{{ old('link', $banner->link ?? '') }}" class="{{ $inputClass }}" placeholder="https://…">
                    @error('link') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>
    </div>

    <div class="lg:col-span-1 space-y-6">
        {{-- Diffusion --}}
        <div class="bg-dark-100 rounded-xl shadow-lg border border-dark-200 p-6">
            <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                <i class="fas fa-bullhorn text-primary-500 mr-2"></i>
                Diffusion
            </h3>
            <div class="space-y-4">
                <div>
                    <label for="placement" class="block text-sm font-medium text-gray-300 mb-2">Emplacement <span class="text-red-500">*</span></label>
                    <select name="placement" id="placement" class="{{ $inputClass }}">
                        @foreach (\App\Models\Banner::PLACEMENTS as $value => $label)
                            <option value="{{ $value }}" @selected($placement === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('placement') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-start gap-3 p-4 bg-dark-50 rounded-lg cursor-pointer">
                    <input type="hidden" name="show_popup" value="0">
                    <input type="checkbox" name="show_popup" value="1" class="mt-1" {{ $showPopup ? 'checked' : '' }}>
                    <span>
                        <span class="block text-sm font-medium text-white">Pop-up à l’ouverture de l’app</span>
                        <span class="block text-xs text-gray-400 mt-1">Affichée en grand une fois par jour, fermable. Une seule pop-up à la fois : la mieux placée.</span>
                    </span>
                </label>

                <div>
                    <label for="starts_at" class="block text-sm font-medium text-gray-300 mb-2">Début</label>
                    <input type="datetime-local" name="starts_at" id="starts_at" value="{{ old('starts_at', $fmt($banner?->starts_at)) }}" class="{{ $inputClass }}">
                    <p class="mt-1 text-xs text-gray-400">Vide : dès l’enregistrement</p>
                    @error('starts_at') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ends_at" class="block text-sm font-medium text-gray-300 mb-2">Fin</label>
                    <input type="datetime-local" name="ends_at" id="ends_at" value="{{ old('ends_at', $fmt($banner?->ends_at)) }}" class="{{ $inputClass }}">
                    <p class="mt-1 text-xs text-gray-400">Vide : sans fin. La pub disparaît seule à cette date.</p>
                    @error('ends_at') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="position" class="block text-sm font-medium text-gray-300 mb-2">Ordre d’affichage</label>
                    <input type="number" name="position" id="position" value="{{ old('position', $banner->position ?? 0) }}" min="0" required class="{{ $inputClass }}">
                    <p class="mt-1 text-xs text-gray-400">1 = en premier ; 0 = après les autres</p>
                    @error('position') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center justify-between p-4 bg-dark-50 rounded-lg cursor-pointer">
                    <span class="text-sm font-medium text-white">Publicité active</span>
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" {{ $isActive ? 'checked' : '' }}>
                </label>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function bannerPreviewImage(event) {
    const file = event.target.files[0];
    const box = document.getElementById('imagePreview');
    if (!file) { box.classList.add('hidden'); return; }
    const reader = new FileReader();
    reader.onload = (e) => { document.getElementById('preview').src = e.target.result; box.classList.remove('hidden'); };
    reader.readAsDataURL(file);
}

(function () {
    // Blocs affichés selon le support choisi.
    const radios = document.querySelectorAll('[data-media-type]');
    const syncMedia = () => {
        const type = document.querySelector('[data-media-type]:checked')?.value || 'image';
        document.querySelectorAll('[data-show-for]').forEach(el => el.classList.toggle('hidden', el.dataset.showFor !== type));
    };
    radios.forEach(r => r.addEventListener('change', syncMedia));
    syncMedia();

    // Destination : recherche d'une fiche ou lien web.
    const picker = document.getElementById('target_picker');
    const typeSelect = document.getElementById('target_type');
    const search = document.getElementById('target_search');
    const idInput = document.getElementById('target_id');
    const labelInput = document.getElementById('target_label');
    const results = document.getElementById('target_results');
    const withId = @json(\App\Models\Banner::TARGETS_WITH_ID);
    let lastType = typeSelect.value;

    const syncTarget = () => {
        const type = typeSelect.value;
        picker.querySelector('[data-target-for="id"]').classList.toggle('hidden', !withId.includes(type));
        picker.querySelector('[data-target-for="url"]').classList.toggle('hidden', type !== 'url');
        if (type !== lastType) { idInput.value = ''; search.value = ''; labelInput.value = ''; }
        lastType = type;
    };
    typeSelect.addEventListener('change', syncTarget);
    syncTarget();

    let timer = null;
    search.addEventListener('input', () => {
        idInput.value = '';
        labelInput.value = '';
        clearTimeout(timer);
        const q = search.value.trim();
        if (q.length < 1) { results.classList.add('hidden'); return; }
        timer = setTimeout(async () => {
            const url = new URL(picker.dataset.searchUrl);
            url.searchParams.set('type', typeSelect.value);
            url.searchParams.set('q', q);
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const { items } = await res.json();
            results.innerHTML = '';
            if (!items.length) {
                results.innerHTML = '<p class="px-4 py-3 text-sm text-gray-400">Aucun résultat</p>';
            }
            items.forEach(item => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'block w-full text-left px-4 py-2 text-sm text-white hover:bg-primary-500/20';
                btn.textContent = item.label;
                btn.addEventListener('click', () => {
                    idInput.value = item.id;
                    search.value = item.label;
                    labelInput.value = item.label;
                    results.classList.add('hidden');
                });
                results.appendChild(btn);
            });
            results.classList.remove('hidden');
        }, 250);
    });
    document.addEventListener('click', (e) => { if (!picker.contains(e.target)) results.classList.add('hidden'); });
})();
</script>
@endpush
