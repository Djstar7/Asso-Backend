<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Subcategory;
use App\Support\DeliveryDelay;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategorySettingsController extends Controller
{
    /**
     * Display the category settings page
     */
    public function index()
    {
        // Les rayons de la Bibliothèque se gèrent dans leur propre section.
        $categories = Category::where('is_library', false)->withCount(['subcategories', 'products'])
            ->orderByRaw('home_position IS NULL')->orderBy('home_position')->orderBy('name')->get();
        $subcategories = Subcategory::with('category')->withCount('products')
            ->whereHas('category', fn ($q) => $q->where('is_library', false))->get();

        $homeFeedOrder = Setting::get('home_feed_order', 'recent');
        $homeFeedOrders = Product::HOME_FEED_ORDERS;

        return view('admin.settings.categories', compact('categories', 'subcategories', 'homeFeedOrder', 'homeFeedOrders'));
    }

    /**
     * Ordre du fil de l'accueil : plus récents, moins chers ou plus chers d'abord.
     * Les catégories mises en tête restent devant ; l'ordre choisi s'applique dans chaque groupe.
     */
    public function updateHomeFeedOrder(Request $request)
    {
        $validated = $request->validate([
            'home_feed_order' => 'required|in:' . implode(',', array_keys(Product::HOME_FEED_ORDERS)),
        ]);

        Setting::set('home_feed_order', $validated['home_feed_order'], 'string', 'home', 'Ordre du fil de l\'accueil');

        return redirect()->back()->with('success', 'Ordre du fil de l\'accueil enregistré : '
            . Product::HOME_FEED_ORDERS[$validated['home_feed_order']] . '.');
    }

    /**
     * Store a new category
     */
    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_en' => 'required|string|max:255',
            'svg_icon' => 'nullable|string',
            'description' => 'nullable|string',
            'translations.en.description' => 'nullable|string',
            'home_position' => 'nullable|integer|min:1|max:999',
        ] + DeliveryDelay::rules());

        $validated['slug'] = Str::slug($validated['name']);

        $category = Category::create($validated);
        $category->syncTranslations($validated['translations'] ?? null);

        return redirect()->back()->with('success', 'Catégorie créée avec succès!');
    }

    /**
     * Update a category
     */
    public function updateCategory(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_en' => 'required|string|max:255',
            'svg_icon' => 'nullable|string',
            'description' => 'nullable|string',
            'translations.en.description' => 'nullable|string',
            'home_position' => 'nullable|integer|min:1|max:999',
        ] + DeliveryDelay::rules());

        $validated['slug'] = Str::slug($validated['name']);

        $category->update($validated);
        $category->syncTranslations($validated['translations'] ?? null);

        return redirect()->back()->with('success', 'Catégorie mise à jour avec succès!');
    }

    /**
     * Delete a category
     */
    public function destroyCategory(Category $category)
    {
        // Check if category has products
        if ($category->products()->count() > 0) {
            return redirect()->back()->with('error', 'Impossible de supprimer cette catégorie car elle contient des produits.');
        }

        $category->delete();

        return redirect()->back()->with('success', 'Catégorie supprimée avec succès!');
    }

    /**
     * Store a new subcategory
     */
    public function storeSubcategory(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'bail|required|integer|exists:categories,id',
            'name' => 'required|string|max:255',
            'name_en' => 'required|string|max:255',
        ]);

        $validated['slug'] = Str::slug($validated['name']);

        Subcategory::create($validated);

        return redirect()->back()->with('success', 'Sous-catégorie créée avec succès!');
    }

    /**
     * Update a subcategory
     */
    public function updateSubcategory(Request $request, Subcategory $subcategory)
    {
        $validated = $request->validate([
            'category_id' => 'bail|required|integer|exists:categories,id',
            'name' => 'required|string|max:255',
            'name_en' => 'required|string|max:255',
        ]);

        $validated['slug'] = Str::slug($validated['name']);

        $subcategory->update($validated);

        return redirect()->back()->with('success', 'Sous-catégorie mise à jour avec succès!');
    }

    /**
     * Delete a subcategory
     */
    public function destroySubcategory(Subcategory $subcategory)
    {
        // Check if subcategory has products
        if ($subcategory->products()->count() > 0) {
            return redirect()->back()->with('error', 'Impossible de supprimer cette sous-catégorie car elle contient des produits.');
        }

        $subcategory->delete();

        return redirect()->back()->with('success', 'Sous-catégorie supprimée avec succès!');
    }
}
