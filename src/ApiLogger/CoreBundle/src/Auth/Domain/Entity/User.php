<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Domain\Entity;

use ApiLogger\Core\Auth\Domain\ValueObject\Email;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'auth_users')]
class User
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) int $id;

    #[ORM\Column(length: Email::MAX_LENGTH, unique: true)]
    public private(set) string $email;

    #[ORM\Column(length: 255)]
    public private(set) string $passwordHash;

    #[ORM\Column]
    public private(set) DateTimeImmutable $createdAt;

    private function __construct(Email $email, string $passwordHash, DateTimeImmutable $createdAt)
    {
        $this->email = $email->value;
        $this->passwordHash = $passwordHash;
        $this->createdAt = $createdAt;
    }

    public static function register(Email $email, string $passwordHash): self
    {
        return new self($email, $passwordHash, new DateTimeImmutable());
    }

    public function changePasswordHash(string $passwordHash): void
    {
        $this->passwordHash = $passwordHash;
    }
}
