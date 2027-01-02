<?php

namespace App\Services\Xml;

use App\Models\Comprobante;
use Carbon\Carbon;
use SimpleXMLElement;

class XmlRetencionBuilder
{
    public function generarXml(Comprobante $comprobante): string
    {
        $comprobante->load(['emisor', 'cliente', 'retencionDetalles']);

        $emisor = $comprobante->emisor;
        $proveedor = $comprobante->cliente;
        $meta = $comprobante->metadata_ats ?? [];
        $esAutorretencion = (bool) ($meta['es_autorretencion'] ?? false);

        $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><comprobanteRetencion id="comprobante" version="2.0.0"></comprobanteRetencion>');

        // 1. Info Tributaria
        $infoTributaria = $xml->addChild('infoTributaria');
        $infoTributaria->addChild('ambiente', (string) ($emisor->ambiente ?? '1'));
        $infoTributaria->addChild('tipoEmision', '1');
        $infoTributaria->addChild('razonSocial', $this->esc($emisor->razon_social));

        if (! empty($emisor->nombre_comercial)) {
            $infoTributaria->addChild('nombreComercial', $this->esc($emisor->nombre_comercial));
        }

        $infoTributaria->addChild('ruc', $emisor->ruc);
        $infoTributaria->addChild('claveAcceso', $comprobante->clave_acceso);
        $infoTributaria->addChild('codDoc', '07');
        $infoTributaria->addChild('estab', str_pad((string) $comprobante->establecimiento, 3, '0', STR_PAD_LEFT));
        $infoTributaria->addChild('ptoEmi', str_pad((string) $comprobante->punto_emision, 3, '0', STR_PAD_LEFT));
        $infoTributaria->addChild('secuencial', str_pad((string) $comprobante->secuencial, 9, '0', STR_PAD_LEFT));
        $infoTributaria->addChild('dirMatriz', $this->esc($emisor->dir_matriz ?? $emisor->direccion_matriz));

        // Orden estricto Ficha Técnica (Anexos 21 y 22): dirMatriz -> agenteRetencion -> contribuyenteRimpe
        if (! empty($emisor->agente_retencion)) {
            $infoTributaria->addChild('agenteRetencion', ltrim((string) $emisor->agente_retencion, '0'));
        }

        if (! empty($emisor->contribuyente_rimpe)) {
            $infoTributaria->addChild('contribuyenteRimpe', $this->esc($emisor->contribuyente_rimpe));
        }

        // 2. Info Comp Retencion
        $infoComp = $xml->addChild('infoCompRetencion');
        $infoComp->addChild('fechaEmision', Carbon::parse($comprobante->fecha_emision)->format('d/m/Y'));

        $dirEstab = $emisor->dir_establecimiento ?? $emisor->direccion_establecimiento ?? $emisor->dir_matriz;
        if (! empty($dirEstab)) {
            $infoComp->addChild('dirEstablecimiento', $this->esc($dirEstab));
        }

        if (! empty($emisor->contribuyente_especial)) {
            $infoComp->addChild('contribuyenteEspecial', (string) $emisor->contribuyente_especial);
        }

        $infoComp->addChild('obligadoContabilidad', strtoupper((string) ($emisor->obligado_contabilidad ?? 'NO')) === 'SI' ? 'SI' : 'NO');

        // Sujeto Retenido (soporta Autorretención Anexo 19 o Proveedor)
        $tipoIdSujeto = $esAutorretencion
            ? '04'
            : ($proveedor->tipo_identificacion_codigo ?? $this->deducirTipoIdentificacion($proveedor->identificacion));
        $razonSujeto = $esAutorretencion ? $emisor->razon_social : $proveedor->razon_social;
        $idSujeto = $esAutorretencion ? $emisor->ruc : $proveedor->identificacion;

        $infoComp->addChild('tipoIdentificacionSujetoRetenido', $tipoIdSujeto);
        $infoComp->addChild('tipoSujetoRetenido', $meta['tipo_sujeto_retenido'] ?? $this->deducirTipoSujeto($idSujeto));
        $infoComp->addChild('parteRel', $meta['parte_rel'] ?? 'NO');
        $infoComp->addChild('razonSocialSujetoRetenido', $this->esc($razonSujeto));
        $infoComp->addChild('identificacionSujetoRetenido', $idSujeto);
        $infoComp->addChild('periodoFiscal', $comprobante->periodo_fiscal ?? Carbon::parse($comprobante->fecha_emision)->format('m/Y'));

        // 3. Documentos Sustento y Retenciones (SRI ATS v2.0.0)
        $docsSustentoNode = $xml->addChild('docsSustento');

        // Agrupar por documento sustento normalizado (15 dígitos sin guiones)
        $detallesPorDoc = $comprobante->retencionDetalles->groupBy(function ($item) {
            return str_pad(preg_replace('/\D/', '', (string) $item->num_doc_sustento), 15, '0', STR_PAD_LEFT);
        });

        foreach ($detallesPorDoc as $numDocFormatted => $detalles) {
            $primerDetalle = $detalles->first();

            // Buscar metadata rica del documento sustento si vino del formulario v2.0.0
            $docMeta = collect($meta['docs_sustento'] ?? [])->first(function ($d) use ($numDocFormatted) {
                $clean = str_pad(preg_replace('/\D/', '', (string) ($d['num_doc_sustento_xml'] ?? $d['num_doc_sustento'] ?? '')), 15, '0', STR_PAD_LEFT);
                return $clean === $numDocFormatted;
            }) ?? [];

            $docSustentoNode = $docsSustentoNode->addChild('docSustento');

            $docSustentoNode->addChild('codSustento', $primerDetalle->cod_sustento ?? '01');
            $docSustentoNode->addChild('codDocSustento', $primerDetalle->cod_doc_sustento ?? '01');
            $docSustentoNode->addChild('numDocSustento', $numDocFormatted);
            $docSustentoNode->addChild('fechaEmisionDocSustento', Carbon::parse($primerDetalle->fecha_emision_doc_sustento)->format('d/m/Y'));
            $docSustentoNode->addChild(
                'fechaRegistroContable',
                Carbon::parse($docMeta['fecha_registro_contable'] ?? $comprobante->fecha_emision)->format('d/m/Y')
            );

            $numAut = $primerDetalle->num_aut_doc_sustento ?? $docMeta['num_aut_doc_sustento'] ?? null;
            if (! empty($numAut)) {
                $docSustentoNode->addChild('numAutDocSustento', preg_replace('/\D/', '', (string) $numAut));
            }

            // a. Pago Local / Exterior ('01': Pago Local, '02': Pago Exterior)
            $pagoLocExt = $primerDetalle->pago_loc_ext ?? $docMeta['pago_loc_ext'] ?? '01';
            $docSustentoNode->addChild('pagoLocExt', $pagoLocExt);

            if ($pagoLocExt === '02') {
                $docSustentoNode->addChild('tipoRegi', $docMeta['tipo_regi'] ?? '01');
                $docSustentoNode->addChild('paisEfecPago', $docMeta['pais_efec_pago'] ?? '110');
                $docSustentoNode->addChild('aplicConvDobTrib', $docMeta['aplic_conv_dob_trib'] ?? 'NO');
                $docSustentoNode->addChild('pagExtSujRetNorLeg', $docMeta['pag_ext_suj_ret_nor_leg'] ?? 'NO');
            }

            // b. Totales reales del Documento Sustento (sin duplicar bases de Renta + IVA)
            $baseRenta = $detalles->whereIn('codigo_impuesto', ['1', '6'])->sum('base_imponible');
            $totalSinImpuestos = $primerDetalle->total_sin_impuestos_sustento
                ?? $docMeta['total_sin_impuestos']
                ?? ($baseRenta > 0 ? $baseRenta : $detalles->max('base_imponible'));

            $codPorcentajeIva = (string) ($primerDetalle->codigo_porcentaje_iva_sustento ?? $docMeta['codigo_porcentaje_iva'] ?? '0');
            $tarifaIva = (float) ($primerDetalle->tarifa_iva_sustento ?? $docMeta['tarifa_iva'] ?? 0);
            $valorIvaSustento = (float) ($primerDetalle->valor_iva_sustento ?? $docMeta['valor_iva_sustento'] ?? 0);
            $importeTotal = (float) ($primerDetalle->importe_total_sustento ?? $docMeta['importe_total'] ?? ($totalSinImpuestos + $valorIvaSustento));

            $docSustentoNode->addChild('totalSinImpuestos', $this->num($totalSinImpuestos));
            $docSustentoNode->addChild('importeTotal', $this->num($importeTotal));

            // c. Impuestos del Documento Sustento (<impuestosDocSustento>)
            $impuestosDocNode = $docSustentoNode->addChild('impuestosDocSustento');
            $impuestoDoc = $impuestosDocNode->addChild('impuestoDocSustento');
            $impuestoDoc->addChild('codImpuestoDocSustento', '2'); // 2: IVA
            $impuestoDoc->addChild('codigoPorcentaje', $codPorcentajeIva);
            $impuestoDoc->addChild('baseImponible', $this->num($totalSinImpuestos));
            $impuestoDoc->addChild('tarifa', $this->num($tarifaIva));
            $impuestoDoc->addChild('valorImpuesto', $this->num($valorIvaSustento));

            // d. Retenciones Aplicadas (<retenciones>)
            $retencionesNode = $docSustentoNode->addChild('retenciones');
            foreach ($detalles as $det) {
                $retencionNode = $retencionesNode->addChild('retencion');
                $retencionNode->addChild('codigo', (string) $det->codigo_impuesto);
                $retencionNode->addChild('codigoRetencion', (string) $det->codigo_retencion);
                $retencionNode->addChild('baseImponible', $this->num($det->base_imponible));
                $retencionNode->addChild('porcentajeRetener', $this->num($det->porcentaje_retener));
                $retencionNode->addChild('valorRetenido', $this->num($det->valor_retenido));
            }

            // e. Forma de Pago (<pagos>)
            $pagosNode = $docSustentoNode->addChild('pagos');
            $pagoNode = $pagosNode->addChild('pago');
            $pagoNode->addChild('formaPago', $primerDetalle->forma_pago_sustento ?? $docMeta['forma_pago'] ?? '20');
            $pagoNode->addChild('total', $this->num($importeTotal));
        }

        // 4. Info Adicional (<infoAdicional>)
        $camposAdicionales = collect($meta['info_adicional'] ?? [])
            ->filter(fn($c) => ! empty($c['valor']))
            ->values();

        if ($camposAdicionales->isEmpty() && ! empty($proveedor?->email)) {
            $camposAdicionales->push(['nombre' => 'Email', 'valor' => $proveedor->email]);
        }

        if ($camposAdicionales->isNotEmpty()) {
            $infoAdicional = $xml->addChild('infoAdicional');
            foreach ($camposAdicionales as $campo) {
                $campoNode = $infoAdicional->addChild('campoAdicional', $this->esc($campo['valor']));
                $campoNode->addAttribute('nombre', $this->esc($campo['nombre']));
            }
        }

        return $xml->asXML();
    }

    private function esc(?string $valor): string
    {
        return htmlspecialchars(trim((string) $valor), ENT_XML1, 'UTF-8');
    }

    private function num($valor): string
    {
        return number_format((float) $valor, 2, '.', '');
    }

    private function deducirTipoIdentificacion(?string $identificacion): string
    {
        return match (strlen((string) $identificacion)) {
            13 => '04', // RUC
            10 => '05', // Cédula
            default => '06', // Pasaporte / Exterior
        };
    }

    private function deducirTipoSujeto(?string $identificacion): string
    {
        $id = (string) $identificacion;
        if (strlen($id) === 13 && in_array($id[2] ?? '', ['6', '9'], true)) {
            return '02'; // Sociedad
        }
        return '01'; // Persona Natural
    }
}
