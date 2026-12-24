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

        $user = (new User())->setEmail('user@lisiere.test');
        $user->setPassword($this->hasher->hashPassword($user, 'user123'));
        $manager->persist($user);

        // Catégories
        $categories = [];
        foreach (['Nature', 'Voyage', 'Culture'] as $name) {
            $category = (new Category())->setName($name);
            $manager->persist($category);
            $categories[] = $category;
        }

        // Tags
        $tags = [];
        foreach (['forêt', 'découverte', 'photo', 'lecture'] as $name) {
            $tag = (new Tag())->setName($name);
            $manager->persist($tag);
            $tags[] = $tag;
        }

        // Articles et commentaires
        $titles = [
            'Une promenade en forêt',
            'Les montagnes de l’Atlas',
            'Trois livres à découvrir',
            'Photographier le lever du soleil',
            'Un week-end à Chefchaouen',
            'Les jardins à visiter au printemps',
        ];

        foreach ($titles as $i => $title) {
            $article = (new Article())
                ->setTitle($title)
                ->setContent("Ceci est un article de test : $title. Vous pouvez le modifier ou le supprimer.")
                ->setAuthor($admin)
                ->setCategory($categories[$i % 3])
                ->setCreatedAt(new \DateTime("-$i days"))
                ->addTag($tags[$i % 4])
                ->addTag($tags[($i + 1) % 4]);
            $manager->persist($article);

            $comment = (new Comment())
                ->setContent('Merci pour cet article !')
                ->setArticle($article)
                ->setAuthor($user);
            $manager->persist($comment);
        }

        $manager->flush();
    }
}