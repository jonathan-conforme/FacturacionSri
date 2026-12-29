import React from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/Components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/table';

import {
    AlertTriangle,
    CalendarDays,
    ChevronDown,
    FileCheck2,
    FileText,
    Loader2,
    MapPin,
    Package,
    Plus,
    Route,
    Sparkles,
    Trash2,
    Truck,
    UserRound,
} from 'lucide-react';

const Th = ({ children, className = '' }) => (
    <TableHead className={`h-11 px-3 text-xs font-semibold uppercase tracking-wider text-primary-foreground ${className}`}>
        {children}
    </TableHead>
);

const selectClass =
    'h-9 w-full appearance-none rounded-md border border-input bg-white pl-9 pr-9 text-sm text-primary shadow-xs outline-none transition focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

const cellInput = 'h-9 text-sm text-primary';
const hoyLocal = () => new Date().toLocaleDateString('en-CA');

const itemVacio = () => ({
    codigo_interno: 'PROD001',
    codigo_adicional: '',
    descripcion: '',
    cantidad: 1,
});

export default function Create({
    auth,
    emisores = [],
    clientes = [],
    comprobantes = [],
    siguienteSecuencial = '000000001',
    facturaId = null,
}) {
    // Detecta si viene ?factura=ID (por prop de Inertia o query string) para modo automático; si no, queda null (modo manual)
    const idFacturaUrl = facturaId || (typeof window !== 'undefined' ? new URLSearchParams(window.location.search).get('factura') : null);
    const facturaInicial = idFacturaUrl
        ? comprobantes.find((c) => String(c.id) === String(idFacturaUrl))
        : null;
    const clienteInicial = facturaInicial
        ? clientes.find((cli) => String(cli.id) === String(facturaInicial.cliente_id))
        : null;

    const { data, setData, post, processing, errors } = useForm({
        emisor_id: facturaInicial?.emisor_id || emisores[0]?.id || '',
        cliente_id: facturaInicial?.cliente_id || '',
        comprobante_id: facturaInicial?.id || '',
        establecimiento: emisores[0]?.codigo_establecimiento || '001',
        punto_emision: emisores[0]?.punto_emision || '001',
        secuencial: siguienteSecuencial,
        fecha_emision: hoyLocal(),

        // Datos del Transporte (siempre manuales/editables)
        dir_partida: emisores[0]?.dir_matriz || '',
        tipo_identificacion_transportista: '04',
        identificacion_transportista: '',
        razon_social_transportista: '',
        placa: '',
        fecha_inicio_transporte: hoyLocal(),
        fecha_fin_transporte: hoyLocal(),

        // Destino y Documento Sustento
        dir_destinatario: clienteInicial?.direccion || facturaInicial?.cliente?.direccion || '',
        motivo_traslado: 'Venta / Entrega de mercadería',
        ruta: '',
        cod_doc_sustento: '01',
        num_doc_sustento: facturaInicial
            ? `${String(facturaInicial.establecimiento).padStart(3, '0')}-${String(facturaInicial.punto_emision).padStart(3, '0')}-${String(facturaInicial.secuencial).padStart(9, '0')}`
            : '',
        num_aut_doc_sustento: facturaInicial?.clave_acceso || '',
        fecha_emision_doc_sustento: facturaInicial?.fecha_emision || '',

        detalles: facturaInicial?.detalles?.length > 0
            ? facturaInicial.detalles.map((d) => ({
                codigo_interno: d.codigo_principal || 'PROD001',
                codigo_adicional: d.codigo_auxiliar || '',
                descripcion: d.descripcion || '',
                cantidad: parseFloat(d.cantidad) || 1,
            }))
            : [itemVacio()],
    });

    const handleAddDetalle = () => {
        setData('detalles', [...data.detalles, itemVacio()]);
    };

    const handleRemoveDetalle = (index) => {
        setData('detalles', data.detalles.filter((_, i) => i !== index));
    };

    const handleDetalleChange = (index, field, value) => {
        const updated = [...data.detalles];
        updated[index][field] = value;
        setData('detalles', updated);
    };

    // Alterna libremente entre modo automático (con factura) y modo manual (sin factura)
    const handleSeleccionarComprobante = (e) => {
        const compId = e.target.value;
        const comp = comprobantes.find((c) => String(c.id) === String(compId));

        if (comp) {
            const cli = clientes.find((c) => String(c.id) === String(comp.cliente_id));
            const detallesFactura = comp.detalles?.length > 0
                ? comp.detalles.map((d) => ({
                    codigo_interno: d.codigo_principal || 'PROD001',
                    codigo_adicional: d.codigo_auxiliar || '',
                    descripcion: d.descripcion || '',
                    cantidad: parseFloat(d.cantidad) || 1,
                }))
                : data.detalles;

            setData((prev) => ({
                ...prev,
                comprobante_id: compId,
                cliente_id: comp.cliente_id || prev.cliente_id,
                dir_destinatario: cli?.direccion || comp.cliente?.direccion || prev.dir_destinatario,
                num_doc_sustento: `${String(comp.establecimiento).padStart(3, '0')}-${String(comp.punto_emision).padStart(3, '0')}-${String(comp.secuencial).padStart(9, '0')}`,
                num_aut_doc_sustento: comp.clave_acceso || '',
                fecha_emision_doc_sustento: comp.fecha_emision || '',
                detalles: detallesFactura,
            }));
        } else {
            // Vuelve a modo manual limpiando solo los datos vinculados a la factura previa
            setData((prev) => ({
                ...prev,
                comprobante_id: '',
                num_doc_sustento: '',
                num_aut_doc_sustento: '',
                fecha_emision_doc_sustento: '',
            }));
        }
    };

    const maxLenId = data.tipo_identificacion_transportista === '04' ? 13 : data.tipo_identificacion_transportista === '05' ? 10 : 20;

    const handleSubmit = (e) => {
        e.preventDefault();
        post(route('guias.store'));
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex items-center gap-3">
                    <span className="grid size-10 place-items-center rounded-xl bg-secondary text-primary">
                        <Truck className="size-5" />
                    </span>
                    <div>
                        <h2 className="text-xl font-semibold leading-tight text-primary">Emitir Guía de Remisión</h2>
                        <p className="text-xs text-muted-foreground">Sustento de traslado de mercadería (Comprobante 06)</p>
                    </div>
                </div>
            }
        >
            <Head title="Crear Guía de Remisión" />

            <div className="min-h-screen bg-secondary/40 py-10">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    {errors.error && (
                        <div className="flex items-start gap-3 rounded-xl border border-destructive/40 bg-destructive/10 p-4 text-destructive">
                            <AlertTriangle className="mt-0.5 size-5 shrink-0" />
                            <span className="text-sm font-medium">{errors.error}</span>
                        </div>
                    )}

                    <form onSubmit={handleSubmit} className="space-y-6">
                        {/* 1. Cabecera y Vinculación Opcional con Factura */}
                        <Card className="gap-0 overflow-hidden border-border/60 py-0 shadow-sm">
                            <CardHeader className="gap-1 bg-primary px-6 py-4 text-primary-foreground">
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <FileText className="size-5 text-border" />
                                    Numeración y Factura Asociada
                                </CardTitle>
                                <CardDescription className="text-primary-foreground/80">
                                    Selecciona una factura para autocompletar o déjalo vacío para ingreso manual.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="p-6 space-y-5">
                                <div className="grid grid-cols-1 gap-5 md:grid-cols-5">
                                    <div className="space-y-2 md:col-span-2">
                                        <Label className="text-primary">Emisor</Label>
                                        <div className="relative">
                                            <UserRound className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-border" />
                                            <select
                                                className={selectClass}
                                                value={data.emisor_id}
                                                onChange={(e) => {
                                                    const emisorSel = emisores.find((em) => String(em.id) === e.target.value);
                                                    setData((prev) => ({
                                                        ...prev,
                                                        emisor_id: e.target.value,
                                                        establecimiento: emisorSel?.codigo_establecimiento || prev.establecimiento,
                                                        punto_emision: emisorSel?.punto_emision || prev.punto_emision,
                                                        dir_partida: emisorSel?.dir_matriz || prev.dir_partida,
                                                    }));
                                                }}
                                                required
                                            >
                                                {emisores.map((em) => (
                                                    <option key={em.id} value={em.id}>
                                                        {em.ruc} - {em.razon_social}
                                                    </option>
                                                ))}
                                            </select>
                                            <ChevronDown className="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-border" />
                                        </div>
                                    </div>

                                    <div className="space-y-2">
                                        <Label className="text-primary">Establecimiento</Label>
                                        <Input
                                            type="text"
                                            maxLength={3}
                                            className="text-primary font-mono text-center"
                                            value={data.establecimiento}
                                            onChange={(e) => setData('establecimiento', e.target.value)}
                                            required
                                        />
                                    </div>

                                    <div className="space-y-2">
                                        <Label className="text-primary">Punto Emisión</Label>
                                        <Input
                                            type="text"
                                            maxLength={3}
                                            className="text-primary font-mono text-center"
                                            value={data.punto_emision}
                                            onChange={(e) => setData('punto_emision', e.target.value)}
                                            required
                                        />
                                    </div>

                                    <div className="space-y-2">
                                        <Label className="text-primary">Secuencial</Label>
                                        <Input
                                            type="text"
                                            readOnly
                                            className="bg-secondary/40 text-primary font-mono text-center"
                                            value={data.secuencial}
                                        />
                                    </div>
                                </div>

                                <div className="rounded-xl border border-primary/20 bg-secondary/30 p-4">
                                    <Label className="mb-2 flex items-center gap-1.5 text-primary">
                                        <Sparkles className="size-4 text-primary" />
                                        Autocompletar desde Factura Emitida (Opcional)
                                    </Label>
                                    <div className="relative">
                                        <FileText className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-border" />
                                        <select
                                            className={selectClass}
                                            value={data.comprobante_id}
                                            onChange={handleSeleccionarComprobante}
                                        >
                                            <option value="">-- Traslado sin factura previa (Ingreso manual) --</option>
                                            {comprobantes.map((c) => (
                                                <option key={c.id} value={c.id}>
                                                    Factura {c.establecimiento}-{c.punto_emision}-{c.secuencial} — {c.cliente?.razon_social || ''} ({c.fecha_emision})
                                                </option>
                                            ))}
                                        </select>
                                        <ChevronDown className="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-border" />
                                    </div>
                                </div>
                            </CardContent>
                        </Card>

                        {/* 2. Datos del Transportista y Vehículo */}
                        <Card className="gap-0 overflow-hidden border-border/60 py-0 shadow-sm">
                            <CardHeader className="gap-1 bg-primary px-6 py-4 text-primary-foreground">
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <Truck className="size-5 text-border" />
                                    Transportista y Vigencia del Traslado
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="p-6 space-y-5">
                                <div className="grid grid-cols-1 gap-5 md:grid-cols-3">
                                    <div className="space-y-2">
                                        <Label className="text-primary">Tipo Identificación</Label>
                                        <div className="relative">
                                            <UserRound className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-border" />
                                            <select
                                                className={selectClass}
                                                value={data.tipo_identificacion_transportista}
                                                onChange={(e) => setData('tipo_identificacion_transportista', e.target.value)}
                                                required
                                            >
                                                <option value="04">RUC (13 dígitos)</option>
                                                <option value="05">Cédula (10 dígitos)</option>
                                                <option value="06">Pasaporte</option>
                                            </select>
                                            <ChevronDown className="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-border" />
                                        </div>
                                    </div>

                                    <div className="space-y-2">
                                        <div className="flex justify-between">
                                            <Label className="text-primary">Identificación Transportista</Label>
                                            {data.tipo_identificacion_transportista !== '06' && (
                                                <span className="font-mono text-xs text-muted-foreground">
                                                    {data.identificacion_transportista.length}/{maxLenId}
                                                </span>
                                            )}
                                        </div>
                                        <Input
                                            type="text"
                                            maxLength={maxLenId}
                                            className="text-primary font-mono"
                                            value={data.identificacion_transportista}
                                            onChange={(e) => setData('identificacion_transportista', e.target.value.trim())}
                                            placeholder="1712345678001"
                                            required
                                        />
                                        {errors.identificacion_transportista && (
                                            <span className="text-xs text-destructive">{errors.identificacion_transportista}</span>
                                        )}
                                    </div>

                                    <div className="space-y-2">
                                        <Label className="text-primary">Razón Social / Nombre Conductor</Label>
                                        <Input
                                            type="text"
                                            className="text-primary"
                                            value={data.razon_social_transportista}
                                            onChange={(e) => setData('razon_social_transportista', e.target.value)}
                                            placeholder="Nombre o Empresa de Transporte"
                                            required
                                        />
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 gap-5 md:grid-cols-3">
                                    <div className="space-y-2">
                                        <Label className="text-primary">Placa del Vehículo</Label>
                                        <Input
                                            type="text"
                                            maxLength={8}
                                            className="text-primary font-mono uppercase"
                                            value={data.placa}
                                            onChange={(e) => setData('placa', e.target.value.toUpperCase().replace(/\s+/g, ''))}
                                            placeholder="ABC-1234"
                                            required
                                        />
                                        {errors.placa && <span className="text-xs text-destructive">{errors.placa}</span>}
                                    </div>

                                    <div className="space-y-2">
                                        <Label className="text-primary">Fecha Inicio Traslado</Label>
                                        <div className="relative">
                                            <CalendarDays className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-border" />
                                            <Input
                                                type="date"
                                                className="pl-9 text-primary"
                                                value={data.fecha_inicio_transporte}
                                                onChange={(e) => {
                                                    const nuevaInicio = e.target.value;
                                                    setData((prev) => ({
                                                        ...prev,
                                                        fecha_inicio_transporte: nuevaInicio,
                                                        fecha_fin_transporte: prev.fecha_fin_transporte < nuevaInicio ? nuevaInicio : prev.fecha_fin_transporte,
                                                    }));
                                                }}
                                                required
                                            />
                                        </div>
                                    </div>

                                    <div className="space-y-2">
                                        <Label className="text-primary">Fecha Fin Traslado</Label>
                                        <div className="relative">
                                            <CalendarDays className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-border" />
                                            <Input
                                                type="date"
                                                min={data.fecha_inicio_transporte}
                                                className="pl-9 text-primary"
                                                value={data.fecha_fin_transporte}
                                                onChange={(e) => setData('fecha_fin_transporte', e.target.value)}
                                                required
                                            />
                                        </div>
                                    </div>
                                </div>

                                <div className="space-y-2">
                                    <Label className="text-primary">Dirección de Partida</Label>
                                    <div className="relative">
                                        <MapPin className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-border" />
                                        <Input
                                            type="text"
                                            className="pl-9 text-primary"
                                            value={data.dir_partida}
                                            onChange={(e) => setData('dir_partida', e.target.value)}
                                            placeholder="Bodega / Punto de origen"
                                            required
                                        />
                                    </div>
                                </div>
                            </CardContent>
                        </Card>

                        {/* 3. Destinatario y Ruta */}
                        <Card className="gap-0 overflow-hidden border-border/60 py-0 shadow-sm">
                            <CardHeader className="gap-1 bg-primary px-6 py-4 text-primary-foreground">
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <MapPin className="size-5 text-border" />
                                    Destinatario y Ruta de Entrega
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="p-6 space-y-5">
                                <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                                    <div className="space-y-2">
                                        <Label className="text-primary">Destinatario / Cliente</Label>
                                        <div className="relative">
                                            <UserRound className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-border" />
                                            <select
                                                className={selectClass}
                                                value={data.cliente_id}
                                                onChange={(e) => {
                                                    const cli = clientes.find((c) => String(c.id) === e.target.value);
                                                    setData((prev) => ({
                                                        ...prev,
                                                        cliente_id: e.target.value,
                                                        dir_destinatario: cli?.direccion || prev.dir_destinatario,
                                                    }));
                                                }}
                                                required
                                            >
                                                <option value="">-- Seleccione un Destinatario --</option>
                                                {clientes.map((c) => (
                                                    <option key={c.id} value={c.id}>
                                                        {c.identificacion} - {c.razon_social}
                                                    </option>
                                                ))}
                                            </select>
                                            <ChevronDown className="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-border" />
                                        </div>
                                        {errors.cliente_id && <span className="text-xs text-destructive">{errors.cliente_id}</span>}
                                    </div>

                                    <div className="space-y-2">
                                        <Label className="text-primary">Dirección de Destino</Label>
                                        <Input
                                            type="text"
                                            className="text-primary"
                                            value={data.dir_destinatario}
                                            onChange={(e) => setData('dir_destinatario', e.target.value)}
                                            placeholder="Dirección exacta de entrega"
                                            required
                                        />
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 gap-5 md:grid-cols-4">
                                    <div className="space-y-2 md:col-span-2">
                                        <Label className="text-primary">Motivo del Traslado</Label>
                                        <Input
                                            type="text"
                                            className="text-primary"
                                            value={data.motivo_traslado}
                                            onChange={(e) => setData('motivo_traslado', e.target.value)}
                                            required
                                        />
                                    </div>

                                    <div className="space-y-2">
                                        <Label className="text-primary">N° Doc. Sustento</Label>
                                        <Input
                                            type="text"
                                            className="text-primary font-mono"
                                            value={data.num_doc_sustento}
                                            onChange={(e) => setData('num_doc_sustento', e.target.value)}
                                            placeholder="001-001-000000001"
                                        />
                                    </div>

                                    <div className="space-y-2">
                                        <Label className="text-primary">Fecha Sustento</Label>
                                        <Input
                                            type="date"
                                            className="text-primary"
                                            value={data.fecha_emision_doc_sustento}
                                            onChange={(e) => setData('fecha_emision_doc_sustento', e.target.value)}
                                        />
                                    </div>
                                </div>

                                <div className="space-y-2">
                                    <Label className="text-primary">Ruta (Opcional)</Label>
                                    <div className="relative">
                                        <Route className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-border" />
                                        <Input
                                            type="text"
                                            className="pl-9 text-primary"
                                            value={data.ruta}
                                            onChange={(e) => setData('ruta', e.target.value)}
                                            placeholder="Ej: Pedro Carbo - Nobol - Guayaquil"
                                        />
                                    </div>
                                </div>
                            </CardContent>
                        </Card>

                        {/* 4. Detalle de Ítems Trasladados */}
                        <Card className="gap-0 overflow-hidden border-border/60 py-0 shadow-sm">
                            <CardHeader className="gap-1 bg-primary px-6 py-4 text-primary-foreground">
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <Package className="size-5 text-border" />
                                    Detalle de Bienes Transportados ({data.detalles.length})
                                </CardTitle>
                            </CardHeader>

                            <Table>
                                <TableHeader className="bg-primary/90 [&_tr]:border-0">
                                    <TableRow className="border-0 hover:bg-transparent">
                                        <Th className="w-40">Cód. Interno</Th>
                                        <Th className="w-40">Cód. Auxiliar</Th>
                                        <Th>Descripción del Artículo</Th>
                                        <Th className="w-32">Cantidad</Th>
                                        <Th className="w-16"></Th>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {data.detalles.map((det, index) => (
                                        <TableRow key={index} className="border-secondary">
                                            <TableCell className="p-2">
                                                <Input
                                                    type="text"
                                                    className={`${cellInput} font-mono`}
                                                    value={det.codigo_interno}
                                                    onChange={(e) => handleDetalleChange(index, 'codigo_interno', e.target.value)}
                                                    required
                                                />
                                            </TableCell>
                                            <TableCell className="p-2">
                                                <Input
                                                    type="text"
                                                    className={`${cellInput} font-mono`}
                                                    value={det.codigo_adicional}
                                                    onChange={(e) => handleDetalleChange(index, 'codigo_adicional', e.target.value)}
                                                />
                                            </TableCell>
                                            <TableCell className="p-2">
                                                <Input
                                                    type="text"
                                                    className={cellInput}
                                                    value={det.descripcion}
                                                    onChange={(e) => handleDetalleChange(index, 'descripcion', e.target.value)}
                                                    required
                                                />
                                            </TableCell>
                                            <TableCell className="p-2">
                                                <Input
                                                    type="number"
                                                    step="0.000001"
                                                    min="0.000001"
                                                    className={cellInput}
                                                    value={det.cantidad}
                                                    onChange={(e) => handleDetalleChange(index, 'cantidad', e.target.value)}
                                                    required
                                                />
                                            </TableCell>
                                            <TableCell className="p-2 text-center">
                                                {data.detalles.length > 1 && (
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon"
                                                        onClick={() => handleRemoveDetalle(index)}
                                                        className="text-destructive hover:bg-destructive/10"
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </Button>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>

                            <div className="border-t border-secondary p-4">
                                <Button
                                    type="button"
                                    onClick={handleAddDetalle}
                                    variant="secondary"
                                    size="sm"
                                    className="border border-border text-primary hover:bg-border/40"
                                >
                                    <Plus className="size-4" />
                                    Agregar Artículo
                                </Button>
                            </div>
                        </Card>

                        <div className="flex justify-end gap-3">
                            <Button type="button" variant="outline" onClick={() => window.history.back()} size="lg">
                                Cancelar
                            </Button>
                            <Button type="submit" disabled={processing} size="lg">
                                {processing ? <Loader2 className="size-5 animate-spin" /> : <FileCheck2 className="size-5" />}
                                {processing ? 'Firmando y encolando...' : 'Emitir Guía de Remisión'}
                            </Button>
                        </div>
                    </form>
                </div>
            </div>

        </AuthenticatedLayout>
    );
}
