<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Blocks\BlockRegistry;
use App\Cms\Library\CtaBlock;
use App\Cms\Library\HeroBlock;
use Tests\TestCase;

final class BlockRegistryTest extends TestCase
{
    public function test_rejestr_jest_budowany_z_configu(): void
    {
        $registry = app(BlockRegistry::class);

        $this->assertTrue($registry->has('hero'));
        $this->assertTrue($registry->has('text-image'));
        $this->assertTrue($registry->has('cta'));
        $this->assertFalse($registry->has('czegos-takiego-nie-ma'));
        $this->assertInstanceOf(HeroBlock::class, $registry->get('hero'));
    }

    public function test_blok_projektowy_nadpisuje_blok_core_pod_tym_samym_typem(): void
    {
        // Tak projekt podmienia Hero bez modyfikowania biblioteki core:
        // wystarczy zamienić klasę w config/cms.php.
        $registry = new BlockRegistry([
            new HeroBlock,
            new ProjectHeroBlockStub,
        ]);

        $this->assertInstanceOf(ProjectHeroBlockStub::class, $registry->get('hero'));
        $this->assertCount(1, $registry->all());
    }

    public function test_bloki_sa_grupowane_dla_pickera_filamenta(): void
    {
        $grouped = (new BlockRegistry([new HeroBlock, new CtaBlock]))->toFilamentBlocks();

        $this->assertArrayHasKey('Bloki uniwersalne', $grouped);
        $this->assertCount(2, $grouped['Bloki uniwersalne']);
        $this->assertSame('hero', $grouped['Bloki uniwersalne'][0]->getName());
    }

    /**
     * Kryterium akceptacji POC: nowy blok pojawia się w panelu po dopisaniu
     * jednej linii do config/cms.php. Zero zmian w PageResource/PageForm.
     */
    public function test_nowy_blok_wchodzi_do_panelu_przez_jedna_linie_configu(): void
    {
        $before = count(app(BlockRegistry::class)->all());

        config(['cms.blocks' => [...config('cms.blocks'), ProjectTeamBlockStub::class]]);
        app()->forgetInstance(BlockRegistry::class);

        $registry = app(BlockRegistry::class);

        $this->assertCount($before + 1, $registry->all());
        $this->assertTrue($registry->has('team'));
        $this->assertArrayHasKey('Projekt', $registry->toFilamentBlocks());
    }
}

/** Blok projektowy z nowym typem. */
final class ProjectTeamBlockStub extends Block
{
    public function type(): string
    {
        return 'team';
    }

    public function label(): string
    {
        return 'Zespół';
    }

    public function group(): string
    {
        return 'Projekt';
    }

    public function schema(): array
    {
        return [];
    }

    public function data(BlockData $data, BlockContext $context): array
    {
        return [];
    }
}

/** Blok projektowy nadpisujący core Hero. */
final class ProjectHeroBlockStub extends Block
{
    public function type(): string
    {
        return 'hero';
    }

    public function label(): string
    {
        return 'Hero (projekt)';
    }

    public function schema(): array
    {
        return [];
    }

    public function data(BlockData $data, BlockContext $context): array
    {
        return [];
    }
}
