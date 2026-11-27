<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\Profiler;

use Neusta\Pimcore\WebsiteSettingsBundle\Profiler\WebsiteSettingTrace;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\WebsiteSetting;

final class WebsiteSettingTraceTest extends TestCase
{
    #[Test]
    public function it_records_a_write_and_its_completion(): void
    {
        $trace = new WebsiteSettingTrace(\dirname(__DIR__, 3));
        $saved = self::setting('shop_name', 'text', 'Shop', 'de', 3);
        $rejected = self::setting('max_items', 'text', 'many');

        $line = __LINE__ + 1;
        $trace->startWrite($saved, 'add');
        $trace->completeWrite($saved);
        $trace->startWrite($rejected, 'update');

        self::assertSame([
            [
                'action' => 'add',
                'name' => 'shop_name',
                'type' => 'text',
                'language' => 'de',
                'siteId' => 3,
                'value' => '"Shop"',
                'fullValue' => null,
                'completed' => true,
                'caller' => 'tests/Unit/Profiler/WebsiteSettingTraceTest.php:' . $line,
            ],
            [
                'action' => 'update',
                'name' => 'max_items',
                'type' => 'text',
                'language' => null,
                'siteId' => null,
                'value' => '"many"',
                'fullValue' => null,
                'completed' => false,
                'caller' => 'tests/Unit/Profiler/WebsiteSettingTraceTest.php:' . ($line + 2),
            ],
        ], $trace->writes());
    }

    #[Test]
    public function it_completes_the_pending_write_of_the_same_setting_only(): void
    {
        $trace = new WebsiteSettingTrace(\dirname(__DIR__, 3));
        $setting = self::setting('shop_name', 'text', 'Shop');

        $trace->startWrite($setting, 'add');
        $trace->completeWrite($setting);
        $trace->startWrite($setting, 'update');
        $trace->completeWrite(self::setting('shop_name', 'text', 'Shop'));

        self::assertSame([true, false], array_column($trace->writes(), 'completed'));
    }

    #[Test]
    public function it_forgets_everything_on_reset(): void
    {
        $trace = new WebsiteSettingTrace(\dirname(__DIR__, 3));
        $trace->read('flag', 'getBool', null, null, null, null, static fn (): bool => true);
        $trace->startWrite(self::setting('flag', 'bool', true), 'add');

        $trace->reset();

        self::assertSame([], $trace->reads());
        self::assertSame(0, $trace->readCount());
        self::assertSame([], $trace->writes());
        self::assertSame(0, $trace->writeCount());
    }

    private static function setting(string $name, string $type, mixed $data, string $language = '', ?int $siteId = null): WebsiteSetting
    {
        $setting = new WebsiteSetting();
        $setting->setValues(['name' => $name, 'type' => $type, 'data' => $data, 'language' => $language, 'siteId' => $siteId]);

        return $setting;
    }
}
