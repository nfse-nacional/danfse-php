<?php

declare(strict_types=1);

use Danfse\Danfse\Danfse;
use Danfse\Danfse\Mappers\NfseV100TemplateMapper;
use Danfse\Danfse\Mappers\NfseV101TemplateMapper;
use Danfse\Danfse\Support\NfseVersionResolver;

function sampleNfse100(): object
{
    return (object) [
        'versao' => '1.00',
        'infNfse' => (object) [
            'id' => 'NFS150600822123456780001990000000000042260700000001',
            'numeroNfse' => '42',
            'localEmissao' => 'São Paulo',
            'localPrestacao' => 'São Paulo',
            'nomeLocalIncidencia' => 'São Paulo',
            'dataProcessamento' => '2026-07-26T14:35:00-03:00',
            'emitente' => (object) [
                'cnpj' => '12345678000199',
                'nome' => 'EMPRESA PRESTADORA',
                'endereco' => (object) [
                    'logradouro' => 'Av Principal',
                    'numero' => '100',
                    'bairro' => 'Centro',
                    'uf' => 'SP',
                    'cep' => '01000000',
                    'codigoMunicipio' => '3550308',
                ],
            ],
            'valores' => (object) [
                'baseCalculo' => 1500.0,
                'aliquotaAplicada' => 5.0,
                'valorIssqn' => 75.0,
                'valorLiquido' => 1500.0,
            ],
            'dps' => (object) [
                'versao' => '1.00',
                'infDps' => (object) [
                    'numeroDps' => '100',
                    'serie' => '900',
                    'dataCompetencia' => '2026-07-01',
                    'dataEmissao' => '2026-07-26T14:30:00-03:00',
                    'codigoLocalEmissao' => '3550308',
                    'valores' => (object) [
                        'valorServicoPrestado' => (object) ['valorServico' => 1500.0],
                        'deducaoReducao' => (object) ['valorDeducaoReducao' => 120.0],
                        'tributacao' => (object) [
                            'tributacaoIssqn' => 1,
                            'tipoRetencaoIssqn' => 1,
                        ],
                    ],
                ],
            ],
        ],
    ];
}

function sampleNfse101(): object
{
    return (object) [
        'versao' => '1.01',
        'infNfse' => (object) [
            'id' => 'NFS150600822123456780001990000000000043261200000002',
            'numeroNfse' => '43',
            'localEmissao' => 'São Paulo',
            'localPrestacao' => 'São Paulo',
            'nomeLocalIncidencia' => 'São Paulo',
            'descricaoNbs' => '115029000',
            'dataProcessamento' => '2026-12-08T10:00:00-03:00',
            'emitente' => (object) [
                'cnpj' => '12345678000199',
                'nome' => 'EMPRESA PRESTADORA',
                'endereco' => (object) [
                    'logradouro' => 'Av Principal',
                    'numero' => '100',
                    'bairro' => 'Centro',
                    'uf' => 'SP',
                    'cep' => '01000000',
                    'codigoMunicipio' => '3550308',
                ],
            ],
            'valores' => (object) [
                'baseCalculo' => 1500.0,
                'aliquotaAplicada' => 5.0,
                'valorIssqn' => 75.0,
                'valorLiquido' => 1450.0,
            ],
            'ibscbs' => (object) [
                'nomeLocalidadeIncidencia' => 'São Paulo',
                'baseCalculo' => 1500.0,
                'valorTotalNota' => 1650.0,
                'valorTotalIbs' => 90.0,
                'valorCbs' => 60.0,
            ],
            'dps' => (object) [
                'versao' => '1.01',
                'infDps' => (object) [
                    'numeroDps' => '101',
                    'serie' => '900',
                    'dataCompetencia' => '2026-12-08',
                    'dataEmissao' => '2026-12-08T10:00:00-03:00',
                    'codigoLocalEmissao' => '3550308',
                    'indicadorDestinatario' => 0,
                    'servico' => (object) [
                        'codigoServico' => (object) [
                            'codigoTributacaoNacional' => '010101',
                            'descricaoServico' => 'Consultoria',
                        ],
                        'informacaoComplemento' => (object) [
                            'numeroPedido' => 'PED-2026-001',
                            'informacoesComplementares' => 'Observação teste',
                        ],
                    ],
                    'valores' => (object) [
                        'valorServicoPrestado' => (object) ['valorServico' => 1500.0],
                        'ajusteBaseCalculo' => (object) ['valorAjusteBaseCalculoIssqn' => 100.0],
                        'tributacao' => (object) [
                            'tributacaoIssqn' => 1,
                            'codigoPaisResultado' => '1058',
                            'tipoRetencaoIssqn' => 1,
                            'valorRetidoCp' => 50.0,
                            'valorRetidoIrrf' => 22.5,
                            'valorRetidoCsll' => 45.0,
                        ],
                    ],
                    'ibscbs' => (object) [
                        'cst' => '000',
                        'codigoClassificacaoTributaria' => '000001',
                    ],
                ],
            ],
        ],
    ];
}

it('resolves xml and schema versions from nfse objects and arrays', function (): void {
    $danfse = new Danfse;

    $nfse100 = sampleNfse100();
    expect($danfse->resolveVersion($nfse100))->toBe(NfseVersionResolver::VERSION_1_00);
    expect($danfse->resolveSchemaVersion($nfse100))->toBe(NfseVersionResolver::SCHEMA_20260209);
    expect($danfse->templatePath($nfse100))->toEndWith('/Templates/nfse-nacional.jrxml');

    $nfse101 = sampleNfse101();
    expect($danfse->resolveVersion($nfse101))->toBe(NfseVersionResolver::VERSION_1_01);
    expect($danfse->resolveSchemaVersion($nfse101))->toBe(NfseVersionResolver::SCHEMA_20261124);
    expect($danfse->templatePath($nfse101))->toEndWith('/Templates/v1.01/nfse-nacional.jrxml');

    // Inferred 1.01/20261020 without explicit versao
    $inferred101 = [
        'infNfse' => [
            'dps' => [
                'infDps' => [
                    'valores' => [
                        'ajusteBaseCalculo' => ['valorAjusteBaseCalculoIssqn' => 50],
                    ],
                ],
            ],
        ],
    ];
    expect($danfse->resolveVersion($inferred101))->toBe(NfseVersionResolver::VERSION_1_01);
    expect($danfse->resolveSchemaVersion($inferred101))->toBe(NfseVersionResolver::SCHEMA_20261020);
});

it('maps v1.00 and v1.01 nfse fields accurately', function (): void {
    $v100Mapper = new NfseV100TemplateMapper;
    $params100 = $v100Mapper->parameters(sampleNfse100(), []);
    expect($params100['vCalcDR'])->toBe('120,00');
    expect($params100['nNFSe'])->toBe('42');
    expect($params100['municipioEmissao'])->toBe('Município: São Paulo / SP');

    $v101Mapper = new NfseV101TemplateMapper;
    $params101 = $v101Mapper->parameters(sampleNfse101(), []);
    expect($params101['vCalcDR'])->toBe('100,00');
    expect($params101['vRetCP'])->toBe('50,00');
    expect($params101['cPaisResult'])->toBe('1058');
    expect($params101['xPed'])->toBe('PED-2026-001');
    expect($params101['ibscbsCST'])->toBe('000');
    expect($params101['ibscbsClassTrib'])->toBe('000001');
    expect($params101['ibscbsBC'])->toBe('1.500,00');
    expect($params101['ibscbsVIBS'])->toBe('90,00');
    expect($params101['ibscbsVCBS'])->toBe('60,00');
    expect($params101['ibscbsVTotNF'])->toBe('1.650,00');
});

it('renders valid PDFs for both v1.00 and v1.01', function (): void {
    $danfse = new Danfse;

    $pdf100 = $danfse->render(sampleNfse100());
    expect($pdf100)->toStartWith('%PDF');

    $pdf101 = $danfse->render(sampleNfse101());
    expect($pdf101)->toStartWith('%PDF');
});

it('renders valid PDFs directly from raw NFSe XML strings', function (): void {
    $xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<NFSe xmlns="http://www.sped.fazenda.gov.br/nfse" versao="1.01">
  <infNFSe Id="NFS150600822123456780001990000000000043261200000002">
    <xLocEmi>São Paulo</xLocEmi>
    <xLocPrestacao>São Paulo</xLocPrestacao>
    <nNFSe>43</nNFSe>
    <xLocIncid>São Paulo</xLocIncid>
    <xNBS>115029000</xNBS>
    <dhProc>2026-12-08T10:00:00-03:00</dhProc>
    <emit>
      <CNPJ>12345678000199</CNPJ>
      <xNome>EMPRESA PRESTADORA</xNome>
      <enderNac>
        <xLgr>Av Principal</xLgr>
        <nro>100</nro>
        <xBairro>Centro</xBairro>
        <cMun>3550308</cMun>
        <UF>SP</UF>
        <CEP>01000000</CEP>
      </enderNac>
    </emit>
    <valores>
      <vBC>1500.00</vBC>
      <pAliqAplic>5.00</pAliqAplic>
      <vISSQN>75.00</vISSQN>
      <vLiq>1450.00</vLiq>
    </valores>
    <IBSCBS>
      <xLocalidadeIncid>São Paulo</xLocalidadeIncid>
      <valores><vBC>1500.00</vBC></valores>
      <totCIBS>
        <vTotNF>1650.00</vTotNF>
        <gIBS><vIBSTot>90.00</vIBSTot></gIBS>
        <gCBS><vCBS>60.00</vCBS></gCBS>
      </totCIBS>
    </IBSCBS>
    <DPS versao="1.01">
      <infDPS Id="DPS3550308212345678000199009000000000000101">
        <dhEmi>2026-12-08T10:00:00-03:00</dhEmi>
        <serie>900</serie>
        <nDPS>101</nDPS>
        <dCompet>2026-12-08</dCompet>
        <cLocEmi>3550308</cLocEmi>
        <toma>
          <CPF>12345678901</CPF>
          <xNome>CLIENTE TESTE</xNome>
        </toma>
        <serv>
          <cServ>
            <cTribNac>010101</cTribNac>
            <xDescServ>Consultoria</xDescServ>
          </cServ>
          <infoCompl>
            <xPed>PED-2026-001</xPed>
          </infoCompl>
        </serv>
        <valores>
          <vServPrest><vServ>1500.00</vServ></vServPrest>
          <vAjusteBC><vAjusteBCISSQN>100.00</vAjusteBCISSQN></vAjusteBC>
          <trib>
            <tribMun><tribISSQN>1</tribISSQN><cPaisResult>1058</cPaisResult><tpRetISSQN>1</tpRetISSQN></tribMun>
            <tribFed><vRetCP>50.00</vRetCP></tribFed>
          </trib>
        </valores>
        <IBSCBS>
          <valores><trib><CST>000</CST><cClassTrib>000001</cClassTrib></trib></valores>
        </IBSCBS>
      </infDPS>
    </DPS>
  </infNFSe>
</NFSe>
XML;

    $danfse = new Danfse;

    expect($danfse->resolveVersion($xml))->toBe(NfseVersionResolver::VERSION_1_01);
    expect($danfse->templatePath($xml))->toEndWith('/Templates/v1.01/nfse-nacional.jrxml');

    $params = (new NfseV101TemplateMapper)->parameters($xml, []);
    expect($params['cdChave'])->toBe('150600822123456780001990000000000043261200000002');
    expect($params['nNFSe'])->toBe('43');
    expect($params['municipioEmissao'])->toBe('Município: São Paulo / SP');
    expect($params['vCalcDR'])->toBe('100,00');
    expect($params['vRetCP'])->toBe('50,00');
    expect($params['xPed'])->toBe('PED-2026-001');
    expect($params['ibscbsCST'])->toBe('000');
    expect($params['ibscbsVTotNF'])->toBe('1.650,00');

    expect($danfse->render($xml))->toStartWith('%PDF');
});
