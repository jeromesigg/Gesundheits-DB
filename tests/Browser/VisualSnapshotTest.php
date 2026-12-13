<?php

namespace Tests\Browser;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use Tests\Feature\Smoke\PagesRenderTest;
use Tests\Support\CampScenario;

/**
 * Ganzseitige Screenshots aller Seiten (Desktop und Handy, hell und dunkel) für einen Vorher/Nachher-Vergleich,
 * z. B. beim Aufräumen von CSS. Läuft nur mit SNAPSHOT_SET, sonst übersprungen. Ablauf siehe tests/README.md.
 */
class VisualSnapshotTest extends DuskTestCase
{
    /**
     * @var array<string, int>
     */
    private const WIDTHS = ['desktop' => 1440, 'handy' => 390];

    public function test_snapshots(): void
    {
        $set = getenv('SNAPSHOT_SET');
        if (! $set) {
            $this->markTestSkipped('Nur für den CSS-Vergleich (SNAPSHOT_SET setzen).');
        }

        // Gleiche Testdaten und ein festes Datum, damit auch Läufe an verschiedenen Tagen vergleichbar sind
        fake()->seed(20261119);
        $this->travelTo(now()->setDate(2026, 7, 15)->setTime(12, 0));
        $scenario = CampScenario::create();
        $this->freezeData();

        // Seiten der Lagerleitung (enthält alle Seiten der Helfenden) und die zusätzlichen Seiten der Admins
        $pages = ['gast' => ['/', '/login'], 'manager' => [], 'admin' => []];
        foreach (PagesRenderTest::linkedPages() as $name => [$role, $uri]) {
            /** @var Closure(CampScenario): string $uri */
            $path = parse_url($uri($scenario), PHP_URL_PATH);
            if ($role === 'manager' || ($role === 'admin' && ! in_array($path, $pages['manager'], true))) {
                $pages[$role][$name] = $path;
            }
        }

        // Nur einzelne Seiten, z. B. SNAPSHOT_ONLY=healthinformation,Lager (Teil von Name oder URL, mehrere mit Komma)
        if ($only = getenv('SNAPSHOT_ONLY')) {
            foreach ($pages as $role => $rolePages) {
                $pages[$role] = array_filter($rolePages, fn ($url, $name) => Str::contains("$name $url", explode(',', $only)), ARRAY_FILTER_USE_BOTH);
            }
        }

        $this->browse(function (Browser $browser) use ($set, $pages, $scenario) {
            foreach ($pages as $role => $rolePages) {
                if ($role !== 'gast') {
                    $browser->loginAs($role === 'admin' ? $scenario->admin : $scenario->manager);
                }
                foreach ($rolePages as $name => $url) {
                    $label = is_string($name) ? $name : "$role $url";
                    foreach (['hell' => 'light', 'dunkel' => 'dark'] as $themeName => $theme) {
                        foreach (self::WIDTHS as $widthName => $width) {
                            $this->snapshot($browser, $set, $url, $width, $theme, "$widthName-$themeName-$label");
                        }
                    }
                }
                if ($role === 'gast') {
                    continue;
                }
                $browser->logout();
            }
        });

        $this->assertDirectoryExists(base_path("tests/Browser/screenshots/$set"));
    }

    /**
     * Was der Server sonst je Lauf anders zeigt: Zeitstempel ("vor X Minuten").
     */
    private function freezeData(): void
    {
        foreach (['sqlite', 'mysql_info'] as $connection) {
            $schema = Schema::connection($connection);
            foreach (array_column($schema->getTables(), 'name') as $table) {
                if ($schema->hasColumns($table, ['created_at', 'updated_at'])) {
                    DB::connection($connection)->table($table)->update(['created_at' => '2026-01-01 12:00:00', 'updated_at' => '2026-01-01 12:00:00']);
                }
            }
        }
    }

    private function snapshot(Browser $browser, string $set, string $url, int $width, string $theme, string $name): void
    {
        $browser->resize($width, 900)->visit($url);
        $browser->script("localStorage.setItem('color-theme', '$theme')");
        $browser->refresh()->pause(1000);

        // Persönliche Codes (random_int) und vom Server mit echter Uhrzeit vorbelegte Felder vereinheitlichen, damit zwei Läufe gleich aussehen
        $browser->script(<<<'JS'
            const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
            while (walker.nextNode()) { walker.currentNode.nodeValue = walker.currentNode.nodeValue.replace(/\b\d{6}\b/g, '000000'); }
            document.querySelectorAll('input[type=time]').forEach((input) => { input.value = '12:00'; });
            document.querySelectorAll('input[type=date]').forEach((input) => { input.value = input.value ? '2026-07-15' : ''; });
        JS);

        // Ganze Seite: Fensterhöhe an den Inhalt anpassen, bis sie sich nicht mehr ändert
        $height = 0;
        for ($i = 0; $i < 4; $i++) {
            $measured = min((int) $browser->script('return Math.max(document.body.scrollHeight, document.documentElement.scrollHeight)')[0], 12000);
            if ($measured === $height) {
                break;
            }
            $height = $measured;
            $browser->resize($width, max($height, 900))->pause(400);
        }
        $browser->waitUsing(10, 100, fn () => $browser->script('return document.fonts.status')[0] === 'loaded');

        $file = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(Str::ascii($name))), '-');
        $browser->screenshot("{$set}/{$file}");
    }
}
