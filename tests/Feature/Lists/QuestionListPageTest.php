<?php

namespace Tests\Feature\Lists;

use App\Models\Question;
use Tests\Support\CampScenario;
use Tests\TestCase;

/**
 * Individuelle Fragen als Liste ohne DataTables, auch archivierte; Löschen per Formular mit Rückfrage.
 */
class QuestionListPageTest extends TestCase
{
    public function test_lists_active_and_archived_questions(): void
    {
        $scenario = CampScenario::create();
        Question::factory()->create(['camp_id' => $scenario->camp->id, 'name' => 'Alte Frage', 'active' => false]);
        Question::factory()->create(['camp_id' => $scenario->otherCamp->id, 'name' => 'Fremde Frage']);

        $this->actingAs($scenario->manager)
            ->get(route('dashboard.questions.index'))
            ->assertOk()
            ->assertSee('Kannst du schwimmen?')
            ->assertSee('Alte Frage')
            ->assertSee('Archiviert')
            ->assertDontSee('Fremde Frage')
            ->assertDontSee('id="datatable"', false)
            ->assertSee(route('dashboard.questions.edit', $scenario->question), false)
            ->assertSee('action="'.route('dashboard.questions.destroy', $scenario->question).'"', false)
            ->assertSee('data-confirm=', false);
    }

    public function test_delete_redirects_back_to_list(): void
    {
        $scenario = CampScenario::create();

        $this->actingAs($scenario->manager)
            ->delete(route('dashboard.questions.destroy', $scenario->question))
            ->assertRedirect('/dashboard/questions');

        $this->assertNull(Question::find($scenario->question->id));
    }
}
