<?php

namespace Tests\Feature\Security;

use App\Models\Intervention;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\Support\CampScenario;
use Tests\TestCase;

/**
 * Bilder der Interventionen sind Gesundheitsdaten: Sie liegen ausserhalb von public und sind nur
 * über eine Route mit Lager-Prüfung abrufbar.
 */
class InterventionImageTest extends TestCase
{
    private CampScenario $scenario;

    private string $storagePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scenario = CampScenario::create();
        $this->storagePath = sys_get_temp_dir().'/rela-tests-'.uniqid();
        File::makeDirectory($this->storagePath.'/app/files', 0755, true);
        $this->app->useStoragePath($this->storagePath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storagePath);

        parent::tearDown();
    }

    public function test_uploaded_picture_is_stored_outside_public_folder(): void
    {
        $this->actingAs($this->scenario->helper)
            ->post(route('interventions.store'), $this->payload([
                'file' => UploadedFile::fake()->image('Foto vom Knie.jpg', 40, 40),
            ]));

        $file = Intervention::latest('id')->firstOrFail()->file;
        $this->assertStringStartsWith('app/files/'.$this->scenario->camp->code.'/'.$this->scenario->openCode.'/', $file);
        $this->assertStringEndsWith('_FotovomKnie.jpg', $file);
        $this->assertFileExists($this->storagePath.'/'.$file);
        $this->assertDirectoryDoesNotExist($this->storagePath.'/app/public/files');
    }

    public function test_image_is_delivered_to_users_of_the_camp(): void
    {
        $intervention = $this->interventionWithImage();

        $this->actingAs($this->scenario->helper)
            ->get(route('interventions.image', $intervention))
            ->assertOk();
    }

    public function test_image_is_not_delivered_to_other_camp_or_guests(): void
    {
        $intervention = $this->interventionWithImage();

        $this->actingAs($this->scenario->otherManager)
            ->get(route('interventions.image', $intervention))
            ->assertForbidden();

        auth()->logout();
        $this->get(route('interventions.image', $intervention))
            ->assertRedirect();
    }

    public function test_image_outside_upload_folder_is_refused(): void
    {
        file_put_contents($this->storagePath.'/app/geheim.jpg', 'geheim');
        $intervention = $this->scenario->openIntervention;
        $intervention->update(['file' => 'app/files/../geheim.jpg']);

        $this->actingAs($this->scenario->helper)
            ->get(route('interventions.image', $intervention))
            ->assertNotFound();
    }

    public function test_pages_link_images_through_protected_route(): void
    {
        $intervention = $this->interventionWithImage();

        $this->actingAs($this->scenario->helper)
            ->get(route('healthinformation.show', $this->scenario->openInfo))
            ->assertOk()
            ->assertSee(route('interventions.image', $intervention), false)
            ->assertDontSee('/storage/', false);

        $this->actingAs($this->scenario->manager)
            ->get(route('healthinformation.print', $this->scenario->openInfo))
            ->assertOk()
            ->assertSee(route('interventions.image', $intervention), false)
            ->assertDontSee('/storage/', false);
    }

    public function test_migration_moves_existing_images_out_of_public(): void
    {
        $oldFile = 'files/'.$this->scenario->camp->code.'/'.$this->scenario->openCode.'/alt.jpg';
        File::makeDirectory(dirname($this->storagePath.'/app/public/'.$oldFile), 0755, true);
        file_put_contents($this->storagePath.'/app/public/'.$oldFile, 'bild');
        $intervention = $this->scenario->openIntervention;
        $intervention->update(['file' => $oldFile]);

        $migration = require database_path('migrations/2026_11_19_000000_move_intervention_images_to_private_storage.php');
        $migration->up();

        $this->assertSame('app/'.$oldFile, $intervention->fresh()->file);
        $this->assertFileExists($this->storagePath.'/app/'.$oldFile);
        $this->assertFileDoesNotExist($this->storagePath.'/app/public/'.$oldFile);
    }

    private function interventionWithImage(): Intervention
    {
        $file = 'app/files/'.$this->scenario->camp->code.'/'.$this->scenario->openCode.'/bild.jpg';
        File::makeDirectory(dirname($this->storagePath.'/'.$file), 0755, true);
        file_put_contents($this->storagePath.'/'.$file, 'bild');
        $this->scenario->openIntervention->update(['file' => $file]);

        return $this->scenario->openIntervention;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'health_information_id' => $this->scenario->openInfo->id,
            'date' => now()->toDateString(),
            'time' => now()->format('H:i'),
            'parameter' => 'Schürfung',
            'user_erf' => $this->scenario->helper->username,
            'health_status_id' => 10,
        ], $overrides);
    }
}
