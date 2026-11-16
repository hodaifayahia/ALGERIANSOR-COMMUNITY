<?php

namespace App\Models;

use App\Models\Scopes\InstitutionScope;
use Filament\Actions\Exports\Models\Export as BaseExport;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Filament's export record, bound over the base class (InstitutionServiceProvider) so the export's user resolves in
 * every institution mode (D19): the queued export jobs look the user up by key, which the scoped User query would
 * otherwise hide from a national admin switched to another institution.
 */
class Export extends BaseExport
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class);
    }
}
