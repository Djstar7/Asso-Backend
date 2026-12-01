<?php

namespace App\Services;

use App\Support\AssoReferenceCode;
use Illuminate\Database\Eloquent\Builder;

/** Recherche back-office : accès direct par ID/lien, sinon mots-clés et référence ASSO. */
class AdminProductSearchService
{
    public function __construct(private readonly ProductSearchService $catalogSearch) {}

    public function apply(Builder $query, string $search): void
    {
        $search = trim($search);
        if ($search === '') {
            return;
        }

        $path = parse_url($search, PHP_URL_PATH);
        if (preg_match('/^#?([0-9]{1,18})$/D', $search, $match)
            || (is_string($path) && preg_match('#^/(?:p|produit)/([0-9]{1,18})/?$#D', $path, $match))) {
            $query->whereKey((int) $match[1]);

            return;
        }

        $reference = mb_strtolower(AssoReferenceCode::normalize($search));
        $pattern = '%'.strtr($reference, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        // Garder le OR dans un groupe : les filtres et le périmètre du gestionnaire restent obligatoires.
        $query->where(function (Builder $matches) use ($search, $pattern) {
            $this->catalogSearch->apply($matches, $search);
            $matches->orWhereHas('assoReference', fn ($references) => $references
                ->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern]));
        });
        $this->catalogSearch->orderByRelevance($query, $search);
    }
}
