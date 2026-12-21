<?php

declare(strict_types=1);

namespace Algorithms\Http;

use Algorithms\RandomNumbers;
use Algorithms\Searching\BinarySearch;
use Algorithms\Sorting\Algorithm;
use Algorithms\Sorting\Sorter;
use InvalidArgumentException;
use JsonException;

/**
 * The JSON API behind the visualizer. All sorting and searching happens here;
 * the browser only replays the steps it gets back.
 *
 *   GET  /api/algorithms                     list algorithms with their complexity
 *   GET  /api/random?count=20                random numbers to sort
 *   POST /api/sort   {algorithm, numbers}    sorted list + recorded steps
 *   POST /api/search {numbers, target}       binary search + recorded steps
 *
 * Kept framework-free on purpose: `handle()` is a pure function of the
 * request, which makes it easy to test.
 */
final class Api
{
    public const int MIN_COUNT = 2;
    public const int MAX_COUNT = 100;
    public const int MIN_VALUE = -999;
    public const int MAX_VALUE = 999;

    public function __construct(
        private readonly Sorter $sorter = new Sorter(),
        private readonly BinarySearch $binarySearch = new BinarySearch(),
        private readonly RandomNumbers $randomNumbers = new RandomNumbers(),
    ) {
    }

    /** @param array<string, string> $query */
    public function handle(string $method, string $path, array $query = [], string $body = ''): JsonResponse
    {
        try {
            return match ([$method, rtrim($path, '/')]) {
                ['GET', '/api/algorithms'] => $this->listAlgorithms(),
                ['GET', '/api/random'] => $this->random($query),
                ['POST', '/api/sort'] => $this->sort(self::decodeJson($body)),
                ['POST', '/api/search'] => $this->search(self::decodeJson($body)),
                default => JsonResponse::error(404, "No route for $method $path."),
            };
        } catch (InvalidArgumentException $e) {
            return JsonResponse::error(422, $e->getMessage());
        }
    }

    private function listAlgorithms(): JsonResponse
    {
        return JsonResponse::ok([
            'algorithms' => array_map(static fn (Algorithm $a): array => $a->toArray(), Algorithm::cases()),
            'limits' => [
                'minCount' => self::MIN_COUNT,
                'maxCount' => self::MAX_COUNT,
                'minValue' => self::MIN_VALUE,
                'maxValue' => self::MAX_VALUE,
            ],
        ]);
    }

    /** @param array<string, string> $query */
    private function random(array $query): JsonResponse
    {
        $count = filter_var($query['count'] ?? '20', FILTER_VALIDATE_INT);
        if ($count === false || $count < self::MIN_COUNT || $count > self::MAX_COUNT) {
            throw new InvalidRequest(\sprintf('"count" must be an integer from %d to %d.', self::MIN_COUNT, self::MAX_COUNT));
        }

        return JsonResponse::ok([
            'numbers' => $this->randomNumbers->generate($count, self::MIN_VALUE, self::MAX_VALUE),
        ]);
    }

    /** @param array<mixed> $request */
    private function sort(array $request): JsonResponse
    {
        $algorithm = Algorithm::tryFrom((string) ($request['algorithm'] ?? ''))
            ?? throw new InvalidRequest(
                'Unknown "algorithm". Use one of: ' . implode(', ', array_column(Algorithm::cases(), 'value')) . '.',
            );

        $result = $this->sorter->sort($algorithm, self::validNumbers($request['numbers'] ?? null));

        return JsonResponse::ok($result->toArray());
    }

    /** @param array<mixed> $request */
    private function search(array $request): JsonResponse
    {
        $target = $request['target'] ?? null;
        if (!\is_int($target)) {
            throw new InvalidRequest('"target" must be an integer.');
        }

        $result = $this->binarySearch->search(self::validNumbers($request['numbers'] ?? null), $target);

        return JsonResponse::ok($result->toArray());
    }

    /** @return list<int> */
    private static function validNumbers(mixed $numbers): array
    {
        if (!\is_array($numbers) || !array_is_list($numbers) || !array_all($numbers, static fn (mixed $n): bool => \is_int($n))) {
            throw new InvalidRequest('"numbers" must be a list of integers.');
        }

        $count = \count($numbers);
        if ($count < self::MIN_COUNT || $count > self::MAX_COUNT) {
            throw new InvalidRequest(\sprintf('Send between %d and %d numbers, got %d.', self::MIN_COUNT, self::MAX_COUNT, $count));
        }

        if (array_any($numbers, static fn (int $n): bool => $n < self::MIN_VALUE || $n > self::MAX_VALUE)) {
            throw new InvalidRequest(\sprintf('Numbers must be between %d and %d.', self::MIN_VALUE, self::MAX_VALUE));
        }

        return $numbers;
    }

    /** @return array<mixed> */
    private static function decodeJson(string $body): array
    {
        try {
            $decoded = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidRequest('The request body must be valid JSON.');
        }

        if (!\is_array($decoded)) {
            throw new InvalidRequest('The request body must be a JSON object.');
        }

        return $decoded;
    }
}
