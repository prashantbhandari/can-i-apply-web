<?php

use App\Models\TailoredResume;
use App\Services\JobAnalysis\ModelJsonParser;
use App\Services\Resume\TailoredResumeSections;
use App\Services\Resume\TailoredResumeTextRenderer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Arr;

return new class extends Migration
{
    /**
     * `TailoredResumeSections::normalize()` changed shape (experience/education
     * rows collapsed to a single `heading` string, contact's email/phone/
     * location/links collapsed to `contactLine`). Rows persisted before this
     * change still hold the old shape and would fail with an undefined-array-key
     * error the moment they're rendered. Every existing `sections` value was
     * produced from `raw` via that same normalize() call (the manual-edit
     * feature that could diverge from `raw` doesn't exist yet), so it can be
     * losslessly re-derived by re-running today's normalize() over the
     * original LLM reply.
     */
    public function up(): void
    {
        $parser = app(ModelJsonParser::class);

        TailoredResume::query()->whereNotNull('sections')->cursor()->each(function (TailoredResume $tailoredResume) use ($parser) {
            if (Arr::has($tailoredResume->sections, 'contact.contactLine')) {
                return;
            }

            $parsed = $tailoredResume->raw !== null ? $parser->parse($tailoredResume->raw) : null;

            if ($parsed === null) {
                $tailoredResume->forceFill([
                    'sections' => null,
                    'parse_error' => 'Stored sections predate a format change and could not be automatically migrated.',
                ])->save();

                return;
            }

            $sections = TailoredResumeSections::normalize($parsed);

            $tailoredResume->forceFill([
                'sections' => $sections,
                'content' => TailoredResumeTextRenderer::render($sections),
            ])->save();
        });
    }

    /**
     * Not reversible: the old 5-field experience/education shape and the
     * discrete contact email/phone/location/links fields can't be
     * reconstructed from the new normalized shape.
     */
    public function down(): void {}
};
