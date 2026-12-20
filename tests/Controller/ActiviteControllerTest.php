<?php

namespace App\Tests\Controller;

use App\Entity\Activite;
use App\Entity\ActiviteCategorie;
use App\Entity\ActiviteReservation;
use App\Entity\ActiviteSession;
use App\Entity\User;
use App\Repository\ActiviteReservationRepository;
use App\Service\ActiviteBookingManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ActiviteControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private Activite $activity;
    private ActiviteSession $session;
    private User $clientUser;
    private User $otherUser;
    private User $adminUser;

    protected function setUp(): void
    {
        $_SERVER['DATABASE_URL'] = $_ENV['DATABASE_URL'] = 'sqlite:///:memory:';
        parent::setUp();
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConfiguration()->setUseSchemaEditorApi(true);
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());

        $category = (new ActiviteCategorie())->setName('Sport')->setSlug('sport');
        $this->activity = (new Activite())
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
            ->setActivity($this->activity)
            ->setStartsAt(new \DateTimeImmutable('+3 days 10:00'))
            ->setEndsAt(new \DateTimeImmutable('+3 days 11:00'))
            ->setCapacity(3);
        $this->clientUser = $this->user('client@example.test', 'Client', 'Normal');
        $this->otherUser = $this->user('other@example.test', 'Autre', 'Client');
        $this->adminUser = $this->user('admin@example.test', 'Admin', 'Hotel', ['ROLE_ADMIN']);

        foreach ([$category, $this->activity, $this->session, $this->clientUser, $this->otherUser, $this->adminUser] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
    }

    public function testPublicPagesAndAdminRoleProtection(): void
    {
        $this->client->request('GET', '/chambres');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/services');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/activites');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.activity-card', 'Tennis');

        $this->client->request('GET', '/activites/tennis');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Tennis');
        self::assertSelectorExists('#booking');

        $this->client->request('GET', '/admin/activites');
        self::assertResponseRedirects();

        $this->client->loginUser($this->clientUser);
        $this->client->request('GET', '/admin/activites');
        self::assertResponseStatusCodeSame(403);

        $this->client->loginUser($this->adminUser);
        $this->client->request('GET', '/admin/activites');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/admin/activites/nouvelle');
        self::assertResponseIsSuccessful();
    }

    public function testAuthenticatedBookingAndAccountIsolation(): void
    {
        $manager = static::getContainer()->get(ActiviteBookingManager::class);
        $otherBooking = $manager->book($this->session, $this->otherUser, 1);
        $this->client->loginUser($this->clientUser);
        $crawler = $this->client->request('GET', '/activites/tennis');
        $form = $crawler->filter('[data-activity-booking]')->form();
        $form['activite_booking[session]'] = (string) $this->session->getId();
        $form['activite_booking[participants]'] = '2';
        $this->client->submit($form);
        self::assertResponseRedirects();

        $ownBooking = $this->em->getRepository(ActiviteReservation::class)->findOneBy(['user' => $this->clientUser]);
        self::assertNotNull($ownBooking);
        $visibleBookings = static::getContainer()->get(ActiviteReservationRepository::class)
            ->forUserQuery($this->clientUser)->getQuery()->getResult();
        self::assertCount(1, $visibleBookings);
        self::assertSame($ownBooking->getId(), $visibleBookings[0]->getId());

        $this->client->request('GET', '/mon-compte/activites');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', $ownBooking->getReference());
        self::assertSelectorTextNotContains('body', $otherBooking->getReference());
        $this->client->request('GET', '/mon-compte/activites/'.$ownBooking->getReference());
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/mon-compte/activites/'.$otherBooking->getReference());
        self::assertResponseStatusCodeSame(403);

        $this->client->loginUser($this->adminUser);
        $this->client->request('GET', '/admin/reservations-activites');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', $otherBooking->getReference());
        $this->client->request('GET', '/admin/reservations-activites/'.$ownBooking->getId());
        self::assertResponseIsSuccessful();
    }

    public function testAdministratorCanCreateEditAndDeleteActivityWithImage(): void
    {
        $this->client->loginUser($this->adminUser);
        $tempImage = $this->temporaryPng();
        $uploadedImage = null;

        try {
            $crawler = $this->client->request('GET', '/admin/activites/nouvelle');
            $form = $crawler->filter('form[enctype="multipart/form-data"]')->form();
            $form['activite[name]'] = 'Yoga douceur';
            $form['activite[category]'] = (string) $this->activity->getCategory()->getId();
            $form['activite[shortDescription]'] = 'Une pause de bien-être.';
            $form['activite[description]'] = 'Séance de yoga guidée dans un espace calme.';
            $form['activite[price]'] = '45.00';
            $form['activite[durationMinutes]'] = '60';
            $form['activite[location]'] = 'Studio bien-être';
            $form['activite[capacity]'] = '10';
            $form['activite[imageFile]']->upload(new UploadedFile($tempImage, 'yoga.png', 'image/png', null, true));
            $this->client->submit($form);
            self::assertResponseRedirects();

            $activity = $this->em->getRepository(Activite::class)->findOneBy(['name' => 'Yoga douceur']);
            self::assertNotNull($activity);
            self::assertSame('yoga-douceur', $activity->getSlug());
            self::assertNotNull($activity->getImage());
            $uploadedImage = dirname(__DIR__, 2).'/public/uploads/activities/'.$activity->getImage();
            self::assertFileExists($uploadedImage);

            $crawler = $this->client->request('GET', '/admin/activites/'.$activity->getId().'/seances/nouvelle');
            $form = $crawler->filter('form[method="post"]')->form();
            $form['activite_session[capacity]'] = '8';
            $this->client->submit($form);
            self::assertResponseRedirects();
            $session = $this->em->getRepository(ActiviteSession::class)->findOneBy(['activity' => $activity]);
            self::assertNotNull($session);
            self::assertSame(8, $session->getCapacity());

            $crawler = $this->client->request('GET', '/admin/activites/'.$activity->getId().'/modifier');
            $form = $crawler->filter('form[enctype="multipart/form-data"]')->form();
            $form['activite[name]'] = 'Yoga du matin';
            $this->client->submit($form);
            self::assertResponseRedirects();
            $this->em->clear();
            $activity = $this->em->find(Activite::class, $activity->getId());
            self::assertSame('yoga-du-matin', $activity->getSlug());

            $crawler = $this->client->request('GET', '/admin/activites/'.$activity->getId());
            $form = $crawler->filter('form[action="/admin/activites/'.$activity->getId().'/supprimer"]')->form();
            $this->client->submit($form);
            self::assertResponseRedirects();
            self::assertNull($this->em->getRepository(Activite::class)->find($activity->getId()));
            self::assertFileDoesNotExist($uploadedImage);
        } finally {
            if (is_file($tempImage)) {
                unlink($tempImage);
            }
            if ($uploadedImage && is_file($uploadedImage)) {
                unlink($uploadedImage);
            }
        }
    }

    /** @param list<string> $roles */
    private function user(string $email, string $firstName, string $lastName, array $roles = []): User
    {
        return (new User())
            ->setEmail($email)
            ->setPassword('test-hash')
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setRoles($roles);
    }

    private function temporaryPng(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'gw-activity-');
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScL1vQAAAABJRU5ErkJggg==', true));
        return $path;
    }
}
