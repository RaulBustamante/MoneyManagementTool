<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use App\Models\Ledger;
use App\Services\Ledgers\CategoryService;
use Illuminate\Http\JsonResponse;

final class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryService $_categories,
    ) {}

    public function store(StoreCategoryRequest $request, Ledger $ledger): JsonResponse
    {
        return $this->created($this->_categories->create($ledger, $request->validated())->id);
    }

    public function update(UpdateCategoryRequest $request, Ledger $ledger, Category $category): JsonResponse
    {
        return $this->saved($this->_categories->update($category, $request->validated())->id);
    }
}
