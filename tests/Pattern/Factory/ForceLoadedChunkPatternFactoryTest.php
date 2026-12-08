<?php

namespace Aternos\Thanos\Tests\Pattern\Factory;

use Aternos\IO\Exception\IOException;
use Aternos\IO\System\Directory\Directory;
use Aternos\IO\System\FilesystemElement;
use Aternos\Nbt\Tag\CompoundTag;
use Aternos\Nbt\Tag\IntArrayTag;
use Aternos\Nbt\Tag\ListTag;
use Aternos\Nbt\Tag\LongArrayTag;
use Aternos\Nbt\Tag\StringTag;
use Aternos\Thanos\Pattern\Factory\ForceLoadedChunkPatternFactory;
use Aternos\Thanos\Pattern\ListPattern;
use Aternos\Thanos\Tests\ThanosTestCase;
use Aternos\Thanos\World\OldDimensionTaskGenerator;
use ReflectionClass;

class ForceLoadedChunkPatternFactoryTest extends ThanosTestCase
{
    protected ForceLoadedChunkPatternFactory $factory;
    protected ReflectionClass $reflection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->factory = new ForceLoadedChunkPatternFactory();
        $this->reflection = new ReflectionClass($this->factory);
    }

    protected function makeDimension(string $path): OldDimensionTaskGenerator
    {
        $source = new Directory($path);
        return new OldDimensionTaskGenerator(
            $source,
            new Directory("/tmp/destination"),
            []
        );
    }

    public function testParseForceLoadedChunks(): void
    {
        $pattern = $this->factory->makePattern(new Directory(static::TEST_WORLD));
        $this->assertInstanceOf(ListPattern::class, $pattern);
        $reflection = new ReflectionClass($pattern);
        $chunks = $reflection->getProperty("chunks")->getValue($pattern);
        $this->assertEquals([[1, 1]], $chunks);
    }

    public function testParse26dot1ForceLoadedChunks(): void
    {
        $pattern = $this->factory->makePattern(new Directory(static::TEST_WORLD_26_1 . "/dimensions/minecraft/overworld"));
        $this->assertInstanceOf(ListPattern::class, $pattern);
        $reflection = new ReflectionClass($pattern);
        $chunks = $reflection->getProperty("chunks")->getValue($pattern);
        $this->assertEquals([[0, 0], [0, 1], [1, 0], [1, 1]], $chunks);
    }

    public function testParseLegacyForceLoadedChunks(): void
    {
        $pattern = $this->factory->makePattern(new Directory(static::TEST_LEGACY_FORCELOAD));
        $this->assertInstanceOf(ListPattern::class, $pattern);
        $reflection = new ReflectionClass($pattern);
        $chunks = $reflection->getProperty("chunks")->getValue($pattern);
        $this->assertEquals([[5, 2], [5, 3], [5, 1], [3, 5], [1, 4], [1, 2], [1, 3], [3, 4], [4, 1], [4, 3], [2, 2], [4, 5], [2, 4], [5, 5], [1, 5], [3, 1], [5, 4], [1, 1], [3, 3], [3, 2], [2, 5], [4, 4], [2, 1], [2, 3], [4, 2]], $chunks);
    }

    /**
     * The chunks.dat fixture was written by a vanilla 1.21.4 server
     * after running /forceload for the chunks (5, 2), (-3, 7) and (10, -4).
     * The coordinates are chosen so that swapping x and z gives different chunks.
     */
    public function testParse1dot21dot4ForceLoadedChunks(): void
    {
        $pattern = $this->factory->makePattern(new Directory(static::TEST_FORCELOAD_1_21_4));
        $this->assertInstanceOf(ListPattern::class, $pattern);
        $reflection = new ReflectionClass($pattern);
        $chunks = $reflection->getProperty("chunks")->getValue($pattern);
        $this->assertEquals([[5, 2], [-3, 7], [10, -4]], $chunks);
    }

    /**
     * Packs chunk coordinates the same way as Minecraft's ChunkPos.asLong():
     * the lower 32 bits hold x, the upper 32 bits hold z.
     *
     * @param int $x
     * @param int $z
     * @return int
     */
    protected function packChunkPosition(int $x, int $z): int
    {
        return ($x & 0xFFFFFFFF) | (($z & 0xFFFFFFFF) << 32);
    }

    public function testParseLegacyForceLoadedChunksWithNegativeCoordinates(): void
    {
        $forced = new LongArrayTag();
        $forced[] = $this->packChunkPosition(-3, 7);
        $forced[] = $this->packChunkPosition(5, -2);
        $forced[] = $this->packChunkPosition(-1, -1);

        $data = new CompoundTag()
            ->set("data", new CompoundTag()
                ->set("Forced", $forced));

        $chunks = $this->reflection->getMethod("getForceLoadedChunksFromTag")->invoke($this->factory, $data);
        $this->assertEquals([[-3, 7], [5, -2], [-1, -1]], $chunks);
    }

    public function testMissingChunkDataFile(): void
    {
        $pattern = $this->factory->makePattern(new Directory(static::TEST_WORLD . "/region"));
        $this->assertInstanceOf(ListPattern::class, $pattern);
        $reflection = new ReflectionClass($pattern);
        $chunks = $reflection->getProperty("chunks")->getValue($pattern);
        $this->assertEquals([], $chunks);
    }

    public function testInvalidRootTag(): void
    {
        $chunks = $this->reflection->getMethod("getForceLoadedChunksFromTag")->invoke($this->factory, new StringTag());
        $this->assertEquals([], $chunks);
    }

    public function testMissingDataTag(): void
    {
        $chunks = $this->reflection->getMethod("getForceLoadedChunksFromTag")->invoke($this->factory, new CompoundTag());
        $this->assertEquals([], $chunks);
    }

    public function testMissingTicketsTag(): void
    {
        $chunks = $this->reflection->getMethod("getForceLoadedChunksFromTag")->invoke($this->factory, new CompoundTag()->set("data", new CompoundTag()));
        $this->assertEquals([], $chunks);
    }

    public function testSkipUnknownTicketType(): void
    {
        $tickets = new ListTag();
        $tickets[] = new CompoundTag()->set("type", new StringTag()->setValue("minecraft:unknown"));

        $data = new CompoundTag()
            ->set("data", new CompoundTag()
                ->set("tickets", $tickets));

        $chunks = $this->reflection->getMethod("getForceLoadedChunksFromTag")->invoke($this->factory, $data);
        $this->assertEquals([], $chunks);
    }

    public function testSkipInvalidPosition(): void
    {
        $pos = new IntArrayTag();
        $pos[] = 1;

        $tickets = new ListTag();
        $tickets[] = new CompoundTag()
            ->set("type", new StringTag()->setValue("minecraft:forced"))
            ->set("chunk_pos", $pos);

        $data = new CompoundTag()
            ->set("data", new CompoundTag()
                ->set("tickets", $tickets));

        $chunks = $this->reflection->getMethod("getForceLoadedChunksFromTag")->invoke($this->factory, $data);
        $this->assertEquals([], $chunks);
    }

    public function testSkipOnIOError(): void
    {
        $source = new class(static::TEST_WORLD) extends Directory
        {
            public bool $throwError = true;

            public function getChild(string $name, string ...$features): FilesystemElement
            {
                if ($this->throwError) {
                    throw new IOException("Simulated IO error");
                }
                return parent::getChild($name, ...$features);
            }
        };

        $pattern = $this->factory->makePattern($source);
        $this->assertInstanceOf(ListPattern::class, $pattern);
        $reflection = new ReflectionClass($pattern);
        $chunks = $reflection->getProperty("chunks")->getValue($pattern);
        $this->assertEquals([], $chunks);
    }
}
