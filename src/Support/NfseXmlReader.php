<?php

declare(strict_types=1);

namespace Danfse\Danfse\Support;

use InvalidArgumentException;
use SimpleXMLElement;

final class NfseXmlReader
{
    public static function isXml(mixed $source): bool
    {
        if ($source instanceof SimpleXMLElement) {
            return true;
        }

        if (! is_string($source)) {
            return false;
        }

        $trimmed = ltrim($source);

        return $trimmed !== '' && str_starts_with($trimmed, '<');
    }

    public static function normalize(mixed $source): mixed
    {
        if (! self::isXml($source)) {
            return $source;
        }

        if ($source instanceof SimpleXMLElement) {
            $json = json_encode($source, JSON_UNESCAPED_UNICODE);
            $decoded = is_string($json) ? json_decode($json, true) : [];

            return is_array($decoded) ? self::sanitizeArray($decoded) : [];
        }

        /** @var string $xml */
        $xml = $source;

        if (! mb_check_encoding($xml, 'UTF-8')) {
            $converted = mb_convert_encoding($xml, 'UTF-8', 'ISO-8859-1');
            if (is_string($converted)) {
                $xml = $converted;
            }
        }

        $cleaned = iconv('UTF-8', 'UTF-8//IGNORE', $xml);
        if (is_string($cleaned)) {
            $xml = $cleaned;
        }

        $xml = str_replace('\"', '"', $xml);
        $xml = str_replace(['<nDFe>', '</nDFe>'], ['<nDFSe>', '</nDFSe>'], $xml);

        $useInternal = libxml_use_internal_errors(true);
        $options = LIBXML_NOCDATA | LIBXML_NOBLANKS;
        if (defined('LIBXML_RECOVER')) {
            $options |= LIBXML_RECOVER;
        }

        $simpleXml = simplexml_load_string($xml, SimpleXMLElement::class, $options);

        if ($simpleXml === false) {
            $errors = libxml_get_errors();
            $message = $errors[0]->message ?? 'Failed to parse NFSe XML.';
            libxml_clear_errors();
            libxml_use_internal_errors($useInternal);

            throw new InvalidArgumentException(trim($message));
        }

        libxml_use_internal_errors($useInternal);

        $json = json_encode($simpleXml, JSON_UNESCAPED_UNICODE);
        $decoded = is_string($json) ? json_decode($json, true) : [];

        return is_array($decoded) ? self::sanitizeArray($decoded) : [];
    }

    private static function sanitizeArray(mixed $data): mixed
    {
        if (! is_array($data)) {
            return $data;
        }

        if ($data === []) {
            return null;
        }

        foreach ($data as $key => $value) {
            $data[$key] = self::sanitizeArray($value);
        }

        return $data;
    }
}
