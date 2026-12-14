<?php

namespace App\Entity;

use Symfony\Component\Validator\Constraints as Assert;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;


#[ORM\Entity(repositoryClass: \App\Repository\UserRepository::class)]
#[\Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity(fields: ['email'], message: 'Cette adresse e-mail est déjà utilisée.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface

{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type:"integer")]
    private $id;

    #[ORM\Column(type:"string", length:180, unique:true)]
    #[Assert\NotBlank(message: 'Ce champ est obligatoire.')]
    #[Assert\Length(max: 180)]
    #[Assert\Email(message: 'Saisissez une adresse e-mail valide.')]
    private $email;

    #[ORM\Column(type:"json")]
    private $roles = [];

    #[ORM\Column(type:"string")]
    private $password;

    // Getters & Setters
    public function getId(): ?int { return $this->id; }

    public function getEmail(): ?string { return $this->email; }
    public function setEmail(string $email): self { $this->email = trim($email); return $this; }

    public function getUserIdentifier(): string { return $this->email; }

    public function getRoles(): array { return array_values(array_unique([...$this->roles, 'ROLE_USER'])); }
    public function setRoles(array $roles): self { $this->roles = $roles; return $this; }

    public function getPassword(): string { return $this->password ?? ''; }
    public function setPassword(string $password): self { $this->password = $password; return $this; }

public function eraseCredentials(): void{}

}
