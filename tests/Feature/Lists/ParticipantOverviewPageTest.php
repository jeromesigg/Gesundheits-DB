<?php

namespace Tests\Feature\Lists;

use App\Enums\TrafficLight;
use App\Models\Intervention;
use Tests\Support\CampScenario;
use Tests\TestCase;

/**
 * Teilnehmerübersicht als Liste ohne DataTables: dringendste offene Intervention zuerst, Zähler, nur eigenes Lager.
 */
class ParticipantOverviewPageTest extends TestCase
{
    public function test_lists_participants_with_most_urgent_first(): void
    {
        $scenario = CampScenario::create();
        Intervention::factory()->create([
            'health_information_id' => $scenario->finishedInfo->id,
            'health_status_id' => TrafficLight::Red,
        ]);

        $html = $this->actingAs($scenario->helper)
            ->get(route('healthinformation.index'))
            ->assertOk()
            ->assertSee(route('healthinformation.show', $scenario->openInfo), false)
            ->assertSee('Keine offene Intervention')
            ->assertDontSee((string) $scenario->otherCode)
            ->assertDontSee('id="datatable"', false)
            ->assertSee('id="list_search"', false)
            ->getContent();

        $this->assertLessThan(strpos($html, (string) $scenario->openCode), strpos($html, (string) $scenario->finishedCode), 'Rot steht vor Gelb');
        $this->assertMatchesRegularExpression('/data-light="red"[^>]*>.*?'.$scenario->finishedCode.'/s', $html);
        $this->assertMatchesRegularExpression('/data-light="yellow"[^>]*>.*?'.$scenario->openCode.'/s', $html);
    }

    public function test_columns_are_sortable_with_most_urgent_as_default(): void
    {
        $scenario = CampScenario::create();

        $html = $this->actingAs($scenario->helper)
            ->get(route('healthinformation.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-sort-default="light desc"', $html);
        foreach (['name', 'light', 'open'] as $key) {
            $this->assertStringContainsString('data-list-sort="'.$key.'"', $html);
        }
        $this->assertMatchesRegularExpression('/data-sort-light="'.TrafficLight::Yellow->value.'" data-sort-open="1"/', $html);
        $this->assertMatchesRegularExpression('/data-sort-light="0" data-sort-open="0"/', $html);
    }

    public function test_shows_open_and_total_count(): void
    {
        $scenario = CampScenario::create();

        $this->actingAs($scenario->helper)
            ->get(route('healthinformation.index'))
            ->assertOk()
            ->assertSee('1 offen von 2', false);
    }

    public function test_names_follow_camp_setting(): void
    {
        $scenario = CampScenario::create();
        $scenario->camp->update(['show_names' => false]);

        $this->actingAs($scenario->helper->fresh())
            ->get(route('healthinformation.index'))
            ->assertSee((string) $scenario->openCode)
            ->assertDontSee($scenario->openForm->nickname);

        $this->actingAs($scenario->manager->fresh())
            ->get(route('healthinformation.index'))
            ->assertSee($scenario->openForm->nickname);
    }
}
