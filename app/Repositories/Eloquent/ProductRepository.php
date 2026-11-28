<?php

namespace App\Repositories\Eloquent;

use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ProductRepository implements ProductRepositoryInterface
{
    public function __construct(private Product $model) {}

    public function findById(int $id): ?Product
    {
        return $this->model->find($id);
    }

    public function findForUpdate(int $id): ?Product
    {
        return $this->model->lockForUpdate()->find($id);
    }

    /** @return Collection<int, Product> */
    public function getAll(): Collection
    {
        return $this->model->with(['category', 'services'])->orderBy('name')->get();
    }

    /** @return Collection<int, Product> */
    public function getActive(): Collection
    {
        return $this->model->active()->with(['category', 'services'])->orderBy('name')->get();
    }

    /** @return Collection<int, Product> */
    public function getLowStock(): Collection
    {
        return $this->model->active()->lowStock()->with('category')->orderBy('name')->get();
    }

    /**
     * @param  array{search?: ?string, category_id?: ?int, status?: ?string, low_stock?: bool}  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginateFiltered(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = $this->model->with('category')->orderBy('name');

        if (! empty($filters['search'])) {
            $term = '%'.strtolower($filters['search']).'%';

            $query->where(function ($builder) use ($term): void {
                $builder->whereRaw('LOWER(name) LIKE ?', [$term])->orWhereRaw('LOWER(sku) LIKE ?', [$term]);
            });
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (($filters['status'] ?? null) === 'active') {
            $query->active();
        }

        if (($filters['status'] ?? null) === 'inactive') {
            $query->where('is_active', false);
        }

        if (! empty($filters['low_stock'])) {
            $query->lowStock();
        }

        return $query->paginate($perPage);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Product
    {
        return $this->model->create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(Product $product, array $data): Product
    {
        $product->update($data);

        return $product;
    }

    public function delete(Product $product): bool
    {
        return (bool) $product->delete();
    }
}
