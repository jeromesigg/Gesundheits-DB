<?php

namespace Tests\Browser;

use App\Enums\TrafficLight;
use App\Models\Question;
use App\Models\User;
use Laravel\Dusk\Browser;
use OwenIt\Auditing\Models\Audit;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DuskTestCase;
use Tests\Support\CampScenario;

/**
 * Listen ohne DataTables (Teilnehmerübersicht, Gesundheitsblätter, Personen, Fragen): Filter, Rückfrage beim
 * Löschen, kein seitliches Scrollen auf dem Handy.
 */
class ListPagesTest extends DuskTestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function listPages(): array
    {
        return [
            'Teilnehmerübersicht' => ['healthinformation.index'],
            'Gesundheitsblätter' => ['healthforms.index'],
            'Personen' => ['dashboard.users.index'],
            'Fragen' => ['dashboard.questions.index'],
        ];
    }

    #[DataProvider('listPages')]
    public function test_list_fits_on_phone_without_console_errors(string $routeName): void
    {
        $scenario = CampScenario::create();

        $this->browse(function (Browser $browser) use ($scenario, $routeName) {
            $browser->resize(390, 844)
                ->loginAs($scenario->manager)
                ->visit(route($routeName, [], false))
                ->waitFor('[data-list]')
                ->screenshot('liste-handy-'.str_replace('.', '-', $routeName));

            [$scrollWidth, $clientWidth] = $browser->script('return [document.documentElement.scrollWidth, document.documentElement.clientWidth]')[0];
            $this->assertLessThanOrEqual($clientWidth, $scrollWidth, 'Seite ist breiter als das Fenster');
            $this->assertSame([], $this->consoleErrors($browser));
        });
    }

    public function test_health_forms_filter_by_status_and_search(): void
    {
        $scenario = CampScenario::create();

        $this->browse(function (Browser $browser) use ($scenario) {
            $browser->resize(1440, 900)
                ->loginAs($scenario->manager)
                ->visit(route('healthforms.index', [], false))
                ->waitFor('[data-list]')
                ->assertSeeIn('[data-list]', $scenario->openForm->last_name)
                ->assertSeeIn('[data-list]', $scenario->finishedForm->last_name);

            $browser->click('#list_chips_status [data-value="finished"]')
                ->assertSeeIn('[data-list]', $scenario->finishedForm->last_name)
                ->assertDontSeeIn('[data-list]', $scenario->openForm->last_name);

            $browser->click('#list_chips_status [data-value="all"]')
                ->type('#list_search', mb_strtolower($scenario->openForm->last_name))
                ->assertSeeIn('[data-list]', $scenario->openForm->last_name)
                ->assertDontSeeIn('[data-list]', $scenario->finishedForm->last_name);

            $browser->type('#list_search', 'gibt es nicht')
                ->assertVisible('[data-list-empty]');
        });
    }

    public function test_health_forms_sort_by_column_click(): void
    {
        $scenario = CampScenario::create();
        $scenario->openForm->update(['nickname' => 'Zora', 'birthday' => '2010-01-01']);
        $scenario->finishedForm->update(['nickname' => 'Anna', 'birthday' => '2016-01-01']);
        $scenario->formWithoutGroup->update(['nickname' => 'Mia', 'birthday' => null]);
        $names = fn (Browser $browser) => $browser->script('return [...document.querySelectorAll("[data-list-item]")].map((item) => item.dataset.sortName)')[0];

        $this->browse(function (Browser $browser) use ($scenario, $names) {
            $browser->resize(1440, 900)
                ->loginAs($scenario->manager)
                ->visit(route('healthforms.index', [], false))
                ->waitFor('[data-list]');
            $this->assertSame(['Anna', 'Mia', 'Zora'], $names($browser));
            $this->assertSame('asc', $browser->attribute('[data-list-sort="name"]', 'data-direction'));

            $browser->click('[data-list-sort="name"]');
            $this->assertSame(['Zora', 'Mia', 'Anna'], $names($browser));

            $browser->click('[data-list-sort="birthday"]');
            $this->assertSame(['Zora', 'Anna', 'Mia'], $names($browser), 'Älteste zuerst, ohne Datum am Ende');
            $this->assertSame('', $browser->attribute('[data-list-sort="name"]', 'data-direction'));

            $browser->click('[data-list-sort="birthday"]');
            $this->assertSame(['Anna', 'Zora', 'Mia'], $names($browser), 'Ohne Datum bleibt am Ende');

            $browser->resize(390, 844)->click('[data-list-sort="name"]')->screenshot('liste-sortieren-handy');
            $this->assertSame(['Anna', 'Mia', 'Zora'], $names($browser));
        });
    }

    public function test_participants_sort_by_column_click(): void
    {
        $scenario = CampScenario::create();
        $order = fn (Browser $browser) => $browser->script('return [...document.querySelectorAll("[data-list-item]")].map((item) => item.dataset.sortLight)')[0];

        $this->browse(function (Browser $browser) use ($scenario, $order) {
            $browser->resize(1440, 900)
                ->loginAs($scenario->helper)
                ->visit(route('healthinformation.index', [], false))
                ->waitFor('[data-list]');
            $this->assertSame('desc', $browser->attribute('[data-list-sort="light"]', 'data-direction'));
            $this->assertSame('20', $order($browser)[0]);

            $browser->click('[data-list-sort="light"]');
            $this->assertSame('20', last($order($browser)));

            $browser->click('[data-list-sort="open"]')->screenshot('teilnehmer-sortieren');
            $this->assertSame('desc', $browser->attribute('[data-list-sort="open"]', 'data-direction'));
            $this->assertSame([], $this->consoleErrors($browser));
        });
    }

    public function test_delete_asks_in_own_dialog(): void
    {
        $scenario = CampScenario::create();
        $question = $scenario->question;

        $this->browse(function (Browser $browser) use ($scenario, $question) {
            $browser->resize(1440, 900)
                ->loginAs($scenario->manager)
                ->visit(route('dashboard.questions.index', [], false))
                ->waitFor('[data-list]');

            $this->clickCentered($browser, 'form[action$="/questions/'.$question->id.'"] button[type="submit"]');
            $browser->waitFor('dialog[data-confirm-dialog][open]')
                ->assertSeeIn('dialog[data-confirm-dialog]', 'Kannst du schwimmen?')
                ->press('Abbrechen')
                ->waitUntilMissing('dialog[data-confirm-dialog]');
            $this->assertNotNull(Question::find($question->id), 'Abbrechen löscht nicht');

            $this->clickCentered($browser, 'form[action$="/questions/'.$question->id.'"] button[type="submit"]');
            $browser->waitFor('dialog[data-confirm-dialog][open]')
                ->waitForReload(fn (Browser $browser) => $browser->click('dialog[data-confirm-dialog] [value="confirm"]'))
                ->assertPathIs('/dashboard/questions');
            $this->assertNull(Question::find($question->id), 'Bestätigen löscht');
        });
    }

    public function test_audit_trail_fits_on_phone_and_desktop(): void
    {
        $scenario = CampScenario::create();
        foreach ([[$scenario->openInfo, 'created', [], ['allergy' => 'Nüsse', 'health_status_id' => TrafficLight::Green->value]],
            [$scenario->openInfo, 'updated', ['allergy' => 'Nüsse', 'health_status_id' => TrafficLight::Green->value], ['allergy' => 'Nüsse, Pollen und ein sehr langer Text, der auf dem Handy umbrechen muss', 'health_status_id' => TrafficLight::Red->value]],
            [$scenario->openIntervention, 'updated', ['parameter' => null], ['parameter' => '38.5']]] as [$record, $event, $old, $new]) {
            Audit::create(['user_type' => User::class, 'user_id' => $scenario->helper->id, 'event' => $event,
                'auditable_type' => $record::class, 'auditable_id' => $record->getKey(), 'old_values' => $old, 'new_values' => $new]);
        }

        $this->browse(function (Browser $browser) use ($scenario) {
            foreach (['handy' => [390, 844], 'desktop' => [1440, 900]] as $name => [$width, $height]) {
                $browser->resize($width, $height)
                    ->loginAs($scenario->admin)
                    ->visit(route('dashboard.audits', [], false))
                    ->waitFor('[data-audit]')
                    ->assertSee('Pollen')
                    ->screenshot('audits-'.$name);

                [$scrollWidth, $clientWidth] = $browser->script('return [document.documentElement.scrollWidth, document.documentElement.clientWidth]')[0];
                $this->assertLessThanOrEqual($clientWidth, $scrollWidth, 'Seite ist breiter als das Fenster');
            }
            $this->assertSame([], $this->consoleErrors($browser));
        });
    }
}
