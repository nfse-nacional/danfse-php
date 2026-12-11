<?php

declare(strict_types=1);

use Danfse\Danfse\Danfse;
use Danfse\Danfse\Mappers\NfseV100TemplateMapper;
use Danfse\Danfse\Mappers\NfseV101TemplateMapper;
use Danfse\Danfse\Support\NfseVersionResolver;
use Nfse\Dto\Nfse\NfseData;

function sampleNfse100(): NfseData
{
    return new NfseData([
        'versao' => '1.00',
        'infNFSe' => [
            '@attributes' => ['Id' => 'NFS150600822123456780001990000000000042260700000001'],
            'nNFSe' => '42',
            'xLocEmi' => 'São Paulo',
            'xLocPrestacao' => 'São Paulo',
            'xLocIncid' => 'São Paulo',
            'dhProc' => '2026-07-26T14:35:00-03:00',
            'emit' => [
                'CNPJ' => '12345678000199',
                'xNome' => 'EMPRESA PRESTADORA',
                'enderNac' => [
                    'xLgr' => 'Av Principal',
                    'nro' => '100',
                    'xBairro' => 'Centro',
                    'UF' => 'SP',
                    'CEP' => '01000000',
                    'cMun' => '3550308',
                ],
            ],
            'valores' => [
                'vBC' => 1500,
                'pAliqAplic' => 5,
                'vISSQN' => 75,
                'vLiq' => 1500,
            ],
            'DPS' => [
                'versao' => '1.00',
                'infDPS' => [
                    'nDPS' => '100',
                    'serie' => '900',
                    'dCompet' => '2026-07-01',
                    'dhEmi' => '2026-07-26T14:30:00-03:00',
                    'cLocEmi' => '3550308',
                    'valores' => [
                        'vServPrest' => ['vServ' => 1500],
                        'vDedRed' => ['vDR' => 120],
                        'trib' => [
                            'tribMun' => ['tribISSQN' => 1, 'tpRetISSQN' => 1],
                        ],
                    ],
                ],
            ],
        ],
    ]);
}

function sampleNfse101(): NfseData
{
    return new NfseData([
        'versao' => '1.01',
        'infNFSe' => [
            '@attributes' => ['Id' => 'NFS150600822123456780001990000000000043261200000002'],
            'nNFSe' => '43',
            'xLocEmi' => 'São Paulo',
            'xLocPrestacao' => 'São Paulo',
            'xLocIncid' => 'São Paulo',
            'xNBS' => '115029000',
            'dhProc' => '2026-12-08T10:00:00-03:00',
            'emit' => [
                'CNPJ' => '12345678000199',
                'xNome' => 'EMPRESA PRESTADORA',
                'enderNac' => [
                    'xLgr' => 'Av Principal',
                    'nro' => '100',
                    'xBairro' => 'Centro',
                    'UF' => 'SP',
                    'CEP' => '01000000',
                    'cMun' => '3550308',
                ],
            ],
            'valores' => [
                'vBC' => 1500,
                'pAliqAplic' => 5,
                'vISSQN' => 75,
                'vLiq' => 1450,
            ],
            'IBSCBS' => [
                'xLocalidadeIncid' => 'São Paulo',
                'valores' => ['vBC' => 1500],
                'totCIBS' => [
                    'vTotNF' => 1650,
                    'gIBS' => ['vIBSTot' => 90],
                    'gCBS' => ['vCBS' => 60],
                ],
            ],
            'DPS' => [
                'versao' => '1.01',
                'infDPS' => [
                    'nDPS' => '101',
                    'serie' => '900',
                    'dCompet' => '2026-12-08',
                    'dhEmi' => '2026-12-08T10:00:00-03:00',
                    'cLocEmi' => '3550308',
                    'indDest' => 0,
                    'serv' => [
                        'cServ' => ['cTribNac' => '010101', 'xDescServ' => 'Consultoria'],
                        'infoCompl' => ['xPed' => 'PED-2026-001', 'xInfComp' => 'Observação teste'],
                    ],
                    'valores' => [
                        'vServPrest' => ['vServ' => 1500],
                        'vAjusteBC' => ['vAjusteBCISSQN' => 100],
                        'trib' => [
                            'tribMun' => ['tribISSQN' => 1, 'cPaisResult' => '1058', 'tpRetISSQN' => 1],
                            'tribFed' => ['vRetCP' => 50, 'vRetIRRF' => 22.5, 'vRetCSLL' => 45],
                        ],
                    ],
                    'IBSCBS' => [
                        'CST' => '000',
                        'cClassTrib' => '000001',
                    ],
                ],
            ],
        ],
    ]);
}

it('resolves xml and schema versions from NfseData and arrays', function (): void {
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

it('maps v1.00 and v1.01 nfse-php DTO fields accurately', function (): void {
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
