<?php

namespace Tests\Feature\Intervention;

use Tests\Support\CampScenario;
use Tests\TestCase;

/**
 * DataTables-Endpunkt der Interventionen mit fehlenden oder unvollständigen Parametern.
 */
class InterventionRequestTest extends TestCase
{
    public function test_data_tables_work_without_filter_parameters(): void
    {
        $scenario = CampScenario::create();

        $this->actingAs($scenario->helper)
            ->getJson('/interventions/createDataTables')
            ->assertOk()
            ->assertJsonPath('recordsTotal', 2);
    }

    public function test_data_tables_filter_master_interventions_of_one_health_information(): void
    {
        $scenario = CampScenario::create();

        $this->actingAs($scenario->helper)
            ->getJson('/interventions/createDataTables?filter=master&info='.$scenario->openInfo->id)
            ->assertOk()
            ->assertJsonPath('recordsTotal', 2);
    }
}
