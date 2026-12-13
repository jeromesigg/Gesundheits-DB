<?php

namespace Tests\Feature\Lists;

use App\Enums\TrafficLight;
use App\Http\Controllers\AuditController;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Models\Audit;
use Tests\Support\CampScenario;
use Tests\TestCase;

/**
 * Audit-Trail als Zeitleiste: nur das aktuelle Lager, Änderungen als «alt → neu», Filter, Suche und Blättern.
 */
class AuditListPageTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    private function audit(Model $record, string $event, array $old = [], array $new = [], ?User $user = null): Audit
    {
        return Audit::create([
            'user_type' => $user ? User::class : null,
            'user_id' => $user?->id,
            'event' => $event,
            'auditable_type' => $record::class,
            'auditable_id' => $record->getKey(),
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }

    public function test_shows_changes_of_current_camp_as_old_to_new(): void
    {
        $scenario = CampScenario::create();
        $this->audit($scenario->openInfo, 'updated', ['allergy' => 'Nüsse'], ['allergy' => 'Nüsse, Pollen'], $scenario->helper);
        $this->audit($scenario->otherInfo, 'updated', ['allergy' => 'Fremdes Lager'], ['allergy' => 'Geheim']);

        $this->actingAs($scenario->admin)
            ->get(route('dashboard.audits'))
            ->assertOk()
            ->assertSee('Änderungen in diesem Lager')
            ->assertSeeInOrder(['Heute', 'Geändert', 'Patientenakte', $scenario->helper->username], false)
            ->assertSee('allergy')
            ->assertSeeInOrder(['<del', 'Nüsse', '</del>', '<ins', 'Nüsse, Pollen', '</ins>'], false)
            ->assertDontSee('Fremdes Lager')
            ->assertDontSee('App\Models\HealthInformation', false)
            ->assertDontSee('table-striped', false);
    }

    public function test_includes_health_forms_and_interventions_of_camp(): void
    {
        $scenario = CampScenario::create();
        $this->audit($scenario->openForm, 'created', [], ['nickname' => 'Blatt-Spitzname']);
        $this->audit($scenario->openIntervention, 'created', [], ['parameter' => 'Pflaster']);
        $this->audit($scenario->otherForm, 'created', [], ['nickname' => 'Anderes-Blatt']);

        $this->actingAs($scenario->admin)
            ->get(route('dashboard.audits'))
            ->assertSee('Gesundheitsblatt')
            ->assertSee('Blatt-Spitzname')
            ->assertSee('Intervention')
            ->assertSee('Pflaster')
            ->assertDontSee('Anderes-Blatt');
    }

    public function test_traffic_light_and_empty_values_are_readable(): void
    {
        $scenario = CampScenario::create();
        $this->audit($scenario->openIntervention, 'updated',
            ['health_status_id' => TrafficLight::Yellow->value, 'comment' => null],
            ['health_status_id' => TrafficLight::Red->value, 'comment' => 'Fieber']);

        $this->actingAs($scenario->admin)
            ->get(route('dashboard.audits'))
            ->assertSeeInOrder(['Gelb', '→', 'Rot'])
            ->assertSeeInOrder(['comment', '–', 'Fieber'])
            ->assertSee('System');
    }

    public function test_filters_by_type_and_event(): void
    {
        $scenario = CampScenario::create();
        $this->audit($scenario->openForm, 'created', [], ['nickname' => 'Erstelltes-Blatt']);
        $this->audit($scenario->openInfo, 'updated', ['allergy' => 'a'], ['allergy' => 'Geaenderte-Akte']);
        $this->audit($scenario->openInfo, 'created', [], ['allergy' => 'Neue-Akte']);

        $html = $this->actingAs($scenario->admin)
            ->get(route('dashboard.audits', ['type' => 'health_information']))
            ->assertSee('Geaenderte-Akte')
            ->assertSee('Neue-Akte')
            ->assertDontSee('Erstelltes-Blatt')
            ->getContent();
        $html = preg_replace('/\s+/', ' ', $html);
        $this->assertStringContainsString('href="'.route('dashboard.audits', ['type' => 'health_information']).'" aria-current="true"', $html);
        $this->assertStringContainsString('href="'.route('dashboard.audits').'" aria-current="false"', $html);

        $this->actingAs($scenario->admin)
            ->get(route('dashboard.audits', ['type' => 'health_information', 'event' => 'created']))
            ->assertSee('Neue-Akte')
            ->assertDontSee('Geaenderte-Akte')
            ->assertDontSee('Erstelltes-Blatt');
    }

    public function test_unknown_filter_values_show_everything(): void
    {
        $scenario = CampScenario::create();
        $this->audit($scenario->openForm, 'created', [], ['nickname' => 'Erstelltes-Blatt']);

        $this->actingAs($scenario->admin)
            ->get(route('dashboard.audits', ['type' => 'User', 'event' => 'drop']))
            ->assertOk()
            ->assertSee('Erstelltes-Blatt');
    }

    public function test_search_finds_person_and_values(): void
    {
        $scenario = CampScenario::create();
        $this->audit($scenario->openInfo, 'updated', ['allergy' => 'x'], ['allergy' => 'Laktose'], $scenario->helper);
        $this->audit($scenario->openForm, 'updated', ['nickname' => 'y'], ['nickname' => 'Zebra'], $scenario->manager);

        $this->actingAs($scenario->admin)
            ->get(route('dashboard.audits', ['q' => 'Laktose']))
            ->assertSee('Laktose')
            ->assertDontSee('Zebra');

        $this->actingAs($scenario->admin)
            ->get(route('dashboard.audits', ['q' => $scenario->manager->username]))
            ->assertSee('Zebra')
            ->assertDontSee('Laktose');

        $this->actingAs($scenario->admin)
            ->get(route('dashboard.audits', ['q' => 'gibtesnicht']))
            ->assertSee('Keine Änderungen für diesen Filter.');
    }

    public function test_paginates_newest_first(): void
    {
        $scenario = CampScenario::create();
        $this->audit($scenario->openForm, 'created', [], ['nickname' => 'Aeltester-Eintrag'])
            ->forceFill(['created_at' => now()->subDays(3)])->save();
        foreach (range(1, AuditController::PER_PAGE) as $number) {
            $this->audit($scenario->openInfo, 'updated', ['allergy' => 'a'], ['allergy' => 'b'.$number]);
        }

        $this->actingAs($scenario->admin)
            ->get(route('dashboard.audits', ['event' => 'all']))
            ->assertSee('Seite 1 von 2')
            ->assertDontSee('Aeltester-Eintrag')
            ->assertSee('rel="next"', false);

        $this->actingAs($scenario->admin)
            ->get(route('dashboard.audits', ['page' => 2]))
            ->assertSee('Seite 2 von 2')
            ->assertSee('Aeltester-Eintrag')
            ->assertSee('rel="prev"', false);
    }

    public function test_empty_camp_shows_hint(): void
    {
        $scenario = CampScenario::create();

        $this->actingAs($scenario->admin)
            ->get(route('dashboard.audits'))
            ->assertSee('Noch keine Änderungen in diesem Lager.');
    }

    public function test_only_admins_see_audit_trail(): void
    {
        $scenario = CampScenario::create();

        $this->actingAs($scenario->manager)
            ->get(route('dashboard.audits'))
            ->assertRedirect('/dashboard');
    }

    public function test_real_model_changes_are_listed(): void
    {
        config(['audit.console' => true]);
        $scenario = CampScenario::create();
        $this->actingAs($scenario->helper);
        $scenario->openIntervention->update(['parameter' => 'Echter-Parameter']);

        $this->actingAs($scenario->admin)
            ->get(route('dashboard.audits', ['type' => 'intervention', 'event' => 'updated']))
            ->assertSee('Echter-Parameter')
            ->assertSee($scenario->helper->username);
    }
}
