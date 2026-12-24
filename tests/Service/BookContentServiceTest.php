<?php

namespace App\Tests\Service;

use App\DataFixtures\BookLibraryData;
use App\Service\BookContentService;
use PHPUnit\Framework\TestCase;

final class BookContentServiceTest extends TestCase
{
    public function testPaginatesMultiChapterBooksIntoMultiplePages(): void
    {
        $service = new BookContentService();
        foreach (BookLibraryData::books() as $book) {
            $pages = $service->paginate($book['content'], $book['title']);
            $chapters = $service->chapters($pages);
            $stats = $service->stats($book['content'], $book['title']);

            self::assertGreaterThanOrEqual(5, count($pages), "Book {$book['id']} should span at least 5 content pages.");
            self::assertGreaterThanOrEqual(5, count($chapters), "Book {$book['id']} should expose 5 chapters in TOC.");
            self::assertGreaterThan(400, $stats['words'], "Book {$book['id']} should have substantial word count.");
            self::assertStringNotContainsString('##', $service->excerpt($book['content']));
            self::assertStringNotContainsString('>', $service->excerpt($book['content']));
        }
    }
}
