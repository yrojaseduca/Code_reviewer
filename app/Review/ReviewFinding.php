<?php

namespace App\Review;

readonly class ReviewFinding
{
    public function __construct(
        public string $rule,
        public string $file,
        public int $line,
        public string $severity,
        public string $message,
        public ?string $suggestion = null,
    ) {}

    public function toArray(): array
    {
        return [
            'rule' => $this->rule,
            'file' => $this->file,
            'line' => $this->line,
            'severity' => $this->severity,
            'message' => $this->message,
            'suggestion' => $this->suggestion,
        ];
    }
}
