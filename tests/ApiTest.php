<?php

declare(strict_types=1);

namespace Algorithms\Tests;

use Algorithms\Http\Api;
use PHPUnit\Framework\TestCase;

final class ApiTest extends TestCase
{
    public function testListsAllAlgorithms(): void
    {
        $response = new Api()->handle('GET', '/api/algorithms');

        self::assertSame(200, $response->status);
        self::assertSame(
            ['bubble', 'insertion', 'selection', 'counting', 'quick'],
            array_column($response->body['algorithms'], 'id'),
        );
    }

    public function testSortsAndReturnsStepsAsJson(): void
    {
        $response = new Api()->handle('POST', '/api/sort', body: '{"algorithm":"bubble","numbers":[3,1,2]}');

        self::assertSame(200, $response->status);
        self::assertSame([1, 2, 3], $response->body['sorted']);

        $json = json_decode($response->encode(), true);
        self::assertSame(['type' => 'compare', 'indices' => [0, 1]], $json['steps'][0]);
        self::assertSame(\count($json['steps']), $json['stats']['steps']);
    }

    public function testSearches(): void
    {
        $response = new Api()->handle('POST', '/api/search', body: '{"numbers":[1,4,9,16],"target":9}');

        self::assertSame(200, $response->status);
        self::assertSame(2, $response->body['index']);
        self::assertTrue($response->body['found']);
    }

    public function testGeneratesRandomNumbersWithinLimits(): void
    {
        $response = new Api()->handle('GET', '/api/random', ['count' => '30']);

        self::assertSame(200, $response->status);
        self::assertCount(30, $response->body['numbers']);
        foreach ($response->body['numbers'] as $number) {
            self::assertGreaterThanOrEqual(Api::MIN_VALUE, $number);
            self::assertLessThanOrEqual(Api::MAX_VALUE, $number);
        }
    }

    /** @return iterable<string, array{string, string, string, array<string, string>}> */
    public static function badRequests(): iterable
    {
        yield 'invalid json' => ['POST', '/api/sort', '{nope', []];
        yield 'unknown algorithm' => ['POST', '/api/sort', '{"algorithm":"bogo","numbers":[2,1]}', []];
        yield 'numbers not a list' => ['POST', '/api/sort', '{"algorithm":"quick","numbers":{"a":1}}', []];
        yield 'non-integers' => ['POST', '/api/sort', '{"algorithm":"quick","numbers":[1,"2"]}', []];
        yield 'too few numbers' => ['POST', '/api/sort', '{"algorithm":"quick","numbers":[1]}', []];
        yield 'value too large' => ['POST', '/api/sort', '{"algorithm":"quick","numbers":[1,100000]}', []];
        yield 'unsorted search input' => ['POST', '/api/search', '{"numbers":[3,1],"target":1}', []];
        yield 'missing target' => ['POST', '/api/search', '{"numbers":[1,3]}', []];
        yield 'random count too big' => ['GET', '/api/random', '', ['count' => '5000']];
        yield 'random count not a number' => ['GET', '/api/random', '', ['count' => 'abc']];
    }

    /** @param array<string, string> $query */
    #[\PHPUnit\Framework\Attributes\DataProvider('badRequests')]
    public function testRejectsBadInputWith422(string $method, string $path, string $body, array $query): void
    {
        $response = new Api()->handle($method, $path, $query, $body);

        self::assertSame(422, $response->status);
        self::assertArrayHasKey('error', $response->body);
    }

    public function testUnknownRouteIs404(): void
    {
        self::assertSame(404, new Api()->handle('GET', '/api/nothing')->status);
    }
}
