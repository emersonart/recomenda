<?php

use App\Support\NpsScore;

test('returns null score and zero percentages when there are no responses', function () {
    $nps = new NpsScore;

    expect($nps->total())->toBe(0)
        ->and($nps->score())->toBeNull()
        ->and($nps->promotersPercentage())->toBe(0.0)
        ->and($nps->passivesPercentage())->toBe(0.0)
        ->and($nps->detractorsPercentage())->toBe(0.0);
});

test('computes extreme and neutral nps scores', function () {
    expect((new NpsScore(promoters: 10))->score())->toBe(100)
        ->and((new NpsScore(detractors: 10))->score())->toBe(-100)
        ->and((new NpsScore(passives: 10))->score())->toBe(0)
        ->and((new NpsScore(promoters: 5, passives: 3, detractors: 5))->score())->toBe(0);
});

test('rounds nps score and category percentages cleanly', function () {
    $twoPromotersOnePassive = new NpsScore(promoters: 2, passives: 1, detractors: 0);
    $onePromoterTwoDetractors = new NpsScore(promoters: 1, passives: 0, detractors: 2);

    expect($twoPromotersOnePassive->score())->toBe(67)
        ->and($twoPromotersOnePassive->promotersPercentage())->toBe(66.7)
        ->and($twoPromotersOnePassive->passivesPercentage())->toBe(33.3)
        ->and($twoPromotersOnePassive->detractorsPercentage())->toBe(0.0)
        ->and($onePromoterTwoDetractors->score())->toBe(-33);
});
