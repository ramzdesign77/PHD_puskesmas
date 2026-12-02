<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Education;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EducationApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);
        $baseUrl = $request->getSchemeAndHttpHost();
        $articles = Education::query()
            ->latest()
            ->paginate($perPage)
            ->through(function (Education $article) use ($baseUrl): array {
                $image = $article->image;
                $imageUrl = null;

                if (is_string($image) && preg_match('~\Ahttps?://~i', trim($image)) === 1) {
                    $imageUrl = trim($image);
                } elseif (($imagePath = $article->storedImagePath()) !== null) {
                    $encodedPath = implode('/', array_map('rawurlencode', explode('/', $imagePath)));
                    $imageUrl = $baseUrl.'/api/v1/educations/image/'.$encodedPath;
                }

                return [
                    'id' => (string) $article->getKey(),
                    'id_edukasi' => (string) $article->getKey(),
                    'title' => $article->title,
                    'slug' => $article->slug,
                    'category' => $article->category,
                    'excerpt' => $article->excerpt,
                    'content' => $article->content,
                    'image' => $imageUrl,
                    'image_url' => $imageUrl,
                    'created_at' => $article->created_at?->toISOString(),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $articles->items(),
            'meta' => [
                'current_page' => $articles->currentPage(),
                'last_page' => $articles->lastPage(),
                'per_page' => $articles->perPage(),
                'total' => $articles->total(),
                'has_more' => $articles->hasMorePages(),
            ],
        ]);
    }
}
