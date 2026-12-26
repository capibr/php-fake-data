<?php

declare(strict_types=1);

namespace Capibr\FakeData;

/**
 * Uma chave PIX de uma pessoa gerada.
 *
 * Espelha o formato `PixKey` do TypeScript, para paridade.
 *
 * @api
 */
final readonly class PixKey
{
    /**
     * @param string $type Um de 'cpf', 'email', 'phone' e 'evp'.
     * @param string $key A chave como o PIX a recebe, sem máscara (a chave de telefone é +55 e o número).
     */
    public function __construct(
        public string $type,
        public string $key,
    ) {
    }

    /** @return array{type: string, key: string} */
    public function toArray(): array
    {
        return ['type' => $this->type, 'key' => $this->key];
    }
}
