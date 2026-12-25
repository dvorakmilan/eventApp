<?php

declare(strict_types=1);

namespace App\Program;

/** The participant a device session is bound to, with their active registrations, their role and their subcamp. */
final readonly class Participant
{
    /**
     * @param int $id kissj's participant id
     * @param string|null $nickname null when kissj has none
     * @param list<Programme> $programmes
     * @param string|null $role kissj's role code (contract 4.1); null when kissj sends none
     * @param string|null $subcamp kissj's subcamp code (contract 4.2); null when kissj sends none
     * @param bool|null $paid whether the registration is paid; null when the source does not
     *                        say, which is always so for kissj (contract 5.0 has no such field)
     * @param bool|null $safeFromHarm whether the Safe from Harm questionnaire is done; null as `paid`
     */
    public function __construct(
        public int $id,
        public ?string $nickname,
        public array $programmes,
        public ?string $role = null,
        public ?string $subcamp = null,
        public ?bool $paid = null,
        public ?bool $safeFromHarm = null,
    ) {}
}
