<?php

namespace App\Mcp\Tool;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;

final class CategoryTool
{
    public function __construct(
        private readonly CategoryRepository $categoryRepository,
    ) {
    }

    /**
     * Liste toutes les catégories du catalogue, triées par nom (ordre alphabétique).
     * Chaque catégorie contient uniquement son identifiant et son nom. Lecture seule.
     *
     * @return list<array{id: int|null, name: string|null}>
     */
    #[McpTool(
        name: 'list_categories',
        annotations: new ToolAnnotations(
            readOnlyHint: true,
            destructiveHint: false,
            openWorldHint: false,
        ),
    )]
    #[Schema(additionalProperties: false)]
    public function listCategories(): array
    {
        $categories = $this->categoryRepository->findAllCategoryOrderAlphabetical('ASC');

        return array_map(
            static fn (Category $category): array => [
                'id' => $category->getId(),
                'name' => $category->getName(),
            ],
            $categories,
        );
    }
}
