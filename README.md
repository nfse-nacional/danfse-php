# DANFSe PHP

[![Latest Version on Packagist](https://img.shields.io/packagist/v/nfse-nacional/danfse-php.svg?style=flat-square)](https://packagist.org/packages/nfse-nacional/danfse-php)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/nfse-nacional/danfse-php/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/nfse-nacional/danfse-php/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/nfse-nacional/danfse-php/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/nfse-nacional/danfse-php/actions?query=workflow%3A%22Fix+PHP+code+style+issues%22+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/nfse-nacional/danfse-php.svg?style=flat-square)](https://packagist.org/packages/nfse-nacional/danfse-php)

Gere o PDF do Documento Auxiliar da Nota Fiscal de Serviço eletrônica (DANFSe) a partir dos dados da NFS-e Nacional. O pacote inclui o template JRXML, o mapeamento dos dados e os recursos visuais necessários para produzir o documento.

O template segue o **DANFSe v2.0** da [Nota Técnica SE/CGNFS-e nº 008/2026](https://www.gov.br/nfse/pt-br/biblioteca/documentacao-tecnica/rtc/nt-008-se-cgnfse-danfse-20260505.pdf). Desde 1º de julho de 2026 a API nacional deixou de gerar o DANFSe, e o documento passou a ser responsabilidade do emissor. O layout já inclui os campos da reforma tributária (**IBS e CBS**).

## Requisitos

- PHP 8.3 ou superior
- Extensões exigidas pelo Composer

## Instalação

```bash
composer require nfse-nacional/danfse-php
```

## Uso

O método `render()` recebe um array, objeto (`NfseData`), `SimpleXMLElement` ou diretamente a string XML da NFS-e e retorna o conteúdo binário do PDF:

```php
<?php

use Danfse\Danfse\Danfse;

require 'vendor/autoload.php';

$xml = file_get_contents('nfse.xml');
$pdf = (new Danfse)->render($xml);

file_put_contents('danfse.pdf', $pdf);
```

Também é possível passar um array com a estrutura do payload nacional:

```php
<?php

use Danfse\Danfse\Danfse;

require 'vendor/autoload.php';

$nfse = [
    'infNfse' => [
        'id' => 'NFS150600822123456780001990000000000042260700000001',
        'numeroNfse' => '42',
        'localEmissao' => 'São Paulo',
        'emitente' => [
            'endereco' => ['uf' => 'SP'],
        ],
        'dps' => [
            'infDps' => [
                'codigoLocalEmissao' => '3550308',
                'dataCompetencia' => '2026-07-01',
                'dataEmissao' => '2026-07-26T14:30:00-03:00',
            ],
        ],
    ],
];

$pdf = (new Danfse)->render($nfse);

file_put_contents('danfse.pdf', $pdf);
```

![Prévia do DANFSe v2.0 gerado pelo exemplo](danfse-exemplo-1.jpg)

Para um payload mais completo, consulte o [exemplo de geração de PDF](examples/generate-pdf.php). As instruções para executá-lo estão na [documentação dos exemplos](examples/README.md).

## Integração com `nfse-nacional/nfse-php`

Este pacote aceita diretamente o `NfseData` retornado pelo
[`nfse-nacional/nfse-php`](https://github.com/nfse-nacional/nfse-php).
Instale os dois pacotes:

```bash
composer require nfse-nacional/nfse-php nfse-nacional/danfse-php
```

Depois de consultar a NFS-e pelo SDK, passe o DTO retornado diretamente para
`Danfse::render()`. A chave, o link de consulta pública, o município e os demais
dados do documento são resolvidos pelo próprio payload:

```php
<?php

use Danfse\Danfse\Danfse;
use Nfse\Enums\TipoAmbiente;
use Nfse\Http\NfseContext;
use Nfse\Nfse;

require 'vendor/autoload.php';

$context = new NfseContext(
    ambiente: TipoAmbiente::Producao,
    certificatePath: '/caminho/certificado.pfx',
    certificatePassword: 'senha-do-certificado',
);

$sdk = new Nfse($context);
$chave = '150600822123456780001990000000000042260700000001';
$nfseData = $sdk->contribuinte()->consultar($chave);

if ($nfseData === null) {
    throw new RuntimeException('NFS-e não encontrada.');
}

$pdf = (new Danfse)->render($nfseData);

file_put_contents('danfse.pdf', $pdf);
```

O mesmo fluxo pode ser usado com o `NfseData` devolvido por
`$sdk->contribuinte()->emitir($dps)`.

## Layout (NT 008/2026)

O documento ocupa uma página A4 em retrato, com os blocos na ordem da NT:

1. **Cabeçalho:** logomarca da NFS-e, título `DANFSe v2.0`, município, ambiente gerador e tipo de ambiente.
   Em homologação aparece, em vermelho, `NFS-e SEM VALIDADE JURÍDICA`.
2. **Identificação da NFS-e:** chave de acesso, número, competência, datas de emissão da NFS-e e da DPS, emitente, situação, finalidade e QR Code da consulta pública.
3. **Prestador / Fornecedor e Tomador / Adquirente:** documento, inscrição municipal, contato, endereço, município e IBGE/CEP. O prestador inclui ainda a opção pelo Simples Nacional e o regime de apuração.
4. **Destinatário e Intermediário:** faixas de "não identificado na NFS-e".
5. **Serviço prestado, Tributação municipal (ISSQN) e Tributação federal (exceto CBS).**
6. **Tributação IBS/CBS:** veja a próxima seção.
7. **Valor total da NFS-e:** valor do serviço, descontos, retenções, valor líquido, total do IBS/CBS e valor líquido + IBS/CBS.
8. **Informações complementares:** o texto dos tributos aproximados da Lei 12.741/2012 no formato da NT, seguido das outras informações da nota.
9. **Canhoto:** data, assinatura e nº/chave da NFS-e.

Os valores já saem formatados (`R$ 1.500,00`, `5,00%`), os códigos são traduzidos (situação, emitente, regime, tipo de tributação e retenção) e campo vazio aparece como `-`, como no DANFSe oficial.

### Campos IBS/CBS

O bloco **Tributação IBS/CBS** é preenchido com os grupos `IBSCBS` da DPS e da NFS-e (`IbscbsData` e `IbscbsNfseData` no `nfse-nacional/nfse-php`):

| Campo no DANFSe | Origem no payload |
| --- | --- |
| CST / cClassTrib | `dps.infDps.ibscbs.cst` / `codigoClassificacaoTributaria` |
| Indicador de operação / IBGE / município / UF de incidência | `dps.infDps.ibscbs.codigoIndicadorOperacao`, `ibscbs.codigoLocalidadeIncidencia` e `nomeLocalidadeIncidencia` |
| Exclusões e reduções da base de cálculo | `ibscbs.valorCalculadoReembolso` |
| Base de cálculo após exclusões e reduções | `ibscbs.baseCalculo` |
| Red. alíquota IBS / CBS | `ibscbs.percentualReducaoAliquotaUf` / `percentualReducaoAliquotaCbs` |
| Alíquota IBS UF / IBS Mun | `ibscbs.aliquotaIbsUf` / `aliquotaIbsMunicipal` |
| Alíquota efetiva e valor apurado - IBS municipal | `ibscbs.aliquotaEfetivaMunicipal` / `valorIbsMunicipal` |
| Alíquota efetiva e valor apurado - IBS estadual | `ibscbs.aliquotaEfetivaUf` / `valorIbsUf` |
| Valor total apurado - IBS | `ibscbs.valorTotalIbs` |
| Alíquota, alíquota efetiva e valor - CBS | `ibscbs.aliquotaCbs`, `aliquotaEfetivaCbs` e `valorCbs` |
| Valor líquido da NFS-e + IBS/CBS | `ibscbs.valorTotalNota` (ou valor líquido + IBS + CBS, quando ausente) |

Os caminhos com `ibscbs.` sem prefixo partem de `infNfse`. Quando a nota não tem o grupo IBS/CBS, os campos aparecem com `-` e o total do IBS/CBS sai `R$ 0,00`.

## Fontes

O template padrão utiliza a família `Arial` nos estilos regular, negrito,
itálico e negrito-itálico. Não é necessário instalar a fonte manualmente para
usar o template incluído no pacote.

Ao criar a instância de `Danfse`, o pacote localiza automaticamente o diretório
de fontes distribuído pelo `quilhasoft/jasperphp` e o informa ao
`JxrmlTemplateEngine`. As definições utilizadas pelo TCPDF são:

| Estilo do JRXML | Definição TCPDF |
| --- | --- |
| `Arial` regular | `arial.php` e `arial.z` |
| `arialb` (negrito) | `arialb.php` e `arialb.z` |
| `Arial` itálico | `ariali.php` e `ariali.z` |
| `Arial` negrito-itálico | `arialbi.php` e `arialbi.z` |

Esses arquivos são instalados transitivamente em:

```text
vendor/quilhasoft/jasperphp/src/fonts
```

Uma fonte `.ttf` isolada não é suficiente para o TCPDF. Ao usar outra família
em um template personalizado, o diretório precisa conter as definições TCPDF
geradas para todos os estilos utilizados, normalmente arquivos `.php`, `.z` e
`.ctg.z`.

Para informar um diretório próprio de fontes, injete uma engine configurada:

```php
use A2Insights\JxrmlTemplateEngine\JxrmlRenderer;
use A2Insights\JxrmlTemplateEngine\JxrmlTemplateEngine;
use Danfse\Danfse\Danfse;

$renderer = new JxrmlRenderer(
    fontDirectory: __DIR__.'/fonts',
);

$engine = new JxrmlTemplateEngine($renderer);
$danfse = new Danfse(engine: $engine);

$pdf = $danfse->render($nfse);
```

O valor de `fontName` no JRXML deve corresponder ao nome registrado na
definição TCPDF. O `jasperphp` carrega sempre `fonts/<fontName>.php` e ignora
`isBold`; por isso os textos em negrito do template usam `fontName="arialb"`. Em sistemas Linux, mantenha também o nome dos arquivos em
minúsculas para evitar diferenças entre ambientes.

## Estrutura dos dados

O argumento principal de `render()` pode ser:

- Uma **string XML** da NFS-e Nacional (ou `SimpleXMLElement`), parseada automaticamente pelo [`NfseXmlReader`](src/Support/NfseXmlReader.php)
- O DTO `NfseData` retornado pelo `nfse-nacional/nfse-php`
- Um array ou objeto com `infNfse` / `infNFSe` na raiz

Não é necessário criar um nível adicional como `payload_nfse` nem converter o XML manualmente para array.

## Versões do XML e Templates

O pacote identifica automaticamente a versão do leiaute XML e o pacote de schema correspondente (alinhado ao `nfse-nacional/nfse-php`), selecionando o template e o mapper adequados:

| Versão XML | Schemas | Template | Mapper |
| --- | --- | --- | --- |
| `1.00` | `20260209` | `src/Templates/nfse-nacional.jrxml` | `NfseV100TemplateMapper` |
| `1.01` | `20261020`, `20261124` | `src/Templates/v1.01/nfse-nacional.jrxml` | `NfseV101TemplateMapper` |

A detecção usa os atributos `versao` / `schema` do payload ou infere pela estrutura (ex.: `vAjusteBC`, `IBSCBS`, `indDest`, `xPed`, `nFatura`/`nDUIMP`). Caso queira forçar uma versão ou schema específico:

```php
$danfse = new Danfse;

$pdf = $danfse->render($xml, version: '1.01');
// ou por código de schema:
$pdf = $danfse->render($xml, version: '20261124');
```

Também é possível consultar a versão detectada e o caminho do template resolvido:

```php
$versao = $danfse->resolveVersion($xml);       // '1.00' ou '1.01'
$schema = $danfse->resolveSchemaVersion($xml); // '20260209', '20261020' ou '20261124'
$caminho = $danfse->templatePath($xml);
```

No Laravel, templates customizados por versão/schema podem ser configurados em `config/danfse-php.php`:

```php
return [
    'default_version' => '1.00',
    'templates' => [
        '1.00' => resource_path('templates/danfse-v100.jrxml'),
        '1.01' => resource_path('templates/danfse-v101.jrxml'),
        '20261124' => resource_path('templates/danfse-20261124.jrxml'),
    ],
];
```

O mapeador obtém do payload, entre outros dados:

| Origem no payload | Uso no DANFSe |
| --- | --- |
| `infNfse.id` | Chave de acesso e URL da consulta pública |
| `infNfse.numeroNfse` | Número da NFS-e |
| `infNfse.localEmissao` | Município de emissão e município do prestador |
| `infNfse.localPrestacao` | Local da prestação |
| `infNfse.nomeLocalIncidencia` | Local de incidência do ISSQN |
| `infNfse.emitente.endereco.uf` | UF do município de emissão |
| `infNfse.dps.infDps.codigoLocalEmissao` | Código IBGE do município de emissão |
| `infNfse.ambienteGerador` e `infNfse.codigoStatus` | Ambiente gerador e situação da NFS-e |
| `infNfse.dps.infDps.tipoAmbiente` | Tipo de ambiente e aviso de homologação |
| `infNfse.dps.infDps` | DPS, prestador, tomador, serviço e valores |
| `infNfse.ibscbs` e `infNfse.dps.infDps.ibscbs` | Bloco de tributação IBS/CBS e totais |

A URL do QR Code é derivada automaticamente da chave no formato exigido pela
NT 008 (`https://www.nfse.gov.br/ConsultaPublica/?tpc=1&chave=...`). Para
sobrescrever um parâmetro do template, informe-o no segundo argumento de
`render()`.

Arrays, objetos, propriedades públicas e objetos que exponham os dados por
métodos são aceitos pelo mapeador. O envelope antigo com `payload_nfse`
continua aceito apenas para compatibilidade.

## Personalização

É possível fornecer outro template JRXML no construtor ou apenas para uma renderização:

```php
$danfse = new Danfse(template: '/caminho/template.jrxml');

$pdf = $danfse->render($nfse);

// Ou somente nesta chamada:
$pdf = $danfse->render($nfse, template: '/caminho/outro-template.jrxml');
```

Para alterar o mapeamento, estenda `NfseTemplateMapper` e sobrescreva `mapParameter()`:

```php
use Danfse\Danfse\Mappers\NfseTemplateMapper;

$mapper = new class extends NfseTemplateMapper
{
    protected function mapParameter(string $name, mixed $value, mixed $source, array $config): mixed
    {
        return $name === 'nNFSe' ? 'NFSe '.$value : $value;
    }
};

$pdf = (new Danfse)->render($nfse, mapper: $mapper);
```

## Desenvolvimento

```bash
composer test
composer analyse
composer format
```

## Changelog

Consulte o [CHANGELOG](CHANGELOG.md) para acompanhar as alterações.

## Créditos

- [a21ns1g4ts](https://github.com/a21ns1g4ts)
- [Todos os contribuidores](../../contributors)

## Licença

Distribuído sob a licença MIT. Consulte o arquivo [LICENSE](LICENSE.md).
