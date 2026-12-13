<?php

namespace Tests\Feature\Enums;

use App\Enums\TrafficLight;
use App\Models\HealthStatus;
use App\Models\Intervention;
use Tests\Support\CampScenario;
use Tests\TestCase;

/**
 * Ampel (Dringlichkeit) von Interventionen und Gesundheitsinfos.
 */
class TrafficLightTest extends TestCase
{
    public function test_enum_values_match_health_status_table(): void
    {
        $this->assertSame(
            HealthStatus::orderBy('id')->pluck('id')->all(),
            array_map(fn (TrafficLight $light) => $light->value, TrafficLight::cases())
        );
    }

    public function test_enum_labels_match_health_status_table(): void
    {
        $this->assertSame(
            HealthStatus::orderBy('id')->pluck('name')->all(),
            array_map(fn (TrafficLight $light) => $light->label(), TrafficLight::cases())
        );
    }

    public function test_model_casts_status_to_enum(): void
    {
        $scenario = CampScenario::create();

        $this->assertSame(TrafficLight::Yellow, $scenario->openIntervention->fresh()->health_status_id);
        $this->assertSame(TrafficLight::Green, $scenario->openInfo->fresh()->health_status_id);
    }

    public function test_overview_shows_most_urgent_open_intervention(): void
    {
        $scenario = CampScenario::create();
        Intervention::factory()->create([
            'health_information_id' => $scenario->openInfo->id,
            'user_id' => $scenario->helper->id,
            'health_status_id' => TrafficLight::Red,
        ]);

        $html = $this->actingAs($scenario->helper)->get(route('healthinformation.index'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/data-light="red" data-search="'.$scenario->openCode.'/', $html);
    }

    public function test_intervention_form_preselects_current_light(): void
    {
        $scenario = CampScenario::create();

        $html = $this->actingAs($scenario->helper)
            ->get(route('interventions.edit', $scenario->openIntervention))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<input type="radio" name="health_status_id" value="'.TrafficLight::Yellow->value.'"[^>]*\schecked/', $html);
        $this->assertDoesNotMatchRegularExpression('/<input type="radio" name="health_status_id" value="'.TrafficLight::Green->value.'"[^>]*\schecked/', $html);
    }
}
