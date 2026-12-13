<?php

namespace App\Http\Controllers;

use App\Models\HealthInformation;
use App\Models\HealthInformationQuestion;
use App\Models\Help;
use App\Models\Question;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class QuestionController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index(): View
    {
        $title = 'Individuelle Fragen';
        $help = Help::where('title', $title)->first();
        $questions = Question::where('camp_id', Auth::user()->camp_id)
            ->orderByDesc('active')->orderBy('sortindex')->orderBy('name')
            ->get();

        return view('dashboard.questions.index', compact('title', 'help', 'questions'));
    }

    public function create(Request $request) {}

    /**
     * Store a newly created resource in storage.
     *
     * @return Response
     */
    public function store(Request $request)
    {
        $input = $request->only(['name', 'sortindex']);
        $input['active'] = true;
        $input['camp_id'] = Auth::user()->camp_id;

        $question = Question::create($input);
        foreach (HealthInformation::where('camp_id', $question->camp_id)->pluck('id') as $healthInformationId) {
            HealthInformationQuestion::create(['question_id' => $question->id, 'health_information_id' => $healthInformationId]);
        }

        return redirect()->back();

    }

    /**
     * Display the specified resource.
     *
     * @return Response
     */
    public function show(Question $question) {}

    /**
     * Show the form for editing the specified resource.
     *
     * @return Response
     */
    public function edit(Question $question)
    {
        $this->authorize('manage', $question);
        $title = 'Individuelle Frage aktualisieren';
        $help = Help::where('title', $title)->first();
        $help['main_title'] = 'Individuelle Fragen';
        $help['main_route'] = '/dashboard/questions';

        return view('dashboard.questions.edit', compact('question', 'title', 'help'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @return Response
     */
    public function update(Request $request, Question $question)
    {
        $this->authorize('manage', $question);
        if (! Auth::user()->demo) {
            $input = $request->only(['name', 'sortindex']);
            $input['active'] = $request->has('active');
            $question->update($input);
        }

        return redirect('/dashboard/questions');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  HealthInformation  $healthInformation
     * @return Response
     */
    public function destroy(Question $question): RedirectResponse
    {
        $this->authorize('manage', $question);
        $question->delete();

        return redirect('/dashboard/questions');
    }
}
