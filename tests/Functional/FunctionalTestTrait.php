<?php

declare(strict_types=1);

namespace Tests\Tmonier\SyliusChannelAccessPlugin\Functional;

use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\Tmonier\SyliusChannelAccessPlugin\ChannelAccessTestTrait;

trait FunctionalTestTrait
{
    use ChannelAccessTestTrait;

    private KernelBrowser $client;

    private ?Response $rawResponse = null;

    protected function setUp(): void
    {
        $this->startScenario();
    }

    private function startScenario(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot();
        $this->beginTestTransaction();
    }

    protected function tearDown(): void
    {
        $this->rollBackTestTransaction();
        parent::tearDown();
    }

    private function loginCustomer(): void
    {
        $this->client->loginUser($this->shopUser(), 'shop');
    }

    private function get(string $url): string
    {
        $this->rawResponse = null;
        $this->client->request('GET', $url);

        return (string) $this->client->getResponse()->getContent();
    }

    /**
     * The path reaches the kernel as sent, like `curl --path-as-is`: since Symfony 7.4.28 and 8.2.3, BrowserKit
     * resolves the dot segments of the URL before the request (symfony/symfony#69683).
     */
    private function getRaw(string $path): void
    {
        $this->rawResponse = $this->client->getKernel()->handle(Request::create($path));
    }

    private function response(): Response
    {
        return $this->rawResponse ?? $this->client->getResponse();
    }

    private function statusCode(): int
    {
        return $this->response()->getStatusCode();
    }

    private function location(): string
    {
        return (string) $this->response()->headers->get('Location');
    }

    private function assertRedirectedToLogin(string $message = ''): void
    {
        self::assertSame(302, $this->statusCode(), $message);
        self::assertSame($this->shopUrl('/login'), $this->location(), $message);
    }

    /** A price as the shop formats it in en_US ("$12.34"). */
    private function pricePattern(): string
    {
        return '/\$\d[\d,]*\.\d\d/';
    }

    /** @param list<string> $urls */
    private function assertNoPriceIn(array $urls): void
    {
        foreach ($urls as $url) {
            $html = $this->get($url);
            self::assertSame(200, $this->statusCode(), $url);
            self::assertDoesNotMatchRegularExpression($this->pricePattern(), $html, $url);
        }
    }

    /** @return array<string, string> */
    private function apiHeaders(bool $signedIn = false): array
    {
        $headers = ['CONTENT_TYPE' => 'application/ld+json', 'HTTP_ACCEPT' => 'application/ld+json'];
        if ($signedIn) {
            $jwt = self::getContainer()->get('lexik_jwt_authentication.jwt_manager');
            self::assertInstanceOf(JWTTokenManagerInterface::class, $jwt);
            $headers['HTTP_AUTHORIZATION'] = 'Bearer ' . $jwt->create($this->shopUser());
        }

        return $headers;
    }
}
