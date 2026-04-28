<?php

namespace App\Review;

readonly class ProjectSpecification
{
    /**
     * @param  list<string>  $ignorePatterns
     * @param  list<string>  $rules
     * @param  list<array{name:string,needle:string,severity:string,message:string,suggestion:?string}>  $checks
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public int $id,
        public string $key,
        public string $name,
        public string $stack,
        public ?string $framework,
        public ?string $provider,
        public ?string $repository,
        public array $ignorePatterns,
        public array $rules,
        public array $checks,
        public array $metadata,
    ) {}
}
