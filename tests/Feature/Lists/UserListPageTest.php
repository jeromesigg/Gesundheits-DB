<?php

namespace Tests\Feature\Lists;

use App\Models\CampUser;
use Tests\Support\CampScenario;
use Tests\TestCase;

/**
 * Personen des Lagers als Liste ohne DataTables; Entfernen per Formular mit Rückfrage.
 */
class UserListPageTest extends TestCase
{
    public function test_lists_users_of_camp_with_role_of_this_camp(): void
    {
        $scenario = CampScenario::create();

        $html = $this->actingAs($scenario->manager)
            ->get(route('dashboard.users.index'))
            ->assertOk()
            ->assertSee($scenario->helper->username)
            ->assertSee($scenario->participant->username)
            ->assertDontSee($scenario->otherManager->username)
            ->assertDontSee('id="datatable"', false)
            ->assertSee('id="list_search"', false)
            ->getContent();

        $this->assertStringContainsString('data-search="'.mb_strtolower($scenario->helper->username).' helfer"', $html);
    }

    public function test_remove_button_is_a_form_with_confirmation(): void
    {
        $scenario = CampScenario::create();

        $this->actingAs($scenario->manager)
            ->get(route('dashboard.users.index'))
            ->assertSee('action="'.route('dashboard.users.destroy', $scenario->helper).'"', false)
            ->assertSee('data-confirm=', false)
            ->assertDontSee('link--delete', false);
    }

    public function test_remove_redirects_back_to_list(): void
    {
        $scenario = CampScenario::create();

        $this->actingAs($scenario->manager)
            ->delete(route('dashboard.users.destroy', $scenario->helper))
            ->assertRedirect('/dashboard/users');

        $this->assertFalse(CampUser::where('camp_id', $scenario->camp->id)->where('user_id', $scenario->helper->id)->exists());
    }
}
