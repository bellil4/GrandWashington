<?php

namespace App\Service;

use App\Entity\ActiviteReservation;
use App\Entity\ActiviteSession;
use App\Entity\User;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;

class ActiviteBookingManager
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function book(ActiviteSession $session, User $user, int $participants): ActiviteReservation
    {
        if ($participants < 1 || $participants > 500) {
            throw new \DomainException('Le nombre de participants est invalide.');
        }
        if (!$session->getActivity()?->isAvailable() || !$session->isAvailable()) {
            throw new \DomainException('Cette activité ou cette séance n’est plus disponible.');
        }
        if (!$session->getStartsAt() || $session->getStartsAt() <= new \DateTimeImmutable()) {
            throw new \DomainException('La séance sélectionnée n’est plus réservable.');
        }
        $price = $session->getActivity()?->getPrice();
        if ($price === null) {
            throw new \DomainException('Le tarif de cette activité est indisponible.');
        }

        $reservation = null;
        $this->em->getConnection()->transactional(function () use ($session, $user, $participants, $price, &$reservation): void {
            $affected = $this->em->getConnection()->executeStatement(
                'UPDATE activite_session
                 SET reserved_participants = reserved_participants + :participants_to_add
                 WHERE id = :id
                   AND is_available = 1
                   AND EXISTS (SELECT 1 FROM activite a JOIN activite_categorie c ON c.id = a.category_id WHERE a.id = activite_session.activity_id AND a.is_available = 1 AND c.is_active = 1)
                   AND starts_at > :now
                   AND capacity - reserved_participants >= :required_participants',
                [
                    'participants_to_add' => $participants,
                    'required_participants' => $participants,
                    'id' => $session->getId(),
                    'now' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
                ],
                [
                    'participants_to_add' => ParameterType::INTEGER,
                    'required_participants' => ParameterType::INTEGER,
                    'id' => ParameterType::INTEGER,
                    'now' => ParameterType::STRING,
                ],
            );
            if ($affected !== 1) {
                throw new \DomainException('Il ne reste pas assez de places pour cette séance.');
            }

            $reservation = (new ActiviteReservation())
                ->setUser($user)
                ->setSession($session)
                ->setParticipants($participants)
                ->setUnitPrice($price)
                ->setTotalPrice(round($price * $participants, 2))
                ->setStatus(ActiviteReservation::STATUS_PENDING);
            $this->em->persist($reservation);
            $this->em->flush();
            $this->em->refresh($session);
        });

        return $reservation;
    }

    public function changeStatus(ActiviteReservation $reservation, string $newStatus): void
    {
        if (!isset(ActiviteReservation::STATUSES[$newStatus])) {
            throw new \DomainException('Statut de réservation invalide.');
        }
        $oldStatus = $reservation->getStatus();
        $oldBlocking = in_array($oldStatus, ActiviteReservation::BLOCKING_STATUSES, true);
        $newBlocking = in_array($newStatus, ActiviteReservation::BLOCKING_STATUSES, true);
        $session = $reservation->getSession();
        if (!$session) {
            throw new \LogicException('La réservation ne référence aucune séance.');
        }

        $this->em->getConnection()->transactional(function () use ($reservation, $oldStatus, $newStatus, $oldBlocking, $newBlocking, $session): void {
            if ($oldStatus !== $newStatus) {
                $changed = $this->em->getConnection()->executeStatement(
                    'UPDATE activite_reservation SET status = :new_status WHERE id = :id AND status = :old_status',
                    [
                        'new_status' => $newStatus,
                        'id' => $reservation->getId(),
                        'old_status' => $oldStatus,
                    ],
                    [
                        'new_status' => ParameterType::STRING,
                        'id' => ParameterType::INTEGER,
                        'old_status' => ParameterType::STRING,
                    ],
                );
                if ($changed !== 1) {
                    throw new \DomainException('Cette réservation a déjà été modifiée.');
                }
            }

            if ($oldBlocking !== $newBlocking) {
                $delta = $newBlocking ? '+' : '-';
                $capacityCondition = $newBlocking
                    ? 'AND is_available = 1 AND capacity - reserved_participants >= :required_participants AND starts_at > :now AND EXISTS (SELECT 1 FROM activite a JOIN activite_categorie c ON c.id = a.category_id WHERE a.id = activite_session.activity_id AND a.is_available = 1 AND c.is_active = 1)'
                    : 'AND reserved_participants >= :required_participants';
                $parameters = [
                    'participants_delta' => $reservation->getParticipants(),
                    'required_participants' => $reservation->getParticipants(),
                    'id' => $session->getId(),
                ];
                $types = [
                    'participants_delta' => ParameterType::INTEGER,
                    'required_participants' => ParameterType::INTEGER,
                    'id' => ParameterType::INTEGER,
                ];
                if ($newBlocking) {
                    $parameters['now'] = (new \DateTimeImmutable())->format('Y-m-d H:i:s');
                    $types['now'] = ParameterType::STRING;
                }
                $affected = $this->em->getConnection()->executeStatement(
                    'UPDATE activite_session
                     SET reserved_participants = reserved_participants '.$delta.' :participants_delta
                     WHERE id = :id '.$capacityCondition,
                    $parameters,
                    $types,
                );
                if ($affected !== 1) {
                    throw new \DomainException($newBlocking
                        ? 'La capacité de cette séance est insuffisante pour réactiver la réservation.'
                        : 'Impossible de libérer les places de cette réservation.');
                }
            }

            $reservation->setStatus($newStatus);
            $this->em->flush();
            $this->em->refresh($session);
        });
    }
}
