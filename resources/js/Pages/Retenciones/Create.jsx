import React, { useState, useEffect } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import FlashMessages from '@/Components/FlashMessages';
import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
import {
    ChevronDown,
    Loader2,
    Plus,
    Trash2,
    FileCheck,
    AlertTriangle,
    FileText,
    ShieldCheck,
    Globe,
    Calculator
} from 'lucide-react';

export default function Create({
    auth,
    proveedores = [],
    emisores = [],
    catalogos = {},
    facturaSustento = null
}) {
    const sustentos = catalogos.sustentos || [];
    const tiposDocumento = catalogos.tiposDocumento || [];
    const tarifasIva = catalogos.tarifasIva || [];
    const formasPago = catalogos.formasPago || [];
    const conceptosRetencion = catalogos.conceptosRetencion || {};

    const today = new Date().toISOString().split('T')[0];

    const formatPeriodoFiscal = (dateString) => {
        if (!dateString) return '';
        const [year, month] = dateString.split('-');
        return `${month}/${year}`;
    };

    const normalizeNumDoc = (val) => (val || '').replace(/\D/g, '').slice(0, 15);

    // Valores iniciales obtenidos dinámicamente desde los catálogos de la BD
    const emisorInicial = emisores[0] || null;
    const tarifaIvaDefault = tarifasIva[0] || null;
    const sustentoDefault = sustentos[0]?.codigo || '';
    const tipoDocDefault = tiposDocumento[0]?.codigo || '';
    const formaPagoDefault = formasPago[0]?.codigo || '';
    const retencionRentaDefault = (conceptosRetencion['1'] || [])[0] || null;

    const [clientErrors, setClientErrors] = useState({});

    const createEmptyDocSustento = (factura = null) => {
        const subSinImp = parseFloat(factura?.subtotal_sin_impuestos || 0);
        const ivaVal = parseFloat(factura?.valor_iva || 0);
        const totalFac = parseFloat(factura?.importe_total || (subSinImp + ivaVal));

        return {
            cod_sustento: sustentoDefault,
            cod_doc_sustento: factura?.cod_doc || tipoDocDefault,
            num_doc_sustento: factura
                ? `${factura.establecimiento}-${factura.punto_emision}-${factura.secuencial}`
                : '',
            fecha_emision_doc_sustento: factura?.fecha_emision || today,
            fecha_registro_contable: today,
            num_aut_doc_sustento: factura?.clave_acceso || factura?.numero_autorizacion || '',
            pago_loc_ext: '01',
            tipo_regi: '01',
            pais_efec_pago: '110',
            aplic_conv_dob_trib: 'NO',
            pag_ext_suj_ret_nor_leg: 'NO',
            total_sin_impuestos: subSinImp > 0 ? subSinImp : '',
            codigo_porcentaje_iva: tarifaIvaDefault ? String(tarifaIvaDefault.codigo_porcentaje) : '',
            tarifa_iva: tarifaIvaDefault ? parseFloat(tarifaIvaDefault.porcentaje) : 0,
            valor_iva_sustento: ivaVal,
            importe_total: totalFac,
            forma_pago: formaPagoDefault,
            retenciones: [
                {
                    codigo_impuesto: '1',
                    codigo_retencion: retencionRentaDefault?.codigo_retencion || '',
                    base_imponible: subSinImp > 0 ? subSinImp : '',
                    porcentaje_retener: retencionRentaDefault ? parseFloat(retencionRentaDefault.porcentaje) : 0,
                }
            ]
        };
    };

    const { data, setData, post, processing, errors: serverErrors, transform } = useForm({
        version_xml: '2.0.0',
        es_autorretencion: false,
        emisor_id: emisorInicial?.id || '',
        cliente_id: facturaSustento?.cliente_id || '',
        parte_rel: 'NO',
        tipo_sujeto_retenido: '02',
        fecha_emision: today,
        periodo_fiscal: formatPeriodoFiscal(today),
        establecimiento: emisorInicial?.codigo_establecimiento || emisorInicial?.establecimiento || '',
        punto_emision: emisorInicial?.punto_emision || '',
        docs_sustento: [createEmptyDocSustento(facturaSustento)],
        info_adicional: [
            { nombre: 'Email', valor: '' }
        ]
    });

    const allErrors = { ...serverErrors, ...clientErrors };

    const clearFieldError = (key) => {
        if (clientErrors[key]) {
            setClientErrors((prev) => {
                const copy = { ...prev };
                delete copy[key];
                return copy;
            });
        }
    };

    const validateForm = () => {
        const errs = {};

        if (!data.emisor_id) {
            errs.emisor_id = 'Debe seleccionar un Agente de Retención (Emisor).';
        }
        if (!data.es_autorretencion && !data.cliente_id) {
            errs.cliente_id = 'Debe seleccionar un Sujeto Retenido / Proveedor.';
        }
        if (!data.fecha_emision) {
            errs.fecha_emision = 'La fecha de emisión es obligatoria.';
        }
        if (!/^(0[1-9]|1[0-2])\/[0-9]{4}$/.test(data.periodo_fiscal || '')) {
            errs.periodo_fiscal = 'El período fiscal debe tener formato MM/YYYY (ej. 12/2026).';
        }

        if (!data.docs_sustento || data.docs_sustento.length === 0) {
            errs.docs_sustento = 'Debe agregar al menos un documento sustento.';
        } else {
            data.docs_sustento.forEach((doc, dIdx) => {
                if (!doc.cod_sustento) {
                    errs[`docs_sustento.${dIdx}.cod_sustento`] = 'Seleccione un código de sustento ATS.';
                }
                if (!doc.cod_doc_sustento) {
                    errs[`docs_sustento.${dIdx}.cod_doc_sustento`] = 'Seleccione el tipo de documento sustento.';
                }
                const numLimpio = normalizeNumDoc(doc.num_doc_sustento);
                if (!doc.num_doc_sustento || numLimpio.length !== 15) {
                    errs[`docs_sustento.${dIdx}.num_doc_sustento`] = 'Ingrese los 15 dígitos del comprobante (ej. 001-001-000000123).';
                }
                if (!doc.fecha_emision_doc_sustento) {
                    errs[`docs_sustento.${dIdx}.fecha_emision_doc_sustento`] = 'La fecha del documento sustento es obligatoria.';
                }
                const autLimpia = (doc.num_aut_doc_sustento || '').replace(/\D/g, '');
                if (!autLimpia || ![10, 37, 49].includes(autLimpia.length)) {
                    errs[`docs_sustento.${dIdx}.num_aut_doc_sustento`] = 'Obligatorio: ingrese la autorización de 10, 37 o 49 dígitos numéricos.';
                }
                const subtotal = parseFloat(doc.total_sin_impuestos);
                if (isNaN(subtotal) || subtotal <= 0) {
                    errs[`docs_sustento.${dIdx}.total_sin_impuestos`] = 'El subtotal de la factura debe ser mayor a $0.00.';
                }
                if (!doc.codigo_porcentaje_iva) {
                    errs[`docs_sustento.${dIdx}.codigo_porcentaje_iva`] = 'Seleccione la tarifa de IVA de la factura.';
                }
                if ((parseFloat(doc.importe_total) || 0) <= 0) {
                    errs[`docs_sustento.${dIdx}.importe_total`] = 'El total de la factura debe ser mayor a $0.00.';
                }
                if (!doc.forma_pago) {
                    errs[`docs_sustento.${dIdx}.forma_pago`] = 'Seleccione la forma de pago ATS.';
                }

                if (!doc.retenciones || doc.retenciones.length === 0) {
                    errs[`docs_sustento.${dIdx}.retenciones`] = 'Agregue al menos una retención a este documento.';
                } else {
                    doc.retenciones.forEach((ret, rIdx) => {
                        if (!ret.codigo_retencion || !ret.codigo_retencion.trim()) {
                            errs[`docs_sustento.${dIdx}.retenciones.${rIdx}.codigo_retencion`] = 'El código SRI es obligatorio.';
                        }
                        const base = parseFloat(ret.base_imponible);
                        if (isNaN(base) || base <= 0) {
                            errs[`docs_sustento.${dIdx}.retenciones.${rIdx}.base_imponible`] = 'La base imponible debe ser mayor a $0.00.';
                        }
                        const pct = parseFloat(ret.porcentaje_retener);
                        if (isNaN(pct) || pct < 0 || pct > 100) {
                            errs[`docs_sustento.${dIdx}.retenciones.${rIdx}.porcentaje_retener`] = 'Porcentaje inválido (0 - 100).';
                        }
                    });
                }
            });
        }

        setClientErrors(errs);
        return Object.keys(errs).length === 0;
    };

    transform((formData) => ({
        ...formData,
        docs_sustento: formData.docs_sustento.map((doc) => ({
            ...doc,
            num_doc_sustento_xml: normalizeNumDoc(doc.num_doc_sustento),
            num_aut_doc_sustento: (doc.num_aut_doc_sustento || '').replace(/\D/g, ''),
            total_sin_impuestos: parseFloat(doc.total_sin_impuestos) || 0,
            retenciones: doc.retenciones.map((ret) => ({
                ...ret,
                base_imponible: parseFloat(ret.base_imponible) || 0,
                porcentaje_retener: parseFloat(ret.porcentaje_retener) || 0,
                valor_retenido: Number(
                    ((parseFloat(ret.base_imponible) || 0) * ((parseFloat(ret.porcentaje_retener) || 0) / 100)).toFixed(2)
                )
            }))
        }))
    }));

    const handleEmisorChange = (emisorId) => {
        clearFieldError('emisor_id');
        const emisor = emisores.find((e) => e.id === parseInt(emisorId));
        setData((prev) => ({
            ...prev,
            emisor_id: emisorId,
            establecimiento: emisor?.codigo_establecimiento || emisor?.establecimiento || '',
            punto_emision: emisor?.punto_emision || '',
        }));
    };

    const handleProveedorChange = (proveedorId) => {
        clearFieldError('cliente_id');
        const prov = proveedores.find((p) => p.id === parseInt(proveedorId));
        let tipoSujeto = '01';
        if (prov?.identificacion?.length === 13) {
            const tercerDigito = prov.identificacion[2];
            tipoSujeto = (tercerDigito === '9' || tercerDigito === '6') ? '02' : '01';
        }
        setData((prev) => ({
            ...prev,
            cliente_id: proveedorId,
            tipo_sujeto_retenido: tipoSujeto,
            info_adicional: prev.info_adicional.map((item) =>
                item.nombre === 'Email' ? { ...item, valor: prov?.email || '' } : item
            )
        }));
    };

    const toggleAutorretencion = (checked) => {
        clearFieldError('cliente_id');
        const emisorActual = emisores.find((e) => e.id === parseInt(data.emisor_id)) || emisorInicial;
        const conceptoAutorret = (conceptosRetencion['1'] || []).find((c) => Boolean(c.es_autorretencion));
        const sustentoAutorret = sustentos.find((s) => s.codigo === '12')?.codigo || sustentoDefault;
        const docAutorret = tiposDocumento.find((d) => d.codigo === '42')?.codigo || tipoDocDefault;

        const updatedDocs = data.docs_sustento.map((doc) => ({
            ...doc,
            cod_sustento: checked ? sustentoAutorret : sustentoDefault,
            cod_doc_sustento: checked ? docAutorret : tipoDocDefault,
            retenciones: doc.retenciones.map((ret, idx) =>
                idx === 0 && checked && conceptoAutorret
                    ? {
                        ...ret,
                        codigo_impuesto: '1',
                        codigo_retencion: conceptoAutorret.codigo_retencion,
                        porcentaje_retener: parseFloat(conceptoAutorret.porcentaje),
                    }
                    : ret
            )
        }));

        setData((prev) => ({
            ...prev,
            es_autorretencion: checked,
            tipo_sujeto_retenido: '02',
            parte_rel: 'NO',
            docs_sustento: updatedDocs,
            info_adicional: checked && emisorActual?.email
                ? [{ nombre: 'Email', valor: emisorActual.email }]
                : prev.info_adicional
        }));
    };

    const [elapsedSeconds, setElapsedSeconds] = useState(0);

    useEffect(() => {
        let interval = null;
        if (processing) {
            setElapsedSeconds(0);
            interval = setInterval(() => setElapsedSeconds((prev) => prev + 1), 1000);
        }
        return () => clearInterval(interval);
    }, [processing]);

    const getLoadingMessage = () => {
        if (elapsedSeconds < 5) return 'Construyendo XML Retención ATS v2.0.0, firmando XAdES-BES y enviando a Recepción SRI...';
        if (elapsedSeconds < 12) return 'Comprobante RECIBIDO. Consultando Web Service de Autorización SRI...';
        return 'Latencia alta en servidores del SRI (cel.sri.gob.ec). No cierres esta ventana...';
    };

    const handleFechaEmisionChange = (e) => {
        clearFieldError('fecha_emision');
        clearFieldError('periodo_fiscal');
        const nuevaFecha = e.target.value;
        setData((prev) => ({
            ...prev,
            fecha_emision: nuevaFecha,
            periodo_fiscal: formatPeriodoFiscal(nuevaFecha),
        }));
    };

    const handleAddDocSustento = () => {
        setData('docs_sustento', [...data.docs_sustento, createEmptyDocSustento()]);
    };

    const handleRemoveDocSustento = (docIdx) => {
        setData('docs_sustento', data.docs_sustento.filter((_, i) => i !== docIdx));
    };

    const handleDocSustentoChange = (docIdx, field, value) => {
        clearFieldError(`docs_sustento.${docIdx}.${field}`);
        const updated = [...data.docs_sustento];
        const doc = { ...updated[docIdx], [field]: value };

        if (field === 'total_sin_impuestos' || field === 'codigo_porcentaje_iva') {
            clearFieldError(`docs_sustento.${docIdx}.importe_total`);
            const sub = parseFloat(field === 'total_sin_impuestos' ? value : doc.total_sin_impuestos) || 0;
            const codIva = field === 'codigo_porcentaje_iva' ? value : doc.codigo_porcentaje_iva;
            const tarifaObj = tarifasIva.find((t) => String(t.codigo_porcentaje) === String(codIva));
            const tarifa = tarifaObj ? parseFloat(tarifaObj.porcentaje) : 0;
            const ivaCalc = Number((sub * (tarifa / 100)).toFixed(2));

            doc.tarifa_iva = tarifa;
            doc.valor_iva_sustento = ivaCalc;
            doc.importe_total = Number((sub + ivaCalc).toFixed(2));

            doc.retenciones = doc.retenciones.map((ret, rIdx) => {
                clearFieldError(`docs_sustento.${docIdx}.retenciones.${rIdx}.base_imponible`);
                return {
                    ...ret,
                    base_imponible: ret.codigo_impuesto === '2' ? ivaCalc : (sub > 0 ? sub : '')
                };
            });
        }

        updated[docIdx] = doc;
        setData('docs_sustento', updated);
    };

    const handleAddRetencion = (docIdx) => {
        const updated = [...data.docs_sustento];
        const doc = updated[docIdx];
        const primerConceptoIva = (conceptosRetencion['2'] || [])[0] || null;

        doc.retenciones.push({
            codigo_impuesto: '2',
            codigo_retencion: primerConceptoIva?.codigo_retencion || '',
            base_imponible: doc.valor_iva_sustento > 0 ? doc.valor_iva_sustento : '',
            porcentaje_retener: primerConceptoIva ? parseFloat(primerConceptoIva.porcentaje) : 0,
        });
        setData('docs_sustento', updated);
    };

    const handleRemoveRetencion = (docIdx, retIdx) => {
        const updated = [...data.docs_sustento];
        updated[docIdx].retenciones = updated[docIdx].retenciones.filter((_, i) => i !== retIdx);
        setData('docs_sustento', updated);
    };

    const handleRetencionChange = (docIdx, retIdx, field, value) => {
        clearFieldError(`docs_sustento.${docIdx}.retenciones.${retIdx}.${field}`);
        const updated = [...data.docs_sustento];
        const doc = updated[docIdx];
        const ret = { ...doc.retenciones[retIdx], [field]: value };

        if (field === 'codigo_impuesto') {
            const opciones = conceptosRetencion[value] || [];
            if (opciones.length > 0) {
                ret.codigo_retencion = opciones[0].codigo_retencion;
                ret.porcentaje_retener = parseFloat(opciones[0].porcentaje);
            } else {
                ret.codigo_retencion = '';
                ret.porcentaje_retener = 0;
            }
            const baseSugerida = value === '2' ? doc.valor_iva_sustento : parseFloat(doc.total_sin_impuestos);
            ret.base_imponible = baseSugerida > 0 ? baseSugerida : '';
        }

        if (field === 'codigo_retencion') {
            const opciones = conceptosRetencion[ret.codigo_impuesto] || [];
            const match = opciones.find((o) => String(o.codigo_retencion) === String(value));
            if (match) {
                ret.porcentaje_retener = parseFloat(match.porcentaje);
            }
        }

        doc.retenciones[retIdx] = ret;
        setData('docs_sustento', updated);
    };

    const totales = data.docs_sustento.reduce(
        (acc, doc) => {
            doc.retenciones.forEach((ret) => {
                const base = parseFloat(ret.base_imponible) || 0;
                const pct = parseFloat(ret.porcentaje_retener) || 0;
                const val = base * (pct / 100);
                acc.base += base;
                acc.retenido += val;
                if (ret.codigo_impuesto === '1') acc.renta += val;
                if (ret.codigo_impuesto === '2') acc.iva += val;
                if (ret.codigo_impuesto === '6') acc.isd += val;
            });
            return acc;
        },
        { base: 0, retenido: 0, renta: 0, iva: 0, isd: 0 }
    );

    const handleSubmit = (e) => {
        e.preventDefault();
        if (!validateForm()) {
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }
        post(route('retenciones.store'));
    };

    const emisorSeleccionado = emisores.find((e) => e.id === parseInt(data.emisor_id)) || emisorInicial;
    const errorEntries = Object.entries(allErrors);

    return (
        <AuthenticatedLayout user={auth.user}>
            <Head title="Nuevo Comprobante de Retención Electrónico (ATS v2.0.0)" />

            {processing && (
                <div className="fixed inset-0 z-50 flex flex-col items-center justify-center bg-black/60 backdrop-blur-xs p-4 text-center">
                    <div className="w-full max-w-md space-y-4 rounded-2xl border bg-white p-6 shadow-2xl">
                        <Loader2 className="mx-auto size-12 animate-spin text-primary" />
                        <h3 className="text-lg font-semibold text-primary">Transmitiendo al SRI (Esquema Offline)</h3>
                        <p className="text-sm text-gray-600">{getLoadingMessage()}</p>
                        <div className="text-xs font-mono text-gray-400">Tiempo transcurrido: {elapsedSeconds}s</div>
                    </div>
                </div>
            )}

            <div className="min-h-screen bg-secondary/40 py-8">
                <div className="mx-auto max-w-6xl space-y-6 sm:px-6 lg:px-8">

                    {/* Banner Normativo */}
                    <div className="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-primary/20 bg-primary/5 px-5 py-3">
                        <div className="flex items-center gap-3">
                            <ShieldCheck className="size-5 text-primary shrink-0" />
                            <div>
                                <p className="text-xs font-bold uppercase tracking-wider text-primary">
                                    Comprobante de Retención Electrónico — Cód. 07 | Esquema XML ATS v2.0.0
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    Los campos marcados con <span className="text-destructive font-bold">*</span> son obligatorios para la autorización en el SRI.
                                </p>
                            </div>
                        </div>

                        <label className="flex items-center gap-2 cursor-pointer rounded-lg border bg-white px-3 py-1.5 text-xs font-medium shadow-2xs">
                            <input
                                type="checkbox"
                                checked={data.es_autorretencion}
                                onChange={(e) => toggleAutorretencion(e.target.checked)}
                                className="rounded border-gray-300 text-primary focus:ring-primary"
                            />
                            <span>Modo Autorretención (Anexo 19)</span>
                        </label>
                    </div>

                    {/* Resumen de Errores Obligatorios */}
                    {errorEntries.length > 0 && (
                        <div className="rounded-xl border border-destructive/40 bg-destructive/10 p-4 text-destructive space-y-1.5">
                            <div className="flex items-center gap-2 font-semibold text-sm">
                                <AlertTriangle className="size-5 shrink-0" />
                                <span>Completa o corrige los siguientes campos obligatorios antes de enviar al SRI:</span>
                            </div>
                            <ul className="list-disc pl-7 text-xs space-y-0.5">
                                {errorEntries.map(([key, msg]) => (
                                    <li key={key}>{msg}</li>
                                ))}
                            </ul>
                        </div>
                    )}

                    <form onSubmit={handleSubmit} noValidate className="space-y-6">

                        {/* 1. INFORMACIÓN DEL AGENTE Y SUJETO RETENIDO */}
                        <Card className="border-border/60 shadow-sm">
                            <CardHeader className="bg-primary/5 py-3 border-b">
                                <CardTitle className="text-xs font-bold uppercase tracking-wider text-muted-foreground">
                                    1. Información del Agente de Retención y Sujeto Retenido (&lt;infoCompRetencion&gt;)
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="p-6 space-y-4">
                                <div className="grid grid-cols-1 md:grid-cols-12 gap-4">
                                    <div className="space-y-1.5 md:col-span-4">
                                        <Label className="text-xs">
                                            Agente de Retención (Emisor) <span className="text-destructive">*</span>
                                        </Label>
                                        <div className="relative">
                                            <select
                                                value={data.emisor_id}
                                                onChange={(e) => handleEmisorChange(e.target.value)}
                                                className={`h-10 w-full appearance-none rounded-md border bg-white pl-3 pr-8 text-sm shadow-xs outline-none focus:ring-2 focus:ring-primary ${allErrors.emisor_id ? 'border-destructive' : 'border-input'}`}
                                            >
                                                <option value="">Seleccione emisor...</option>
                                                {emisores.map((e) => (
                                                    <option key={e.id} value={e.id}>
                                                        {e.razon_social} ({e.codigo_establecimiento || e.establecimiento}-{e.punto_emision})
                                                    </option>
                                                ))}
                                            </select>
                                            <ChevronDown className="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                                        </div>
                                        {allErrors.emisor_id && <p className="text-[11px] text-destructive">{allErrors.emisor_id}</p>}
                                    </div>

                                    <div className="space-y-1.5 md:col-span-4">
                                        <Label className="text-xs">
                                            {data.es_autorretencion ? 'Sujeto Autorretenido' : 'Sujeto Retenido / Proveedor'}{' '}
                                            {!data.es_autorretencion && <span className="text-destructive">*</span>}
                                        </Label>
                                        {data.es_autorretencion ? (
                                            <div className="h-10 flex items-center px-3 rounded-md border bg-muted/50 text-xs font-medium text-muted-foreground">
                                                {emisorSeleccionado?.razon_social} ({emisorSeleccionado?.ruc})
                                            </div>
                                        ) : (
                                            <div className="relative">
                                                <select
                                                    value={data.cliente_id}
                                                    onChange={(e) => handleProveedorChange(e.target.value)}
                                                    className={`h-10 w-full appearance-none rounded-md border bg-white pl-3 pr-8 text-sm shadow-xs outline-none focus:ring-2 focus:ring-primary ${allErrors.cliente_id ? 'border-destructive' : 'border-input'}`}
                                                >
                                                    <option value="">Seleccione un proveedor...</option>
                                                    {proveedores.map((p) => (
                                                        <option key={p.id} value={p.id}>
                                                            {p.razon_social} ({p.identificacion})
                                                        </option>
                                                    ))}
                                                </select>
                                                <ChevronDown className="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                                            </div>
                                        )}
                                        {allErrors.cliente_id && <p className="text-[11px] text-destructive">{allErrors.cliente_id}</p>}
                                    </div>

                                    <div className="space-y-1.5 md:col-span-2">
                                        <Label className="text-xs">
                                            Fecha Emisión <span className="text-destructive">*</span>
                                        </Label>
                                        <Input
                                            type="date"
                                            value={data.fecha_emision}
                                            onChange={handleFechaEmisionChange}
                                            className={allErrors.fecha_emision ? 'border-destructive' : ''}
                                        />
                                        {allErrors.fecha_emision && <p className="text-[11px] text-destructive">{allErrors.fecha_emision}</p>}
                                    </div>

                                    <div className="space-y-1.5 md:col-span-2">
                                        <Label className="text-xs">
                                            Período Fiscal <span className="text-destructive">*</span>
                                        </Label>
                                        <Input
                                            type="text"
                                            value={data.periodo_fiscal}
                                            onChange={(e) => {
                                                clearFieldError('periodo_fiscal');
                                                setData('periodo_fiscal', e.target.value);
                                            }}
                                            placeholder="MM/YYYY"
                                            maxLength="7"
                                            className={`font-mono ${allErrors.periodo_fiscal ? 'border-destructive' : ''}`}
                                        />
                                        {allErrors.periodo_fiscal && <p className="text-[11px] text-destructive">{allErrors.periodo_fiscal}</p>}
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 md:grid-cols-3 gap-4 pt-3 border-t border-border/50">
                                    <div className="space-y-1.5">
                                        <Label className="text-xs text-muted-foreground">
                                            Tipo Sujeto Retenido <span className="text-destructive">*</span>
                                        </Label>
                                        <div className="relative">
                                            <select
                                                value={data.tipo_sujeto_retenido}
                                                onChange={(e) => setData('tipo_sujeto_retenido', e.target.value)}
                                                className="h-9 w-full appearance-none rounded-md border border-input bg-white pl-3 pr-8 text-xs shadow-xs outline-none focus:ring-2 focus:ring-primary"
                                            >
                                                <option value="01">01 - Persona Natural</option>
                                                <option value="02">02 - Sociedad</option>
                                            </select>
                                            <ChevronDown className="pointer-events-none absolute right-2.5 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" />
                                        </div>
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label className="text-xs text-muted-foreground">
                                            ¿Es Parte Relacionada? <span className="text-destructive">*</span>
                                        </Label>
                                        <div className="relative">
                                            <select
                                                value={data.parte_rel}
                                                onChange={(e) => setData('parte_rel', e.target.value)}
                                                className="h-9 w-full appearance-none rounded-md border border-input bg-white pl-3 pr-8 text-xs shadow-xs outline-none focus:ring-2 focus:ring-primary"
                                            >
                                                <option value="NO">NO</option>
                                                <option value="SI">SI</option>
                                            </select>
                                            <ChevronDown className="pointer-events-none absolute right-2.5 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" />
                                        </div>
                                    </div>

                                    <div className="space-y-1.5">
                                        <Label className="text-xs text-muted-foreground">Correo Notificación RIDE/XML</Label>
                                        <Input
                                            type="email"
                                            placeholder="proveedor@dominio.com"
                                            value={data.info_adicional[0]?.valor || ''}
                                            onChange={(e) => setData('info_adicional', [{ nombre: 'Email', valor: e.target.value }])}
                                            className="h-9 text-xs"
                                        />
                                    </div>
                                </div>
                            </CardContent>
                        </Card>

                        {/* 2. DOCUMENTOS SUSTENTO Y RETENCIONES */}
                        <div className="space-y-4">
                            <div className="flex items-center justify-between">
                                <h2 className="text-xs font-bold uppercase tracking-wider text-muted-foreground flex items-center gap-2">
                                    <FileText className="size-4 text-primary" />
                                    2. Documentos Sustento e Impuestos Retenidos (&lt;docsSustento&gt;)
                                </h2>
                                <Button type="button" variant="outline" size="sm" onClick={handleAddDocSustento}>
                                    <Plus className="size-4 mr-1" /> Agregar Documento Sustento
                                </Button>
                            </div>

                            {data.docs_sustento.map((doc, docIdx) => (
                                <Card key={docIdx} className="border-border/70 shadow-sm overflow-hidden">
                                    <CardHeader className="bg-muted/40 py-2.5 px-5 border-b flex flex-row items-center justify-between">
                                        <span className="text-xs font-semibold text-primary">
                                            Documento Sustento #{docIdx + 1}
                                        </span>
                                        {data.docs_sustento.length > 1 && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() => handleRemoveDocSustento(docIdx)}
                                                className="h-7 text-xs text-destructive hover:bg-destructive/10"
                                            >
                                                <Trash2 className="size-3.5 mr-1" /> Eliminar Documento
                                            </Button>
                                        )}
                                    </CardHeader>

                                    <CardContent className="p-5 space-y-5">
                                        <div className="grid grid-cols-1 md:grid-cols-12 gap-3">
                                            <div className="md:col-span-4">
                                                <Label className="text-xs text-muted-foreground">
                                                    Código Sustento ATS <span className="text-destructive">*</span>
                                                </Label>
                                                <div className="relative mt-1">
                                                    <select
                                                        value={doc.cod_sustento}
                                                        onChange={(e) => handleDocSustentoChange(docIdx, 'cod_sustento', e.target.value)}
                                                        className={`h-9 w-full appearance-none rounded-md border bg-white pl-2.5 pr-7 text-xs shadow-xs outline-none focus:ring-2 focus:ring-primary ${allErrors[`docs_sustento.${docIdx}.cod_sustento`] ? 'border-destructive' : 'border-input'}`}
                                                    >
                                                        <option value="">Seleccione sustento...</option>
                                                        {sustentos.map((cs) => (
                                                            <option key={cs.codigo} value={cs.codigo}>{cs.descripcion}</option>
                                                        ))}
                                                    </select>
                                                    <ChevronDown className="pointer-events-none absolute right-2 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" />
                                                </div>
                                            </div>

                                            <div className="md:col-span-3">
                                                <Label className="text-xs text-muted-foreground">
                                                    Tipo Doc. Sustento <span className="text-destructive">*</span>
                                                </Label>
                                                <div className="relative mt-1">
                                                    <select
                                                        value={doc.cod_doc_sustento}
                                                        onChange={(e) => handleDocSustentoChange(docIdx, 'cod_doc_sustento', e.target.value)}
                                                        className={`h-9 w-full appearance-none rounded-md border bg-white pl-2.5 pr-7 text-xs shadow-xs outline-none focus:ring-2 focus:ring-primary ${allErrors[`docs_sustento.${docIdx}.cod_doc_sustento`] ? 'border-destructive' : 'border-input'}`}
                                                    >
                                                        <option value="">Seleccione tipo...</option>
                                                        {tiposDocumento.map((td) => (
                                                            <option key={td.codigo} value={td.codigo}>{td.codigo} - {td.descripcion}</option>
                                                        ))}
                                                    </select>
                                                    <ChevronDown className="pointer-events-none absolute right-2 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" />
                                                </div>
                                            </div>

                                            <div className="md:col-span-3">
                                                <Label className="text-xs text-muted-foreground">
                                                    Nro. Comprobante (15 dígitos) <span className="text-destructive">*</span>
                                                </Label>
                                                <Input
                                                    type="text"
                                                    placeholder="001-001-000000123"
                                                    value={doc.num_doc_sustento}
                                                    onChange={(e) => handleDocSustentoChange(docIdx, 'num_doc_sustento', e.target.value)}
                                                    className={`h-9 text-xs mt-1 font-mono ${allErrors[`docs_sustento.${docIdx}.num_doc_sustento`] ? 'border-destructive' : ''}`}
                                                />
                                                {allErrors[`docs_sustento.${docIdx}.num_doc_sustento`] && (
                                                    <p className="text-[11px] text-destructive mt-0.5">{allErrors[`docs_sustento.${docIdx}.num_doc_sustento`]}</p>
                                                )}
                                            </div>

                                            <div className="md:col-span-2">
                                                <Label className="text-xs text-muted-foreground">
                                                    Fecha Emisión Doc. <span className="text-destructive">*</span>
                                                </Label>
                                                <Input
                                                    type="date"
                                                    value={doc.fecha_emision_doc_sustento}
                                                    onChange={(e) => handleDocSustentoChange(docIdx, 'fecha_emision_doc_sustento', e.target.value)}
                                                    className={`h-9 text-xs mt-1 ${allErrors[`docs_sustento.${docIdx}.fecha_emision_doc_sustento`] ? 'border-destructive' : ''}`}
                                                />
                                            </div>
                                        </div>

                                        <div className="grid grid-cols-1 md:grid-cols-12 gap-3 pt-3 border-t border-border/50">
                                            <div className="md:col-span-5">
                                                <Label className="text-xs text-muted-foreground">
                                                    Nro. Autorización Doc. Sustento (10, 37 o 49 dígitos) <span className="text-destructive">*</span>
                                                </Label>
                                                <Input
                                                    type="text"
                                                    placeholder="Clave de acceso de 49 dígitos o autorización física"
                                                    maxLength="49"
                                                    value={doc.num_aut_doc_sustento}
                                                    onChange={(e) => handleDocSustentoChange(docIdx, 'num_aut_doc_sustento', e.target.value)}
                                                    className={`h-9 text-xs mt-1 font-mono ${allErrors[`docs_sustento.${docIdx}.num_aut_doc_sustento`] ? 'border-destructive' : ''}`}
                                                />
                                                {allErrors[`docs_sustento.${docIdx}.num_aut_doc_sustento`] && (
                                                    <p className="text-[11px] text-destructive mt-0.5">{allErrors[`docs_sustento.${docIdx}.num_aut_doc_sustento`]}</p>
                                                )}
                                            </div>

                                            <div className="md:col-span-2">
                                                <Label className="text-xs text-muted-foreground">
                                                    Subtotal Factura <span className="text-destructive">*</span>
                                                </Label>
                                                <Input
                                                    type="number"
                                                    step="0.01"
                                                    min="0.01"
                                                    placeholder="0.00"
                                                    value={doc.total_sin_impuestos}
                                                    onChange={(e) => handleDocSustentoChange(docIdx, 'total_sin_impuestos', e.target.value)}
                                                    className={`h-9 text-xs mt-1 text-right font-mono ${allErrors[`docs_sustento.${docIdx}.total_sin_impuestos`] ? 'border-destructive' : ''}`}
                                                />
                                                {allErrors[`docs_sustento.${docIdx}.total_sin_impuestos`] && (
                                                    <p className="text-[11px] text-destructive mt-0.5">{allErrors[`docs_sustento.${docIdx}.total_sin_impuestos`]}</p>
                                                )}
                                            </div>

                                            <div className="md:col-span-2">
                                                <Label className="text-xs text-muted-foreground">
                                                    Tarifa IVA Factura <span className="text-destructive">*</span>
                                                </Label>
                                                <div className="relative mt-1">
                                                    <select
                                                        value={doc.codigo_porcentaje_iva}
                                                        onChange={(e) => handleDocSustentoChange(docIdx, 'codigo_porcentaje_iva', e.target.value)}
                                                        className={`h-9 w-full appearance-none rounded-md border bg-white pl-2 pr-6 text-xs shadow-xs outline-none focus:ring-2 focus:ring-primary ${allErrors[`docs_sustento.${docIdx}.codigo_porcentaje_iva`] ? 'border-destructive' : 'border-input'}`}
                                                    >
                                                        <option value="">Tarifa...</option>
                                                        {tarifasIva.map((t) => (
                                                            <option key={t.codigo_porcentaje} value={t.codigo_porcentaje}>
                                                                {t.descripcion} (Cód. {t.codigo_porcentaje})
                                                            </option>
                                                        ))}
                                                    </select>
                                                    <ChevronDown className="pointer-events-none absolute right-2 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" />
                                                </div>
                                            </div>

                                            <div className="md:col-span-1">
                                                <Label className="text-xs text-muted-foreground">IVA Fact.</Label>
                                                <div className="h-9 mt-1 flex items-center justify-end px-2 rounded-md bg-muted/50 font-mono text-xs">
                                                    ${Number(doc.valor_iva_sustento || 0).toFixed(2)}
                                                </div>
                                            </div>

                                            <div className="md:col-span-2">
                                                <Label className="text-xs text-muted-foreground">Total Factura</Label>
                                                <div className="h-9 mt-1 flex items-center justify-end px-2.5 rounded-md bg-primary/10 font-mono font-semibold text-xs text-primary">
                                                    ${Number(doc.importe_total || 0).toFixed(2)}
                                                </div>
                                            </div>
                                        </div>

                                        <div className="grid grid-cols-1 md:grid-cols-12 gap-3 pt-2">
                                            <div className="md:col-span-3">
                                                <Label className="text-xs text-muted-foreground flex items-center gap-1">
                                                    <Globe className="size-3" /> Régimen de Pago <span className="text-destructive">*</span>
                                                </Label>
                                                <div className="relative mt-1">
                                                    <select
                                                        value={doc.pago_loc_ext}
                                                        onChange={(e) => handleDocSustentoChange(docIdx, 'pago_loc_ext', e.target.value)}
                                                        className="h-9 w-full appearance-none rounded-md border border-input bg-white pl-2.5 pr-7 text-xs shadow-xs outline-none focus:ring-2 focus:ring-primary"
                                                    >
                                                        <option value="01">01 - Pago a Residente (Local)</option>
                                                        <option value="02">02 - Pago al Exterior</option>
                                                    </select>
                                                    <ChevronDown className="pointer-events-none absolute right-2 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" />
                                                </div>
                                            </div>

                                            <div className="md:col-span-4">
                                                <Label className="text-xs text-muted-foreground">
                                                    Forma de Pago ATS <span className="text-destructive">*</span>
                                                </Label>
                                                <div className="relative mt-1">
                                                    <select
                                                        value={doc.forma_pago}
                                                        onChange={(e) => handleDocSustentoChange(docIdx, 'forma_pago', e.target.value)}
                                                        className={`h-9 w-full appearance-none rounded-md border bg-white pl-2.5 pr-7 text-xs shadow-xs outline-none focus:ring-2 focus:ring-primary ${allErrors[`docs_sustento.${docIdx}.forma_pago`] ? 'border-destructive' : 'border-input'}`}
                                                    >
                                                        <option value="">Seleccione forma de pago...</option>
                                                        {formasPago.map((fp) => (
                                                            <option key={fp.codigo} value={fp.codigo}>{fp.descripcion}</option>
                                                        ))}
                                                    </select>
                                                    <ChevronDown className="pointer-events-none absolute right-2 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" />
                                                </div>
                                            </div>

                                            {doc.pago_loc_ext === '02' && (
                                                <>
                                                    <div className="md:col-span-3">
                                                        <Label className="text-xs text-muted-foreground">Régimen Fiscal Exterior</Label>
                                                        <select
                                                            value={doc.tipo_regi}
                                                            onChange={(e) => handleDocSustentoChange(docIdx, 'tipo_regi', e.target.value)}
                                                            className="mt-1 h-9 w-full rounded-md border border-input bg-white px-2 text-xs"
                                                        >
                                                            <option value="01">01 - Régimen General</option>
                                                            <option value="02">02 - Paraíso Fiscal</option>
                                                            <option value="03">03 - Régimen Preferente</option>
                                                        </select>
                                                    </div>
                                                    <div className="md:col-span-2">
                                                        <Label className="text-xs text-muted-foreground">¿Doble Tributación?</Label>
                                                        <select
                                                            value={doc.aplic_conv_dob_trib}
                                                            onChange={(e) => handleDocSustentoChange(docIdx, 'aplic_conv_dob_trib', e.target.value)}
                                                            className="mt-1 h-9 w-full rounded-md border border-input bg-white px-2 text-xs"
                                                        >
                                                            <option value="NO">NO</option>
                                                            <option value="SI">SI</option>
                                                        </select>
                                                    </div>
                                                </>
                                            )}
                                        </div>

                                        {/* Detalle de Retenciones */}
                                        <div className="rounded-xl border border-primary/20 bg-primary/[0.02] p-4 space-y-3">
                                            <div className="flex items-center justify-between">
                                                <span className="text-xs font-bold uppercase tracking-wider text-primary">
                                                    Retenciones Aplicadas a este Documento (&lt;retenciones&gt;)
                                                </span>
                                                <Button
                                                    type="button"
                                                    variant="secondary"
                                                    size="sm"
                                                    className="h-7 text-xs"
                                                    onClick={() => handleAddRetencion(docIdx)}
                                                >
                                                    <Plus className="size-3.5 mr-1" /> Añadir Retención (Renta / IVA / ISD)
                                                </Button>
                                            </div>

                                            <div className="space-y-2.5">
                                                {doc.retenciones.map((ret, retIdx) => {
                                                    const valorRetenido = (
                                                        (parseFloat(ret.base_imponible) || 0) *
                                                        ((parseFloat(ret.porcentaje_retener) || 0) / 100)
                                                    ).toFixed(2);

                                                    const opcionesCodigo = conceptosRetencion[ret.codigo_impuesto] || [];
                                                    const errBase = allErrors[`docs_sustento.${docIdx}.retenciones.${retIdx}.base_imponible`];
                                                    const errCod = allErrors[`docs_sustento.${docIdx}.retenciones.${retIdx}.codigo_retencion`];

                                                    return (
                                                        <div key={retIdx} className="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-start bg-white p-3 rounded-lg border">
                                                            <div className="md:col-span-2">
                                                                <Label className="text-[11px] text-muted-foreground">
                                                                    Impuesto <span className="text-destructive">*</span>
                                                                </Label>
                                                                <div className="relative mt-1">
                                                                    <select
                                                                        value={ret.codigo_impuesto}
                                                                        onChange={(e) => handleRetencionChange(docIdx, retIdx, 'codigo_impuesto', e.target.value)}
                                                                        className="h-9 w-full appearance-none rounded-md border border-input bg-white pl-2 pr-6 text-xs font-medium"
                                                                    >
                                                                        <option value="1">1 - RENTA</option>
                                                                        <option value="2">2 - IVA</option>
                                                                        <option value="6">6 - ISD</option>
                                                                    </select>
                                                                    <ChevronDown className="pointer-events-none absolute right-2 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" />
                                                                </div>
                                                            </div>

                                                            <div className="md:col-span-4">
                                                                <Label className="text-[11px] text-muted-foreground">
                                                                    Concepto / Código SRI <span className="text-destructive">*</span>
                                                                </Label>
                                                                <div className="flex gap-1.5 mt-1">
                                                                    <select
                                                                        value={opcionesCodigo.some((o) => String(o.codigo_retencion) === String(ret.codigo_retencion)) ? ret.codigo_retencion : ''}
                                                                        onChange={(e) => e.target.value && handleRetencionChange(docIdx, retIdx, 'codigo_retencion', e.target.value)}
                                                                        className="h-9 w-2/3 rounded-md border border-input bg-white px-2 text-xs truncate"
                                                                    >
                                                                        <option value="">Otro código...</option>
                                                                        {opcionesCodigo.map((op) => (
                                                                            <option key={op.codigo_retencion} value={op.codigo_retencion}>
                                                                                {op.codigo_retencion} - {op.descripcion} ({op.porcentaje}%)
                                                                            </option>
                                                                        ))}
                                                                    </select>
                                                                    <Input
                                                                        type="text"
                                                                        placeholder="Cód."
                                                                        maxLength="5"
                                                                        value={ret.codigo_retencion}
                                                                        onChange={(e) => handleRetencionChange(docIdx, retIdx, 'codigo_retencion', e.target.value)}
                                                                        className={`h-9 w-1/3 text-xs font-mono text-center ${errCod ? 'border-destructive' : ''}`}
                                                                    />
                                                                </div>
                                                                {errCod && <p className="text-[11px] text-destructive mt-0.5">{errCod}</p>}
                                                            </div>

                                                            <div className="md:col-span-2">
                                                                <Label className="text-[11px] text-muted-foreground">
                                                                    Base Imponible <span className="text-destructive">*</span>
                                                                </Label>
                                                                <Input
                                                                    type="number"
                                                                    step="0.01"
                                                                    min="0.01"
                                                                    placeholder="0.00"
                                                                    value={ret.base_imponible}
                                                                    onChange={(e) => handleRetencionChange(docIdx, retIdx, 'base_imponible', e.target.value)}
                                                                    className={`h-9 text-xs mt-1 text-right font-mono ${errBase ? 'border-destructive' : ''}`}
                                                                />
                                                                {errBase && <p className="text-[11px] text-destructive mt-0.5">{errBase}</p>}
                                                            </div>

                                                            <div className="md:col-span-1">
                                                                <Label className="text-[11px] text-muted-foreground">
                                                                    % Ret. <span className="text-destructive">*</span>
                                                                </Label>
                                                                <Input
                                                                    type="number"
                                                                    step="0.01"
                                                                    min="0"
                                                                    value={ret.porcentaje_retener}
                                                                    onChange={(e) => handleRetencionChange(docIdx, retIdx, 'porcentaje_retener', e.target.value)}
                                                                    className="h-9 text-xs mt-1 text-right font-mono"
                                                                />
                                                            </div>

                                                            <div className="md:col-span-2 text-right">
                                                                <Label className="text-[11px] text-muted-foreground block mb-1">Valor Retenido</Label>
                                                                <div className="h-9 flex items-center justify-end px-2.5 rounded-md bg-secondary/60 font-mono font-bold text-sm text-primary">
                                                                    ${valorRetenido}
                                                                </div>
                                                            </div>

                                                            <div className="md:col-span-1 flex justify-end pt-5">
                                                                {doc.retenciones.length > 1 && (
                                                                    <Button
                                                                        type="button"
                                                                        variant="ghost"
                                                                        size="icon"
                                                                        onClick={() => handleRemoveRetencion(docIdx, retIdx)}
                                                                        className="h-9 w-9 text-destructive hover:bg-destructive/10"
                                                                    >
                                                                        <Trash2 className="size-4" />
                                                                    </Button>
                                                                )}
                                                            </div>
                                                        </div>
                                                    );
                                                })}
                                            </div>
                                        </div>
                                    </CardContent>
                                </Card>
                            ))}
                        </div>

                        {/* 3. RESUMEN TRIBUTARIO CONSOLIDADO */}
                        <Card className="border-border/60 shadow-sm bg-white">
                            <CardContent className="p-6">
                                <div className="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                                    <div className="flex items-center gap-2 text-xs text-muted-foreground">
                                        <Calculator className="size-4 text-primary" />
                                        <span>
                                            Todos los campos obligatorios marcados con <span className="text-destructive font-bold">*</span> se validarán antes de firmar el XML.
                                        </span>
                                    </div>

                                    <div className="w-full md:w-80 space-y-1.5 text-sm">
                                        <div className="flex justify-between text-muted-foreground">
                                            <span>Retención Renta (Cód. 1):</span>
                                            <span className="font-mono">${totales.renta.toFixed(2)}</span>
                                        </div>
                                        <div className="flex justify-between text-muted-foreground">
                                            <span>Retención IVA (Cód. 2):</span>
                                            <span className="font-mono">${totales.iva.toFixed(2)}</span>
                                        </div>
                                        {totales.isd > 0 && (
                                            <div className="flex justify-between text-muted-foreground">
                                                <span>Retención ISD (Cód. 6):</span>
                                                <span className="font-mono">${totales.isd.toFixed(2)}</span>
                                            </div>
                                        )}
                                        <div className="flex justify-between border-t pt-2 font-bold text-lg text-primary">
                                            <span>Total Retenido:</span>
                                            <span className="font-mono">${totales.retenido.toFixed(2)}</span>
                                        </div>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>

                        {/* ACCIONES */}
                        <div className="flex justify-end gap-3">
                            <Button type="button" variant="outline" onClick={() => window.history.back()}>
                                Cancelar
                            </Button>
                            <Button type="submit" disabled={processing}>
                                <FileCheck className="size-4 mr-1.5" />
                                Firmar y Autorizar en el SRI
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
            <FlashMessages />
        </AuthenticatedLayout>
    );
}