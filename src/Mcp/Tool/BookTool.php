<?php

namespace App\Mcp\Tool;

use App\DTO\BookSearchCriteria;
use App\Entity\Book;
use App\Entity\Category;
use App\Repository\BookRepository;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;

final class BookTool
{
    public function __construct(
        private readonly BookRepository $bookRepository,
    ) {
    }

    /**
     * Recherche des livres du catalogue. Tous les critères sont facultatifs et se cumulent (ET).
     * Sans critère, renvoie les livres les plus récents dans la limite demandée.
     * Tri : du plus récent au plus ancien, puis par titre et identifiant croissants.
     * Chaque livre contient uniquement id, title, author, year (entier ou null) et categories (noms distincts triés).
     *
     * @param string|null $title    Sous-chaîne du titre, 1 à 100 caractères
     * @param string|null $author   Sous-chaîne de l'auteur, 1 à 50 caractères
     * @param string|null $category Nom exact d'une catégorie, 1 à 50 caractères
     * @param int|null    $yearFrom Année de publication minimale incluse, 1000 à 9998
     * @param int|null    $yearTo   Année de publication maximale incluse, 1000 à 9998, au moins égale à yearFrom
     * @param int         $limit    Nombre maximal de livres renvoyés, 1 à 50
     *
     * @return list<array{id: int|null, title: string|null, author: string|null, year: int|null, categories: list<string>}>
     */
    #[McpTool(
        name: 'search_books',
        annotations: new ToolAnnotations(
            readOnlyHint: true,
            destructiveHint: false,
            idempotentHint: true,
            openWorldHint: false,
        ),
    )]
    #[Schema(additionalProperties: false)]
    public function searchBooks(
        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'string', 'minLength' => 1, 'maxLength' => 100],
                ['type' => 'null'],
            ],
            'description' => 'Sous-chaîne du titre, 1 à 100 caractères.',
        ])]
        ?string $title = null,
        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'string', 'minLength' => 1, 'maxLength' => 50],
                ['type' => 'null'],
            ],
            'description' => "Sous-chaîne de l'auteur, 1 à 50 caractères.",
        ])]
        ?string $author = null,
        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'string', 'minLength' => 1, 'maxLength' => 50],
                ['type' => 'null'],
            ],
            'description' => "Nom exact d'une catégorie, 1 à 50 caractères.",
        ])]
        ?string $category = null,
        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'integer', 'minimum' => BookSearchCriteria::MIN_YEAR, 'maximum' => BookSearchCriteria::MAX_YEAR],
                ['type' => 'null'],
            ],
            'description' => 'Année de publication minimale incluse, 1000 à 9998.',
        ])]
        ?int $yearFrom = null,
        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'integer', 'minimum' => BookSearchCriteria::MIN_YEAR, 'maximum' => BookSearchCriteria::MAX_YEAR],
                ['type' => 'null'],
            ],
            'description' => 'Année de publication maximale incluse, 1000 à 9998, au moins égale à yearFrom.',
        ])]
        ?int $yearTo = null,
        #[Schema(minimum: 1, maximum: BookSearchCriteria::MAX_LIMIT)]
        int $limit = 10,
    ): array {
        $criteria = new BookSearchCriteria(
            title: $title,
            author: $author,
            category: $category,
            yearFrom: $yearFrom,
            yearTo: $yearTo,
            limit: $limit,
        );

        return array_map(
            self::project(...),
            $this->bookRepository->searchWithCategories($criteria),
        );
    }

    /**
     * @return array{id: int|null, title: string|null, author: string|null, year: int|null, categories: list<string>}
     */
    private static function project(Book $book): array
    {
        $publishAt = $book->getPublishAt();

        $categories = array_unique(array_map(
            static fn (Category $category): ?string => $category->getName(),
            $book->getCategories()->toArray(),
        ));
        sort($categories);

        return [
            'id' => $book->getId(),
            'title' => $book->getTitle(),
            'author' => $book->getAuthor(),
            'year' => null === $publishAt ? null : (int) $publishAt->format('Y'),
            'categories' => $categories,
        ];
    }
}