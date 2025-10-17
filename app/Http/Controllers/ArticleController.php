<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Article;

class ArticleController extends Controller
{
    public function search(Request $request)
    {
        $query = Article::query();


        if ($request->has('query')) {
            $keyword = $request->query('query');
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                  ->orWhere('description', 'like', "%{$keyword}%");
            });
        }


        if ($request->has('source')) {
            $query->where('source', $request->query('source'));
        }


        if ($request->has('category')) {
            $query->where('category', $request->query('category'));
        }


        if ($request->has('author')) {
            $query->where('author', $request->query('author'));
        }


        if ($request->has(['from', 'to'])) {
            $query->whereBetween('publishedAt', [$request->query('from'), $request->query('to')]);
        }

        $articles = $query->orderBy('publishedAt', 'desc')->paginate(20);

        return response()->json($articles);
    }
}
