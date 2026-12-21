# Algorithms, step by step

Classic sorting and searching algorithms written in modern **PHP 8.6**, plus a **React** visualizer that lets you watch every comparison and swap.

All the sorting and searching happens in PHP. The PHP code records each operation it performs, and the browser only replays that recording. It never compares or sorts anything itself.

> **Background:** I started this repository in 2021 as a learning project while studying at the IT Talents academy. In 2026 I revived it with Claude: it now runs on PHP 8.6, has tests and a JSON API, and comes with a visualizer.

## What's inside

| Algorithm | Best | Average | Worst | Extra memory | Notes |
|---|---|---|---|---|---|
| Bubble sort | O(n) | O(n²) | O(n²) | O(1) | Each pass checks one fewer element; stops early once a pass makes no swaps |
| Insertion sort | O(n) | O(n²) | O(n²) | O(1) | Stops shifting an element as soon as it is in place |
| Selection sort | O(n²) | O(n²) | O(n²) | O(1) | Double-ended: places the minimum and the maximum in the same pass |
| Counting sort | O(n + k) | O(n + k) | O(n + k) | O(k) | No comparisons between elements; the value range *k* is capped |
| Quick sort | O(n log n) | O(n log n) | O(n²) | O(log n) | Median-of-three pivot, so sorted input stays fast |
| Binary search | O(1) | O(log n) | O(log n) | O(1) | Iterative; returns `null` when the value is missing |

## Quick start

You only need [Docker](https://www.docker.com/):

```bash
docker compose up
```

Then open **http://localhost:5173**. Pick an algorithm, generate or type some numbers, press **Sort**, and watch. When the list is sorted you can also run a binary search on it.

Keyboard shortcuts in the visualizer: **Space** plays or pauses, **← / →** step back or forward, **Home / End** jump to the start or end.

### Deploy for free (Render)

`Dockerfile` in the repository root builds one image with the PHP API and the React visualizer,
served together by PHP's built-in server on `$PORT` (see `deploy/router.php`). `render.yaml` describes a
free Render web service for it: in Render, choose **New → Blueprint** and pick this repository.
Free Render services sleep after 15 minutes without traffic and take about a minute to wake up.

### Without Docker

You need PHP 8.6 with `mbstring`, Composer and a current Node.js LTS:

```bash
composer install
composer serve                    # PHP API on http://localhost:8000

cd frontend
npm install
npm run dev                       # visualizer on http://localhost:5173
```

### From the command line

```bash
php bin/demo.php quick            # or: bubble, insertion, selection, counting
```

```
Algorithm: Quick Sort
Unsorted:  [90, -51, 32, -10, -82, 30, -39, -5, -24, -52, 89]
Sorted:    [-82, -52, -51, -39, -24, -10, -5, 30, 32, 89, 90]
Work:      38 comparisons, 19 swaps, 0 writes
Binary search: 64 is not in the list (3 steps).
```

### Use it from code

```php
use Algorithms\Sorting\{Algorithm, Sorter};
use Algorithms\Searching\BinarySearch;

$result = new Sorter()->sort(Algorithm::Quick, [5, 3, 8, 1]);
$result->sorted;       // [1, 3, 5, 8]
$result->comparisons;  // how much work it took
$result->steps;        // every compare/swap, in order

new BinarySearch()->search($result->sorted, 5)->index; // 2
```

## How it works

```
React (browser)                          PHP 8.6 (server)
───────────────                          ────────────────
"sort these numbers with quick sort" ──▶ Api ──▶ Sorter ──▶ QuickSort
                                                    │
                                              TracedArray records each
                                              compare / swap / write
                                                    │
frames ◀── replay swaps & writes  ◀──────── JSON: sorted list + steps
```

The algorithms never touch a plain PHP array. They work through `TracedArray`, which has methods like `compare()`, `swap()` and `set()`. This keeps the algorithm code short and readable, and the same code both sorts and produces the trace. A test checks that replaying the trace always gives exactly the sorted result, so the animation always shows what PHP actually did.

### API

| Method | Path | Body / query | Returns |
|---|---|---|---|
| `GET` | `/api/algorithms` | | the algorithms with descriptions and complexity |
| `GET` | `/api/random` | `?count=20` | random numbers from -999 to 999 |
| `POST` | `/api/sort` | `{"algorithm": "quick", "numbers": [3, 1, 2]}` | `sorted`, `steps`, `stats` |
| `POST` | `/api/search` | `{"numbers": [1, 2, 3], "target": 2}` | `index` (or `null`), `steps`, `stats` |

Lists must have 2 to 100 integers between -999 and 999. Invalid input gets a `422` response with an `error` message.

## Project layout

```
src/
  Sorting/          Algorithm catalogue (enum), Sorter, and one class per algorithm
  Searching/        BinarySearch
  Tracing/          TracedArray and the Step records it produces
  Http/             Framework-free JSON API
public/index.php    API entry point
bin/demo.php        Command-line demo (the successor of the original index.php)
tests/              PHPUnit tests
frontend/           React + TypeScript + Vite visualizer
```

## Tests

```bash
docker compose run --rm api vendor/bin/phpunit
# or, with PHP installed locally:
composer test
```

The tests run every algorithm on edge cases: an empty list, one element, sorted, reversed, all equal, many duplicates and negative numbers. They also run every algorithm on 200 random numbers and compare the result with PHP's built-in `sort()`. Other tests cover the step trace, the stats, the performance promises in the table above, and the API's input validation.
