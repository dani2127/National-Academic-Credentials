<?php

namespace Tests\Feature;

use App\Models\Graduate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * The graduate form offers AAU's programs by college, with "Other" for anything else.
 */
class ProgramPickerTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_add_form_lists_programs_by_college_with_an_other_option(): void
    {
        $registrar = $this->makeUser('hei-registrar', $this->makeInstitution());

        $this->actingAs($registrar)->get(route('hei.graduates.create'))
            ->assertOk()
            ->assertSee('<optgroup label="Addis Ababa Institute of Technology (AAiT)">', false)
            ->assertSee('Electrical and Computer Engineering')
            ->assertSee('Industrial Control Engineering')   // a stream, sent to the page for the field list
            ->assertSee('Other (type it)…');
    }

    public function test_edit_form_keeps_a_program_that_is_not_in_the_list(): void
    {
        $institution = $this->makeInstitution();
        $graduate = $this->makeGraduate($institution, ['program_name' => 'Space Farming', 'field_of_study' => 'Mars Soil']);

        $this->actingAs($this->makeUser('hei-registrar', $institution))
            ->get(route('hei.graduates.edit', $graduate))
            ->assertOk()
            ->assertSee('value="Space Farming"', false)
            ->assertSee('value="Mars Soil"', false);
    }

    public function test_every_listed_program_has_at_least_one_field(): void
    {
        foreach (config('academic_programs') as $college => $programs) {
            foreach ($programs as $program => $fields) {
                $this->assertNotEmpty($fields, "{$college} → {$program} has no field of study");
            }
        }
    }
}
