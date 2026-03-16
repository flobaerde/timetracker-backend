<?php

namespace App\Entities;

use DateTimeImmutable;

class PauseEntity
{
    public function __construct(
        public readonly int $id,
        public readonly int $workTimeId,
        public readonly DateTimeImmutable $startTime,
        public readonly ?DateTimeImmutable $endTime = null
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: (int)$data['id'],
            workTimeId: (int)$data['work_time_id'],
            startTime: new DateTimeImmutable($data['start_time']),
            endTime: isset($data['end_time']) ? new DateTimeImmutable($data['end_time']) : null
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'work_time_id' => $this->workTimeId,
            'start_time' => $this->startTime->format('Y-m-d H:i:s'),
            'end_time' => $this->endTime?->format('Y-m-d H:i:s'),
        ];
    }
}
