<?php

namespace App\Events;

use App\Models\Application;
use App\Models\Student;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class ApplicationApprovedAndStudentCreated implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly Student $student,
        public readonly Application $application,
    ) {}
}
