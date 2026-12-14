<?php

namespace App\Tests\Controller;

use App\Entity\Article;

final class HomeControllerTest extends BlogWebTestCase
{
    public function testCatalogSearchFiltersAndPagination(): void
    {
        foreach (['/', '/home', '/article/', '/article/'.$this->article->getId(),
            '/category/', '/category/'.$this->category->getId(), '/tag/', '/tag/'.$this->tag->getId().'/articles'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseIsSuccessful();
        }

        $category = $this->em->find(\App\Entity\Category::class, $this->category->getId());
        $tag = $this->em->find(\App\Entity\Tag::class, $this->tag->getId());
        for ($index = 1; $index <= 9; ++$index) {
            $entry = (new Article())->setTitle('Intelligence artificielle '.$index)->setContent('Article de test.')
                ->setCategory($category)->addTag($tag);
            $this->em->persist($entry);
        }
        $this->em->flush();
        $query = '?q=intelligence&category='.$this->category->getId().'&tag='.$this->tag->getId();
        $this->client->request('GET', '/article/'.$query);
        self::assertSelectorCount(9, '.card');
        $this->client->clickLink('Suivante →');
        self::assertSelectorCount(1, '.card');
        $this->client->request('GET', '/article/?q=introuvable');
        self::assertSelectorTextContains('.empty', 'Aucun article trouvé');
    }

    public function testReaderCanCommentAndManageOwnComment(): void
    {
        $this->client->loginUser($this->reader);
        $url = '/article/'.$this->article->getId();
        $this->client->request('GET', $url);
        $this->client->submitForm('Publier', ['comment[content]' => 'Un commentaire lecteur.']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.comment', 'Un commentaire lecteur.');
        $crawler = $this->client->clickLink('Modifier');
        $this->client->submit($crawler->selectButton('Enregistrer')->form(['comment[content]' => 'Texte modifié.']));
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('.comment', 'Texte modifié.');
        $this->client->submit($crawler->selectButton('Supprimer')->form());
        $this->client->followRedirect();
        self::assertSelectorTextContains('#commentaires .empty', 'Aucun commentaire');
    }
}
