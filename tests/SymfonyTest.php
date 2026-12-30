<?php

declare(strict_types=1);

namespace ScraperCheck\Symfony\Tests;

use PHPUnit\Framework\TestCase;
use ScraperCheck\Passes;
use ScraperCheck\ScraperCheck;
use ScraperCheck\Testing;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class SymfonyTest extends TestCase
{
    private static string $folder;

    public static function setUpBeforeClass(): void
    {
        self::$folder = sys_get_temp_dir() . '/scraper-check-symfony-' . bin2hex(random_bytes(4));
    }

    public static function tearDownAfterClass(): void
    {
        (new Filesystem())->remove(self::$folder);
    }

    protected function tearDown(): void
    {
        restore_exception_handler();
    }

    private static function ask(Site $site, string $address, string $path = '/item/1', array $headers = [], ?string $body = null): Response
    {
        $request = Request::create("https://shop.example$path", $body === null ? 'GET' : 'POST', server: ['REMOTE_ADDR' => '127.0.0.1'], content: $body);
        $request->headers->add([...Testing::BROWSER, 'X-Real-IP' => $address, ...($body === null ? [] : ['Content-Type' => 'application/x-www-form-urlencoded']), ...$headers]);

        return $site->handle($request);
    }

    public function testAskedAndNotAskedAgain(): void
    {
        $site = new Site(self::$folder);
        self::assertSame('the page', self::ask($site, Testing::HOME)->getContent());
        $asked = self::ask($site, Testing::CLOUD, '/item/1?a=1&b=2');
        self::assertSame(403, $asked->getStatusCode());
        self::assertStringContainsString('name="next" value="/item/1?a=1&amp;b=2"', (string) $asked->getContent());
        self::assertStringContainsString("frame-src 'self' https://challenges.cloudflare.com", (string) $asked->headers->get('Content-Security-Policy'));
        self::assertSame("default-src 'self'", self::ask($site, Testing::HOME)->headers->get('Content-Security-Policy'));
        $pass = Passes::COOKIE . '=' . Passes::make('secret-key', time() + 99);
        self::assertSame(200, self::ask($site, Testing::CLOUD, headers: ['Cookie' => $pass])->getStatusCode());
        self::assertSame([404, 403], [self::ask($site, Testing::HOME, '/nothing')->getStatusCode(), self::ask($site, Testing::CLOUD, '/item/2')->getStatusCode()]);
    }

    public function testTheChecksOwnPage(): void
    {
        $site = new Site(self::$folder);
        self::assertSame('text/css; charset=utf-8', self::ask($site, Testing::CLOUD, '/are-you-human/style.css')->headers->get('Content-Type'));
        self::assertSame(200, self::ask($site, Testing::HOME, '/are-you-human/?next=/x')->getStatusCode());
        self::assertSame(403, self::ask($site, Testing::CLOUD, '/are-you-human/', body: 'next=/item/1')->getStatusCode());
        // Passing for real: the same container, with a provider that needs no internet.
        $check = new ScraperCheck($site->getContainer()->get(ScraperCheck::class)->settings, ask: Testing::provider());
        $listener = new \ScraperCheck\Symfony\Listener($check);
        $request = Request::create('https://shop.example/are-you-human/', 'POST', server: ['REMOTE_ADDR' => '127.0.0.1'], content: 'cf-turnstile-response=good&next=/item/1');
        $request->headers->set('Content-Type', 'application/x-www-form-urlencoded');
        $listener->own($event = new \Symfony\Component\HttpKernel\Event\RequestEvent($site, $request, Site::MAIN_REQUEST));
        self::assertSame([303, '/item/1'], [$event->getResponse()->getStatusCode(), $event->getResponse()->headers->get('Location')]);
        self::assertSame(Passes::COOKIE, $event->getResponse()->headers->getCookies()[0]->getName());
    }

    public function testWhatIsntAsked(): void
    {
        $site = new Site(self::$folder);
        self::assertSame(200, self::ask($site, Testing::CLOUD, '/feed')->getStatusCode());
        self::assertSame(200, self::ask($site, Testing::CLOUD, headers: ['Authorization' => 'Basic ' . base64_encode('me:pw'), 'PHP_AUTH_USER' => 'me', 'PHP_AUTH_PW' => 'pw'])->getStatusCode());
        self::assertSame(200, self::ask(new Site(self::$folder, ['exempt_paths' => ['/item/']]), Testing::CLOUD)->getStatusCode());
    }

    public function testTheVisitorsAddress(): void
    {
        $site = new Site(self::$folder, ['address_header' => '']);
        Request::setTrustedProxies(['127.0.0.1'], Request::HEADER_X_FORWARDED_FOR);
        try {
            self::assertSame(403, self::ask($site, '', headers: ['X-Forwarded-For' => Testing::CLOUD])->getStatusCode());
            self::assertSame(200, self::ask($site, '', headers: ['X-Forwarded-For' => Testing::HOME])->getStatusCode());
        } finally {
            Request::setTrustedProxies([], -1);
        }
    }

    public function testCommand(): void
    {
        $site = new Site(self::$folder);
        $command = new CommandTester((new Application($site))->find('scraper-check'));
        self::assertSame(0, $command->execute(['what' => 'explain', 'about' => Testing::CLOUD]));
        self::assertStringContainsString('yes: Rented server', $command->getDisplay());
        self::assertSame(2, $command->execute(['what' => 'nothing']));
    }

    public function testAMistakeInTheSettings(): void
    {
        $site = new Site(self::$folder, ['site_keys' => 'x']);
        $this->expectExceptionMessage("There is no setting called 'site_keys'");
        $site->boot();
    }
}
