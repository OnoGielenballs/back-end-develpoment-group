<?php

namespace Pechpunt;

use InvalidArgumentException;
use PDO;
use Throwable;

/**
 * Een voertuig van een klant. Bij een oproep kiest de klant welk voertuig pech heeft.
 */
class Vehicle
{
    public const FUELS = ['benzine', 'diesel', 'elektrisch', 'hybride'];

    private ?int $id = null;
    private int $userId = 0;
    private string $plate = '';
    private string $brand = '';
    private string $model = '';
    private ?int $year = null;
    private ?string $fuel = null;

    // ---------- getters & setters ----------

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function setUserId(int $userId): self
    {
        $this->userId = $userId;
        return $this;
    }

    public function getPlate(): string
    {
        return $this->plate;
    }

    /** Belgische nummerplaat, bv. 1-ABC-123 (ook "1abc123" wordt aanvaard). */
    public function setPlate(string $plate): self
    {
        $plate = strtoupper(preg_replace('/[\s-]/', '', $plate));
        if (!preg_match('/^(\d)([A-Z]{3})(\d{3})$/', $plate, $parts)) {
            throw new InvalidArgumentException('Vul een geldige nummerplaat in, bv. 1-ABC-123.');
        }
        $this->plate = $parts[1] . '-' . $parts[2] . '-' . $parts[3];
        return $this;
    }

    public function getBrand(): string
    {
        return $this->brand;
    }

    public function setBrand(string $brand): self
    {
        $brand = trim($brand);
        if ($brand === '') {
            throw new InvalidArgumentException('Merk is verplicht.');
        }
        if (mb_strlen($brand) > 50) {
            throw new InvalidArgumentException('Merk mag maximaal 50 tekens zijn.');
        }
        $this->brand = $brand;
        return $this;
    }

    public function getModel(): string
    {
        return $this->model;
    }

    public function setModel(string $model): self
    {
        $model = trim($model);
        if ($model === '') {
            throw new InvalidArgumentException('Model is verplicht.');
        }
        if (mb_strlen($model) > 50) {
            throw new InvalidArgumentException('Model mag maximaal 50 tekens zijn.');
        }
        $this->model = $model;
        return $this;
    }

    public function getYear(): ?int
    {
        return $this->year;
    }

    public function setYear(?string $year): self
    {
        if ($year === null || trim($year) === '') {
            $this->year = null;
            return $this;
        }
        $year = trim($year);
        if (!preg_match('/^\d{4}$/', $year)) {
            throw new InvalidArgumentException('Vul een geldig bouwjaar in, bv. 2019.');
        }
        $year = (int) $year;
        if ($year < 1950 || $year > (int) date('Y') + 1) {
            throw new InvalidArgumentException('Vul een geldig bouwjaar in.');
        }
        $this->year = $year;
        return $this;
    }

    public function getFuel(): ?string
    {
        return $this->fuel;
    }

    public function setFuel(?string $fuel): self
    {
        if ($fuel === null || $fuel === '') {
            $this->fuel = null;
            return $this;
        }
        if (!in_array($fuel, self::FUELS, true)) {
            throw new InvalidArgumentException('Onbekende brandstof.');
        }
        $this->fuel = $fuel;
        return $this;
    }

    // ---------- database ----------

    public function save(): bool
    {
        $conn = Db::getConnection();
        $statement = $conn->prepare(
            'INSERT INTO vehicles (user_id, plate, brand, model, year, fuel)
             VALUES (:user_id, :plate, :brand, :model, :year, :fuel)'
        );
        $statement->bindValue(':user_id', $this->userId, PDO::PARAM_INT);
        $statement->bindValue(':plate', $this->plate);
        $statement->bindValue(':brand', $this->brand);
        $statement->bindValue(':model', $this->model);
        $statement->bindValue(':year', $this->year, $this->year === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':fuel', $this->fuel);
        $ok = $statement->execute();
        $this->id = (int) $conn->lastInsertId();
        return $ok;
    }

    /** Meldingen als een voertuig niet verwijderd kan worden. */
    public const LAST_VEHICLE = 'Je moet minstens één voertuig hebben op je abonnement.';
    public const HAS_CALLS = 'Dit voertuig hoort bij een of meer oproepen en kan daarom niet verwijderd worden.';

    /**
     * Een klant voegt zelf een voertuig toe (Figma M1.12): alle velden zijn verplicht
     * en dezelfde nummerplaat kan niet twee keer bij dezelfde klant.
     */
    public function addForCustomer(int $userId): void
    {
        $this->requireAllFields();
        self::withCustomerLock($userId, function () use ($userId) {
            if (self::plateExists($userId, $this->plate)) {
                throw new InvalidArgumentException('Dit voertuig staat al op je abonnement.');
            }
            $this->setUserId($userId)->save();
        });
    }

    /** Een klant wijzigt zijn eigen voertuig (Figma M1.13), met dezelfde regels als bij toevoegen. */
    public function updateForCustomer(): void
    {
        $this->requireAllFields();
        self::withCustomerLock($this->userId, function () {
            if (self::findForCustomer((int) $this->id, $this->userId) === null) {
                throw new InvalidArgumentException('Dit voertuig bestaat niet meer.');
            }
            if (self::plateExists($this->userId, $this->plate, (int) $this->id)) {
                throw new InvalidArgumentException('Dit voertuig staat al op je abonnement.');
            }
            $statement = Db::getConnection()->prepare(
                'UPDATE vehicles SET plate = :plate, brand = :brand, model = :model, year = :year, fuel = :fuel
                 WHERE id = :id AND user_id = :user_id'
            );
            $statement->bindValue(':plate', $this->plate);
            $statement->bindValue(':brand', $this->brand);
            $statement->bindValue(':model', $this->model);
            $statement->bindValue(':year', $this->year, PDO::PARAM_INT);
            $statement->bindValue(':fuel', $this->fuel);
            $statement->bindValue(':id', $this->id, PDO::PARAM_INT);
            $statement->bindValue(':user_id', $this->userId, PDO::PARAM_INT);
            $statement->execute();
        });
    }

    /** Een klant verwijdert zijn eigen voertuig, als dat mag (zie deleteBlockedReason). */
    public function deleteForCustomer(): void
    {
        self::withCustomerLock($this->userId, function () {
            $reason = $this->deleteBlockedReason();
            if ($reason !== null) {
                throw new InvalidArgumentException($reason);
            }
            $statement = Db::getConnection()->prepare('DELETE FROM vehicles WHERE id = :id AND user_id = :user_id');
            $statement->bindValue(':id', $this->id, PDO::PARAM_INT);
            $statement->bindValue(':user_id', $this->userId, PDO::PARAM_INT);
            $statement->execute();
        });
    }

    /**
     * Waarom dit voertuig niet verwijderd kan worden, of null als het wel mag.
     * Met oproepen eraan blijft het staan: oproepen (en hun facturen) verwijzen ernaar.
     */
    public function deleteBlockedReason(): ?string
    {
        if (count(self::findByUser($this->userId)) <= 1) {
            return self::LAST_VEHICLE;
        }
        return Call::existsForVehicle((int) $this->id) ? self::HAS_CALLS : null;
    }

    /** Als de klant zelf een voertuig opslaat, zijn ook bouwjaar en brandstof verplicht. */
    private function requireAllFields(): void
    {
        if ($this->year === null) {
            throw new InvalidArgumentException('Bouwjaar is verplicht.');
        }
        if ($this->fuel === null) {
            throw new InvalidArgumentException('Kies een brandstof.');
        }
    }

    /**
     * Voert een wijziging uit in een transactie en vergrendelt de klant. Zo geeft tegelijk opslaan
     * geen dubbel voertuig en kan tegelijk verwijderen niet het laatste voertuig wegnemen.
     */
    private static function withCustomerLock(int $userId, callable $action): void
    {
        $conn = Db::getConnection();
        $conn->beginTransaction();
        try {
            $statement = $conn->prepare('SELECT id FROM users WHERE id = :id FOR UPDATE');
            $statement->bindValue(':id', $userId, PDO::PARAM_INT);
            $statement->execute();
            $action();
            $conn->commit();
        } catch (Throwable $ex) {
            $conn->rollBack();
            throw $ex;
        }
    }

    /** Heeft deze klant al een (ander) voertuig met deze nummerplaat? */
    public static function plateExists(int $userId, string $plate, int $exceptId = 0): bool
    {
        $statement = Db::getConnection()->prepare(
            'SELECT COUNT(*) FROM vehicles WHERE user_id = :user_id AND plate = :plate AND id <> :except_id'
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':plate', $plate);
        $statement->bindValue(':except_id', $exceptId, PDO::PARAM_INT);
        $statement->execute();
        return (int) $statement->fetchColumn() > 0;
    }

    /** Eén voertuig van deze klant, of null als het niet bestaat of van iemand anders is. */
    public static function findForCustomer(int $id, int $userId): ?Vehicle
    {
        $statement = Db::getConnection()->prepare('SELECT * FROM vehicles WHERE id = :id AND user_id = :user_id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /** Alle voertuigen van één klant. */
    public static function findByUser(int $userId): array
    {
        $statement = Db::getConnection()->prepare('SELECT * FROM vehicles WHERE user_id = :user_id ORDER BY id');
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();
        return array_map([self::class, 'fromRow'], $statement->fetchAll());
    }

    private static function fromRow(array $row): Vehicle
    {
        $vehicle = new Vehicle();
        $vehicle->id = (int) $row['id'];
        $vehicle->userId = (int) $row['user_id'];
        $vehicle->plate = $row['plate'];
        $vehicle->brand = $row['brand'];
        $vehicle->model = $row['model'];
        $vehicle->year = $row['year'] !== null ? (int) $row['year'] : null;
        $vehicle->fuel = $row['fuel'];
        return $vehicle;
    }
}
