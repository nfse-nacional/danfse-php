<?php

declare(strict_types=1);

namespace Danfse\Danfse\Mappers;

use A2Insights\JxrmlTemplateEngine\Contracts\TemplateDataMapper;
use ArrayAccess;
use BackedEnum;
use Danfse\Danfse\Support\NfseXmlReader;
use DateTimeImmutable;
use DateTimeInterface;
use stdClass;
use Throwable;

/**
 * Converte a NFS-e (payload nacional, XML bruto ou NfseData do nfse-php) nos parâmetros do
 * DANFSe v2.0 da NT 008/2026. Todo valor sai pronto para impressão: moeda com
 * "R$", percentual com "%", códigos traduzidos e "-" no lugar de campo vazio.
 */
class NfseTemplateMapper implements TemplateDataMapper
{
    /** Campo vazio no DANFSe oficial aparece como traço. */
    public const EMPTY = '-';

    /** Endereço exigido pela NT 008 (item 2.4.3) para o QR Code. */
    public const PUBLIC_CONSULTATION_URL = 'https://www.nfse.gov.br/ConsultaPublica/?tpc=1&chave=';

    private const UF_BY_IBGE = [
        '11' => 'RO', '12' => 'AC', '13' => 'AM', '14' => 'RR', '15' => 'PA', '16' => 'AP', '17' => 'TO',
        '21' => 'MA', '22' => 'PI', '23' => 'CE', '24' => 'RN', '25' => 'PB', '26' => 'PE', '27' => 'AL',
        '28' => 'SE', '29' => 'BA', '31' => 'MG', '32' => 'ES', '33' => 'RJ', '35' => 'SP', '41' => 'PR',
        '42' => 'SC', '43' => 'RS', '50' => 'MS', '51' => 'MT', '52' => 'GO', '53' => 'DF',
    ];

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public function parameters(mixed $source, array $config): array
    {
        $source = NfseXmlReader::normalize($source);
        $payload = $this->array($this->value($source, 'payload_nfse', $source));
        $infNfse = $this->array($this->first($payload, ['infNfse', 'infNFSe']) ?? $payload);
        $dpsRoot = $this->array($this->first($infNfse, ['dps', 'DPS']) ?? []);
        $dps = $this->array($this->first($dpsRoot, ['infDps', 'infDPS']) ?? []);
        $emitente = $this->array($this->first($infNfse, ['emitente', 'emit']) ?? []);
        $prestador = $this->array($this->first($dps, ['prestador', 'prest']) ?? []);
        $tomador = $this->array($this->first($dps, ['tomador', 'toma']) ?? []);
        $servico = $this->array($this->first($dps, ['servico', 'serv']) ?? []);
        $codigoServico = $this->array($this->first($servico, ['codigoServico', 'cServ']) ?? []);
        $infoCompl = $this->array($this->first($servico, ['informacaoComplemento', 'infoCompl']) ?? []);
        $regime = $this->array($this->first($prestador, ['regimeTributario', 'regTrib']) ?? []);
        $valoresDps = $this->array($dps['valores'] ?? []);
        $servicoPrestado = $this->array($this->first($valoresDps, ['valorServicoPrestado', 'vServPrest']) ?? []);
        $desconto = $this->array($this->first($valoresDps, ['desconto', 'vDescCondIncond']) ?? []);
        $tributacao = $this->array($this->first($valoresDps, ['tributacao', 'trib']) ?? []);
        $tribMun = $this->array($tributacao['tribMun'] ?? $tributacao);
        $tribFed = $this->array($tributacao['tribFed'] ?? $tributacao);
        $piscofins = $this->array($tribFed['piscofins'] ?? $tributacao);
        $totTrib = $this->array($this->first($tributacao, ['totTrib.vTotTrib', 'totTrib.pTotTrib', 'totTrib']) ?? $tributacao);
        $valores = $this->array($infNfse['valores'] ?? []);
        $ibsCbsDps = $this->array($this->first($dps, ['ibscbs', 'IBSCBS']) ?? []);
        $ibsCbs = $this->array($this->first($infNfse, ['ibscbs', 'IBSCBS']) ?? []);
        $ibsCbsValores = $this->array($ibsCbs['valores'] ?? []);
        $ibsCbsUf = $this->array($ibsCbsValores['uf'] ?? []);
        $ibsCbsMun = $this->array($ibsCbsValores['mun'] ?? []);
        $ibsCbsFed = $this->array($ibsCbsValores['fed'] ?? []);
        $totCibs = $this->array($ibsCbs['totCIBS'] ?? []);
        $totGibs = $this->array($totCibs['gIBS'] ?? []);
        $totGibsUf = $this->array($totGibs['gIBSUFTot'] ?? []);
        $totGibsMun = $this->array($totGibs['gIBSMunTot'] ?? []);
        $totGcbs = $this->array($totCibs['gCBS'] ?? []);
        $emitenteEndereco = $this->array(
            $this->first($emitente, ['endereco', 'enderNac'])
                ?? $this->first($prestador, ['endereco', 'end'])
                ?? [],
        );
        $tomadorEndereco = $this->array($this->first($tomador, ['endereco', 'end']) ?? []);
        $municipioCodigo = $this->digits(
            $this->first($source, ['municipio_codigo', 'municipioCodigo'])
                ?? $this->first($dps, ['codigoLocalEmissao', 'cLocEmi'])
                ?? $this->first($emitenteEndereco, ['codigoMunicipio', 'cMun'])
                ?? '',
        );
        $chave = $this->accessKey($source, $payload, $infNfse);
        $tipoAmbiente = $this->string(
            $this->value($source, 'tpAmb')
                ?? $this->first($dps, ['tipoAmbiente', 'tpAmb'])
                ?? $this->value($source, 'tipo_ambiente', ''),
        );
        $opSimpNac = $this->string($this->first($regime, ['opcaoSimplesNacional', 'opSimpNac']) ?? '');

        $vLiq = $this->float($this->first($valores, ['valorLiquido', 'vLiq']));
        $vIbs = $this->float($this->first($ibsCbs, ['valorTotalIbs']) ?? $this->first($totGibs, ['vIBSTot']));
        $vCbs = $this->float($this->first($ibsCbs, ['valorCbs']) ?? $this->first($totGcbs, ['vCBS']));
        $vIbsCbs = ($vIbs ?? 0.0) + ($vCbs ?? 0.0);
        $vTotalNota = $this->float($this->first($ibsCbs, ['valorTotalNota']) ?? $this->first($totCibs, ['vTotNF']))
            ?? ($vLiq === null ? null : $vLiq + $vIbsCbs);

        $parameters = [
            // Cabeçalho (2.1.1)
            'imgNfse' => $this->string($this->value($source, 'imagem_nfse', $this->templateAsset('nfse-nacional.png'))),
            'municipioCodigo' => $municipioCodigo,
            'municipioEmissao' => $this->issuingMunicipality($source, $infNfse, $codigoServico, $emitenteEndereco),
            'ambGer' => 'Ambiente Gerador: '.$this->label(['1' => 'Prefeitura', '2' => 'Sistema Nacional NFS-e'], $this->first($infNfse, ['ambienteGerador', 'ambGer']) ?? ''),
            'tpAmb' => 'Tipo de Ambiente: '.$this->label(['1' => 'Produção', '2' => 'Homologação'], $tipoAmbiente),
            'homologacao' => $tipoAmbiente === '2' ? 'true' : 'false',

            // Identificação da NFS-e (2.1.2)
            'cdChave' => $this->orEmpty($chave),
            'linkPublico' => $this->publicConsultationUrl($source, $chave),
            'nNFSe' => $this->orEmpty($this->first($infNfse, ['numeroNfse', 'nNFSe']) ?? $this->value($source, 'numero_nfse', '')),
            'dCompet' => $this->date($this->first($dps, ['dataCompetencia', 'dCompet'])),
            'dhProc' => $this->dateTime($this->first($infNfse, ['dataProcessamento', 'dhProc']) ?? $this->first($dps, ['dataEmissao', 'dhEmi'])),
            'nDPS' => $this->orEmpty($this->first($dps, ['numeroDps', 'nDPS']) ?? ''),
            'serie' => $this->orEmpty($dps['serie'] ?? ''),
            'dhEmi' => $this->dateTime($this->first($dps, ['dataEmissao', 'dhEmi'])),
            'tpEmit' => $this->label(['1' => 'Prestador', '2' => 'Tomador', '3' => 'Intermediário'], $this->first($dps, ['tipoEmitente', 'tpEmit']) ?? '1'),
            'situacao' => $this->label([
                '100' => 'NFS-e Gerada',
                '101' => 'NFS-e de Substituição Gerada',
                '102' => 'NFS-e de Decisão Judicial',
                '103' => 'NFS-e Avulsa',
                '107' => 'NFS-e MEI',
            ], $this->first($infNfse, ['codigoStatus', 'cStat']) ?? $this->value($source, 'situacao', '')),
            'finNFSe' => $this->label(['0' => 'NFS-e Regular'], $this->first($dps, ['finalidadeNfse', 'finNFSe']) ?? $this->first($ibsCbsDps, ['finalidadeNfse', 'finNFSe']) ?? ''),

            // Prestador / Fornecedor (2.1.3)
            'emitCNPJ' => $this->orEmpty($this->cpfCnpj(
                $this->first($emitente, ['cnpj', 'CNPJ', 'cpf', 'CPF'])
                    ?? $this->first($prestador, ['cnpj', 'CNPJ', 'cpf', 'CPF', 'nif', 'NIF'])
                    ?? '',
            )),
            'emitIM' => $this->orEmpty($this->first($emitente, ['inscricaoMunicipal', 'IM']) ?? $this->first($prestador, ['inscricaoMunicipal', 'IM']) ?? ''),
            'emitfone' => $this->orEmpty($this->phone($this->first($emitente, ['telefone', 'fone']) ?? $this->first($prestador, ['telefone', 'fone']) ?? '')),
            'emitxNome' => $this->orEmpty($this->first($emitente, ['nome', 'xNome']) ?? $this->first($prestador, ['nome', 'xNome']) ?? ''),
            'emitxMun' => $this->orEmpty($this->cityWithState(
                $this->value($source, 'emitente_municipio', $this->first($emitenteEndereco, ['municipio']) ?? $this->first($infNfse, ['localEmissao', 'xLocEmi']) ?? ''),
                $this->first($emitenteEndereco, ['uf', 'UF']) ?? '',
                $this->first($emitenteEndereco, ['codigoMunicipio', 'cMun', 'endNac.cMun']) ?? $municipioCodigo,
            )),
            'emitIbgeCep' => $this->ibgeCep(
                $this->first($emitenteEndereco, ['codigoMunicipio', 'cMun', 'endNac.cMun']) ?? $municipioCodigo,
                $this->first($emitenteEndereco, ['cep', 'CEP', 'endNac.CEP']) ?? '',
            ),
            'emitxLgr' => $this->orEmpty($this->address($emitenteEndereco)),
            'emitemail' => $this->orEmpty($emitente['email'] ?? $prestador['email'] ?? ''),
            'opSimpNac' => $this->label([
                '1' => 'Não Optante',
                '2' => 'Optante - Microempreendedor Individual (MEI)',
                '3' => 'Optante - Microempresa ou Empresa de Pequeno Porte (ME/EPP)',
            ], $opSimpNac),
            'regApTribSN' => $opSimpNac === '3' ? $this->label([
                '1' => 'Regime de apuração dos tributos federais e municipal pelo Simples Nacional',
                '2' => 'Regime de apuração dos tributos federais pelo Simples Nacional e ISSQN por fora, conforme a legislação municipal',
                '3' => 'Regime de apuração dos tributos federais e municipal por fora do Simples Nacional',
            ], $this->first($regime, ['regimeApuracaoTributosSn', 'regApTribSN']) ?? '') : self::EMPTY,

            // Tomador / Adquirente (2.1.4)
            'tomaCNPJ' => $this->orEmpty($this->cpfCnpj($this->first($tomador, ['cnpj', 'CNPJ', 'cpf', 'CPF', 'nif', 'NIF']) ?? '')),
            'tomaIM' => $this->orEmpty($this->first($tomador, ['inscricaoMunicipal', 'IM']) ?? ''),
            'tomafone' => $this->orEmpty($this->phone($this->first($tomador, ['telefone', 'fone']) ?? '')),
            'tomaxNome' => $this->orEmpty($this->first($tomador, ['nome', 'xNome']) ?? ''),
            'tomaxMun' => $this->orEmpty($this->cityWithState(
                $this->value($source, 'tomador_municipio', $tomadorEndereco['municipio'] ?? ''),
                $this->first($tomadorEndereco, ['uf', 'UF']) ?? '',
                $this->first($tomadorEndereco, ['codigoMunicipio', 'cMun', 'endNac.cMun']) ?? '',
            )),
            'tomaIbgeCep' => $this->ibgeCep(
                $this->first($tomadorEndereco, ['codigoMunicipio', 'cMun', 'endNac.cMun']) ?? '',
                $this->first($tomadorEndereco, ['cep', 'CEP', 'endNac.CEP']) ?? '',
            ),
            'tomaxLgr' => $this->orEmpty($this->address($tomadorEndereco)),
            'tomaemail' => $this->orEmpty($tomador['email'] ?? ''),

            // Serviço prestado (2.1.7)
            'cTrib' => $this->serviceCode($this->first($codigoServico, ['codigoTributacaoNacional', 'cTribNac']) ?? '')
                .' / '.$this->orEmpty($this->first($codigoServico, ['codigoTributacaoMunicipal', 'cTribMun']) ?? ''),
            'xNBS' => $this->orEmpty($this->first($infNfse, ['descricaoNbs', 'xNBS']) ?? $this->first($codigoServico, ['codigoNbs', 'cNBS']) ?? ''),
            'xLocPrestacao' => $this->orEmpty($this->value($source, 'local_prestacao', $this->first($infNfse, ['localPrestacao', 'xLocPrestacao']) ?? '')),
            'xTribNac' => $this->string($this->first($infNfse, ['descricaoTributacaoNacional', 'xTribNac']) ?? ''),
            'xDescServ' => $this->string($this->first($codigoServico, ['descricaoServico', 'xDescServ']) ?? ''),

            // Tributação municipal - ISSQN (2.1.8)
            'tribISSQN' => $this->label([
                '1' => 'Operação Tributável',
                '2' => 'Imunidade',
                '3' => 'Exportação de Serviço',
                '4' => 'Não Incidência',
            ], $this->first($tribMun, ['tributacaoIssqn', 'tribISSQN']) ?? ''),
            'xLocIncid' => $this->orEmpty($this->value($source, 'local_incidencia', $this->first($infNfse, ['nomeLocalIncidencia', 'xLocIncid']) ?? '')),
            'vBC' => $this->money($this->first($valores, ['baseCalculo', 'vBC'])),
            'pAliq' => $this->percent($this->first($valores, ['aliquotaAplicada', 'pAliqAplic']) ?? $this->first($tribMun, ['aliquota', 'pAliq'])),
            'tpRetISSQN' => $this->label([
                '1' => 'Não Retido',
                '2' => 'Retido pelo Tomador',
                '3' => 'Retido pelo Intermediário',
            ], $this->first($tribMun, ['tipoRetencaoIssqn', 'tpRetISSQN']) ?? ''),
            'vISSQN' => $this->money($this->first($valores, ['valorIssqn', 'vISSQN'])),

            // Tributação federal, exceto CBS (2.1.9)
            'vRetIRRF' => $this->money($this->first($tribFed, ['valorRetidoIrrf', 'vRetIRRF'])),
            'vRetCP' => $this->money($this->first($tribFed, ['valorRetidoCp', 'valorRetidoContribuicaoPrevidenciaria', 'vRetCP', 'vRetContPrev'])),
            'vRetCSLL' => $this->money($this->first($tribFed, ['valorRetidoCsll', 'vRetCSLL'])),
            'vPis' => $this->money($this->first($piscofins, ['valorPis', 'vPis'])),
            'vCofins' => $this->money($this->first($piscofins, ['valorCofins', 'vCofins'])),
            'tpRetPisCofins' => $this->label([
                '0' => 'PIS/COFINS/CSLL Não Retidos',
                '1' => 'PIS/COFINS Retido',
                '2' => 'PIS/COFINS Não Retido',
                '3' => 'PIS/COFINS/CSLL Retidos',
                '4' => 'PIS/COFINS Retidos, CSLL Não Retido',
                '5' => 'PIS Retido, COFINS/CSLL Não Retido',
                '6' => 'COFINS Retido, PIS/CSLL Não Retido',
                '7' => 'PIS Não Retido, COFINS/CSLL Retidos',
                '8' => 'PIS/COFINS Não Retidos, CSLL Retido',
                '9' => 'COFINS Não Retido, PIS/CSLL Retidos',
            ], $this->first($piscofins, ['tipoRetencaoPisCofins', 'tpRetPisCofins']) ?? ''),

            // Tributação IBS/CBS (2.1.10)
            'ibsCbsCst' => $this->orEmpty($this->first($ibsCbsDps, ['cst', 'valores.trib.CST', 'valores.trib.gIBSCBS.CST']) ?? '')
                .' / '.$this->orEmpty($this->first($ibsCbsDps, ['codigoClassificacaoTributaria', 'valores.trib.cClassTrib', 'valores.trib.gIBSCBS.cClassTrib']) ?? ''),
            'ibsCbsIncid' => implode(' / ', [
                $this->orEmpty($this->first($ibsCbsDps, ['codigoIndicadorOperacao', 'cIndOp']) ?? ''),
                $this->orEmpty($this->ibge($this->first($ibsCbs, ['codigoLocalidadeIncidencia', 'cLocalidadeIncid']) ?? '')),
                $this->orEmpty($this->first($ibsCbs, ['nomeLocalidadeIncidencia', 'xLocalidadeIncid']) ?? ''),
                $this->orEmpty($this->ufFromIbge($this->first($ibsCbs, ['codigoLocalidadeIncidencia', 'cLocalidadeIncid']) ?? '')),
            ]),
            'ibsCbsExclRed' => $this->money($this->first($ibsCbs, ['valorCalculadoReembolso']) ?? $this->first($ibsCbsValores, ['vCalcReeRepRes']) ?? 0),
            'ibsCbsBC' => $this->money($this->first($ibsCbs, ['baseCalculo']) ?? $this->first($ibsCbsValores, ['vBC'])),
            'ibsCbsRedAliq' => $this->percent($this->first($ibsCbs, ['percentualReducaoAliquotaUf']) ?? $this->first($ibsCbsUf, ['pRedAliqUF']))
                .' / '.$this->percent($this->first($ibsCbs, ['percentualReducaoAliquotaCbs']) ?? $this->first($ibsCbsFed, ['pRedAliqCBS'])),
            'ibsAliq' => $this->percent($this->first($ibsCbs, ['aliquotaIbsUf']) ?? $this->first($ibsCbsUf, ['pIBSUF']))
                .' / '.$this->percent($this->first($ibsCbs, ['aliquotaIbsMunicipal']) ?? $this->first($ibsCbsMun, ['pIBSMun'])),
            'ibsMunAliqEfet' => $this->percent($this->first($ibsCbs, ['aliquotaEfetivaMunicipal']) ?? $this->first($ibsCbsMun, ['pAliqEfetMun'])),
            'vIBSMun' => $this->money($this->first($ibsCbs, ['valorIbsMunicipal']) ?? $this->first($totGibsMun, ['vIBSMun'])),
            'ibsUfAliqEfet' => $this->percent($this->first($ibsCbs, ['aliquotaEfetivaUf']) ?? $this->first($ibsCbsUf, ['pAliqEfetUF'])),
            'vIBSUF' => $this->money($this->first($ibsCbs, ['valorIbsUf']) ?? $this->first($totGibsUf, ['vIBSUF'])),
            'vIBSTot' => $this->money($vIbs),
            'cbsAliq' => $this->percent($this->first($ibsCbs, ['aliquotaCbs']) ?? $this->first($ibsCbsFed, ['pCBS'])),
            'cbsAliqEfet' => $this->percent($this->first($ibsCbs, ['aliquotaEfetivaCbs']) ?? $this->first($ibsCbsFed, ['pAliqEfetCBS'])),
            'vCBS' => $this->money($vCbs),

            // Valor total da NFS-e (2.1.11)
            'vServ' => $this->money($this->first($servicoPrestado, ['valorServico', 'vServ'])),
            'vDescIncond' => $this->money($this->first($desconto, ['valorDescontoIncondicionado', 'vDescIncond']) ?? $this->value($source, 'valor_desconto_incondicionado')),
            'vDescCond' => $this->money($this->first($desconto, ['valorDescontoCondicionado', 'vDescCond']) ?? $this->value($source, 'valor_desconto_condicionado')),
            'vTotalRet' => $this->money($this->first($valores, ['valorTotalRetido', 'vTotalRet'])),
            'vLiq' => $this->money($vLiq),
            'vTotIbsCbs' => $this->money($vIbsCbs),
            'vTotNF' => $this->money($vTotalNota),

            // Informações complementares (2.1.12)
            'infCompl' => $this->complementaryInformation($totTrib, $tributacao, $this->string(
                $this->first($infNfse, ['outrasInformacoes', 'xOutInf'])
                    ?? $this->first($infoCompl, ['informacoesComplementares', 'xInfComp'])
                    ?? '',
            )),

            // Canhoto (2.1.13)
            'nNFSeChave' => $this->orEmpty($this->first($infNfse, ['numeroNfse', 'nNFSe']) ?? '').' / '.$this->orEmpty($chave),
        ];

        foreach ($parameters as $name => $value) {
            $parameters[$name] = $this->mapParameter($name, $value, $source, $config);
        }

        return $parameters;
    }

    /**
     * Expressão exigida pela NT SE/CGNFSE nº 008/2026 (item 2) no cabeçalho do
     * DANFSe quando a NFS-e foi gerada em ambiente de produção restrita
     * (tpAmb = 2 — Homologação). Em produção o parâmetro fica vazio.
     *
     * @param  array<string, mixed>  $dps
     */
    private function homologationNotice(mixed $source, array $dps): string
    {
        $tpAmb = $this->value($source, 'tpAmb', $dps['tpAmb'] ?? null);

        return (int) $tpAmb === 2 ? 'NFS-e SEM VALIDADE JURÍDICA' : '';
    }

    public function rows(mixed $source, array $config): iterable
    {
        return [['id' => 1]];
    }

    /**
     * Override to customize one variable without replacing the complete NFSe mapping.
     *
     * @param  array<string, mixed>  $config
     */
    protected function mapParameter(string $name, mixed $value, mixed $source, array $config): mixed
    {
        return $value;
    }

    protected function value(mixed $source, string $path, mixed $default = null): mixed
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

    /**
     * @param  list<string>  $paths
     */
    protected function first(mixed $source, array $paths, mixed $default = null): mixed
    {
        $sentinel = new stdClass;

        foreach ($paths as $path) {
            $resolved = $this->value($source, $path, $sentinel);
            if ($resolved !== $sentinel && $resolved !== null && $resolved !== '') {
                return $resolved;
            }
        }

        return $default;
    }

    /**
     * "Totais aproximados dos tributos" (Lei 12.741/2012) no texto da nota 10 do
     * item 2.4.5 da NT 008, seguido das outras informações da NFS-e.
     *
     * @param  array<string, mixed>  $totTrib
     * @param  array<string, mixed>  $tributacao
     */
    private function complementaryInformation(array $totTrib, array $tributacao, string $outrasInformacoes): string
    {
        $base = 'Totais Aproximados dos Tributos cfe. Lei nº 12.741/2012: ';
        $fed = $this->first($totTrib, ['valorTotalTributosFederais', 'vTotTribFed']) ?? $tributacao['valorTotalTributosFederais'] ?? null;
        $est = $this->first($totTrib, ['valorTotalTributosEstaduais', 'vTotTribEst']) ?? $tributacao['valorTotalTributosEstaduais'] ?? null;
        $mun = $this->first($totTrib, ['valorTotalTributosMunicipais', 'vTotTribMun']) ?? $tributacao['valorTotalTributosMunicipais'] ?? null;
        $pFed = $this->first($totTrib, ['percentualTotalTributosFederais', 'pTotTribFed']) ?? $tributacao['percentualTotalTributosFederais'] ?? null;
        $pEst = $this->first($totTrib, ['percentualTotalTributosEstaduais', 'pTotTribEst']) ?? $tributacao['percentualTotalTributosEstaduais'] ?? null;
        $pMun = $this->first($totTrib, ['percentualTotalTributosMunicipais', 'pTotTribMun']) ?? $tributacao['percentualTotalTributosMunicipais'] ?? null;
        $sn = $this->first($totTrib, ['percentualTotalTributosSN', 'pTotTribSN']) ?? $tributacao['percentualTotalTributosSN'] ?? null;

        $text = match (true) {
            $fed !== null || $est !== null || $mun !== null => $base.'Federais: '.$this->money($fed).'; Estaduais: '.$this->money($est).'; Municipais: '.$this->money($mun).';',
            $pFed !== null || $pEst !== null || $pMun !== null => $base.'Federais: '.$this->percent($pFed).'; Estaduais: '.$this->percent($pEst).'; Municipais: '.$this->percent($pMun).';',
            // O percentual do Simples não se divide entre as esferas: sai com traços e a alíquota logo depois.
            $sn !== null => $base.'Federais: -; Estaduais: -; Municipais: -; Alíquota do Simples Nacional: '.$this->percent($sn).'.',
            default => $base.'Federais: -; Estaduais: -; Municipais: -;',
        };

        return $outrasInformacoes === '' ? $text : $text."\n".$outrasInformacoes;
    }

    /**
     * @return array<string, mixed>
     */
    private function array(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        return is_object($value) ? get_object_vars($value) : [];
    }

    private function string(mixed $value): string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function orEmpty(mixed $value): string
    {
        $value = $this->string($value);

        return $value === '' ? self::EMPTY : $value;
    }

    /**
     * @param  array<int|string, string>  $labels
     */
    private function label(array $labels, mixed $code): string
    {
        $code = $this->string($code);

        return $labels[$code] ?? $this->orEmpty($code);
    }

    private function digits(mixed $value): string
    {
        return preg_replace('/\D+/', '', $this->string($value)) ?? '';
    }

    private function float(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }

    private function money(mixed $value): string
    {
        $value = $this->float($value);

        return $value === null ? self::EMPTY : 'R$ '.number_format($value, 2, ',', '.');
    }

    private function percent(mixed $value): string
    {
        $value = $this->float($value);

        return $value === null ? self::EMPTY : number_format($value, 2, ',', '.').'%';
    }

    private function cpfCnpj(mixed $value): string
    {
        $digits = $this->digits($value);

        return match (strlen($digits)) {
            11 => preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $digits) ?? $digits,
            14 => preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $digits) ?? $digits,
            default => $this->string($value),
        };
    }

    private function phone(mixed $value): string
    {
        $digits = $this->digits($value);

        return match (strlen($digits)) {
            10 => preg_replace('/(\d{2})(\d{4})(\d{4})/', '($1) $2-$3', $digits) ?? $digits,
            11 => preg_replace('/(\d{2})(\d{5})(\d{4})/', '($1) $2-$3', $digits) ?? $digits,
            default => $this->string($value),
        };
    }

    /** O código de tributação nacional é impresso pontuado: 010801 vira 01.08.01. */
    private function serviceCode(mixed $value): string
    {
        $digits = $this->digits($value);

        if (strlen($digits) !== 6) {
            return $this->orEmpty($value);
        }

        return substr($digits, 0, 2).'.'.substr($digits, 2, 2).'.'.substr($digits, 4, 2);
    }

    /** O DANFSe imprime o IBGE pontuado: 3550308 vira 35.50308. */
    private function ibge(mixed $value): string
    {
        $digits = $this->digits($value);

        return strlen($digits) === 7 ? substr($digits, 0, 2).'.'.substr($digits, 2) : $digits;
    }

    private function ufFromIbge(mixed $value): string
    {
        return self::UF_BY_IBGE[substr($this->digits($value), 0, 2)] ?? '';
    }

    private function ibgeCep(mixed $ibge, mixed $cep): string
    {
        $cep = $this->digits($cep);
        $cep = strlen($cep) === 8 ? substr($cep, 0, 2).'.'.substr($cep, 2, 3).'-'.substr($cep, 5) : $cep;

        return $this->orEmpty(trim($this->ibge($ibge).' / '.$cep, ' /'));
    }

    private function cityWithState(mixed $city, mixed $state, mixed $ibge): string
    {
        $city = $this->string($city);
        $state = $this->string($state) ?: $this->ufFromIbge($ibge);

        if ($city === '' || $state === '' || preg_match('/\b'.preg_quote($state, '/').'\s*$/i', $city)) {
            return $city;
        }

        return "{$city} / {$state}";
    }

    /**
     * @param  array<string, mixed>  $address
     */
    private function address(array $address): string
    {
        $street = trim(
            $this->string($this->first($address, ['logradouro', 'xLgr']) ?? '')
                .', '.$this->string($this->first($address, ['numero', 'nro']) ?? ''),
            ' ,',
        );

        return implode(', ', array_filter([
            $street,
            $this->string($this->first($address, ['complemento', 'xCpl']) ?? ''),
            $this->string($this->first($address, ['bairro', 'xBairro']) ?? ''),
        ], static fn (string $part): bool => $part !== ''));
    }

    private function date(mixed $value): string
    {
        return $this->formattedDate($value, 'd/m/Y');
    }

    private function dateTime(mixed $value): string
    {
        return $this->formattedDate($value, 'd/m/Y H:i:s');
    }

    private function formattedDate(mixed $value, string $format): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format($format);
        }

        if (! is_string($value) || $value === '') {
            return self::EMPTY;
        }

        try {
            return (new DateTimeImmutable($value))->format($format);
        } catch (Throwable) {
            return $value;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $infNfse
     */
    private function accessKey(mixed $source, array $payload, array $infNfse): string
    {
        $key = $this->first($source, ['chave'])
            ?? $this->first($payload, ['chaveAcesso'])
            ?? $this->first($infNfse, ['chaveAcesso', 'id', '@attributes.Id'])
            ?? '';

        return $this->digits($key);
    }

    private function publicConsultationUrl(mixed $source, string $accessKey): string
    {
        $url = $this->string($this->first($source, [
            'linkPublico',
            'consulta_publica_url',
            'consultaPublicaUrl',
        ]) ?? '');

        if ($url !== '' || $accessKey === '') {
            return $url;
        }

        return self::PUBLIC_CONSULTATION_URL.rawurlencode($accessKey);
    }

    /**
     * "Município: CCCC / UF" no canto direito do cabeçalho (item 2.4.3). Fica em
     * branco para códigos de tributação 99, que não pertencem a um município.
     *
     * @param  array<string, mixed>  $infNfse
     * @param  array<string, mixed>  $codigoServico
     * @param  array<string, mixed>  $emitenteEndereco
     */
    private function issuingMunicipality(
        mixed $source,
        array $infNfse,
        array $codigoServico,
        array $emitenteEndereco,
    ): string {
        $override = $this->first($source, ['municipio_emissao', 'municipioEmissao']);

        if ($override !== null) {
            return $this->string($override);
        }

        if (str_starts_with($this->digits($this->first($codigoServico, ['codigoTributacaoNacional', 'cTribNac']) ?? ''), '99')) {
            return '';
        }

        $municipio = $this->cityWithState(
            $this->first($infNfse, ['localEmissao', 'xLocEmi'])
                ?? $this->first($emitenteEndereco, ['municipio'])
                ?? $this->value($source, 'emitente_municipio', ''),
            $this->first($emitenteEndereco, ['uf', 'UF']) ?? '',
            $this->first($emitenteEndereco, ['codigoMunicipio', 'cMun']) ?? '',
        );

        return $municipio === '' ? '' : 'Município: '.$municipio;
    }

    private function templateAsset(string $filename): string
    {
        return dirname(__DIR__).'/Templates/'.$filename;
    }
}
