<?php

namespace App\Tests\Mcp\Tool;

use App\Entity\Category;
use App\Mcp\Tool\CategoryTool;
use App\Repository\CategoryRepository;
use PHPUnit\Framework\TestCase;

final class CategoryToolTest extends TestCase
{
    public function testListCategoriesProjectsIdAndNameInRepositoryOrder(): void
    {
        // Arrange
        $histoire = (new Category())->setName('Histoire');
        $roman = (new Category())->setName('Roman');

        $repository = $this->createMock(CategoryRepository::class);
        $repository->expects(self::once())
            ->method('findAllCategoryOrderAlphabetical')
            ->with('ASC')
            ->willReturn([$histoire, $roman]);

        $tool = new CategoryTool($repository);

        // Act
        $result = $tool->listCategories();

        // Assert
        self::assertSame([
            ['id' => null, 'name' => 'Histoire'],
            ['id' => null, 'name' => 'Roman'],
        ], $result);
    }

    public function testListCategoriesReturnsEmptyListWhenCatalogueIsEmpty(): void
    {
        // Arrange
        $repository = $this->createStub(CategoryRepository::class);
        $repository->method('findAllCategoryOrderAlphabetical')->willReturn([]);

        $tool = new CategoryTool($repository);

        // Act
        $result = $tool->listCategories();

        // Assert
        self::assertSame([], $result);
    }
}
