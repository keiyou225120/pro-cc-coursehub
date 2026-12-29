<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class ReviewPolicy
{
    public function create(User $user, Course $course): bool
    {
        if (! $user->isStudent()) {
            return false;
        }

        $hasCompleted = $user->enrollments()
            ->where('course_id', $course->id)
            ->where('status', 'completed')
            ->exists();

        // 1コースにつき1人1件
        return $hasCompleted && ! $course->isReviewedBy($user);
    }
}
