<?php

namespace App\Tests\Controller;

final class AdminDashboardControllerTest extends BlogWebTestCase
{
    public function testDashboardAndAdminRoutesRequireAdmin(): void
    {
        $this->client->request('GET', '/admin/dashboard');
        self::assertResponseRedirects('/login');
        $this->client->loginUser($this->reader);
        foreach (['/admin/dashboard', '/article/new', '/category/new', '/tag/new', '/comment/', '/user', '/test'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseStatusCodeSame(403);
        }
        $this->client->loginUser($this->admin);
        $this->client->request('GET', '/admin/dashboard');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.stats', 'Utilisateurs');
        self::assertSelectorCount(9, 'meter');
        foreach (['/admin/articles', '/admin/categories', '/admin/tags', '/comment/', '/user', '/test',
            '/article/new', '/article/'.$this->article->getId().'/edit', '/category/new', '/category/'.$this->category->getId().'/edit',
            '/tag/new', '/tag/'.$this->tag->getId().'/edit', '/user/new', '/user/'.$this->reader->getId(), '/user/'.$this->reader->getId().'/edit'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful();
        }
        $this->client->request('GET', '/article/'.$this->article->getId().'/delete');
        self::assertResponseStatusCodeSame(405);
        $this->client->request('POST', '/article/'.$this->article->getId().'/delete');
        self::assertResponseStatusCodeSame(403);
    }

    public function testArticleImageUploadAndRemoval(): void
    {
        $this->client->loginUser($this->admin);
        $this->client->request('GET', '/article/new');
        $this->client->submitForm('Enregistrer', [
            'article[title]' => 'Nouvelle publication',
            'article[content]' => 'Un contenu éditorial.',
            'article[image]' => dirname(__DIR__, 2).'/public/uploads/articles/cookies.webp',
            'article[category]' => (string) $this->category->getId(),
            'article[tags]' => [(string) $this->tag->getId()],
        ]);
        self::assertResponseRedirects('/admin/articles');
        $crawler = $this->client->followRedirect();
        $row = $crawler->filter('tbody tr')->first();
        $image = $row->filter('img')->attr('src');
        self::assertMatchesRegularExpression('~^/uploads/articles/[a-f0-9]{32}\.webp$~', $image);
        $this->client->click($row->selectLink('Modifier')->link());
        $this->client->submitForm('Enregistrer', ['article[removeImage]' => true]);
        self::assertResponseRedirects('/admin/articles');
        $crawler = $this->client->followRedirect();
        self::assertStringEndsWith('/revue.webp', $crawler->filter('tbody tr img')->first()->attr('src'));
        self::assertFileDoesNotExist(dirname(__DIR__, 2).'/public'.$image);
        $this->client->submit($crawler->filter('tbody tr')->first()->selectButton('Supprimer')->form());
        self::assertResponseRedirects('/admin/articles');
    }

    public function testCategoryTagAndUserManagement(): void
    {
        $this->client->loginUser($this->admin);
        foreach ([
            ['/category/new', '/admin/categories', 'category[name]', 'Photographie', 'Culture visuelle'],
            ['/tag/new', '/admin/tags', 'tag[name]', 'Reportage', 'Carnet de terrain'],
            ['/user/new', '/user', 'user[email]', 'extra@example.test', 'change@example.test'],
        ] as [$add, $list, $field, $value, $newValue]) {
            $this->client->request('GET', $add);
            $values = [$field => $value];
            if ($list === '/user') {
                $values['user[plainPassword]'] = 'creation-test-123';
            }
            $this->client->submitForm('Enregistrer', $values);
            self::assertResponseRedirects($list);
            $crawler = $this->client->followRedirect();
            $row = $crawler->filter('tbody tr[data-search-row]')->reduce(static fn ($row) => str_contains($row->text(), $value));
            self::assertCount(1, $row);
            $this->client->click($row->selectLink('Consulter')->link());
            self::assertResponseIsSuccessful();
            $this->client->click($row->selectLink('Modifier')->link());
            $this->client->submitForm('Enregistrer', [$field => $newValue]);
            self::assertResponseRedirects($list);
            $crawler = $this->client->followRedirect();
            $row = $crawler->filter('tbody tr[data-search-row]')->reduce(static fn ($row) => str_contains($row->text(), $newValue));
            self::assertCount(1, $row);
            if ($list === '/user') {
                $user = $this->em->getRepository(\App\Entity\User::class)->findOneBy(['email' => $newValue]);
                $hasher = self::getContainer()->get(\Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface::class);
                self::assertTrue($hasher->isPasswordValid($user, 'creation-test-123'));
            }
            $this->client->submit($row->selectButton('Supprimer')->form());
            self::assertResponseRedirects($list);
            $this->client->followRedirect();
            self::assertSelectorTextNotContains('table', $newValue);
        }
    }

    public function testAdminCanModerateAndRejectAnInvalidUpload(): void
    {
        $comment = (new \App\Entity\Comment())->setAuthor($this->reader)->setArticle($this->article)->setContent('Commentaire à modérer');
        $this->em->persist($comment);
        $this->em->flush();
        $this->client->loginUser($this->admin);
        $this->client->request('GET', '/comment/');
        $this->client->clickLink('Consulter');
        self::assertSelectorTextContains('.edit-panel', 'Commentaire à modérer');
        $this->client->request('GET', '/comment/'.$comment->getId().'/edit');
        $this->client->submitForm('Enregistrer', ['comment[content]' => 'Commentaire modéré']);
        self::assertResponseRedirects('/comment/');
        $crawler = $this->client->followRedirect();
        $this->client->submit($crawler->selectButton('Supprimer')->form());
        self::assertResponseRedirects('/comment/');

        $this->client->request('GET', '/article/new');
        $this->client->submitForm('Enregistrer', [
            'article[title]' => 'Illustration invalide',
            'article[content]' => 'Un contenu éditorial.',
            'article[image]' => dirname(__DIR__, 2).'/public/logo.svg',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('#article_image[aria-invalid="true"]');
    }
}
