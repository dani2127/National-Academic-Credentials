<?php

namespace Tests\Feature;

use App\Models\Graduate;
use App\Models\InstitutionProgram;
use App\Services\ProgramCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * Each university keeps its own program list; registrars see only that (or the national
 * list until the university has one).
 */
class UniversityProgramsTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_a_university_without_a_list_sees_the_national_one(): void
    {
        $registrar = $this->makeUser('hei-registrar', $this->makeInstitution());

        $this->actingAs($registrar)->get(route('hei.graduates.create'))
            ->assertOk()->assertSee('Electrical and Computer Engineering');
    }

    public function test_admin_starts_from_the_national_list_and_adds_a_program(): void
    {
        $university = $this->makeInstitution('JU');
        $admin = $this->makeUser('hei-admin', $university);

        $this->actingAs($admin)->post(route('hei.programs.import'))->assertSessionHas('success');
        $national = collect(config('academic_programs'))->flatten(1)->count();
        $this->assertSame($national, $university->programs()->count());

        $this->actingAs($admin)->post(route('hei.programs.store'), [
            'college' => 'College of Agriculture', 'name' => 'Coffee Science', 'fields' => "Coffee Agronomy\nCoffee Processing\n",
        ])->assertSessionHas('success');

        $coffee = $university->programs()->where('name', 'Coffee Science')->sole();
        $this->assertSame(['Coffee Agronomy', 'Coffee Processing'], $coffee->fields);

        // Importing again adds nothing new
        $this->actingAs($admin)->post(route('hei.programs.import'));
        $this->assertSame($national + 1, $university->programs()->count());
    }

    public function test_registrars_see_only_their_own_universitys_list(): void
    {
        $ju = $this->makeInstitution('JU');
        $ju->programs()->create(['college' => 'College of Agriculture', 'name' => 'Coffee Science', 'fields' => ['Coffee Agronomy']]);

        $this->actingAs($this->makeUser('hei-registrar', $ju))->get(route('hei.graduates.create'))
            ->assertSee('Coffee Science')
            ->assertDontSee('Electrical and Computer Engineering');   // not on JU's list

        $this->actingAs($this->makeUser('hei-registrar', $this->makeInstitution('AAU')))->get(route('hei.graduates.create'))
            ->assertDontSee('Coffee Science');
    }

    public function test_admin_can_edit_and_remove_only_their_own_programs(): void
    {
        $ju = $this->makeInstitution('JU');
        $mine = $ju->programs()->create(['college' => null, 'name' => 'Nursing', 'fields' => ['Nursing']]);
        $theirs = $this->makeInstitution('AAU')->programs()->create(['college' => null, 'name' => 'Law', 'fields' => ['Law']]);
        $admin = $this->makeUser('hei-admin', $ju);

        $this->actingAs($admin)->put(route('hei.programs.update', $mine), ['name' => 'Nursing', 'fields' => "Midwifery\nPediatric Nursing"])
            ->assertSessionHas('success');
        $this->assertSame(['Midwifery', 'Pediatric Nursing'], $mine->fresh()->fields);

        $this->actingAs($admin)->delete(route('hei.programs.destroy', $theirs))->assertNotFound();
        $this->actingAs($admin)->delete(route('hei.programs.destroy', $mine))->assertSessionHas('success');
        $this->assertModelMissing($mine);
        $this->assertModelExists($theirs);
    }

    public function test_registrars_cannot_manage_the_list(): void
    {
        $registrar = $this->makeUser('hei-registrar', $this->makeInstitution());

        $this->actingAs($registrar)->get(route('hei.programs.index'))->assertForbidden();
        $this->actingAs($registrar)->post(route('hei.programs.store'), ['name' => 'Anything'])->assertForbidden();
    }

    public function test_other_value_saved_from_the_graduate_form_joins_the_list(): void
    {
        $university = $this->makeInstitution('BDU');
        $registrar = $this->makeUser('hei-registrar', $university);

        $this->actingAs($registrar)->post(route('hei.graduates.store'), [
            'first_name' => 'Abel', 'last_name' => 'Kassa', 'student_id_number' => 'BDU/2026/0001',
            'program_name' => 'Maritime Engineering', 'field_of_study' => 'Marine Engineering',
            'degree_type' => Graduate::DEGREE_TYPES[0], 'graduation_year' => date('Y'), 'graduation_date' => now()->toDateString(),
            'save_to_list' => '1',
        ])->assertRedirect();

        // The university had no list: it now has the national list plus the new program
        $program = $university->programs()->where('name', 'Maritime Engineering')->sole();
        $this->assertSame(['Marine Engineering'], $program->fields);
        $this->assertTrue($university->programs()->where('name', 'Software Engineering')->exists());
    }

    public function test_a_new_field_is_added_to_an_existing_program(): void
    {
        $university = $this->makeInstitution();
        $university->programs()->create(['college' => null, 'name' => 'Civil Engineering', 'fields' => ['Civil Engineering']]);

        app(ProgramCatalog::class)->remember($university, 'civil engineering', 'Geotechnical Engineering');

        $this->assertSame(['Civil Engineering', 'Geotechnical Engineering'],
            InstitutionProgram::where('name', 'Civil Engineering')->sole()->fields);
    }
}
