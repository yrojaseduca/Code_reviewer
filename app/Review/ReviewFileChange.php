<?php

namespace App\Review;

readonly class ReviewFileChange
{
    public function __construct(
        public string $path,
        public string $diff,
    ) {}
}
