<?php

namespace Aternos\Thanos\Mca\Entry;

use Aternos\Thanos\Exception\McaExceptionInterface;
use Aternos\Thanos\Exception\UnsupportedFeatureException;
use Generator;

interface McaEntryInterface
{
    /**
     * @return Generator<string>
     * @throws McaExceptionInterface
     * @throws UnsupportedFeatureException
     */
    public function getData(): Generator;

    /**
     * @return Generator<string>
     * @throws McaExceptionInterface
     */
    public function getSerializedData(): Generator;

    /**
     * @return string
     * @throws McaExceptionInterface
     * @throws UnsupportedFeatureException
     */
    public function getAllData(): string;

    /**
     * @return int
     */
    public function getModifiedTime(): int;

    /**
     * @return int
     */
    public function getRegionIndex(): int;

    /**
     * @return int
     */
    public function getXPos(): int;

    /**
     * @return int
     */
    public function getZPos(): int;

    /**
     * Whether the entry data is stored in a separate .mcc file instead of the region file
     *
     * @return bool
     * @throws McaExceptionInterface
     */
    public function isExternal(): bool;
}
