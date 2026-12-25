<?php

declare(strict_types=1);

namespace App\Program;

/** The participant a device session is bound to, with their active registrations, their role, their subcamp and how far their registration is. */
final readonly class Participant
{
    /**
     * @param int $id kissj's participant id
     * @param string|null $nickname null when kissj has none
     * @param list<Programme> $programmes
     * @param string|null $role kissj's role code (contract 4.1); null when kissj sends none
     * @param string|null $subcamp kissj's subcamp code (contract 4.2); null when kissj sends none
     * @param bool|null $paid whether the participant (or the patrol they are in) has paid; null when the source does not say
     * @param bool|null $sfh whether their Safe from Harm is done; null when the source does not say
     * @param bool|null $sfhRequired whether their role needs it; null when the source does not say
     */
    public function __construct(
        public int $id,
        public ?string $nickname,
        public array $programmes,
        public ?string $role = null,
        public ?string $subcamp = null,
        public ?bool $paid = null,
        public ?bool $sfh = null,
        public ?bool $sfhRequired = null,
    ) {}
}
