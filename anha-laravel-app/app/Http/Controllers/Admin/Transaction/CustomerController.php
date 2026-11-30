<?php

namespace App\Http\Controllers\Admin\Transaction;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Services\ApiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(private readonly ApiClient $api)
    {
    }

    public function index(Request $request): View|RedirectResponse
    {
        return $this->resourceIndex($request, $this->resource(), 'customers');
    }

    private function resource(): array
    {
        return [
            'title' => 'Pelanggan',
            'endpoint' => '/users',
            'path' => '/transaksi/pelanggan',
            'indexView' => 'admin.transactions.customers.index',
            'columns' => [
                ['key' => 'name', 'label' => 'Nama', 'image' => 'photo_full_url'],
                ['key' => 'email', 'label' => 'Kode'],
                ['key' => 'phone', 'label' => 'Telepon'],
                ['key' => 'role', 'label' => 'Tipe', 'type' => 'badge'],
                ['key' => 'address', 'label' => 'Alamat'],
            ],
            'filters' => ['role' => 'Role'],
        ];
    }

    private function resourceIndex(Request $request, array $resource, string $key): View
    {
        $rawLimit = (string) $request->query('limit', '20');
        $perPage = match ($rawLimit) {
            '10', '20', '50', '100' => (int) $rawLimit,
            'all' => 100,
            default => 20,
        };

        $query = [
            'page' => max(1, (int) $request->query('page', 1)),
            'limit' => $perPage,
            'exclude_role' => 'admin',
        ];

        $roleFilter = $this->cleanQuery($request, ['role']);
        if ($roleFilter !== []) {
            $query = array_merge($query, $roleFilter);
        }
        if ($request->filled('q')) {
            $query['q'] = trim((string) $request->query('q'));
        }

        try {
            $payload = $this->api->get($resource['endpoint'], $query);
            $list = $this->api->unwrapList($payload);

            return view($resource['indexView'], [
                'title' => $resource['title'],
                'resourceKey' => $key,
                'resource' => $resource,
                'rows' => $list['rows'],
                'meta' => $list['meta'],
                'filters' => $request->query(),
                'filterOptions' => [],
            ]);
        } catch (ApiException $exception) {
            return view($resource['indexView'], [
                'title' => $resource['title'],
                'resourceKey' => $key,
                'resource' => $resource,
                'rows' => [],
                'meta' => [],
                'filters' => $request->query(),
                'filterOptions' => [],
                'apiError' => $exception->getMessage(),
            ]);
        }
    }

    private function cleanQuery(Request $request, array $keys): array
    {
        $query = [];
        foreach ($keys as $queryKey) {
            if ($request->filled($queryKey) && ($queryKey === 'limit' || $request->query($queryKey) !== 'all')) {
                $query[$queryKey] = $request->query($queryKey);
            }
        }

        return $query;
    }
}
