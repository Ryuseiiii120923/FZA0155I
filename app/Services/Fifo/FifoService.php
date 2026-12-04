<?php

namespace App\Services\Fifo;

use App\Repositories\FifoRepository;
use InvalidArgumentException;

class FifoService
{
    public function __construct(private FifoRepository $repository) {}

    public function check(int|string $ppf, string $part, string $lot): FifoResult
    {
        $oldestLot = $this->repository->findOldestPendingLot($part);

        // walang pending lot -> FIFO
        if ($oldestLot === null) {
            return FifoResult::passed();
        }

        // VB: oldest.Substring(2,6) < lot.Substring(2,6) lang ang may problema
        if (strcmp($this->lotKey($oldestLot), $this->lotKey($lot)) >= 0) {
            return FifoResult::passed();
        }

        // may older lot pero na-authorize na dati ang PPF na ito
        if ($this->repository->hasConfirmation($ppf)) {
            return FifoResult::advanced($oldestLot);
        }

        return FifoResult::needsOverride($oldestLot);
    }

    private function lotKey(string $lot): string
    {
        if (mb_strlen($lot) < 8) {
            throw new InvalidArgumentException("Invalid lot number: {$lot}");
        }

        return mb_substr($lot, 2, 6);
    }
}