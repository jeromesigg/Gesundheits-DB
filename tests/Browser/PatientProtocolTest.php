<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Support\CampScenario;

/**
 * Patientenprotokoll im Browser: Dark Mode, Infospalte unter der fixen Navigation, Umschalter im Formular.
 * Screenshots für den Blick von Auge liegen danach in tests/Browser/screenshots/protocol-*.png.
 */
class PatientProtocolTest extends DuskTestCase
{
    /**
     * @var array<string, array{int, int}>
     */
    private const SIZES = ['desktop' => [1440, 900], 'handy' => [390, 844]];

    public function test_screenshots_in_light_and_dark_mode(): void
    {
        $scenario = CampScenario::create();

        $this->browse(function (Browser $browser) use ($scenario) {
            $browser->loginAs($scenario->helper)
                ->visit(route('healthinformation.show', $scenario->openInfo, false))
                ->waitFor('#intervention_form');

            foreach (['hell' => 'light', 'dunkel' => 'dark'] as $themeName => $theme) {
                $browser->script("localStorage.setItem('color-theme', '$theme')");
                foreach (self::SIZES as $sizeName => [$width, $height]) {
                    // Nach dem Verkleinern neu laden: Sonst behält Chrome Layout und Scrollposition der grossen Breite
                    $browser->resize($width, $height)->refresh()->waitFor('#intervention_form')
                        ->screenshot("protocol-$sizeName-$themeName");
                }
            }

            $this->assertSame([], $this->consoleErrors($browser));
        });
    }

    public function test_cards_are_dark_in_dark_mode(): void
    {
        $scenario = CampScenario::create();

        $this->browse(function (Browser $browser) use ($scenario) {
            $browser->loginAs($scenario->helper)
                ->visit(route('healthinformation.show', $scenario->openInfo, false))
                ->script("localStorage.setItem('color-theme', 'dark')");
            $browser->refresh()->waitFor('#intervention_form');

            foreach (['#intervention_form_card', '#important_information', 'aside'] as $selector) {
                $background = $browser->script("return getComputedStyle(document.querySelector('$selector')).backgroundColor")[0];
                $this->assertNotSame('rgb(255, 255, 255)', $background, "$selector ist im Dark Mode weiss");
            }
        });
    }

    public function test_info_column_stays_below_fixed_navigation(): void
    {
        $scenario = CampScenario::create();

        $this->browse(function (Browser $browser) use ($scenario) {
            $browser->resize(1440, 900)
                ->loginAs($scenario->helper)
                ->visit(route('healthinformation.show', $scenario->openInfo, false))
                ->waitFor('#health_information_title')
                ->script('window.scrollTo(0, 800)');
            $browser->pause(200);

            $navBottom = $browser->script("return document.querySelector('nav').getBoundingClientRect().bottom")[0];
            $titleTop = $browser->script("return document.getElementById('health_information_title').getBoundingClientRect().top")[0];
            $this->assertGreaterThanOrEqual($navBottom, $titleTop, 'Titel «Gesundheitsinformationen» liegt unter der Navigation');
        });
    }

    public function test_form_switches_between_follow_up_and_close(): void
    {
        $scenario = CampScenario::create();

        $this->browse(function (Browser $browser) use ($scenario) {
            $browser->resize(1440, 900)
                ->loginAs($scenario->helper)
                ->visit(route('healthinformation.show', $scenario->openInfo, false))
                ->waitFor('#intervention_form')
                ->assertMissing('#master_section')
                ->assertMissing('#close_section');

            $this->clickCentered($browser, '#mode_switch [data-mode="followup"]');
            $browser->assertVisible('#master_section')
                ->assertSeeIn('#intervention_form_title', 'Folgeeintrag erfassen');

            $this->clickCentered($browser, '#close_open');
            $browser->assertVisible('#close_section')
                ->assertSeeIn('#submit_btn', 'Speichern und abschliessen')
                ->assertInputValueIsNot('date_close', '');

            $this->clickCentered($browser, '#close_cancel');
            $browser->assertMissing('#close_section')
                ->assertSeeIn('#submit_btn', 'Speichern');
        });
    }

    /**
     * Die Seite darf auf dem Handy nicht seitwärts scrollen (früher .mainpage mit width: 100vw, Navigation zu breit).
     */
    public function test_page_does_not_scroll_sideways_on_phone(): void
    {
        $scenario = CampScenario::create();

        $this->browse(function (Browser $browser) use ($scenario) {
            $browser->resize(390, 844)
                ->loginAs($scenario->manager)
                ->visit(route('healthinformation.show', $scenario->openInfo, false))
                ->waitFor('#intervention_form');

            [$scrollWidth, $clientWidth] = $browser->script('return [document.documentElement.scrollWidth, document.documentElement.clientWidth]')[0];
            $this->assertLessThanOrEqual($clientWidth, $scrollWidth, 'Seite ist breiter als das Fenster');

            $navRight = $browser->script("return Math.max(...[...document.querySelectorAll('nav *')].map((el) => el.getBoundingClientRect().right))")[0];
            $this->assertLessThanOrEqual($clientWidth, $navRight, 'Navigation ragt über den Rand');
        });
    }
}
