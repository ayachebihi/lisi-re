<?php

namespace App\Tests\Controller;

use App\Entity\Article;
use App\Entity\Category;
use App\Entity\Tag;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

abstract class BlogWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;
    protected User $admin;
    protected User $reader;
    protected Article $article;
    protected Category $category;
    protected Tag $tag;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertSame('pdo_sqlite', $this->em->getConnection()->getParams()['driver']);
        self::assertTrue($this->em->getConnection()->getParams()['memory']);
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());

        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        $this->admin = (new User())->setEmail('admin@example.test')->setRoles(['ROLE_ADMIN']);
        $this->reader = (new User())->setEmail('reader@example.test')->setRoles(['ROLE_USER']);
        foreach ([$this->admin, $this->reader] as $user) {
            $user->setPassword($hasher->hashPassword($user, 'mot-de-passe-test'));
            $this->em->persist($user);
        }
        $this->category = (new Category())->setName('Technologie');
        $this->tag = (new Tag())->setName('IA');
        $this->article = (new Article())->setTitle('Comprendre l’intelligence artificielle')->setContent('Un article de test.')
            ->setCategory($this->category)->setAuthor($this->admin)->addTag($this->tag);
        foreach ([$this->category, $this->tag, $this->article] as $item) {
            $this->em->persist($item);
        }
        $this->em->flush();
    }
}
