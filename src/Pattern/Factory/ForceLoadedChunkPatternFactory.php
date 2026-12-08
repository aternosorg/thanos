<?php

namespace Aternos\Thanos\Pattern\Factory;

use Aternos\IO\Exception\IOException;
use Aternos\IO\Interfaces\Features\ExistsInterface;
use Aternos\IO\Interfaces\Features\GetPathInterface;
use Aternos\IO\Interfaces\Features\GetSizeInterface;
use Aternos\IO\Interfaces\Features\IsEndOfFileInterface;
use Aternos\IO\Interfaces\Features\ReadInterface;
use Aternos\IO\Interfaces\Types\DirectoryInterface;
use Aternos\Nbt\IO\Reader\GZipCompressedStringReader;
use Aternos\Nbt\NbtFormat;
use Aternos\Nbt\Tag\CompoundTag;
use Aternos\Nbt\Tag\LongArrayTag;
use Aternos\Nbt\Tag\Tag;
use Aternos\Nbt\Tag\TagType;
use Aternos\Thanos\Pattern\ChunkPatternInterface;
use Aternos\Thanos\Pattern\ListPattern;
use Exception;

class ForceLoadedChunkPatternFactory implements DimensionPatternFactoryInterface
{
    protected const array FILES = [
        "data/minecraft/chunk_tickets.dat",
        "data/chunks.dat",
    ];

    /**
     * @inheritDoc
     */
    public function makePattern(DirectoryInterface&GetPathInterface $location): ChunkPatternInterface
    {
        try {
            $coordinates = $this->getForceLoadedChunks($location);
        } catch (Exception) {
            $coordinates = [];
        }
        return new ListPattern($coordinates);
    }

    /**
     * @param DirectoryInterface $dimension
     * @return int[][]
     * @throws IOException
     * @throws Exception
     */
    protected function getForceLoadedChunks(DirectoryInterface $dimension): array
    {
        $dataFile = null;
        foreach (self::FILES as $filePath) {
            /** @var ExistsInterface&ReadInterface&IsEndOfFileInterface&GetSizeInterface $file */
            $file = $dimension->getChild($filePath, ExistsInterface::class, ReadInterface::class, IsEndOfFileInterface::class);
            if (!$file->exists()) {
                continue;
            }
            $dataFile = $file;
            break;
        }
        if ($dataFile === null) {
            return [];
        }

        $content = $dataFile->read($dataFile->getSize());
        $reader = new GZipCompressedStringReader($content, NbtFormat::JAVA_EDITION);
        $tag = Tag::load($reader);

        return $this->getForceLoadedChunksFromTag($tag);
    }

    /**
     * @param Tag $tag
     * @return int[][]
     */
    protected function getForceLoadedChunksFromTag(Tag $tag): array
    {
        if (!$tag instanceof CompoundTag) {
            return [];
        }

        $data = $tag->getCompound("data");
        if ($data === null) {
            return [];
        }

        $coordinates = [];
        $list = $data->getLongArray("Forced");
        if ($list !== null) {
            $coordinates = $this->parseLegacyForgeLoadedChunks($list);
        }

        $tickets = $data->getList("tickets", TagType::COMPOUND);
        if ($tickets === null) {
            return $coordinates;
        }

        /** @var CompoundTag $ticket */
        foreach ($tickets as $ticket) {
            if ($ticket->getString("type")?->getValue() !== "minecraft:forced") {
                continue;
            }
            $position = $ticket->getIntArray("chunk_pos");
            if ($position === null || count($position) !== 2) {
                continue;
            }
            $coordinates[] = [$position[0], $position[1]];
        }

        return $coordinates;
    }

    /**
     * @param LongArrayTag $list
     * @return int[][]
     */
    protected function parseLegacyForgeLoadedChunks(LongArrayTag $list): array
    {
        $coordinates = [];
        foreach ($list as $packedPosition) {
            // Packed like Minecraft's ChunkPos.asLong(): the lower 32 bits hold the signed x coordinate,
            // the upper 32 bits the signed z coordinate, e.g. 0x00000007fffffffd is the chunk x = -3, z = 7
            $x = $packedPosition << 32 >> 32;
            $z = $packedPosition >> 32;
            $coordinates[] = [$x, $z];
        }
        return $coordinates;
    }
}
