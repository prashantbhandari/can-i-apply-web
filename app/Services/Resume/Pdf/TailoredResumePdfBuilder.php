<?php

namespace App\Services\Resume\Pdf;

use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Renders normalised tailored-resume sections (see TailoredResumeSections)
 * as an ATS-friendly PDF via resources/views/pdf/tailored-resume.blade.php —
 * see that view for the specific layout constraints (single column, no
 * tables/images, real selectable text).
 */
class TailoredResumePdfBuilder
{
    /**
     * @param  array<string, mixed>  $sections  normalized shape from TailoredResumeSections::normalize()
     */
    public function build(array $sections, string $displayTitle): string
    {
        return Pdf::loadView('pdf.tailored-resume', ['sections' => $sections, 'displayTitle' => $displayTitle])
            ->setPaper('a4')
            ->output();
    }
}
