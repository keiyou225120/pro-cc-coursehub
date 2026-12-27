<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Course;
use App\Models\Review;
use Illuminate\Database\UniqueConstraintViolationException;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, Course $course)
    {
        $this->authorize('create', [Review::class, $course]);

        $validated = $request->validated();

        try {
            $course->reviews()->create([
                'user_id' => auth()->id(),
                'course_title' => $course->title,
                'rating' => $validated['rating'],
                'comment' => $validated['comment'] ?? null,
            ]);
        } catch (UniqueConstraintViolationException) {
            // 同時送信で認可チェックをすり抜けた場合
            return redirect()->route('courses.show', $course)
                ->with('error', 'このコースには既にレビューを投稿しています。');
        }

        return redirect()->route('courses.show', $course)
            ->with('success', 'レビューを投稿しました。');
    }
}
