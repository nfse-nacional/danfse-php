# Changelog

All notable changes to `danfse-php` will be documented in this file.

## [0.1.0] - 2026-12-11

### Added
- Template oficial **DANFSe v2.0 (NT 008/2026)** com bloco de tributação **IBS/CBS**, aviso/marca d'água de homologação e totais aproximados dos tributos (Lei 12.741/2012).
- Suporte direto a **string XML** e `SimpleXMLElement` em `Danfse::render()` via `NfseXmlReader`.
- Detecção e resolução automática de versões XML (`1.00`, `1.01`) e schemas (`20260209`, `20261020`, `20261124`) via `NfseVersionResolver`, com mappers `NfseV100TemplateMapper` e `NfseV101TemplateMapper` e configuração opcional por versão em `config/danfse-php.php`.
- Compatibilidade com **Laravel 11, 12 e 13** (`illuminate/support: ^11.0|^12.0|^13.0`), removendo a dependência de `spatie/laravel-package-tools`.
- Integração com os DTOs do `nfse-nacional/nfse-php`, arrays camelCase e payloads XML brutos.
