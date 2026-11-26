<?php
declare(strict_types=1);

/** Shared reservation status transitions used by the admin UI and API. */
final class ReservationService
{
    private const STATUSES = ['demande', 'confirmee', 'annulee', 'terminee'];

    public static function updateStatus(PDO $pdo, int $reservationId, string $status, int $actorId, string $source): array
    {
        if ($reservationId < 1 || !in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Identifiant ou statut de réservation invalide.');
        }
        $pdo->beginTransaction();
        try {
            self::assertActor($pdo, $actorId);
            $query = $pdo->prepare('SELECT utilisateur_id,reference,statut FROM reservations WHERE id=? FOR UPDATE');
            $query->execute([$reservationId]);
            $reservation = $query->fetch();
            if (!$reservation) throw new OutOfBoundsException('Réservation introuvable.');

            $changed = $reservation['statut'] !== $status;
            $pdo->prepare('UPDATE reservations SET statut=? WHERE id=?')->execute([$status, $reservationId]);
            $pdo->prepare('UPDATE details_reservations SET statut=? WHERE reservation_id=?')->execute([$status, $reservationId]);
            if ($changed) {
                $body = 'La réservation ' . $reservation['reference'] . ' est maintenant au statut « ' . $status . ' ».';
                $pdo->prepare('INSERT INTO notifications(utilisateur_id,titre,contenu,type,cible_url) VALUES(?,?,?,?,?)')
                    ->execute([(int)$reservation['utilisateur_id'], 'Mise à jour de votre réservation', $body, 'reservation', 'reservations']);
                AuditLogService::record($pdo, $actorId, $source, 'reservations', 'status_changed', 'reservation', $reservationId, 'success', [
                    'from' => $reservation['statut'], 'to' => $status,
                ]);
            }
            $pdo->commit();
            return ['id' => $reservationId, 'statut' => $status, 'changed' => $changed];
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    private static function assertActor(PDO $pdo, int $actorId): void
    {
        $query = $pdo->prepare("SELECT `role`,statut FROM utilisateurs WHERE id=? AND deleted_at IS NULL FOR UPDATE");
        $query->execute([$actorId]);
        $actor = $query->fetch();
        if (!$actor || $actor['role'] !== 'Sadmin' || $actor['statut'] !== 'actif') {
            throw new DomainException('Un compte Sadmin actif est requis.');
        }
    }
}
