<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One employer opening one graduate's profile on one day (shown to the graduate as a count). */
class TalentView extends Model
{
    public $timestamps = false;

    protected $fillable = ['talent_profile_id', 'employer_id', 'viewed_on'];

    protected function casts(): array
    {
        return ['viewed_on' => 'date'];
    }
}
