<?php

namespace Tests\Browser;

use App\Enums\TrafficLight;
use App\Models\Intervention;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Support\CampScenario;

/**
 * «Alle Interventionen»: Filter nach Status, Dringlichkeit und Text; auf dem Handy ohne seitliches Scrollen.
 */
class InterventionIndexTest extends DuskTestCase
{
    public function test_filters_cards(): void
    {
        $scenario = CampScenario::create();
        $scenario->openIntervention->update(['parameter' => 'Fieber']);
        $scenario->closedIntervention->update(['parameter' => 'Zeckenbiss']);
        Intervention::factory()->create([
            'health_information_id' => $scenario->finishedInfo->id,
            'parameter' => 'Schnittwunde',
            'health_status_id' => TrafficLight::Red,
        ]);

        $this->browse(function (Browser $browser) use ($scenario) {
            $browser->resize(1440, 900)
                ->loginAs($scenario->helper)
                ->visit(route('interventions.index', [], false))
                ->waitFor('#history_list')
                ->assertSeeIn('#history_list', 'Fieber')
                ->assertSeeIn('#history_list', 'Schnittwunde')
                ->assertDontSeeIn('#history_list', 'Zeckenbiss');

            $browser->click('#light_filter [data-filter="red"]')
                ->assertSeeIn('#history_list', 'Schnittwunde')
                ->assertDontSeeIn('#history_list', 'Fieber');

            $browser->click('#light_filter [data-filter="all"]')
                ->click('#status_filter [data-filter="all"]')
                ->type('#intervention_search', 'zecken')
                ->assertSeeIn('#history_list', 'Zeckenbiss')
                ->assertDontSeeIn('#history_list', 'Fieber');

            $browser->type('#intervention_search', 'gibt es nicht')
                ->assertVisible('#history_empty');

            $this->assertSame([], $this->consoleErrors($browser));
        });
    }

    public function test_page_does_not_scroll_sideways_on_phone(): void
    {
        $scenario = CampScenario::create();

        $this->browse(function (Browser $browser) use ($scenario) {
            $browser->resize(390, 844)
                ->loginAs($scenario->manager)
                ->visit(route('interventions.index', [], false))
                ->waitFor('#history_list')
                ->screenshot('interventions-handy');

            [$scrollWidth, $clientWidth] = $browser->script('return [document.documentElement.scrollWidth, document.documentElement.clientWidth]')[0];
            $this->assertLessThanOrEqual($clientWidth, $scrollWidth, 'Seite ist breiter als das Fenster');
        });
    }
}
