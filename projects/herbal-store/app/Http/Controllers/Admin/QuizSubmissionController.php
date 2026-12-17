<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuizAnswer;
use App\Models\QuizSubmission;
use Illuminate\View\View;

class QuizSubmissionController extends Controller
{
    public function index(): View
    {
        $submissions = QuizSubmission::query()->withCount('answers')->latest()->paginate(15);
        $topCategories = QuizAnswer::query()
            ->whereNotNull('recommended_category')
            ->selectRaw('recommended_category, count(*) as aggregate')
            ->groupBy('recommended_category')
            ->orderByDesc('aggregate')
            ->limit(6)
            ->get();

        return view('admin.quiz.submissions.index', compact('submissions', 'topCategories'));
    }

    public function show(QuizSubmission $submission): View
    {
        $submission->load(['answers', 'user']);

        return view('admin.quiz.submissions.show', compact('submission'));
    }
}
