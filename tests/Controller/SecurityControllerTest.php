<?php

namespace App\Tests\Controller;

final class SecurityControllerTest extends BlogWebTestCase
{
    public function testLoginRedirectsAccordingToRole(): void
    {
        foreach ([[$this->admin->getEmail(), '/admin/dashboard'], [$this->reader->getEmail(), '/dashboard-public']] as [$email, $target]) {
            $this->client->restart();
            $this->client->request('GET', '/login');
            $this->client->submitForm('Se connecter', ['email' => $email, 'password' => 'mot-de-passe-test']);
            self::assertResponseRedirects('/compte');
            $this->client->followRedirect();
            self::assertResponseRedirects($target);
            $this->client->followRedirect();
            self::assertResponseIsSuccessful();
            $this->client->clickLink($target === '/admin/dashboard' ? 'Déconnexion' : 'Se déconnecter');
            self::assertResponseRedirects('/home');
        }
    }

    public function testRegistrationRejectsDuplicatesAndCreatesAccount(): void
    {
        foreach (['reader@example.test', 'new@example.test'] as $email) {
            $this->client->request('GET', '/register');
            $this->client->submitForm('S’inscrire', [
                'registration_form[email]' => $email,
                'registration_form[plainPassword][first]' => 'mot-de-passe-test',
                'registration_form[plainPassword][second]' => 'mot-de-passe-test',
            ]);
            if ($email === 'new@example.test') {
                self::assertResponseRedirects('/login');
            } else {
                self::assertResponseStatusCodeSame(422);
                self::assertSelectorTextContains('form', 'Cette adresse e-mail est déjà utilisée.');
            }
        }
    }
}
