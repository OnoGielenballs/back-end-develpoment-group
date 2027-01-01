<?php

namespace Pechpunt;

use DomainException;
use InvalidArgumentException;
use PDO;
use Throwable;

/**
 * Een pechoproep van een klant.
 * Alle SQL voor oproepen zit in deze klasse.
 */
class Call
{
    /** Statussen waarbij de oproep nog loopt (nog niet afgesloten of geannuleerd). */
    public const OPEN_STATUSES = ['nieuw', 'toegewezen', 'onderweg', 'ter_plaatse'];

    /** Soorten pech (Figma K05): code => [titel, uitleg]. */
    public const PROBLEMS = [
        'lege_batterij' => ['Lege batterij', 'Auto start niet, geen licht'],
        'lekke_band'    => ['Lekke band', 'Platte of kapotte band'],
        'sleutels'      => ['Sleutels', 'Kwijt of ingesloten'],
        'brandstof'     => ['Brandstof', 'Leeg of verkeerd getankt'],
        'motorpech'     => ['Motorpech', 'Rook, geluid, lampje'],
        'takelen'       => ['Takelen', 'Ongeval of niet rijklaar'],
    ];

    /** Prijs (incl. btw, Figma M1.5) van een oproep boven de inbegrepen oproepen. */
    public const EXTRA_PRICE = 80.00;

    /** Foutmelding als een extra oproep verstuurd wordt zonder akkoord van de klant. */
    public const EXTRA_NOT_ACCEPTED = 'Je 3 gratis oproepen zijn op. Geef akkoord voor de extra oproep van € 80,00.';

    /** Leesbare naam van een soort pech, bv. 'lege_batterij' → 'Lege batterij'. */
    public static function problemLabel(string $code): string
    {
        return self::PROBLEMS[$code][0] ?? ucfirst(str_replace('_', ' ', $code));
    }

    /**
     * Maakt een nieuwe oproep aan en geeft het id terug.
     * De server beslist zelf of het een extra (betalende) oproep is: vanaf de 4e in het abonnementsjaar.
     * Een extra oproep wordt enkel aangemaakt als de klant akkoord gaf (pop-up M1.5), anders DomainException.
     * Bij een extra oproep hoort meteen een factuur.
     * $photo is het bestand uit $_FILES (optioneel); het wordt pas bewaard als al de rest klopt.
     */
    public static function create(int $customerId, int $vehicleId, string $problemType, string $location, ?string $description, bool $extraAccepted = false, ?array $photo = null): int
    {
        if (!array_key_exists($problemType, self::PROBLEMS)) {
            throw new InvalidArgumentException('Kies wat er aan de hand is.');
        }
        $location = trim($location);
        if ($location === '') {
            throw new InvalidArgumentException('Vul in waar je staat.');
        }
        if (mb_strlen($location) > 255) {
            throw new InvalidArgumentException('De locatie is te lang.');
        }
        $description = trim((string) $description);
        if (mb_strlen($description) > 1000) {
            throw new InvalidArgumentException('Extra info mag maximaal 1000 tekens zijn.');
        }

        Photo::check($photo);

        $vehicle = array_filter(Vehicle::findByUser($customerId), fn (Vehicle $v) => $v->getId() === $vehicleId);
        if ($vehicle === []) {
            throw new InvalidArgumentException('Kies een van je eigen voertuigen.');
        }

        $subscription = Subscription::findActiveByUser($customerId);
        if ($subscription === null) {
            throw new InvalidArgumentException('Je hebt geen actief jaarabonnement.');
        }
        if (self::findOpenForCustomer($customerId) !== null) {
            throw new InvalidArgumentException('Je hebt al een lopende oproep.');
        }

        $used = self::countForCustomerBetween($customerId, $subscription['start_date'], $subscription['end_date']);
        $isExtra = $used >= Subscription::INCLUDED_CALLS;
        if ($isExtra && !$extraAccepted) {
            throw new DomainException(self::EXTRA_NOT_ACCEPTED);
        }

        $photoName = Photo::store($photo);

        $conn = Db::getConnection();
        // Oproep en factuur samen opslaan: mislukt het ene, dan ook het andere niet bewaren.
        $conn->beginTransaction();
        try {
            $statement = $conn->prepare(
                'INSERT INTO calls (customer_id, vehicle_id, problem_type, description, photo, location, is_extra)
                 VALUES (:customer_id, :vehicle_id, :problem_type, :description, :photo, :location, :is_extra)'
            );
            $statement->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
            $statement->bindValue(':vehicle_id', $vehicleId, PDO::PARAM_INT);
            $statement->bindValue(':problem_type', $problemType);
            $statement->bindValue(':description', $description === '' ? null : $description);
            $statement->bindValue(':photo', $photoName);
            $statement->bindValue(':location', $location);
            $statement->bindValue(':is_extra', $isExtra ? 1 : 0, PDO::PARAM_INT);
            $statement->execute();
            $callId = (int) $conn->lastInsertId();

            if ($isExtra) {
                Invoice::createForExtraCall($customerId, $callId);
            }
            $conn->commit();
        } catch (Throwable $ex) {
            $conn->rollBack();
            if ($photoName !== null) {
                Photo::delete($photoName);
            }
            throw $ex;
        }

        return $callId;
    }

    /** Leesbare naam van een status, bv. 'ter_plaatse' → 'Ter plaatse'. */
    public static function statusLabel(string $status): string
    {
        return ucfirst(str_replace('_', ' ', $status));
    }

    /**
     * Aantal oproepen van een klant binnen een periode (bv. het lopende abonnementsjaar).
     * Geannuleerde oproepen tellen niet mee.
     */
    public static function countForCustomerBetween(int $customerId, string $from, string $to): int
    {
        $statement = Db::getConnection()->prepare(
            "SELECT COUNT(*) FROM calls
             WHERE customer_id = :customer_id
               AND status <> 'geannuleerd'
               AND DATE(created_at) BETWEEN :from AND :to"
        );
        $statement->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $statement->bindValue(':from', $from);
        $statement->bindValue(':to', $to);
        $statement->execute();
        return (int) $statement->fetchColumn();
    }

    /** Zijn er oproepen (ook oude of geannuleerde) voor dit voertuig? */
    public static function existsForVehicle(int $vehicleId): bool
    {
        $statement = Db::getConnection()->prepare('SELECT COUNT(*) FROM calls WHERE vehicle_id = :vehicle_id');
        $statement->bindValue(':vehicle_id', $vehicleId, PDO::PARAM_INT);
        $statement->execute();
        return (int) $statement->fetchColumn() > 0;
    }

    /** De lopende oproep van een klant (met voertuig), of null als er geen is. */
    public static function findOpenForCustomer(int $customerId): ?array
    {
        $placeholders = implode(', ', array_fill(0, count(self::OPEN_STATUSES), '?'));
        $statement = Db::getConnection()->prepare(
            "SELECT c.*, v.plate, v.brand, v.model
             FROM calls c
             JOIN vehicles v ON v.id = c.vehicle_id
             WHERE c.customer_id = ? AND c.status IN ($placeholders)
             ORDER BY c.created_at DESC
             LIMIT 1"
        );
        $statement->execute(array_merge([$customerId], self::OPEN_STATUSES));
        return $statement->fetch() ?: null;
    }
}
