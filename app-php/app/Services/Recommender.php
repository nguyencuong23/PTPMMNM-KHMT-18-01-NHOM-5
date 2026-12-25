<?php

namespace App\Services;

use App\Jobs\TrainRecommendations;
use App\Models\Product;
use Closure;
use GuzzleHttp\Handler\CurlMultiHandler;
use GuzzleHttp\Psr7\AppendStream;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class Recommender
{
    private function api(): PendingRequest
    {
        return Http::baseUrl(config('services.recommender.url'))->acceptJson()
            ->withoutRedirecting()->connectTimeout(1)->timeout(2);
    }

    private function cacheKey(array $codes, bool $perItem = false): string
    {
        if (! $perItem) {
            sort($codes, SORT_STRING);
        }

        return TrainRecommendations::key('suggestions.').Cache::get(TrainRecommendations::key('version'), '').'.'.auth()->id().'.'.($perItem ? 'p.' : '').hash('sha256', json_encode(array_values($codes)));
    }

    public function prefetch(array $codes, bool $perItem = false): void
    {
        $key = $this->cacheKey($codes, $perItem);
        $ranked = $this->rank($codes, $perItem);
        if ($ranked !== null) {
            Cache::put($key, $ranked, 15);
        }
    }

    private function rank(array $codes, bool $perItem = false): ?array
    {
        if (! $codes) {
            return [];
        }

        $payload = ['codes' => array_values($codes)];
        if ($perItem && count($codes) > 1) {
            $payload['per_item'] = true;
        }

        try {
            $response = $this->api()->post('/recommend', $payload);
        } catch (ConnectionException) {
            return null;
        }

        $ranked = $response->json('codes');
        if (! $response->ok() || ! is_array($ranked) || ! array_is_list($ranked)) {
            return null;
        }
        foreach ($ranked as $code) {
            if (! is_string($code) || $code === '' || mb_strlen($code) > 32) {
                return null;
            }
        }

        $basis = $response->json('basis', []);
        $result = [];
        foreach (array_diff(array_unique($ranked), $codes) as $code) {
            $from = $basis[$code] ?? null;
            $result[$code] = in_array($from, $codes, true) ? $from : null;
        }

        return $result;
    }

    public function suggest(array $codes, int $limit = 3, bool $perItem = false, int $offset = 0): ?array
    {
        if (! $codes) {
            return [];
        }

        $key = $this->cacheKey($codes, $perItem);
        if ($offset === 0) {
            $ranked = Cache::pull($key) ?? $this->rank($codes, $perItem);
            if ($perItem && $ranked !== null) {
                Cache::put($key.'.page', $ranked, 60);
            }
        } else {
            $ranked = Cache::get($key.'.page') ?? $this->rank($codes, $perItem);
        }
        if ($ranked === null) {
            return null;
        }

        $result = [];
        $skipped = 0;
        $chunkSize = min(500, max(50, $offset + $limit * 2));
        foreach (array_chunk(array_map('strval', array_keys($ranked)), $chunkSize) as $chunk) {
            $products = Product::active()->with('skus')->whereIn('stock_code', $chunk)->get()->keyBy('stock_code');
            foreach ($chunk as $code) {
                if (isset($products[$code]) && $products[$code]->skus->contains(fn ($sku) => $sku->sellable())) {
                    if ($skipped < $offset) {
                        $skipped++;
                        continue;
                    }
                    $products[$code]->basis_code = $ranked[$code];
                    $result[] = $products[$code];
                    if (count($result) === $limit) {
                        break 2;
                    }
                }
            }
        }

        return $result;
    }

    public function pairs(array $query): ?array
    {
        try {
            $response = $this->api()->withToken((string) config('services.recommender.token'))->get('/pairs', $query);
        } catch (ConnectionException) {
            return null;
        }

        $data = $response->json();
        if (! $response->ok() || ! is_array($data) || Validator::make($data, [
            'stats' => 'present|array',
            'stats.source' => 'required_with:stats|string',
            'stats.until' => 'nullable|date_format:Y-m-d',
            'stats.updated_at' => 'required_with:stats|date',
            'stats.invoices' => 'required_with:stats|integer|min:1',
            'stats.pairs' => 'required_with:stats|integer|min:0',
            'page' => 'required|integer|min:1',
            'total' => 'required|integer|min:0',
            'items' => 'present|array|max:20',
            'items.*.first' => 'required|string|max:32',
            'items.*.second' => 'required|string|max:32',
            'items.*.count' => 'required|integer|min:1',
        ])->fails()) {
            return null;
        }

        return $data;
    }

    public function detail(string $first, string $second): ?array
    {
        return $this->startDetail($first, $second)();
    }

    /** @return Closure(): ?array */
    public function startDetail(string $first, string $second): Closure
    {
        $request = $this->api()->withToken((string) config('services.recommender.token'));
        $handler = extension_loaded('curl') ? new CurlMultiHandler(['select_timeout' => 0.001]) : null;
        if ($handler) {
            $request->setHandler($handler);
        }

        try {
            $promise = $request->async()->get('/pairs/detail', compact('first', 'second'))->buildPromise();
            // Dispatch the local HTTP request before the blocking database read.
            $handler?->tick();
        } catch (ConnectionException) {
            return static fn () => null;
        }

        return function () use ($promise) {
            try {
                $response = $promise->wait();
            } catch (ConnectionException) {
                return null;
            }

            return $response instanceof Response ? $this->parseDetail($response) : null;
        };
    }

    private function parseDetail(Response $response): ?array
    {
        if ($response->status() === 404) {
            return [];
        }
        $data = $response->json();

        return $response->ok() && is_array($data) && Validator::make($data, [
            'invoices' => 'required|array',
            'invoices.*' => 'string|max:32|regex:/^[a-zA-Z0-9._-]+$/',
            'first_total' => 'required|integer|min:1',
            'second_total' => 'required|integer|min:1',
        ])->passes() ? $data : null;
    }

    public function progress(): ?array
    {
        try {
            $response = $this->api()->get('/progress');
        } catch (ConnectionException) {
            return null;
        }
        $data = $response->json();

        return $response->ok() && in_array($data['stage'] ?? null, ['counting', 'saving'], true)
            && is_int($data['done'] ?? null) && is_int($data['total'] ?? null) ? $data : null;
    }

    private function sendBaskets(string $path, array $fields, $invoices): Response
    {
        $prefix = substr(json_encode($fields, JSON_THROW_ON_ERROR), 0, -1).',"invoices":{';
        $body = new AppendStream([
            Utils::streamFor($prefix),
            Utils::streamFor($invoices),
            Utils::streamFor('}}'),
        ]);

        return $this->api()->withToken((string) config('services.recommender.token'))
            ->timeout(600)->withBody($body, 'application/json')->post($path);
    }

    public function evaluate(string $id, $invoices, int $count): ?array
    {
        $response = $this->sendBaskets('/evaluate', ['run_id' => $id], $invoices);
        $data = $response->json();
        if (! $response->ok() || ! is_array($data) || Validator::make($data, [
            'tested' => 'required|integer|min:0', 'skipped' => 'required|integer|min:0',
            'hits' => 'required|integer|min:0|lte:tested', 'baseline' => 'required|integer|min:0|lte:tested',
        ])->fails() || $count !== $data['tested'] + $data['skipped']) {
            return null;
        }

        return $data;
    }

    public function train(string $id, string $source, ?string $until, $invoices, int $count, array $sold): bool
    {
        $response = $this->sendBaskets('/train', [
            'run_id' => $id, 'source' => $source, 'until' => $until, 'sold' => (object) $sold,
        ], $invoices);

        if (! $response->ok() || $response->json('invoices') !== $count
            || $response->json('source') !== $source || $response->json('run_id') !== $id
            || $response->json('until') !== $until
            || (Cache::get(TrainRecommendations::key('active'))['id'] ?? null) !== $id) {
            return false;
        }

        try {
            $published = $this->api()->withToken((string) config('services.recommender.token'))
                ->timeout(10)->post('/publish/'.$id);
        } catch (ConnectionException) {
            $published = $this->api()->get('/status');
        }

        return $published->ok() && $published->json('run_id') === $id;
    }

    public function embeddingStatus(): ?array
    {
        try {
            $response = $this->api()->get('/embeddings/status');
        } catch (ConnectionException) {
            return null;
        }

        $data = $response->json();
        if (! $response->ok() || ! is_array($data)) {
            return null;
        }
        if ($data === []) {
            return [];
        }

        return Validator::make($data, [
            'model' => 'required|string',
            'count' => 'required|integer|min:1',
            'top_k' => 'required|integer|min:0',
            'min_score' => 'nullable|numeric|min:0|max:1',
            'updated_at' => 'required|date',
        ])->passes() ? $data : null;
    }

    public function trainEmbeddings(array $items): ?array
    {
        try {
            $response = $this->api()->withToken((string) config('services.recommender.token'))
                ->timeout(600)->post('/embeddings/train', ['items' => $items]);
        } catch (ConnectionException) {
            return null;
        }

        if ($response->status() === 409) {
            return ['conflict' => true];
        }

        $data = $response->json();
        if (! $response->ok() || ! is_array($data) || Validator::make($data, [
            'model' => 'required|string',
            'count' => 'required|integer|min:1',
            'top_k' => 'required|integer|min:0',
            'min_score' => 'nullable|numeric|min:0|max:1',
            'updated_at' => 'required|date',
        ])->fails()) {
            return null;
        }

        Cache::put(TrainRecommendations::key('version'), (string) Str::uuid(), 60);

        return $data;
    }

    public function updateEmbeddingThreshold(float $minScore): ?array
    {
        try {
            $response = $this->api()->withToken((string) config('services.recommender.token'))
                ->post('/embeddings/threshold', ['min_score' => $minScore]);
        } catch (ConnectionException) {
            return null;
        }

        $data = $response->json();
        if (! $response->ok() || ! is_array($data) || Validator::make($data, [
            'model' => 'required|string',
            'count' => 'required|integer|min:1',
            'top_k' => 'required|integer|min:0',
            'min_score' => 'required|numeric|min:0|max:1',
            'updated_at' => 'required|date',
        ])->fails()) {
            return null;
        }

        Cache::put(TrainRecommendations::key('version'), (string) Str::uuid(), 60);

        return $data;
    }

    public function similarEmbeddings(string $code): ?array
    {
        try {
            $response = $this->api()->withToken((string) config('services.recommender.token'))
                ->get('/embeddings/similar', ['code' => $code]);
        } catch (ConnectionException) {
            return null;
        }

        $data = $response->json();
        if (! $response->ok() || ! is_array($data) || Validator::make($data, [
            'code' => 'required|string|max:32',
            'items' => 'present|array|max:20',
            'items.*.code' => 'required|string|max:32',
            'items.*.score' => 'required|numeric|min:0|max:1',
        ])->fails()) {
            return null;
        }

        return $data['items'];
    }
}
