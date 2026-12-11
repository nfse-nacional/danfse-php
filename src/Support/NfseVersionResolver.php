<?php

declare(strict_types=1);

namespace Danfse\Danfse\Support;

use ArrayAccess;
use BackedEnum;

final class NfseVersionResolver
{
    public const VERSION_1_00 = '1.00';

    public const VERSION_1_01 = '1.01';

    public const SCHEMA_20260209 = '20260209';

    public const SCHEMA_20261020 = '20261020';

    public const SCHEMA_20261124 = '20261124';

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function resolveXmlVersion(mixed $source, array $parameters = [], ?string $explicitVersion = null): string
    {
        $source = NfseXmlReader::normalize($source);
        $candidate = $explicitVersion
            ?? $this->string($parameters['versao'] ?? $parameters['version'] ?? $parameters['schema'] ?? '');

        if ($candidate !== '') {
            return $this->normalizeXmlVersion($candidate);
        }

        $sourceVersion = $this->extractSourceVersion($source);
        if ($sourceVersion !== '') {
            return $this->normalizeXmlVersion($sourceVersion);
        }

        if ($this->hasV101Structure($source)) {
            return self::VERSION_1_01;
        }

        return self::VERSION_1_00;
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function resolveSchemaVersion(mixed $source, array $parameters = [], ?string $explicitVersion = null): string
    {
        $source = NfseXmlReader::normalize($source);
        $candidate = $explicitVersion
            ?? $this->string($parameters['schema'] ?? $parameters['versaoSchema'] ?? '');

        if ($this->isSchemaVersion($candidate)) {
            return $candidate;
        }

        $sourceSchema = $this->string(
            $this->value($source, 'schema')
                ?? $this->value($source, 'versaoSchema')
                ?? $this->value($source, 'payload_nfse.schema')
                ?? ''
        );

        if ($this->isSchemaVersion($sourceSchema)) {
            return $sourceSchema;
        }

        if ($this->hasSchema20261124Structure($source)) {
            return self::SCHEMA_20261124;
        }

        if ($this->hasV101Structure($source) || $this->resolveXmlVersion($source, $parameters, $explicitVersion) === self::VERSION_1_01) {
            return self::SCHEMA_20261020;
        }

        return self::SCHEMA_20260209;
    }

    /**
     * @param  array<string, string>  $configuredTemplates
     */
    public function resolveTemplatePath(
        string $xmlVersion,
        ?string $schemaVersion = null,
        array $configuredTemplates = [],
    ): string {
        $normalizedVersion = $this->normalizeXmlVersion($xmlVersion);
        $candidates = array_filter([
            $schemaVersion,
            $normalizedVersion,
            'v'.$normalizedVersion,
            'default',
        ], static fn (?string $key): bool => $key !== null && $key !== '');

        foreach ($candidates as $key) {
            if (isset($configuredTemplates[$key]) && is_file($configuredTemplates[$key])) {
                return $configuredTemplates[$key];
            }
        }

        $templatesDir = dirname(__DIR__).'/Templates';
        $builtInCandidates = array_filter([
            $schemaVersion !== null && $schemaVersion !== '' ? "{$templatesDir}/{$schemaVersion}/nfse-nacional.jrxml" : null,
            "{$templatesDir}/v{$normalizedVersion}/nfse-nacional.jrxml",
            "{$templatesDir}/nfse-nacional.jrxml",
        ]);

        foreach ($builtInCandidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return "{$templatesDir}/nfse-nacional.jrxml";
    }

    public function normalizeXmlVersion(string $version): string
    {
        $trimmed = ltrim(trim($version), 'vV');

        return match ($trimmed) {
            '1.01', '1.1', self::SCHEMA_20261020, self::SCHEMA_20261124 => self::VERSION_1_01,
            '1.00', '1.0', self::SCHEMA_20260209 => self::VERSION_1_00,
            default => str_starts_with($trimmed, '1.01') ? self::VERSION_1_01 : self::VERSION_1_00,
        };
    }

    private function isSchemaVersion(string $value): bool
    {
        return in_array($value, [
            self::SCHEMA_20260209,
            self::SCHEMA_20261020,
            self::SCHEMA_20261124,
        ], true);
    }

    private function extractSourceVersion(mixed $source): string
    {
        $payload = $this->value($source, 'payload_nfse', $source);
        $infNfse = $this->value($payload, 'infNfse') ?? $this->value($payload, 'infNFSe') ?? $payload;
        $dps = $this->value($infNfse, 'dps') ?? $this->value($infNfse, 'DPS');

        $candidates = [
            $this->value($source, 'versao'),
            $this->value($source, '@attributes.versao'),
            $this->value($payload, 'versao'),
            $this->value($payload, '@attributes.versao'),
            $this->value($infNfse, 'versao'),
            $this->value($infNfse, '@attributes.versao'),
            $this->value($dps, 'versao'),
            $this->value($dps, '@attributes.versao'),
        ];

        foreach ($candidates as $candidate) {
            $value = $this->string($candidate);
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    private function hasSchema20261124Structure(mixed $source): bool
    {
        $infDps = $this->infDps($source);
        if ($infDps === null) {
            return false;
        }

        $comExt = $this->value($infDps, 'servico.comercioExterior') ?? $this->value($infDps, 'serv.comExt');
        $ajusteBc = $this->value($infDps, 'valores.ajusteBaseCalculo') ?? $this->value($infDps, 'valores.vAjusteBC');
        $ibscbs = $this->value($infDps, 'ibscbs') ?? $this->value($infDps, 'IBSCBS');

        return $this->hasAny($infDps, ['indicadorDestinatario', 'indDest', 'destinatario', 'dest'])
            || $this->hasAny($comExt, ['numeroFatura', 'nFatura', 'valorFatura', 'vFatura', 'numeroDuimp', 'nDUIMP', 'numeroDue', 'nDUE', 'numeroContratoCambio', 'nContCambio'])
            || $this->hasAny($ajusteBc, ['valorAjusteBaseCalculoIbscbsComercioExterior', 'vAjusteBCIBSCBSComExt'])
            || $this->hasAny($ibscbs, ['condominios']);
    }

    private function hasV101Structure(mixed $source): bool
    {
        $payload = $this->value($source, 'payload_nfse', $source);
        $infNfse = $this->value($payload, 'infNfse') ?? $this->value($payload, 'infNFSe') ?? $payload;
        $infDps = $this->infDps($source);

        if ($this->hasAny($infNfse, ['ibscbs', 'IBSCBS'])) {
            return true;
        }

        if ($infDps === null) {
            return false;
        }

        $valores = $this->value($infDps, 'valores');
        $tributacao = $this->value($valores, 'tributacao') ?? $this->value($valores, 'trib');
        $tribMun = $this->value($tributacao, 'tribMun') ?? $tributacao;
        $infoCompl = $this->value($infDps, 'servico.informacaoComplemento') ?? $this->value($infDps, 'serv.infoCompl');

        return $this->hasAny($infDps, ['finalidadeNfse', 'finNFSe', 'ibscbs', 'IBSCBS'])
            || $this->hasAny($valores, ['ajusteBaseCalculo', 'vAjusteBC'])
            || $this->hasAny($tribMun, ['codigoPaisResultado', 'cPaisResult'])
            || $this->hasAny($infoCompl, ['numeroPedido', 'xPed', 'itensPedido', 'gItemPed']);
    }

    private function infDps(mixed $source): mixed
    {
        $payload = $this->value($source, 'payload_nfse', $source);
        $infNfse = $this->value($payload, 'infNfse') ?? $this->value($payload, 'infNFSe') ?? $payload;

        return $this->value($infNfse, 'dps.infDps')
            ?? $this->value($infNfse, 'DPS.infDPS')
            ?? $this->value($infNfse, 'dps.infDPS')
            ?? $this->value($infNfse, 'DPS.infDps');
    }

    /**
     * @param  list<string>  $keys
     */
    private function hasAny(mixed $target, array $keys): bool
    {
        if ($target === null) {
            return false;
        }

        foreach ($keys as $key) {
            if ($this->value($target, $key) !== null) {
                return true;
            }
        }

        return false;
    }

    private function value(mixed $source, string $path, mixed $default = null): mixed
    {
        $value = $source;

        foreach (explode('.', $path) as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
            } elseif ($value instanceof ArrayAccess && $value->offsetExists($segment)) {
                $value = $value[$segment];
            } elseif (is_object($value) && isset($value->{$segment})) {
                $value = $value->{$segment};
            } elseif (is_object($value) && method_exists($value, $segment)) {
                $value = $value->{$segment}();
            } else {
                return $default;
            }
        }

        return $value;
    }

    private function string(mixed $value): string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return is_scalar($value) ? trim((string) $value) : '';
    }
}
