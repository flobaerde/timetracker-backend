<?php

namespace App\Entities;

use DateTimeImmutable;

class WorkTimeEntity
{
    public function __construct(
        public readonly int $id,
        public readonly int $userId,
        public readonly int $locationId,
        public readonly DateTimeImmutable $startTime,
        public readonly ?DateTimeImmutable $endTime = null,
        public readonly ?string $locationName = null,
        public readonly ?string $locationIcon = null,
        public readonly int $pauseCount = 0,
        public readonly int $pauseDurationSeconds = 0
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: (int)$data['id'],
            userId: (int)$data['user_id'],
            locationId: (int)$data['location_id'],
            startTime: new DateTimeImmutable($data['start_time']),
            endTime: isset($data['end_time']) ? new DateTimeImmutable($data['end_time']) : null,
            locationName: $data['location_name'] ?? null,
            locationIcon: $data['location_icon'] ?? null,
            pauseCount: (int)($data['pause_count'] ?? 0),
            pauseDurationSeconds: (int)($data['pause_duration_seconds'] ?? 0)
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'location_id' => $this->locationId,
            'start_time' => $this->startTime->format('Y-m-d H:i:s'),
            'end_time' => $this->endTime?->format('Y-m-d H:i:s'),
            'location_name' => $this->locationName,
            'location_icon' => $this->locationIcon,
            'pause_count' => $this->pauseCount,
            'pause_duration_seconds' => $this->pauseDurationSeconds,
        ];
    }
}
