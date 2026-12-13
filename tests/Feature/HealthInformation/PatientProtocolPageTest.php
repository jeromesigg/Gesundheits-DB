<?php

namespace Tests\Feature\HealthInformation;

use App\Enums\TrafficLight;
use App\Models\Intervention;
use Tests\Support\CampScenario;
use Tests\TestCase;

/**
 * Seite J+S-Patientenprotokoll: wichtige Infos oben, ein Formular für neue Interventionen,
 * Folgeeinträge und Abschluss, Verlauf als Karten.
 */
class PatientProtocolPageTest extends TestCase
{
    private CampScenario $scenario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scenario = CampScenario::create();
        $this->scenario->openInfo->update([
            'allergy' => 'Wespenstiche',
            'drug_demand' => 'Algifor Junior bei Kopfweh',
            'drug_emergency' => 'EpiPen Junior',
            'drugs_only_contact' => false,
        ]);
        $this->scenario->openIntervention->update(['serial_number' => 4, 'max_serial_number' => 1, 'parameter' => 'Fieber']);
        Intervention::factory()->create([
            'health_information_id' => $this->scenario->openInfo->id,
            'intervention_master_id' => $this->scenario->openIntervention->id,
            'serial_number' => 1,
            'parameter' => 'Temperatur Kontrolle',
            'user_id' => $this->scenario->helper->id,
            'health_status_id' => TrafficLight::Green,
        ]);
    }

    public function test_important_information_is_shown_above_the_form(): void
    {
        $html = $this->actingAs($this->scenario->helper)
            ->get(route('healthinformation.show', $this->scenario->openInfo))
            ->assertOk()
            ->assertSee('Algifor Junior bei Kopfweh')
            ->assertSee('Medikamente: Nein')
            ->assertSee('lg:sticky lg:top-24', false)
            ->getContent();

        $this->assertLessThan(strpos($html, 'id="intervention_form"'), strpos($html, 'Wespenstiche'));
        $this->assertLessThan(strpos($html, 'id="intervention_form"'), strpos($html, 'EpiPen Junior'));
    }

    public function test_history_shows_cases_with_follow_ups_and_actions(): void
    {
        $open = $this->scenario->openIntervention;

        $this->actingAs($this->scenario->helper)
            ->get(route('healthinformation.show', $this->scenario->openInfo))
            ->assertOk()
            ->assertSeeInOrder(['Fieber', '4.1', 'Temperatur Kontrolle'])
            ->assertSee('✓ Abgeschlossen')
            ->assertSee(route('interventions.createNew', [$this->scenario->openInfo, $open]), false)
            ->assertSee(route('interventions.close', $open), false)
            ->assertDontSee(route('interventions.close', $this->scenario->closedIntervention), false)
            ->assertDontSee('/img/xabcde.jpg', false)
            ->assertDontSee('id="datatable"', false);
    }

    public function test_new_intervention_has_follow_up_selection_disabled_and_close_section_hidden(): void
    {
        $html = $this->actingAs($this->scenario->helper)
            ->get(route('healthinformation.show', $this->scenario->openInfo))
            ->assertOk()
            ->assertSee('Neue Intervention erfassen')
            ->assertSee('Speichern und abschliessen …')
            ->getContent();

        $this->assertMatchesRegularExpression('/<fieldset id="master_section"[^>]*\shidden disabled/', $html);
        $this->assertMatchesRegularExpression('/<fieldset id="close_section"[^>]*\shidden disabled/', $html);
    }

    public function test_follow_up_page_preselects_master(): void
    {
        $open = $this->scenario->openIntervention;

        $html = $this->actingAs($this->scenario->helper)
            ->get(route('interventions.createNew', [$this->scenario->openInfo, $open]))
            ->assertOk()
            ->assertSee('Folgeeintrag erfassen')
            ->assertSee('<option value="'.$open->id.'" selected>', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/<fieldset id="master_section"[^>]*>/', $html);
        $this->assertDoesNotMatchRegularExpression('/<fieldset id="master_section"[^>]*\shidden/', $html);
    }

    public function test_close_page_shows_close_fields(): void
    {
        $html = $this->actingAs($this->scenario->helper)
            ->get(route('interventions.close', $this->scenario->openIntervention))
            ->assertOk()
            ->assertSee('Intervention 4 abschliessen')
            ->assertSee('name="further_treatment"', false)
            ->assertDontSee('Speichern und abschliessen …')
            ->getContent();

        $this->assertDoesNotMatchRegularExpression('/<fieldset id="close_section"[^>]*\shidden/', $html);
    }

    public function test_protocol_upload_form_posts(): void
    {
        $this->scenario->camp->update(['show_names' => false]);

        $this->actingAs($this->scenario->manager)
            ->get(route('healthinformation.show', $this->scenario->openInfo))
            ->assertSee('action="'.route('uploadProtocol', $this->scenario->openInfo).'" method="POST"', false);

        $this->actingAs($this->scenario->helper)
            ->get(route('healthinformation.show', $this->scenario->openInfo))
            ->assertDontSee(route('uploadProtocol', $this->scenario->openInfo), false);
    }

    /**
     * Bootstrap (layer base) setzt .bg-white und .border mit !important und schlägt damit dark:-Klassen.
     */
    public function test_page_avoids_bootstrap_classes_that_break_dark_mode(): void
    {
        $html = $this->actingAs($this->scenario->manager)
            ->get(route('healthinformation.show', $this->scenario->openInfo))
            ->assertOk()
            ->getContent();

        preg_match('/<div class="container-fluid pb-10">.*<\/dialog>/s', $html, $page);
        $this->assertNotEmpty($page);
        $this->assertDoesNotMatchRegularExpression('/class="(?:[^"]*\s)?(?:bg-white|border)(?:\s[^"]*)?"/', $page[0]);
    }
}
