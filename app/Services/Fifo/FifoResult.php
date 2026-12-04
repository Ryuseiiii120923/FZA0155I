<?php

namespace App\Services\Fifo;

class FifoResult
{
    public function __construct(
        public readonly bool $passed,       
        
        public readonly bool $advance,      
        
        public readonly bool $needsOverride,   
        
        public readonly ?string $oldestLot = null,
    ) {}

    public static function passed(): self
    {
        return new self(true, false, false);
    }

    public static function needsOverride(string $oldestLot): self
    {
        return new self(false, false, true, $oldestLot);
    }

    public static function advanced(string $oldestLot): self
    {
        return new self(true, true, false, $oldestLot);
    }
}