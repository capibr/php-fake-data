<?php

declare(strict_types=1);

namespace Capibr\FakeData;

/**
 * Um veículo fictício.
 *
 * Espelha o formato `Vehicle` do TypeScript, para paridade.
 *
 * @api
 */
final readonly class Vehicle
{
    /**
     * @param int $modelYear De 20 anos antes do ano de referência ao ano seguinte a ele.
     */
    public function __construct(
        public string $licensePlate,
        public string $renavam,
        public int $modelYear,
    ) {
    }

    /** @return array{licensePlate: string, renavam: string, modelYear: int} */
    public function toArray(): array
    {
        return ['licensePlate' => $this->licensePlate, 'renavam' => $this->renavam, 'modelYear' => $this->modelYear];
    }
}
