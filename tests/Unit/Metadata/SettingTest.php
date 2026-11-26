<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Metadata;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\IntList;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\ObjectOf;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\LocalizedText;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\DataObject\Folder;

final class SettingTest extends TestCase
{
    #[Test]
    public function it_takes_the_type_from_the_format(): void
    {
        self::assertSame(Type::Object, (new Setting('A folder.', format: new ObjectOf(Folder::class)))->type);
    }

    #[Test]
    public function it_takes_the_type_without_a_format(): void
    {
        $setting = new Setting('A flag.', Type::Bool);

        self::assertSame(Type::Bool, $setting->type);
        self::assertNull($setting->format);
    }

    #[Test]
    public function it_accepts_a_type_matching_the_format(): void
    {
        self::assertSame(Type::Text, (new Setting('Some ids.', Type::Text, new IntList()))->type);
    }

    #[Test]
    public function it_rejects_a_type_differing_from_the_format(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(\sprintf('The format "%s" is stored as "text", but the type is "bool".', IntList::class));

        new Setting('Some ids.', Type::Bool, new IntList());
    }

    #[Test]
    public function it_requires_a_type_or_a_format(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('A website setting needs a type or a format.');

        new Setting('Something.');
    }

    #[Test]
    public function it_requires_a_description(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('A website setting needs a description.');

        new Setting('  ', Type::Bool);
    }

    #[Test]
    public function it_accepts_a_translatable_description(): void
    {
        $description = new LocalizedText(en: 'A flag.');

        self::assertSame($description, (new Setting($description, Type::Bool))->description);
    }

    #[Test]
    public function it_rejects_an_empty_environment(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Setting('A flag.', Type::Bool, environments: ['prod', '']);
    }

    #[Test]
    public function it_defaults_to_an_unrestricted_global_optional_setting(): void
    {
        $setting = new Setting('A flag.', Type::Bool);

        self::assertNull($setting->group);
        self::assertFalse($setting->localized);
        self::assertFalse($setting->siteSpecific);
        self::assertFalse($setting->required);
        self::assertSame([], $setting->environments);
    }
}
