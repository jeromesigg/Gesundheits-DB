<?php

namespace Tests\Feature\Lists;

use Tests\Support\CampScenario;
use Tests\TestCase;

/**
 * Liste der Gesundheitsblätter ohne DataTables; Aktionen der Lagerleitung nur für die Lagerleitung.
 */
class HealthFormListPageTest extends TestCase
{
    public function test_lists_health_forms_of_own_camp(): void
    {
        $scenario = CampScenario::create();

        $this->actingAs($scenario->manager)
            ->get(route('healthforms.index'))
            ->assertOk()
            ->assertSee($scenario->openForm->first_name)
            ->assertSee($scenario->openForm->last_name)
            ->assertSee((string) $scenario->openCode)
            ->assertSee('Ausgefüllt')
            ->assertSee('Offen')
            ->assertDontSee($scenario->otherForm->last_name)
            ->assertDontSee('id="datatable"', false)
            ->assertSee('id="list_search"', false);
    }

    public function test_columns_are_sortable(): void
    {
        $scenario = CampScenario::create();
        $scenario->openForm->update(['birthday' => '2014-03-09']);

        $html = $this->actingAs($scenario->helper)
            ->get(route('healthforms.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-sort-default="name asc"', $html);
        foreach (['name', 'code', 'birthday', 'group', 'status'] as $key) {
            $this->assertStringContainsString('data-list-sort="'.$key.'"', $html);
        }
        $this->assertStringContainsString('data-sort-code="'.$scenario->openCode.'"', $html);
        $this->assertStringContainsString('data-sort-birthday="2014-03-09"', $html);
        $this->assertStringContainsString('09.03.2014', $html);
    }

    public function test_manager_sees_manager_actions(): void
    {
        $scenario = CampScenario::create();
        $scenario->camp->update(['forms_finished' => true]);

        $this->actingAs($scenario->manager->fresh())
            ->get(route('healthforms.index'))
            ->assertSee(route('healthforms.create'), false)
            ->assertSee(route('healthforms.downloadFile'), false)
            ->assertSee('action="'.route('dashboard.healthforms.uploadFile').'" method="POST"', false)
            ->assertSee(route('healthforms.showOrEdit', $scenario->openForm), false)
            ->assertSee(route('healthforms.open', $scenario->finishedForm), false)
            ->assertDontSee(route('healthforms.open', $scenario->openForm), false);
    }

    public function test_helper_does_not_see_links_to_manager_pages(): void
    {
        $scenario = CampScenario::create();
        $scenario->camp->update(['forms_finished' => true]);

        $this->actingAs($scenario->helper->fresh())
            ->get(route('healthforms.index'))
            ->assertOk()
            ->assertDontSee(route('healthforms.create'), false)
            ->assertDontSee(route('healthforms.downloadFile'), false)
            ->assertDontSee(route('healthforms.showOrEdit', $scenario->openForm), false)
            ->assertDontSee(route('healthforms.open', $scenario->finishedForm), false);
    }

    public function test_konekta_dashboard_shows_list(): void
    {
        $scenario = CampScenario::create();
        $scenario->camp->update(['konekta' => true]);

        $this->actingAs($scenario->manager->fresh())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee($scenario->openForm->last_name)
            ->assertDontSee('id="datatable"', false);
    }

    /**
     * Das Formular schickte per POST an eine reine GET-Route (405); die Import-Route heisst jetzt so.
     */
    public function test_upload_route_accepts_post(): void
    {
        $this->assertContains('POST', app('router')->getRoutes()->getByName('dashboard.healthforms.uploadFile')->methods());
    }
}
