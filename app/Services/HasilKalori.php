<?php

namespace App\Services;

final readonly class HasilKalori
{
    public function __construct(
        public int $bmr,
        public int $tdee,
        public int $targetHarian,
        public int $targetPerMakan,
    ) {
    }
}