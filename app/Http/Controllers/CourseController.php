<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    // TODO: バリデーションを追加（search パラメータのサニタイズ）
    public function index(Request $request)
    {
        // Get published courses for the listing page
        $query = Course::where('status', 'published');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->input('category'));
        }

        if ($request->filled('difficulty')) {
            $query->where('difficulty', $request->input('difficulty'));
        }

        $courses = $query->with(['category', 'user'])
            ->withCount(['chapters', 'enrollments'])
            ->latest()
            ->paginate(12);
        $categories = Category::all();

        return view('courses.index', compact('courses', 'categories'));
    }

    // Display course detail page with chapters and lessons
    public function show(Course $course)
    {
        $this->authorize('view', $course);

        // コース関連データを一括取得
        $course->load('chapters.lessons', 'user', 'category', 'tags');

        $enrollment = null;
        $hasReviewed = false;
        if (auth()->user()->isStudent()) {
            $enrollment = $course->enrollments()
                ->where('user_id', auth()->id())
                ->first();
            $hasReviewed = $course->isReviewedBy(auth()->user());
        }

        // 投稿日時が同じ場合もページ間で順番が変わらないように、id でも並べる
        $reviews = $course->reviews()->with('user')->latest()->latest('id')->paginate(10);

        return view('courses.show', compact('course', 'enrollment', 'hasReviewed', 'reviews'));
    }
}
