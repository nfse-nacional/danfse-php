<?php

declare(strict_types=1);

namespace Danfse\Danfse;

use A2Insights\JxrmlTemplateEngine\Contracts\TemplateDataMapper;
use A2Insights\JxrmlTemplateEngine\JxrmlRenderer;
use A2Insights\JxrmlTemplateEngine\JxrmlTemplateEngine;
use Danfse\Danfse\Mappers\NfseTemplateMapper;
use Danfse\Danfse\Mappers\NfseV100TemplateMapper;
use Danfse\Danfse\Mappers\NfseV101TemplateMapper;
use Danfse\Danfse\Support\NfseVersionResolver;
use Danfse\Danfse\Support\NfseXmlReader;
use JasperPHP\core\TJasper;
use ReflectionClass;
use Throwable;

final class Danfse
{
    private readonly JxrmlTemplateEngine $engine;

    private readonly TemplateDataMapper $mapper;

    private readonly NfseVersionResolver $versionResolver;

    private readonly bool $hasCustomMapper;

    /**
     * @param  array<string, string>  $templates
     */
    public function __construct(
        ?JxrmlTemplateEngine $engine = null,
        ?TemplateDataMapper $mapper = null,
        private readonly ?string $template = null,
        ?NfseVersionResolver $versionResolver = null,
        private readonly array $templates = [],
    ) {
        $this->engine = $engine ?? new JxrmlTemplateEngine(new JxrmlRenderer(
            fontDirectory: $this->jasperFontDirectory(),
        ));
        $this->hasCustomMapper = $mapper !== null;
        $this->mapper = $mapper ?? new NfseTemplateMapper;
        $this->versionResolver = $versionResolver ?? new NfseVersionResolver;
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function render(
        mixed $nfse,
        array $parameters = [],
        ?TemplateDataMapper $mapper = null,
        ?string $template = null,
        ?string $version = null,
    ): string {
        $normalizedNfse = NfseXmlReader::normalize($nfse);
        $xmlVersion = $this->resolveVersion($normalizedNfse, $parameters, $version);
        $resolvedTemplate = $template ?? $this->template ?? $this->resolveTemplatePath($normalizedNfse, $parameters, $version);
        $resolvedMapper = $mapper ?? ($this->hasCustomMapper ? $this->mapper : $this->resolveMapper($xmlVersion));

        $previousHandler = null;
        $previousHandler = set_error_handler(
            static function (int $severity, string $message, string $file, int $line) use (&$previousHandler): bool {
                if (str_contains(str_replace('\\', '/', $file), '/quilhasoft/jasperphp/')) {
                    return true;
                }

                if ($previousHandler !== null) {
                    return (bool) $previousHandler($severity, $message, $file, $line);
                }

                return false;
            },
            E_DEPRECATED,
        );

        try {
            return $this->engine->render(
                template: $resolvedTemplate,
                source: $normalizedNfse,
                mapper: $resolvedMapper,
                parameters: $parameters,
            );
        } finally {
            restore_error_handler();
        }
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function resolveVersion(mixed $nfse, array $parameters = [], ?string $version = null): string
    {
        return $this->versionResolver->resolveXmlVersion($nfse, $parameters, $version);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function resolveSchemaVersion(mixed $nfse, array $parameters = [], ?string $version = null): string
    {
        return $this->versionResolver->resolveSchemaVersion($nfse, $parameters, $version);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function templatePath(mixed $nfse = null, array $parameters = [], ?string $version = null): string
    {
        if ($this->template !== null) {
            return $this->template;
        }

        if ($nfse === null && $version === null && $parameters === []) {
            return __DIR__.'/Templates/nfse-nacional.jrxml';
        }

        return $this->resolveTemplatePath($nfse, $parameters, $version);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function resolveTemplatePath(mixed $nfse, array $parameters = [], ?string $version = null): string
    {
        $xmlVersion = $this->versionResolver->resolveXmlVersion($nfse, $parameters, $version);
        $schemaVersion = $this->versionResolver->resolveSchemaVersion($nfse, $parameters, $version);

        return $this->versionResolver->resolveTemplatePath(
            xmlVersion: $xmlVersion,
            schemaVersion: $schemaVersion,
            configuredTemplates: $this->configuredTemplates(),
        );
    }

    private function resolveMapper(string $xmlVersion): TemplateDataMapper
    {
        return match ($xmlVersion) {
            NfseVersionResolver::VERSION_1_01 => new NfseV101TemplateMapper,
            default => new NfseV100TemplateMapper,
        };
    }

    /**
     * @return array<string, string>
     */
    private function configuredTemplates(): array
    {
        if ($this->templates !== []) {
            return $this->templates;
        }

        if (function_exists('config')) {
            try {
                $configured = config('danfse-php.templates', []);

                return is_array($configured) ? $configured : [];
            } catch (Throwable) {
                return [];
            }
        }

        return [];
    }

    private function jasperFontDirectory(): string
    {
        $jasperFile = (new ReflectionClass(TJasper::class))->getFileName();

        return dirname((string) $jasperFile, 2).'/fonts';
    }
}
