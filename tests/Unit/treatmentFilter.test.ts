import assert from 'node:assert/strict';
import test from 'node:test';
import { TREATMENTS, filterTreatments } from '../../resources/js/lib/treatmentFilter.ts';

test('returns all treatments when no filters are active', () => {
    const result = filterTreatments(TREATMENTS, {
        search: '   ',
        category: 'all',
        ageGroup: 'all',
    });

    assert.equal(result.length, TREATMENTS.length);
});

test('filters treatments by case-insensitive treatment name', () => {
    const result = filterTreatments(TREATMENTS, {
        search: '  MASSAGE ',
        category: 'all',
        ageGroup: 'all',
    });

    assert.deepEqual(
        result.map((item) => item.id),
        ['baby-massage', 'kids-massage-spa', 'mom-relaxing-massage'],
    );
});

test('filters treatments by category and age group together', () => {
    const babyToddler = filterTreatments(TREATMENTS, {
        search: '',
        category: 'baby',
        ageGroup: '1-3y',
    });

    assert.deepEqual(
        babyToddler.map((item) => item.id),
        ['baby-massage', 'baby-haircut-grooming', 'baby-bubble-bath'],
    );

    const kidsFourPlus = filterTreatments(TREATMENTS, {
        search: 'creambath',
        category: 'kids',
        ageGroup: '4-12y',
    });

    assert.deepEqual(
        kidsFourPlus.map((item) => item.id),
        ['kids-creambath-spa'],
    );
});

test('returns empty list for incompatible category and age combination', () => {
    const result = filterTreatments(TREATMENTS, {
        search: '',
        category: 'mom',
        ageGroup: '0-12m',
    });

    assert.deepEqual(result, []);
});

