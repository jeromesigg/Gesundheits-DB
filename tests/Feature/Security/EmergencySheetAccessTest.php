<?php

namespace Tests\Feature\Security;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\Support\CampScenario;
use Tests\TestCase;

/**
 * Hochgeladenes J+S-Notfallblatt: Die Lagerleitung darf es immer, Helfende nur, wenn das Lager
 * Namen anzeigt (show_names) - das Blatt enthält den Namen der Person.
 */
class EmergencySheetAccessTest extends TestCase
{
    private CampScenario $scenario;

    private string $storagePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scenario = CampScenario::create();
        $this->storagePath = sys_get_temp_dir().'/rela-tests-'.uniqid();
        File::makeDirectory($this->storagePath.'/app/files', 0755, true);
        file_put_contents($this->storagePath.'/app/files/Notfallblatt.pdf', '%PDF-1.4');
        $this->app->useStoragePath($this->storagePath);
        $this->scenario->openInfo->update(['file_protocol' => 'app/files/Notfallblatt.pdf']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storagePath);

        parent::tearDown();
    }

    public function test_manager_can_always_upload_and_download(): void
    {
        $this->scenario->camp->update(['show_names' => false]);

        $this->actingAs($this->scenario->manager)
            ->get(route('downloadProtocol', $this->scenario->openInfo))
            ->assertOk();
        $this->actingAs($this->scenario->manager)
            ->post(route('uploadProtocol', $this->scenario->openInfo), ['file_protocol' => $this->pdf()])
            ->assertRedirect(route('healthinformation.show', $this->scenario->openInfo));
    }

    public function test_helper_can_upload_and_download_when_camp_shows_names(): void
    {
        $this->scenario->camp->update(['show_names' => true]);

        $this->actingAs($this->scenario->helper)
            ->get(route('downloadProtocol', $this->scenario->openInfo))
            ->assertOk();
        $this->actingAs($this->scenario->helper)
            ->post(route('uploadProtocol', $this->scenario->openInfo), ['file_protocol' => $this->pdf()])
            ->assertRedirect(route('healthinformation.show', $this->scenario->openInfo));
        $this->actingAs($this->scenario->helper)
            ->get(route('healthinformation.show', $this->scenario->openInfo))
            ->assertSee(route('uploadProtocol', $this->scenario->openInfo), false)
            ->assertSee(route('downloadProtocol', $this->scenario->openInfo), false);
    }

    public function test_helper_cannot_upload_or_download_when_camp_hides_names(): void
    {
        $this->scenario->camp->update(['show_names' => false]);

        $this->actingAs($this->scenario->helper)
            ->get(route('downloadProtocol', $this->scenario->openInfo))
            ->assertForbidden();
        $this->actingAs($this->scenario->helper)
            ->post(route('uploadProtocol', $this->scenario->openInfo), ['file_protocol' => $this->pdf()])
            ->assertForbidden();
        $this->actingAs($this->scenario->helper)
            ->get(route('healthinformation.show', $this->scenario->openInfo))
            ->assertDontSee(route('uploadProtocol', $this->scenario->openInfo), false)
            ->assertDontSee(route('downloadProtocol', $this->scenario->openInfo), false);
    }

    public function test_print_link_is_only_shown_to_users_who_may_open_it(): void
    {
        $this->actingAs($this->scenario->helper)
            ->get(route('healthinformation.show', $this->scenario->openInfo))
            ->assertDontSee(route('healthinformation.print', $this->scenario->openInfo), false);
        $this->actingAs($this->scenario->manager)
            ->get(route('healthinformation.show', $this->scenario->openInfo))
            ->assertSee(route('healthinformation.print', $this->scenario->openInfo), false);
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->create('Notfallblatt.pdf', 10, 'application/pdf');
    }
}
