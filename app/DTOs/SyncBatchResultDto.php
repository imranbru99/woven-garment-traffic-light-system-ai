<?php

namespace App\DTOs;

final readonly class SyncBatchResultDto
{
    /**
     * @param  list<array<string, mixed>>  $synced
     * @param  list<string>  $duplicates
     * @param  list<array{client_uuid: ?string, error: string}>  $errors
     */
    public function __construct(
        public array $synced,
        public array $duplicates,
        public array $errors,
    ) {}

    public function toArray(): array
    {
        return [
            'synced_count' => count($this->synced),
            'duplicate_count' => count($this->duplicates),
            'error_count' => count($this->errors),
            'synced' => $this->synced,
            'duplicates' => $this->duplicates,
            'errors' => $this->errors,
        ];
    }
}
