<?php

namespace App\DataFixtures;

use App\Entity\Article;
use App\Entity\Category;
use App\Entity\Comment;
use App\Entity\Tag;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        // Utilisateurs
        $admin = (new User())->setEmail('admin@lisiere.test')->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);

        $user = (new User())->setEmail('user@lisiere.test')->setRoles(['ROLE_USER']);
        $user->setPassword($this->hasher->hashPassword($user, 'user123'));
        $manager->persist($user);

        // Catégories
        $categories = [];
        foreach (BookLibraryData::categories() as $name) {
            $category = (new Category())->setName($name);
            $manager->persist($category);
            $categories[$name] = $category;
        }

        // Tags
        $tags = [];
        foreach (BookLibraryData::tags() as $name) {
            $tag = (new Tag())->setName($name);
            $manager->persist($tag);
            $tags[$name] = $tag;
        }

        // Livres / Articles et commentaires
        foreach (BookLibraryData::books() as $entry) {
            $article = (new Article())
                ->setTitle($entry['title'])
                ->setContent($entry['content'])
                ->setImage($entry['image'])
                ->setAuthor($admin)
                ->setCategory($categories[$entry['category']] ?? null)
                ->setCreatedAt(new \DateTime(sprintf('-%d days', $entry['daysAgo'])));

            foreach ($entry['tags'] as $tagName) {
                if (isset($tags[$tagName])) {
                    $article->addTag($tags[$tagName]);
                }
            }
            $manager->persist($article);

            $comment = (new Comment())
                ->setContent($entry['comment'])
                ->setArticle($article)
                ->setAuthor($user)
                ->setCreatedAt(new \DateTime(sprintf('-%d days +3 hours', $entry['daysAgo'])));
            $manager->persist($comment);
        }

        $manager->flush();
    }
}
