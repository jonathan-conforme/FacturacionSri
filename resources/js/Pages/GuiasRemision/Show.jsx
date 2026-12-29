import React, { useState, useEffect } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

import { Button } from '@/Components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/Components/ui/card';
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
    ArrowLeft,
    CheckCircle2,
    Loader2,
    MapPin,
    Package,
    RotateCcw,
    Truck,
} from 'lucide-react';

export default function Show({ auth, guia }) {
    const [processing, setProcessing] = useState(false);
    const [intentos, setIntentos] = useState(0);

    const enProceso = ['EN_COLA', 'RECIBIDA'].includes(guia.estado_sri);

    useEffect(() => {
        if (!enProceso || intentos >= 12) return;

        const interval = setInterval(() => {
            if (document.hidden) return;
            setIntentos((prev) => prev + 1);
            router.reload({ only: ['guia'], preserveState: true, preserveScroll: true });
        }, 5000);

        return () => clearInterval(interval);
    }, [enProceso, intentos]);

    const handleReintentarSri = () => {
        setProcessing(true);
        setIntentos(0);
        router.post(
            route('guias.procesarSri', guia.id),
            {},
            { onFinish: () => setProcessing(false) }
        );
    };

    // Parsear mensajes JSON del SRI para mostrarlos limpios
    const mensajesLista = (() => {
        if (!guia.mensajes_sri) return [];
        try {
            const parsed = JSON.parse(guia.mensajes_sri);
            return Array.isArray(parsed) ? parsed : [String(parsed)];
        } catch {
            return [guia.mensajes_sri];
        }
    })();

    const puedeReintentar = ['DEVUELTA', 'NO AUTORIZADO', 'ERROR', 'CREADO'].includes(guia.estado_sri);

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex items-center justify-between">
                    <div className="flex items-center gap-3">
                        <span className="grid size-10 place-items-center rounded-xl bg-secondary text-primary">
                            <Truck className="size-5" />
                        </span>
                        <h2 className="text-xl font-semibold leading-tight text-primary">
                            Guía N° {guia.establecimiento}-{guia.punto_emision}-{guia.secuencial}
                        </h2>
                    </div>
                    <Button asChild variant="outline">
                        <Link href={route('guias.index')}>
                            <ArrowLeft className="size-4" /> Volver al listado
                        </Link>
                    </Button>
                </div>
            }
        >
            <Head title={`Guía ${guia.establecimiento}-${guia.punto_emision}-${guia.secuencial}`} />

            <div className="min-h-screen bg-secondary/40 py-10">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    {/* Barra Estado y Acción */}
                    <Card className="gap-0 border-border/60 py-0 shadow-sm">
                        <CardContent className="flex flex-col gap-4 p-6 sm:flex-row sm:items-center sm:justify-between">
                            <div className="space-y-1">
                                <div className="flex items-center gap-2">
                                    <span className="text-sm font-medium text-gray-500">Estado SRI:</span>
                                    <span
                                        className={`inline-flex items-center gap-1.5 rounded-full px-3 py-0.5 text-xs font-semibold ${
                                            guia.estado_sri === 'AUTORIZADO'
                                                ? 'bg-emerald-100 text-emerald-800'
                                                : enProceso
                                                ? 'bg-amber-100 text-amber-800'
                                                : 'bg-red-100 text-red-800'
                                        }`}
                                    >
                                        {guia.estado_sri === 'AUTORIZADO' && <CheckCircle2 className="size-3.5" />}
                                        {enProceso && <Loader2 className="size-3.5 animate-spin" />}
                                        {puedeReintentar && <AlertTriangle className="size-3.5" />}
                                        {guia.estado_sri}
                                    </span>
                                </div>
                                <p className="font-mono text-xs text-gray-500">
                                    Clave de Acceso: {guia.clave_acceso || 'Pendiente'}
                                </p>
                            </div>

                            {puedeReintentar && (
                                <Button onClick={handleReintentarSri} disabled={processing} size="lg">
                                    {processing ? <Loader2 className="size-4 animate-spin" /> : <RotateCcw className="size-4" />}
                                    {processing ? 'Encolando...' : 'Reintentar Envío SRI'}
                                </Button>
                            )}
                        </CardContent>
                    </Card>

                    {/* Alertas legibles del SRI */}
                    {mensajesLista.length > 0 && guia.estado_sri !== 'AUTORIZADO' && (
                        <div className="rounded-xl border border-destructive/40 bg-destructive/10 p-4 text-destructive space-y-1">
                            <p className="flex items-center gap-2 text-sm font-semibold">
                                <AlertTriangle className="size-4" /> Observaciones del SRI:
                            </p>
                            <ul className="list-disc pl-5 text-xs space-y-1">
                                {mensajesLista.map((msg, i) => (
                                    <li key={i}>{msg}</li>
                                ))}
                            </ul>
                        </div>
                    )}

                    {/* Ficha de Transporte y Destino */}
                    <div className="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <Card className="gap-0 overflow-hidden border-border/60 py-0 shadow-sm">
                            <CardHeader className="gap-1 bg-primary px-6 py-4 text-primary-foreground">
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <Truck className="size-5 text-border" />
                                    Transportista
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="p-6 space-y-2 text-sm">
                                <div><span className="text-gray-500">Razón Social:</span> <strong className="text-primary">{guia.razon_social_transportista}</strong></div>
                                <div><span className="text-gray-500">Identificación:</span> <span className="font-mono">{guia.identificacion_transportista}</span></div>
                                <div><span className="text-gray-500">Placa Vehículo:</span> <span className="font-mono font-bold uppercase">{guia.placa}</span></div>
                                <div><span className="text-gray-500">Periodo Traslado:</span> {guia.fecha_inicio_transporte} al {guia.fecha_fin_transporte}</div>
                                <div><span className="text-gray-500">Punto Partida:</span> {guia.dir_partida}</div>
                            </CardContent>
                        </Card>

                        <Card className="gap-0 overflow-hidden border-border/60 py-0 shadow-sm">
                            <CardHeader className="gap-1 bg-primary px-6 py-4 text-primary-foreground">
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <MapPin className="size-5 text-border" />
                                    Destinatario y Sustento
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="p-6 space-y-2 text-sm">
                                <div><span className="text-gray-500">Cliente Destino:</span> <strong className="text-primary">{guia.cliente?.razon_social}</strong></div>
                                <div><span className="text-gray-500">RUC/Cédula:</span> <span className="font-mono">{guia.cliente?.identificacion}</span></div>
                                <div><span className="text-gray-500">Dirección Entrega:</span> {guia.dir_destinatario}</div>
                                <div><span className="text-gray-500">Motivo Traslado:</span> {guia.motivo_traslado}</div>
                                <div><span className="text-gray-500">Doc. Sustento:</span> <span className="font-mono">{guia.num_doc_sustento || 'N/A'}</span></div>
                            </CardContent>
                        </Card>
                    </div>

                    {/* Tabla de Artículos */}
                    <Card className="gap-0 overflow-hidden border-border/60 py-0 shadow-sm">
                        <CardHeader className="gap-1 bg-primary px-6 py-4 text-primary-foreground">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Package className="size-5 text-border" />
                                Artículos Trasladados
                            </CardTitle>
                        </CardHeader>
                        <Table>
                            <TableHeader className="bg-primary/90 [&_tr]:border-0">
                                <TableRow className="border-0 hover:bg-transparent">
                                    <TableHead className="h-11 px-3 text-xs font-semibold uppercase text-primary-foreground w-44">Código</TableHead>
                                    <TableHead className="h-11 px-3 text-xs font-semibold uppercase text-primary-foreground">Descripción</TableHead>
                                    <TableHead className="h-11 px-3 text-xs font-semibold uppercase text-primary-foreground text-right w-36">Cantidad</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {guia.detalles?.map((det) => (
                                    <TableRow key={det.id} className="border-secondary">
                                        <TableCell className="p-3 font-mono text-sm">{det.codigo_interno}</TableCell>
                                        <TableCell className="p-3 text-sm">{det.descripcion}</TableCell>
                                        <TableCell className="p-3 text-sm text-right font-bold tabular-nums">{det.cantidad}</TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </Card>
                </div>
            </div>

        </AuthenticatedLayout>
    );
}
