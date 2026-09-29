<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\CategoryTree;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(CategoryTree $tree): View
    {
        return view('client.categories.index', [
            'categories' => $tree->flatten(Category::active()->withCount('products')->get()),
        ]);
    }
}
