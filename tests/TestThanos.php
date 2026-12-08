<?php

namespace Aternos\Thanos\Tests;

use Aternos\Taskmaster\Taskmaster;
use Aternos\Thanos\Pattern\ChunkPatternInterface;
use Aternos\Thanos\Pattern\Factory\DimensionPatternFactoryInterface;
use Aternos\Thanos\Pattern\Factory\WorldPatternFactoryInterface;
use Aternos\Thanos\Thanos;

/**
 * Thanos that uses a given Taskmaster, so tests can check how it is used
 */
class TestThanos extends Thanos
{
    /**
     * @param (ChunkPatternInterface|DimensionPatternFactoryInterface|WorldPatternFactoryInterface)[] $patterns
     * @param TestTaskmaster $taskmaster
     */
    public function __construct(
        array $patterns,
        public readonly TestTaskmaster $taskmaster = new TestTaskmaster(),
    )
    {
        parent::__construct($patterns);
    }

    /**
     * @inheritDoc
     */
    protected function getTaskmaster(): Taskmaster
    {
        return $this->taskmaster
            ->autoDetectWorkers($this->defaultWorkerCount)
            ->setDefaultTaskTimeout($this->defaultTaskTimeout);
    }
}
