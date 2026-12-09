// Pure profile logic for the live completeness meter and the "still needed"
// boxes on the profile form. This mirrors ProfileSchema::validate() and
// ProfileSchema::completeness() in PHP (which the server uses when the page
// loads and when the profile is saved) — keep the two in step.

/**
 * Whether any of the six ways of legally doing the job is ticked.
 */
export function hasWorkAuthRoute(workAuth) {
    return Boolean(
        workAuth.remoteAnywhere
        || workAuth.remoteRegion
        || workAuth.onsiteLocal
        || workAuth.sponsorRelocate
        || workAuth.existingAuth
        || workAuth.relocateNoSponsor,
    );
}

/**
 * Build the profile object from form data (anything with get/getAll/has/keys,
 * such as FormData). Field names follow the profile's shape, e.g.
 * `location[workAuth][remoteAnywhere]`.
 */
export function profileFromFormData(formData) {
    const text = (name) => String(formData.get(name) ?? '').trim();
    const list = (name) => formData.getAll(name).map((value) => String(value).trim()).filter(Boolean);
    const flag = (name) => formData.has(name);

    const rowIndices = (group) => {
        const pattern = new RegExp(`^${group}\\[(\\d+)\\]`);

        return [...new Set([...formData.keys()].map((key) => key.match(pattern)?.[1]).filter((index) => index !== undefined))];
    };

    const years = text('experience[yearsExperience]');

    return {
        experience: {
            yearsExperience: years !== '' && Number.isFinite(Number(years)) ? Number(years) : null,
            seniority: text('experience[seniority]'),
            targetRoles: list('experience[targetRoles][]'),
            primaryStack: list('experience[primaryStack][]'),
            secondaryTech: list('experience[secondaryTech][]'),
        },
        location: {
            country: text('location[country]'),
            timezone: text('location[timezone]'),
            citizenships: list('location[citizenships][]'),
            workAuth: {
                remoteAnywhere: flag('location[workAuth][remoteAnywhere]'),
                remoteRegion: flag('location[workAuth][remoteRegion]'),
                onsiteLocal: flag('location[workAuth][onsiteLocal]'),
                sponsorRelocate: flag('location[workAuth][sponsorRelocate]'),
                existingAuth: flag('location[workAuth][existingAuth]'),
                relocateNoSponsor: flag('location[workAuth][relocateNoSponsor]'),
            },
        },
        languages: rowIndices('languages')
            .map((index) => ({ language: text(`languages[${index}][language]`) }))
            .filter((row) => row.language !== ''),
        preferences: {
            employmentTypes: list('preferences[employmentTypes][]'),
            workArrangement: list('preferences[workArrangement][]'),
            minCompAmount: text('preferences[minComp][amount]'),
            companySize: list('preferences[companySize][]'),
            industriesToAvoid: list('preferences[industriesToAvoid][]'),
        },
        additionalNotes: text('additionalNotes'),
    };
}

/**
 * The fields the analysis cannot run without (errors) and the high-weight
 * fields that are blank (warnings).
 */
export function validateProfile(profile) {
    const errors = [];
    const warnings = [];

    if (profile.experience.yearsExperience === null || profile.experience.yearsExperience < 0) {
        errors.push('Years of experience is required.');
    }

    if (profile.experience.primaryStack.length === 0) {
        errors.push('Primary stack is required (add at least one).');
    }

    if (profile.location.country === '') {
        errors.push('Country of residence is required.');
        warnings.push('Location is blank — it decides most verdicts.');
    }

    if (profile.location.timezone === '') {
        errors.push('Timezone is required.');
    }

    if (!hasWorkAuthRoute(profile.location.workAuth)) {
        errors.push('Select at least one way you could legally do the job.');
        warnings.push('Work authorization is blank — it carries the most weight.');
    }

    if (profile.preferences.employmentTypes.length === 0) {
        errors.push('Select at least one employment type.');
    }

    if (profile.preferences.workArrangement.length === 0) {
        errors.push('Select at least one work arrangement.');
    }

    return { ok: errors.length === 0, errors, warnings };
}

/**
 * A rough "how filled in is this?" percentage.
 */
export function completeness(profile) {
    const { experience, location, preferences } = profile;

    const checks = [
        experience.yearsExperience !== null && experience.yearsExperience >= 0,
        experience.seniority !== '',
        experience.targetRoles.length > 0,
        experience.primaryStack.length > 0,
        experience.secondaryTech.length > 0,
        location.country !== '',
        location.timezone !== '',
        location.citizenships.length > 0,
        hasWorkAuthRoute(location.workAuth),
        profile.languages.length > 0,
        preferences.employmentTypes.length > 0,
        preferences.workArrangement.length > 0,
        preferences.minCompAmount !== '',
        preferences.companySize.length > 0,
        preferences.industriesToAvoid.length > 0,
        profile.additionalNotes !== '',
    ];

    return Math.round((100 * checks.filter(Boolean).length) / checks.length);
}
