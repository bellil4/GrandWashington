<?php

namespace App\Tests\Service;

use App\Entity\Activite;
use App\Entity\ActiviteCategorie;
use App\Entity\ActiviteReservation;
use App\Entity\ActiviteSession;
use App\Entity\User;
use App\Security\Voter\ActiviteReservationVoter;
use App\Service\ActiviteBookingManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

class ActiviteBookingManagerTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private ActiviteSession $session;
    private User $user;

    protected function setUp(): void
    {
        $_SERVER['DATABASE_URL'] = $_ENV['DATABASE_URL'] = 'sqlite:///:memory:';
        parent::setUp();
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConfiguration()->setUseSchemaEditorApi(true);
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());

        $category = (new ActiviteCategorie())->setName('Sport')->setSlug('sport');
        $activity = (new Activite())
            ->setName('Tennis')
            ->setSlug('tennis')
            ->setShortDescription('Court extérieur')
            ->setDescription('Séance de tennis en plein air.')
            ->setPrice('37.50')
            ->setDurationMinutes(60)
            ->setLocation('Court principal')
            ->setCapacity(3)
            ->setCategory($category);
        $this->session = (new ActiviteSession())
            ->setActivity($activity)
            ->setStartsAt(new \DateTimeImmutable('+2 days 10:00'))
            ->setEndsAt(new \DateTimeImmutable('+2 days 11:00'))
            ->setCapacity(3);
        $this->user = (new User())
            ->setEmail('client@example.test')
            ->setPassword('test-hash')
            ->setFirstName('Jean')
            ->setLastName('Client');
        $otherUser = (new User())
            ->setEmail('other@example.test')
            ->setPassword('test-hash')
            ->setFirstName('Autre')
            ->setLastName('Client');

        $this->em->persist($category);
        $this->em->persist($activity);
        $this->em->persist($this->session);
        $this->em->persist($this->user);
        $this->em->persist($otherUser);
        $this->em->flush();
    }

    public function testBookingUsesDatabasePriceAndAtomicallyEnforcesCapacity(): void
    {
        $manager = static::getContainer()->get(ActiviteBookingManager::class);
        $reservation = $manager->book($this->session, $this->user, 2);

        self::assertSame(37.5, $reservation->getUnitPrice());
        self::assertSame(75.0, $reservation->getTotalPrice());
        self::assertSame(2, $this->session->getReservedParticipants());

        try {
            $manager->book($this->session, $this->user, 2);
            self::fail('A booking larger than the remaining capacity should be rejected.');
        } catch (\DomainException) {
            self::assertSame(2, $this->session->getReservedParticipants());
        }

        $manager->changeStatus($reservation, ActiviteReservation::STATUS_CANCELLED);
        self::assertSame(0, $this->session->getReservedParticipants());

        $reservation->setStatus(ActiviteReservation::STATUS_PENDING);
        try {
            $manager->changeStatus($reservation, ActiviteReservation::STATUS_CANCELLED);
            self::fail('A stale reservation status must not release capacity twice.');
        } catch (\DomainException) {
            self::assertSame(0, $this->session->getReservedParticipants());
        }
    }

    public function testVoterRestrictsActivityReservationsToTheirOwner(): void
    {
        $reservation = (new ActiviteReservation())
            ->setUser($this->user)
            ->setSession($this->session)
            ->setParticipants(1)
            ->setUnitPrice(37.5)
            ->setTotalPrice(37.5);
        $this->em->persist($reservation);
        $this->em->flush();
        $otherUser = $this->em->getRepository(User::class)->findOneBy(['email' => 'other@example.test']);
        $voter = new ActiviteReservationVoter();

        self::assertSame(
            VoterInterface::ACCESS_GRANTED,
            $voter->vote(new UsernamePasswordToken($this->user, 'main', ['ROLE_USER']), $reservation, [ActiviteReservationVoter::VIEW]),
        );
        self::assertSame(
            VoterInterface::ACCESS_DENIED,
            $voter->vote(new UsernamePasswordToken($otherUser, 'main', ['ROLE_USER']), $reservation, [ActiviteReservationVoter::VIEW]),
        );
    }
}
