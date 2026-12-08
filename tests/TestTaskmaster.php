<?php

namespace Aternos\Thanos\Tests;

use Aternos\Taskmaster\Taskmaster;

class TestTaskmaster extends Taskmaster
{
    /** @var int How often stop() was called */
    public int $stopCalls = 0;

    /**
     * @inheritDoc
     */
    public function stop(): static
    {
        $this->stopCalls++;
        return parent::stop();
    }
}
