<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategorieController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 20), 100);

        $categories = Category::query()
            ->when($request->filled('search'), fn ($q) => $q->where('nom', 'like', '%' . $request->input('search') . '%'))
            ->orderBy('nom')
            ->paginate($perPage);

        return response()->json($categories);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nom' => ['required', 'string', 'max:120', 'unique:categories,nom'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $categorie = Category::create($validated);

        return response()->json(['data' => $categorie], 201);
    }

    public function update(Request $request, Category $categorie): JsonResponse
    {
        $validated = $request->validate([
            'nom' => ['sometimes', 'string', 'max:120', Rule::unique('categories', 'nom')->ignore($categorie->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $categorie->update($validated);

        return response()->json(['data' => $categorie]);
    }
}
