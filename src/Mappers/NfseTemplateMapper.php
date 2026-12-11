<?php

declare(strict_types=1);

namespace Danfse\Danfse\Mappers;

use A2Insights\JxrmlTemplateEngine\Contracts\TemplateDataMapper;
use ArrayAccess;
use BackedEnum;
use Danfse\Danfse\Support\NfseXmlReader;
use DateTimeImmutable;
use DateTimeInterface;
use Throwable;

class NfseTemplateMapper implements TemplateDataMapper
{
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
        $localPrestacao = $this->array($this->first($servico, ['localPrestacao', 'locPrest']) ?? []);
        $comercioExterior = $this->array($this->first($servico, ['comercioExterior', 'comExt']) ?? []);
        $infoCompl = $this->array($this->first($servico, ['informacaoComplemento', 'infoCompl']) ?? []);
        $regime = $this->array($this->first($prestador, ['regimeTributario', 'regTrib']) ?? []);
        $valoresDps = $this->array($dps['valores'] ?? []);
        $servicoPrestado = $this->array($this->first($valoresDps, ['valorServicoPrestado', 'vServPrest']) ?? []);
        $deducaoReducao = $this->array($this->first($valoresDps, ['deducaoReducao', 'vDedRed']) ?? []);
        $ajusteBaseCalculo = $this->array($this->first($valoresDps, ['ajusteBaseCalculo', 'vAjusteBC']) ?? []);
        $desconto = $this->array($this->first($valoresDps, ['desconto', 'vDescCondIncond']) ?? []);
        $tributacao = $this->array($this->first($valoresDps, ['tributacao', 'trib']) ?? []);
        $tribMun = $this->array($tributacao['tribMun'] ?? $tributacao);
        $tribFed = $this->array($tributacao['tribFed'] ?? $tributacao);
        $piscofins = $this->array($tribFed['piscofins'] ?? $tributacao);
        $totTrib = $this->array($this->first($tributacao, ['totTrib.vTotTrib', 'totTrib']) ?? $tributacao);
        $exigSusp = $this->array($tribMun['exigSusp'] ?? $tributacao);
        $valores = $this->array($infNfse['valores'] ?? []);
        $emitenteEndereco = $this->array($this->first($emitente, ['endereco', 'enderNac']) ?? []);
        $prestadorEndereco = $this->array($this->first($prestador, ['endereco', 'end']) ?? []);
        $tomadorEndereco = $this->array($this->first($tomador, ['endereco', 'end']) ?? []);
        $municipioCodigo = $this->digits($this->first($source, [
            'municipio_codigo',
            'municipioCodigo',
        ]) ?? $this->first($dps, ['codigoLocalEmissao', 'cLocEmi'])
            ?? $this->first($emitenteEndereco, ['codigoMunicipio', 'cMun'])
            ?? '');
        $chave = $this->accessKey($source, $payload, $infNfse);

        $parameters = [
            'cdChave' => $chave,
            'linkPublico' => $this->publicConsultationUrl($source, $chave),
            'nNFSe' => $this->string($this->first($infNfse, ['numeroNfse', 'nNFSe']) ?? $this->value($source, 'numero_nfse', '')),
            'dCompet' => $this->date($this->first($dps, ['dataCompetencia', 'dCompet'])),
            'dhEmi' => $this->dateTime($this->first($dps, ['dataEmissao', 'dhEmi']) ?? $this->first($infNfse, ['dataProcessamento', 'dhProc'])),
            'nDPS' => $this->string($this->first($dps, ['numeroDps', 'nDPS']) ?? ''),
            'serie' => $this->string($dps['serie'] ?? ''),
            'emitCNPJ' => $this->cpfCnpj($this->first($emitente, ['cnpj', 'CNPJ', 'cpf', 'CPF']) ?? ''),
            'emitxNome' => $this->string($this->first($emitente, ['nome', 'xNome']) ?? $this->first($prestador, ['nome', 'xNome']) ?? ''),
            'emitIM' => $this->string($this->first($emitente, ['inscricaoMunicipal', 'IM']) ?? $this->first($prestador, ['inscricaoMunicipal', 'IM']) ?? ''),
            'emitfone' => $this->string($this->first($emitente, ['telefone', 'fone']) ?? $this->first($prestador, ['telefone', 'fone']) ?? ''),
            'emitemail' => $this->string($emitente['email'] ?? $prestador['email'] ?? ''),
            'emitxLgr' => $this->address($emitenteEndereco !== [] ? $emitenteEndereco : $prestadorEndereco),
            'emitxMun' => $this->string($this->value($source, 'emitente_municipio', $this->first($infNfse, ['localEmissao', 'xLocEmi']) ?? '')),
            'emitCEP' => $this->string($this->first($emitenteEndereco, ['cep', 'CEP']) ?? $this->first($prestadorEndereco, ['cep', 'CEP', 'endNac.CEP']) ?? ''),
            'tomaCNPJ' => $this->cpfCnpj($this->first($tomador, ['cnpj', 'CNPJ', 'cpf', 'CPF']) ?? ''),
            'tomaCPF' => $this->cpfCnpj($this->first($tomador, ['cpf', 'CPF']) ?? ''),
            'tomaxNome' => $this->string($this->first($tomador, ['nome', 'xNome']) ?? ''),
            'tomaIM' => $this->string($this->first($tomador, ['inscricaoMunicipal', 'IM']) ?? ''),
            'tomafone' => $this->string($this->first($tomador, ['telefone', 'fone']) ?? ''),
            'tomaemail' => $this->string($tomador['email'] ?? ''),
            'tomaxLgr' => $this->address($tomadorEndereco),
            'tomaxMun' => $this->string($this->first($tomadorEndereco, ['municipio', 'codigoMunicipio', 'endNac.cMun', 'cMun']) ?? ''),
            'tomaCEP' => $this->string($this->first($tomadorEndereco, ['cep', 'CEP', 'endNac.CEP']) ?? ''),
            'xDescServ' => $this->string($this->first($codigoServico, ['descricaoServico', 'xDescServ']) ?? ''),
            'cTribNac' => $this->string($this->first($codigoServico, ['codigoTributacaoNacional', 'cTribNac']) ?? ''),
            'cTribMun' => $this->string($this->first($codigoServico, ['codigoTributacaoMunicipal', 'cTribMun']) ?? ''),
            'cPaisPrestacao' => $this->string($this->first($localPrestacao, ['codigoPaisPrestacao', 'cPaisPrestacao']) ?? ''),
            'xLocPrestacao' => $this->string($this->value($source, 'local_prestacao', $this->first($infNfse, ['localPrestacao', 'xLocPrestacao']) ?? '')),
            'xLocIncid' => $this->string($this->value($source, 'local_incidencia', $this->first($infNfse, ['nomeLocalIncidencia', 'xLocIncid']) ?? '')),
            'xNBS' => $this->string($this->first($infNfse, ['descricaoNbs', 'xNBS']) ?? $this->first($codigoServico, ['codigoNbs', 'cNBS']) ?? ''),
            'vServ' => $this->money($this->first($servicoPrestado, ['valorServico', 'vServ'])),
            'vLiq' => $this->money($this->first($valores, ['valorLiquido', 'vLiq'])),
            'vBC' => $this->money($this->first($valores, ['baseCalculo', 'vBC'])),
            'pAliq' => $this->money($this->first($valores, ['aliquotaAplicada', 'pAliqAplic']) ?? $this->first($tribMun, ['aliquota', 'pAliq'])),
            'vISSQN' => $this->money($this->first($valores, ['valorIssqn', 'vISSQN'])),
            'vTotTribFed' => $this->money($this->first($totTrib, ['valorTotalTributosFederais', 'vTotTribFed']) ?? $this->value($source, 'valor_tributos_federais')),
            'vTotTribEst' => $this->money($this->first($totTrib, ['valorTotalTributosEstaduais', 'vTotTribEst']) ?? $this->value($source, 'valor_tributos_estaduais')),
            'vTotTribMun' => $this->money($this->first($totTrib, ['valorTotalTributosMunicipais', 'vTotTribMun']) ?? $this->value($source, 'valor_tributos_municipais')),
            'vCalcDR' => $this->money(
                $this->first($valores, ['valorCalculadoDeducaoReducao', 'vCalcDR'])
                ?? $this->first($deducaoReducao, ['valorDeducaoReducao', 'vDR'])
                ?? $this->first($ajusteBaseCalculo, ['valorAjusteBaseCalculoIssqn', 'vAjusteBCISSQN'])
            ),
            'vCalcBM' => $this->money($this->first($valores, ['valorCalculadoBeneficioMunicipal', 'vCalcBM'])),
            'vDescIncond' => $this->money($this->first($desconto, ['valorDescontoIncondicionado', 'vDescIncond']) ?? $this->value($source, 'valor_desconto_incondicionado')),
            'vDescCond' => $this->money($this->first($desconto, ['valorDescontoCondicionado', 'vDescCond']) ?? $this->value($source, 'valor_desconto_condicionado')),
            'vTotalRet' => $this->money($this->first($valores, ['valorTotalRetido', 'vTotalRet'])),
            'vPis' => $this->money($this->first($piscofins, ['valorPis', 'vPis'])),
            'vCofins' => $this->money($this->first($piscofins, ['valorCofins', 'vCofins'])),
            'vRetCP' => $this->money($this->first($tribFed, ['valorRetidoCp', 'valorRetidoContribuicaoPrevidenciaria', 'vRetCP', 'vRetContPrev']) ?? 0),
            'vRetCSLL' => $this->money($this->first($tribFed, ['valorRetidoCsll', 'vRetCSLL'])),
            'vRetIRRF' => $this->money($this->first($tribFed, ['valorRetidoIrrf', 'vRetIRRF'])),
            'vRetPisCofins' => $this->money($this->first($tributacao, ['valorRetidoPisCofins'])),
            'opSimpNac' => $this->string($this->first($regime, ['opcaoSimplesNacional', 'opSimpNac']) ?? ''),
            'regApTribSN' => $this->string($this->first($regime, ['regimeApuracaoTributosSn', 'regApTribSN']) ?? ''),
            'regEspTrib' => $this->string($this->first($regime, ['regimeEspecialTributacao', 'regEspTrib']) ?? ''),
            'tribISSQN' => $this->string($this->first($tribMun, ['tributacaoIssqn', 'tribISSQN']) ?? ''),
            'tpImunidade' => $this->string($this->first($tribMun, ['tipoImunidade', 'tpImunidade']) ?? ''),
            'tpSusp' => $this->string($this->first($exigSusp, ['tipoSuspensao', 'tpSusp']) ?? ''),
            'tpRetISSQN' => $this->string($this->first($tribMun, ['tipoRetencaoIssqn', 'tpRetISSQN']) ?? ''),
            'tpRetPisCofins' => $this->string($this->first($piscofins, ['tipoRetencaoPisCofins', 'tpRetPisCofins']) ?? ''),
            'tpBM' => $this->string($this->first($valores, ['tipoBeneficioMunicipal', 'tpBM']) ?? ''),
            'nProcesso' => $this->string($this->first($exigSusp, ['numeroProcessoSuspensao', 'nProcesso']) ?? ''),
            'cPaisResult' => $this->string(
                $this->first($tribMun, ['codigoPaisResultado', 'cPaisResult'])
                ?? $this->first($comercioExterior, ['codigoPaisResultado', 'cPaisResult'])
                ?? ''
            ),
            'xRetCP' => '',
            'infCompl' => $this->string(
                $this->first($infNfse, ['outrasInformacoes', 'xOutInf'])
                ?? $this->first($infoCompl, ['informacoesComplementares', 'xInfComp'])
                ?? ''
            ),
            'imgNfse' => $this->string($this->value($source, 'imagem_nfse', $this->templateAsset('nfse-nacional.png'))),
            'imgPrefeitura' => $this->string($this->value($source, 'imgPrefeitura', '')),
            'municipioCodigo' => $municipioCodigo,
            'municipioEmissao' => $this->issuingMunicipality($source, $infNfse, $codigoServico, $emitenteEndereco),
        ];

        $parameters = array_merge($parameters, $this->versionParameters($source, $payload, $infNfse, $dps, $config));

        foreach ($parameters as $name => $value) {
            $parameters[$name] = $this->mapParameter($name, $value, $source, $config);
        }

        return $parameters;
    }

    public function rows(mixed $source, array $config): iterable
    {
        return [['id' => 1]];
    }

    /**
     * Override to add version-specific template parameters.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $infNfse
     * @param  array<string, mixed>  $dps
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    protected function versionParameters(
        mixed $source,
        array $payload,
        array $infNfse,
        array $dps,
        array $config,
    ): array {
        return [];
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
        $sentinel = new \stdClass;

        foreach ($paths as $path) {
            $resolved = $this->value($source, $path, $sentinel);
            if ($resolved !== $sentinel && $resolved !== null && $resolved !== '') {
                return $resolved;
            }
        }

        return $default;
    }

    /**
     * @return array<string, mixed>
     */
    protected function array(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        return is_object($value) ? get_object_vars($value) : [];
    }

    protected function string(mixed $value): string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return is_scalar($value) ? (string) $value : '';
    }

    protected function digits(mixed $value): string
    {
        return preg_replace('/\D+/', '', $this->string($value)) ?? '';
    }

    protected function money(mixed $value): string
    {
        return $value === null || $value === '' ? '' : number_format((float) $value, 2, ',', '.');
    }

    protected function cpfCnpj(mixed $value): string
    {
        $digits = $this->digits($value);

        return match (strlen($digits)) {
            11 => preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $digits) ?? $digits,
            14 => preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $digits) ?? $digits,
            default => $digits,
        };
    }

    /**
     * @param  array<string, mixed>  $address
     */
    protected function address(array $address): string
    {
        return implode(', ', array_filter([
            $this->string($this->first($address, ['logradouro', 'xLgr']) ?? ''),
            $this->string($this->first($address, ['numero', 'nro']) ?? ''),
            $this->string($this->first($address, ['complemento', 'xCpl']) ?? ''),
            $this->string($this->first($address, ['bairro', 'xBairro']) ?? ''),
        ], static fn (string $part): bool => $part !== ''));
    }

    protected function date(mixed $value): string
    {
        return $this->formattedDate($value, 'd/m/Y');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $infNfse
     */
    protected function accessKey(mixed $source, array $payload, array $infNfse): string
    {
        $key = $this->first($source, ['chave'])
            ?? $this->first($payload, ['chaveAcesso'])
            ?? $this->first($infNfse, ['chaveAcesso', 'id', '@attributes.Id'])
            ?? '';

        return $this->digits($key);
    }

    protected function publicConsultationUrl(mixed $source, string $accessKey): string
    {
        $url = $this->string($this->first($source, [
            'linkPublico',
            'consulta_publica_url',
            'consultaPublicaUrl',
        ]) ?? '');

        if ($url !== '' || $accessKey === '') {
            return $url;
        }

        return 'https://www.nfse.gov.br/ConsultaPublica/?tpc=1&chave='.rawurlencode($accessKey);
    }

    /**
     * @param  array<string, mixed>  $infNfse
     * @param  array<string, mixed>  $codigoServico
     * @param  array<string, mixed>  $emitenteEndereco
     */
    protected function issuingMunicipality(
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

        $municipio = $this->string(
            $this->first($infNfse, ['localEmissao', 'xLocEmi'])
                ?? $this->first($emitenteEndereco, ['municipio'])
                ?? $this->value($source, 'emitente_municipio', ''),
        );
        $estado = $this->string($this->first($emitenteEndereco, ['uf', 'UF']) ?? '');

        if ($municipio === '' || $estado === '') {
            return '';
        }

        return "Município: {$municipio} / {$estado}";
    }

    protected function dateTime(mixed $value): string
    {
        return $this->formattedDate($value, 'd/m/Y H:i:s');
    }

    protected function formattedDate(mixed $value, string $format): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format($format);
        }

        if (! is_string($value) || $value === '') {
            return '';
        }

        try {
            return (new DateTimeImmutable($value))->format($format);
        } catch (Throwable) {
            return $value;
        }
    }

    protected function templateAsset(string $filename): string
    {
        return dirname(__DIR__).'/Templates/'.$filename;
    }
}
