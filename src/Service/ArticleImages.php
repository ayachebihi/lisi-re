<?php

namespace App\Service;

use App\Repository\ArticleRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Twig\Attribute\AsTwigFunction;

final class ArticleImages
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads')]
        private string $root,
        private ArticleRepository $articles,
    ) {
    }

    public function store(UploadedFile $file): string
    {
        $extension = match ($file->getMimeType()) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new \InvalidArgumentException('Format d’image non pris en charge.'),
        };
        $name = bin2hex(random_bytes(16)).'.'.$extension;
        $file->move($this->root.'/articles', $name);

        return $name;
    }

    public function cleanup(?string $name): void
    {
        if ($name && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/D', $name)
            && !$this->articles->count(['image' => $name])) {
            $this->discard($name);
        }
    }

    public function discard(string $name): void
    {
        $path = $this->root.'/articles/'.$name;
        if (is_file($path)) {
            unlink($path);
        }
    }

    #[AsTwigFunction('article_image')]
    public function path(?string $name): string
    {
        if ($name && preg_match('/^[\w-]+\.(jpe?g|png|webp|gif)$/iD', $name)) {
            foreach (['articles/', ''] as $directory) {
                if (is_file($this->root.'/'.$directory.$name)) {
                    return 'uploads/'.$directory.$name;
                }
            }
        }

        return 'uploads/articles/revue.webp';
    }
}
