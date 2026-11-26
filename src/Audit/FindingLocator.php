<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Audit;

use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Symfony\Component\Filesystem\Path;

/**
 * Locates a finding in the code: the case of the setting in its enum, the first enum for a setting without one,
 * or the composer.json of the project without enums.
 *
 * @internal
 */
final readonly class FindingLocator
{
    public function __construct(
        private SettingCatalog $catalog,
        private string $projectDir,
    ) {
    }

    /**
     * The root of the Git repository of the project, the base of paths in CI, or else the project.
     */
    public function defaultBasePath(): string
    {
        for ($dir = Path::canonicalize($this->projectDir); Path::getDirectory($dir) !== $dir; $dir = Path::getDirectory($dir)) {
            if (file_exists($dir . '/.git')) {
                return $dir;
            }
        }

        return $this->projectDir;
    }

    /**
     * @return array{path: string, line: int} the path relative to $basePath, if it is within
     */
    public function locate(Finding $finding, string $basePath): array
    {
        $setting = $this->catalog->find($finding->setting) ?? $this->catalog->all()[0] ?? null;
        $file = null === $setting ? false : (new \ReflectionEnum($setting))->getFileName();

        if (false === $file) {
            return ['path' => self::relative($this->projectDir . '/composer.json', $basePath), 'line' => 1];
        }

        $line = 1;
        if ($setting->value === $finding->setting) {
            $lines = file($file) ?: [];
            foreach ($lines as $number => $content) {
                if (1 === preg_match('/^\s*case\s+' . preg_quote($setting->name, '/') . '\b/', $content)) {
                    $line = $number + 1;
                    break;
                }
            }
        }

        return ['path' => self::relative($file, $basePath), 'line' => $line];
    }

    private static function relative(string $file, string $basePath): string
    {
        $file = Path::canonicalize(realpath($file) ?: $file);
        $basePath = Path::canonicalize(realpath($basePath) ?: $basePath);

        return Path::isBasePath($basePath, $file) ? Path::makeRelative($file, $basePath) : $file;
    }
}
