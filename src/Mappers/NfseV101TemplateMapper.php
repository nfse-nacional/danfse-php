<?php

declare(strict_types=1);

namespace Danfse\Danfse\Mappers;

class NfseV101TemplateMapper extends NfseTemplateMapper
{
    /**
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
        $servico = $this->array($this->first($dps, ['servico', 'serv']) ?? []);
        $infoCompl = $this->array($this->first($servico, ['informacaoComplemento', 'infoCompl']) ?? []);
        $ibscbsDps = $this->array($this->first($dps, ['ibscbs', 'IBSCBS']) ?? []);
        $ibscbsNfse = $this->array($this->first($infNfse, ['ibscbs', 'IBSCBS']) ?? []);

        return [
            'xPed' => $this->string($this->first($infoCompl, ['numeroPedido', 'xPed']) ?? ''),
            'ibscbsCST' => $this->string($this->first($ibscbsDps, [
                'cst',
                'valores.trib.CST',
                'valores.trib.gIBSCBS.CST',
            ]) ?? ''),
            'ibscbsClassTrib' => $this->string($this->first($ibscbsDps, [
                'codigoClassificacaoTributaria',
                'valores.trib.cClassTrib',
                'valores.trib.gIBSCBS.cClassTrib',
            ]) ?? ''),
            'ibscbsLocIncid' => $this->string($this->first($ibscbsNfse, [
                'nomeLocalidadeIncidencia',
                'xLocalidadeIncid',
            ]) ?? ''),
            'ibscbsBC' => $this->money($this->first($ibscbsNfse, [
                'baseCalculo',
                'valores.vBC',
            ])),
            'ibscbsVIBS' => $this->money($this->first($ibscbsNfse, [
                'valorTotalIbs',
                'totCIBS.gIBS.vIBSTot',
            ])),
            'ibscbsVCBS' => $this->money($this->first($ibscbsNfse, [
                'valorCbs',
                'totCIBS.gCBS.vCBS',
            ])),
            'ibscbsVTotNF' => $this->money($this->first($ibscbsNfse, [
                'valorTotalNota',
                'totCIBS.vTotNF',
            ])),
        ];
    }
}
