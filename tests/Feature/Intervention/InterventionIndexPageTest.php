<?php

namespace Tests\Feature\Intervention;

use App\Enums\TrafficLight;
use App\Models\Intervention;
use Tests\Support\CampScenario;
use Tests\TestCase;

/**
 * Seite «Alle Interventionen»: Karten statt DataTable, nur das eigene Lager, Filter nach Status und Dringlichkeit.
 */
class InterventionIndexPageTest extends TestCase
{
    private CampScenario $scenario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scenario = CampScenario::create();
        $this->scenario->openIntervention->update(['serial_number' => 2, 'max_serial_number' => 1, 'parameter' => 'Fieber']);
        $this->scenario->closedIntervention->update(['serial_number' => 1, 'parameter' => 'Zeckenbiss']);
        Intervention::factory()->create([
            'health_information_id' => $this->scenario->openInfo->id,
            'intervention_master_id' => $this->scenario->openIntervention->id,
            'serial_number' => 1,
            'parameter' => 'Temperatur Kontrolle',
            'health_status_id' => TrafficLight::Green,
        ]);
        Intervention::factory()->create([
            'health_information_id' => $this->scenario->otherInfo->id,
            'parameter' => 'Fremdes Lager',
        ]);
    }

    public function test_shows_cases_of_own_camp_as_cards(): void
    {
        $this->actingAs($this->scenario->helper)
            ->get(route('interventions.index'))
            ->assertOk()
            ->assertSeeInOrder(['Fieber', '2.1', 'Temperatur Kontrolle', 'Zeckenbiss'])
            ->assertSee(route('healthinformation.show', $this->scenario->openInfo), false)
            ->assertSee(route('interventions.close', $this->scenario->openIntervention), false)
            ->assertDontSee('Fremdes Lager')
            ->assertDontSee('id="datatable"', false);
    }

    public function test_shows_filters_with_counts(): void
    {
        $this->actingAs($this->scenario->helper)
            ->get(route('interventions.index'))
            ->assertOk()
            ->assertSeeInOrder(['Offen', '1', 'Abgeschlossen', '1', 'Alle', '2'])
            ->assertSee('id="intervention_search"', false)
            ->assertSee('data-light="yellow"', false)
            ->assertSee('data-light="closed"', false);
    }

    public function test_names_follow_camp_setting(): void
    {
        $nickname = $this->scenario->openForm->nickname;

        $this->scenario->camp->update(['show_names' => true]);
        $this->actingAs($this->scenario->helper)
            ->get(route('interventions.index'))
            ->assertSee($nickname);

        $this->scenario->camp->update(['show_names' => false]);
        $this->actingAs($this->scenario->helper->fresh())
            ->get(route('interventions.index'))
            ->assertSee((string) $this->scenario->openCode)
            ->assertDontSee($nickname);
    }

    public function test_page_without_interventions_shows_hint(): void
    {
        Intervention::query()->delete();

        $this->actingAs($this->scenario->helper)
            ->get(route('interventions.index'))
            ->assertOk()
            ->assertSee('Noch keine Interventionen erfasst.');
    }
}
