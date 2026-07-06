<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Support\Collection;

/**
 * Builds the data the shared root category -> product picker needs:
 *   - a nested, active category tree (same shape POS consumes), and
 *   - a flat product list carrying each product's leaf category + line-item meta.
 *
 * Used by every line-item form (bills, quotations, purchases, proforma,
 * delivery challans, recurring invoices, stock ops, manufacturing BOM) so the
 * picker is wired identically everywhere.
 */
trait BuildsProductPicker
{
    /**
     * @param  int[]  $includeProductIds  Products to keep visible even if inactive
     *                                    (e.g. items already on a saved document).
     * @param  int[]  $includeCategoryIds Categories to keep visible even if inactive
     *                                    (e.g. categories of saved items).
     * @return array{pickerCategories: Collection, pickerProducts: Collection}
     */
    protected function productPickerData(int $companyId, array $includeProductIds = [], array $includeCategoryIds = []): array
    {
        if (! empty($includeProductIds)) {
            $productCategoryIds = Product::where('company_id', $companyId)
                ->whereIn('id', array_values(array_filter(array_map('intval', $includeProductIds))))
                ->pluck('category_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->all();

            $includeCategoryIds = array_values(array_unique(array_merge($includeCategoryIds, $productCategoryIds)));
        }

        $includeCategoryIds = $this->resolvePickerCategoryIds($companyId, $includeCategoryIds);

        $categoryQuery = ProductCategory::where('company_id', $companyId)
            ->where(function ($query) use ($includeCategoryIds) {
                $query->where('is_active', true);
                if (! empty($includeCategoryIds)) {
                    $query->orWhereIn('id', $includeCategoryIds);
                }
            });

        $pickerCategories = $this->buildPickerCategoryTree(
            $categoryQuery->get(['id', 'name', 'parent_id', 'is_active', 'sort_order'])
        );
        $categoryLookup = ProductCategory::where('company_id', $companyId)
            ->get(['id', 'name', 'parent_id', 'path'])
            ->keyBy('id');

        $pickerProducts = Product::where('company_id', $companyId)
            ->where(function ($query) use ($includeProductIds) {
                $query->where('is_active', true);
                if (! empty($includeProductIds)) {
                    $query->orWhereIn('id', $includeProductIds);
                }
            })
            ->with('category')
            ->orderBy('name')
            ->select(
                'id',
                'name',
                'sku',
                'category_id',
                'selling_price',
                'purchase_price',
                'tax_rate',
                'vat_type',
                'hs_code',
                'chassis_number',
                'has_warranty',
                'warranty_duration',
                'warranty_type',
                'stock_quantity',
                'unit',
            )
            ->get()
            ->map(fn (Product $product) => $this->mapPickerProduct($product, $categoryLookup))
            ->values();

        return compact('pickerCategories', 'pickerProducts');
    }

    protected function resolvePickerCategoryIds(int $companyId, array $includeCategoryIds): array
    {
        $includeCategoryIds = array_values(array_filter(array_map('intval', $includeCategoryIds)));

        if (empty($includeCategoryIds)) {
            return [];
        }

        $categories = ProductCategory::where('company_id', $companyId)
            ->whereIn('id', $includeCategoryIds)
            ->get(['id', 'parent_id', 'path']);

        $ancestorIds = [];

        foreach ($categories as $category) {
            if (! empty($category->path)) {
                foreach (explode('/', $category->path) as $ancestorId) {
                    if ($ancestorId !== '') {
                        $ancestorIds[] = (int) $ancestorId;
                    }
                }
            }

            if (! empty($category->parent_id)) {
                $ancestorIds[] = (int) $category->parent_id;
            }
        }

        return array_values(array_unique(array_merge($includeCategoryIds, $ancestorIds)));
    }

    protected function buildPickerCategoryTree(Collection $categories): Collection
    {
        $grouped = [];
        foreach ($categories as $category) {
            $parentKey = $category->parent_id ?? 'root';
            $grouped[$parentKey][] = $category;
        }

        foreach ($grouped as $key => $items) {
            usort($items, function ($a, $b) {
                $sortA = $a->sort_order ?? 0;
                $sortB = $b->sort_order ?? 0;

                if ($sortA !== $sortB) {
                    return $sortA <=> $sortB;
                }

                return strcasecmp($a->name, $b->name);
            });

            $grouped[$key] = $items;
        }

        $build = function ($parentKey) use (&$build, $grouped) {
            $children = $grouped[$parentKey] ?? [];

            return collect($children)->map(function ($category) use ($build) {
                return [
                    'id' => (string) $category->id,
                    'name' => $category->name,
                    'children' => $build($category->id),
                ];
            })->values();
        };

        return $build('root');
    }

    protected function mapPickerProduct(Product $product, Collection $categoryLookup): array
    {
        $category = $product->category;
        $categoryPath = [];

        if ($category) {
            if (! empty($category->path)) {
                $categoryPath = array_values(array_filter(
                    explode('/', $category->path),
                    fn ($value) => $value !== ''
                ));
            }

            $categoryPath[] = (string) $category->id;
        }

        $rootCategoryId = $categoryPath[0] ?? '';
        $categoryPathNames = collect($categoryPath)
            ->map(fn ($categoryId) => $categoryLookup->get((int) $categoryId)?->name)
            ->filter()
            ->values();

        return [
            'id' => (string) $product->id,
            'name' => $product->name,
            'sku' => $product->sku ?? '',
            'category_id' => $category ? (string) $category->id : '',
            'category_name' => $category->name ?? '',
            'root_category_id' => $rootCategoryId,
            'root_category_name' => $rootCategoryId ? ($categoryLookup->get((int) $rootCategoryId)?->name ?? '') : '',
            'category_path' => $categoryPath,
            'category_path_label' => $categoryPathNames->implode(' / '),
            'selling_price' => (float) $product->selling_price,
            'purchase_price' => (float) ($product->purchase_price ?? 0),
            'tax_rate' => (float) ($product->tax_rate ?? 0),
            'vat_type' => $product->vat_type ?? '',
            'hs_code' => $product->hs_code ?? '',
            'chassis_number' => $product->chassis_number ?? '',
            'has_warranty' => (bool) $product->has_warranty,
            'warranty_duration' => $product->warranty_duration ?? '',
            'warranty_type' => $product->warranty_type ?? '',
            'stock_quantity' => (float) $product->stock_quantity,
            'unit' => $product->unit ?? '',
        ];
    }
}