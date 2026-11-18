<?php

namespace Tests\Feature;

use App\Models\Graduate;
use App\Models\User;
use App\Support\PersonName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

class PersonNameTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    public function test_small_letters_get_capitals_and_deliberate_spellings_stay(): void
    {
        $this->assertSame('Dagmawit Zekeriyas Tsegaye', PersonName::format('dagmawit  zekeriyas tsegaye '));
        $this->assertSame('Gebre-Mariam', PersonName::format('gebre-mariam'));
        $this->assertSame('AAU Registrar', PersonName::format('AAU Registrar'));
        $this->assertSame('McDonald', PersonName::format('McDonald', fixAllCaps: true));
        $this->assertSame('ሀይሉ ሙሉጌታ', PersonName::format('ሀይሉ ሙሉጌታ', fixAllCaps: true));
        $this->assertSame('ABEBE', PersonName::format('ABEBE'));
        $this->assertSame('Abebe', PersonName::format('ABEBE', fixAllCaps: true));
    }

    public function test_graduate_names_are_capitalised_when_saved_and_when_read(): void
    {
        $graduate = $this->makeGraduate($this->makeInstitution(), [
            'first_name' => 'dagmawit', 'last_name' => 'ZEKERIYAS', 'grandfather_name' => 'tsegaye',
        ]);
        $this->assertSame('Dagmawit', DB::table('graduates')->where('id', $graduate->id)->value('first_name'));

        // A record saved before the rule still shows correctly
        DB::table('graduates')->where('id', $graduate->id)->update(['first_name' => 'meron']);
        $this->assertSame('Meron Zekeriyas Tsegaye', $graduate->fresh()->full_name);
    }

    public function test_account_names_keep_acronyms(): void
    {
        $user = User::factory()->create(['name' => 'haramaya dean']);
        $this->assertSame('Haramaya Dean', $user->fresh()->name);
        $this->assertSame('AAU Vice President', User::factory()->create(['name' => 'AAU Vice President'])->fresh()->name);
    }
}
