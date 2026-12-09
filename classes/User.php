<?php

/**
 * Een gebruiker: admin, pechverhelper of klant.
 * Alle SQL voor gebruikers zit in deze klasse (nooit in de pagina's).
 */
class User
{
    public const ROLES = ['admin', 'pechverhelper', 'klant'];

    private ?int $id = null;
    private string $email = '';
    private string $password = ''; // altijd de hash, nooit het echte wachtwoord
    private string $role = 'klant';
    private string $firstname = '';
    private string $lastname = '';
    private ?string $phone = null;

    // ---------- getters & setters ----------

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $email = trim(strtolower($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Vul een geldig e-mailadres in.');
        }
        $this->email = $email;
        return $this;
    }

    /** Zet een NIEUW wachtwoord; wordt meteen gehasht. */
    public function setPassword(string $plain): self
    {
        if (strlen($plain) < 8) {
            throw new InvalidArgumentException('Een wachtwoord moet minstens 8 tekens hebben.');
        }
        $this->password = password_hash($plain, PASSWORD_DEFAULT);
        return $this;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): self
    {
        if (!in_array($role, self::ROLES, true)) {
            throw new InvalidArgumentException('Onbekende rol.');
        }
        $this->role = $role;
        return $this;
    }

    public function getFirstname(): string
    {
        return $this->firstname;
    }

    public function setFirstname(string $firstname): self
    {
        $firstname = trim($firstname);
        if ($firstname === '') {
            throw new InvalidArgumentException('Voornaam is verplicht.');
        }
        $this->firstname = $firstname;
        return $this;
    }

    public function getLastname(): string
    {
        return $this->lastname;
    }

    public function setLastname(string $lastname): self
    {
        $lastname = trim($lastname);
        if ($lastname === '') {
            throw new InvalidArgumentException('Achternaam is verplicht.');
        }
        $this->lastname = $lastname;
        return $this;
    }

    public function getFullName(): string
    {
        return $this->firstname . ' ' . $this->lastname;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): self
    {
        $this->phone = $phone !== null && trim($phone) !== '' ? trim($phone) : null;
        return $this;
    }

    // ---------- database ----------

    public function save(): bool
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare(
            'INSERT INTO users (email, password, role, firstname, lastname, phone)
             VALUES (:email, :password, :role, :firstname, :lastname, :phone)'
        );
        $statement->bindValue(':email', $this->email);
        $statement->bindValue(':password', $this->password);
        $statement->bindValue(':role', $this->role);
        $statement->bindValue(':firstname', $this->firstname);
        $statement->bindValue(':lastname', $this->lastname);
        $statement->bindValue(':phone', $this->phone);
        $ok = $statement->execute();
        $this->id = (int) $conn->lastInsertId();
        return $ok;
    }

    public static function findByEmail(string $email): ?User
    {
        $statement = Db::getConnection()->prepare('SELECT * FROM users WHERE email = :email');
        $statement->bindValue(':email', trim(strtolower($email)));
        $statement->execute();
        $row = $statement->fetch();
        return $row ? self::fromRow($row) : null;
    }

    public static function findById(int $id): ?User
    {
        $statement = Db::getConnection()->prepare('SELECT * FROM users WHERE id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /**
     * Klopt de combinatie e-mail + wachtwoord? Geeft de gebruiker terug, of null.
     * (Geen minimumlengte hier: de test-accounts van de leerkracht hebben korte wachtwoorden.)
     */
    public static function canLogin(string $email, string $password): ?User
    {
        $user = self::findByEmail($email);
        if ($user !== null && password_verify($password, $user->password)) {
            return $user;
        }
        return null;
    }

    /** Een klant mag pas inloggen met een actief abonnement. Admin en pechverhelper altijd. */
    public function isActive(): bool
    {
        if ($this->role !== 'klant') {
            return true;
        }
        return Subscription::hasActive($this->id);
    }

    private static function fromRow(array $row): User
    {
        $user = new User();
        $user->id = (int) $row['id'];
        $user->email = $row['email'];
        $user->password = $row['password'];
        $user->role = $row['role'];
        $user->firstname = $row['firstname'];
        $user->lastname = $row['lastname'];
        $user->phone = $row['phone'];
        return $user;
    }
}
