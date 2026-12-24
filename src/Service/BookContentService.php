<?php

namespace App\Service;

use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

final class BookContentService
{
    private const TARGET_PAGE_CHARS = 760;
    private const MIN_CHARS_BEFORE_CHAPTER_BREAK = 220;

    /**
     * @return list<array{
     *     number: int,
     *     chapter: ?string,
     *     runningChapter: string,
     *     blocks: list<array{type: string, text: string}>,
     *     isChapterStart: bool,
     * }>
     */
    #[AsTwigFunction('book_pages')]
    public function paginate(?string $content, string $fallbackTitle = ''): array
    {
        $raw = str_replace(["\r\n", "\r"], "\n", trim((string) $content));
        if ($raw === '') {
            return [[
                'number' => 2,
                'chapter' => null,
                'runningChapter' => $fallbackTitle,
                'blocks' => [['type' => 'paragraph', 'text' => 'Aucun contenu pour le moment.']],
                'isChapterStart' => true,
            ]];
        }

        $blocks = $this->parseBlocks($raw);
        $pages = [];
        $currentBlocks = [];
        $currentLength = 0;
        $currentHeading = null;
        $runningChapter = $fallbackTitle;
        $isChapterStart = true;

        $flushPage = static function () use (&$pages, &$currentBlocks, &$currentLength, &$currentHeading, &$runningChapter, &$isChapterStart): void {
            if ($currentBlocks === []) {
                return;
            }
            $pages[] = [
                'number' => count($pages) + 2, // Page 1 is the book frontispiece (title + image + table of contents)
                'chapter' => $currentHeading,
                'runningChapter' => $runningChapter,
                'blocks' => $currentBlocks,
                'isChapterStart' => $isChapterStart,
            ];
            $currentBlocks = [];
            $currentLength = 0;
            $currentHeading = null;
            $isChapterStart = false;
        };

        foreach ($blocks as $block) {
            $type = $block['type'];
            $text = $block['text'];

            if ($type === 'break') {
                if ($currentBlocks !== []) {
                    $flushPage();
                }
                continue;
            }

            if ($type === 'heading') {
                if ($currentBlocks !== [] && $currentLength >= self::MIN_CHARS_BEFORE_CHAPTER_BREAK) {
                    $flushPage();
                }
                $runningChapter = $text;
                if ($currentHeading === null) {
                    $currentHeading = $text;
                }
                $currentBlocks[] = $block;
                $currentLength += mb_strlen($text) + 90;
                $isChapterStart = true;
                continue;
            }

            $chunks = $type === 'paragraph' && mb_strlen($text) > self::TARGET_PAGE_CHARS
                ? $this->splitLongParagraph($text, self::TARGET_PAGE_CHARS)
                : [$text];

            foreach ($chunks as $chunk) {
                $weight = mb_strlen($chunk) + ($type === 'quote' ? 80 : 40);
                if ($currentBlocks !== [] && ($currentLength + $weight) > self::TARGET_PAGE_CHARS) {
                    $flushPage();
                }
                $currentBlocks[] = ['type' => $type, 'text' => $chunk];
                $currentLength += $weight;
            }
        }

        $flushPage();

        return $pages;
    }

    /**
     * @param list<array{number: int, chapter: ?string, runningChapter: string, blocks: list<array{type: string, text: string}>, isChapterStart: bool}> $pages
     * @return list<array{title: string, page: int}>
     */
    #[AsTwigFunction('book_chapters')]
    public function chapters(array $pages): array
    {
        $chapters = [];
        foreach ($pages as $page) {
            foreach ($page['blocks'] as $block) {
                if ($block['type'] === 'heading') {
                    $chapters[] = [
                        'title' => $block['text'],
                        'page' => $page['number'],
                    ];
                }
            }
        }

        return $chapters;
    }

    /**
     * @return array{words: int, readingMinutes: int, pageCount: int}
     */
    #[AsTwigFunction('book_stats')]
    public function stats(?string $content, string $title = ''): array
    {
        $plain = $this->toPlainText($content);
        $words = $plain === '' ? 0 : count(preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY) ?: []);
        $pages = $this->paginate($content, $title);

        return [
            'words' => $words,
            'readingMinutes' => max(1, (int) ceil($words / 200)),
            'pageCount' => count($pages) + 2, // Include page 1 (frontispiece) and final colophon page
        ];
    }

    #[AsTwigFilter('article_excerpt')]
    public function excerpt(?string $content, int $limit = 135): string
    {
        $plain = $this->toPlainText($content);
        if (mb_strlen($plain) <= $limit) {
            return $plain;
        }

        $cut = mb_substr($plain, 0, $limit);
        $lastSpace = mb_strrpos($cut, ' ');
        if ($lastSpace !== false && $lastSpace > (int) ($limit * 0.6)) {
            $cut = mb_substr($cut, 0, $lastSpace);
        }

        return rtrim($cut, " ,.;:!?-—–").'…';
    }

    private function toPlainText(?string $content): string
    {
        $raw = str_replace(["\r\n", "\r"], "\n", (string) $content);
        $lines = explode("\n", $raw);
        $clean = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || preg_match('/^-{3,}$/', $trimmed) || preg_match('/^#{1,3}\s+/', $trimmed)) {
                continue;
            }
            $trimmed = preg_replace('/^>\s?/', '', $trimmed) ?? $trimmed;
            $clean[] = $trimmed;
        }

        return trim(preg_replace('/\s+/u', ' ', implode(' ', $clean)) ?? '');
    }

    /**
     * @return list<array{type: string, text: string}>
     */
    private function parseBlocks(string $raw): array
    {
        $blocks = [];
        $paragraphs = preg_split('/\n{2,}/', $raw) ?: [];

        foreach ($paragraphs as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }

            if (preg_match('/^-{3,}$/', $chunk)) {
                $blocks[] = ['type' => 'break', 'text' => ''];
                continue;
            }

            $lines = explode("\n", $chunk);
            $buffer = [];
            $flushBuffer = static function (string $mode) use (&$blocks, &$buffer): void {
                if ($buffer === []) {
                    return;
                }
                $blocks[] = ['type' => $mode, 'text' => implode(' ', $buffer)];
                $buffer = [];
            };
            $mode = 'paragraph';

            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '') {
                    continue;
                }
                if (preg_match('/^-{3,}$/', $trimmed)) {
                    $flushBuffer($mode);
                    $blocks[] = ['type' => 'break', 'text' => ''];
                    continue;
                }
                if (preg_match('/^#{1,3}\s+(.+)$/u', $trimmed, $m)) {
                    $flushBuffer($mode);
                    $blocks[] = ['type' => 'heading', 'text' => trim($m[1])];
                    continue;
                }
                if (preg_match('/^>\s?(.*)$/u', $trimmed, $m)) {
                    if ($mode !== 'quote') {
                        $flushBuffer($mode);
                        $mode = 'quote';
                    }
                    if (trim($m[1]) !== '') {
                        $buffer[] = trim($m[1]);
                    }
                    continue;
                }
                if ($mode !== 'paragraph') {
                    $flushBuffer($mode);
                    $mode = 'paragraph';
                }
                $buffer[] = $trimmed;
            }
            $flushBuffer($mode);
        }

        return $blocks;
    }

    /**
     * @return list<string>
     */
    private function splitLongParagraph(string $text, int $maxChars): array
    {
        $sentences = preg_split('/(?<=[.!?…])\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [$text];
        $parts = [];
        $current = '';

        foreach ($sentences as $sentence) {
            $candidate = $current === '' ? $sentence : $current.' '.$sentence;
            if ($current !== '' && mb_strlen($candidate) > $maxChars) {
                $parts[] = $current;
                $current = $sentence;
            } else {
                $current = $candidate;
            }
        }
        if ($current !== '') {
            $parts[] = $current;
        }

        return $parts;
    }
}
