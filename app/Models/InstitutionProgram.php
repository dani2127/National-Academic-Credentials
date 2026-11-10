<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A program a university offers, with its fields of study (streams). Managed by the
 * university admin on the Programs page; listed on the graduate form.
 */
class InstitutionProgram extends Model
{
    protected $fillable = ['institution_id', 'college', 'name', 'fields'];

    protected function casts(): array
    {
        return ['fields' => 'array'];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(HigherEducationInstitution::class, 'institution_id');
    }
}
