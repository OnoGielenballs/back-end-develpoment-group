<?php

namespace Pechpunt;

/**
 * Tellers voor de admin-schermen (persoon C). Alleen lezen, geen wijzigingen.
 * Gebruik: AdminStats::sidebar() voor de tellers in de admin-sidebar.
 */
class AdminStats
{
    /**
     * Aantallen voor de sidebar:
     * - waiting:   oproepen met status nieuw (rode teller bij Oproepen)
     * - active:    alle open oproepen (nieuw, toegewezen, onderweg, ter plaatse) voor het LIVE-blok
     * - available: pechverhelpers die beschikbaar staan (blauwe teller + LIVE-blok)
     */
    public static function sidebar(): array
    {
        $conn = Db::getConnection();

        $placeholders = implode(',', array_fill(0, count(Call::OPEN_STATUSES), '?'));
        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS active,
                    COALESCE(SUM(status = 'nieuw'), 0) AS waiting
             FROM calls
             WHERE status IN ($placeholders)"
        );
        $stmt->execute(Call::OPEN_STATUSES);
        $calls = $stmt->fetch();

        $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE role = 'pechverhelper' AND is_available = 1");
        $stmt->execute();

        return [
            'waiting'   => (int) $calls['waiting'],
            'active'    => (int) $calls['active'],
            'available' => (int) $stmt->fetchColumn(),
        ];
    }
}
