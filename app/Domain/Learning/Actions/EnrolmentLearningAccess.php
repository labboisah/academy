<?php

namespace App\Domain\Learning\Actions;

use App\Models\LearningResource;
use App\Models\LessonContent;
use App\Models\StudentCourseEnrolment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class EnrolmentLearningAccess
{
    public function canViewLesson(User $user, StudentCourseEnrolment $courseEnrolment, LessonContent $lesson): bool
    {
        $lessonCourse = $lesson->module()->first()?->course_id;
        $offeringCourse = $courseEnrolment->offering()->first()?->course_id;

        if ($lessonCourse !== $offeringCourse
            || $courseEnrolment->status !== 'active'
            || $courseEnrolment->studentEnrolment()->first()?->student->user_id !== $user->id) {
            throw new AuthorizationException;
        }

        return true;
    }

    public function canDownloadResource(User $user, StudentCourseEnrolment $courseEnrolment, LearningResource $resource): bool
    {
        $lesson = $resource->lesson_content_id
            ? LessonContent::query()->findOrFail($resource->lesson_content_id)
            : null;

        if (! $lesson) {
            throw new AuthorizationException;
        }

        $this->canViewLesson($user, $courseEnrolment, $lesson);

        if (! $resource->download_allowed) {
            throw new AuthorizationException;
        }

        return true;
    }
}
