import React, { useState, useEffect } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { Button } from '@/Components/ui/button';
import { Badge } from '@/Components/ui/badge';
import { Card } from '@/Components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/table';

import {
    AlertCircle,
    CalendarDays,
    CheckCircle2,
    Clock,
    Eye,
    FileText,
    Inbox,
    Loader2,
    Plus,
    RefreshCw,
    RotateCcw,
    Truck,
    UserRound,
} from 'lucide-react';

const Th = ({ icon: Icon, children, center = false }) => (
    <TableHead className="h-12 px-4 text-xs font-semibold uppercase tracking-wider text-primary-foreground">
        <span className={`inline-flex items-center gap-2 ${center ? 'w-full justify-center' : ''}`}>
            <Icon className="size-4 text-border" />
            {children}
        </span>
    </TableHead>
);

const ActionTooltip = ({ label, children }) => (
    <div className="group/tip relative inline-flex">
        {children}
        <span
            role="tooltip"
            className="pointer-events-none absolute bottom-full right-0 z-30 mb-2 hidden whitespace-nowrap rounded-md bg-slate-900 px-2.5 py-1 text-[11px] font-medium text-white shadow-md group-hover/tip:block"
        >
            {label}
            <span className="absolute -bottom-1 right-3 size-2 rotate-45 bg-slate-900" />
        </span>
    </div>
);

export default function Index({ auth, guias }) {
    const [loadingId, setLoadingId] = useState(null);
    const [intentosPolling, setIntentosPolling] = useState(0);
    const MAX_INTENTOS = 12;

    const hayPendientes = guias.data.some((g) =>
        ['EN_COLA', 'CREADO', 'RECIBIDA'].includes(g.estado_sri)
    );

    useEffect(() => {
        if (!hayPendientes) setIntentosPolling(0);
    }, [hayPendientes]);

    useEffect(() => {
        if (!hayPendientes || intentosPolling >= MAX_INTENTOS) return;

        const interval = setInterval(() => {
            if (document.hidden) return;
            setIntentosPolling((prev) => prev + 1);
            router.reload({ only: ['guias'], preserveState: true, preserveScroll: true });
        }, 5000);

        return () => clearInterval(interval);
    }, [hayPendientes, intentosPolling]);

    const handleReintentarSri = (id) => {
        setLoadingId(id);
        setIntentosPolling(0);
        router.post(
            route('guias.procesarSri', id),
            {},
            { onFinish: () => setLoadingId(null) }
        );
    };

    const getEstadoBadge = (estadoSri) => {
        switch (estadoSri) {
            case 'AUTORIZADO':
                return (
                    <Badge variant="outline" className="gap-1.5 rounded-full border-emerald-600/30 bg-emerald-50 text-emerald-700 px-2.5 py-1 text-xs font-semibold">
                        <CheckCircle2 className="size-3.5" /> AUTORIZADO
                    </Badge>
                );
            case 'EN_COLA':
            case 'RECIBIDA':
                return (
                    <Badge variant="outline" className="gap-1.5 rounded-full border-amber-500/40 bg-amber-50 text-amber-700 px-2.5 py-1 text-xs font-semibold">
                        <Loader2 className="size-3.5 animate-spin" /> {estadoSri}
                    </Badge>
                );
            case 'DEVUELTA':
            case 'NO AUTORIZADO':
            case 'NO_AUTORIZADO':
            case 'ERROR':
                return (
                    <Badge variant="outline" className="gap-1.5 rounded-full border-destructive/40 bg-destructive/10 text-destructive px-2.5 py-1 text-xs font-semibold">
                        <AlertCircle className="size-3.5" /> {estadoSri}
                    </Badge>
                );
            default:
                return (
                    <Badge variant="outline" className="gap-1.5 rounded-full border-border bg-secondary text-primary px-2.5 py-1 text-xs font-semibold">
                        <Clock className="size-3.5" /> {estadoSri || 'CREADO'}
                    </Badge>
                );
        }
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex items-center justify-between">
                    <div className="flex items-center gap-3">
                        <span className="grid size-10 place-items-center rounded-xl bg-secondary text-primary">
                            <Truck className="size-5" />
                        </span>
                        <h2 className="text-xl font-semibold text-primary">Guías de Remisión</h2>
                    </div>
                    <div className="flex items-center gap-2">
                        {hayPendientes && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => {
                                    setIntentosPolling(0);
                                    router.reload({ only: ['guias'], preserveState: true, preserveScroll: true });
                                }}
                                className="gap-2 text-primary"
                            >
                                <RefreshCw className={`size-4 ${intentosPolling < MAX_INTENTOS ? 'animate-spin' : ''}`} />
                                {intentosPolling >= MAX_INTENTOS ? 'Consultar estado' : 'Sincronizando...'}
                            </Button>
                        )}
                        <Button asChild>
                            <Link href={route('guias.create')}>
                                <Plus className="size-4" />
                                Nueva Guía
                            </Link>
                        </Button>
                    </div>
                </div>
            }
        >
            <Head title="Guías de Remisión" />

            <div className="min-h-screen bg-secondary/40 py-10">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <Card className="gap-0 overflow-hidden border-border/60 py-0 shadow-sm">
                        <Table>
                            <TableHeader className="bg-primary [&_tr]:border-0">
                                <TableRow className="border-0 hover:bg-primary">
                                    <Th icon={FileText}>Secuencial</Th>
                                    <Th icon={Truck}>Transportista / Placa</Th>
                                    <Th icon={UserRound}>Destinatario</Th>
                                    <Th icon={CalendarDays}>Fecha Traslado</Th>
                                    <Th icon={CheckCircle2}>Estado SRI</Th>
                                    <Th icon={Clock} center>Acciones</Th>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {guias.data.length === 0 && (
                                    <TableRow className="hover:bg-transparent">
                                        <TableCell colSpan={6} className="py-14 text-center">
                                            <span className="mx-auto grid size-14 place-items-center rounded-2xl bg-secondary text-primary">
                                                <Inbox className="size-7" />
                                            </span>
                                            <p className="mt-4 font-semibold text-primary">No hay guías de remisión registradas</p>
                                        </TableCell>
                                    </TableRow>
                                )}

                                {guias.data.map((g) => {
                                    const puedeReintentar = ['DEVUELTA', 'NO AUTORIZADO', 'NO_AUTORIZADO', 'ERROR', 'CREADO'].includes(g.estado_sri);
                                    const estaEncolando = loadingId === g.id;

                                    return (
                                        <TableRow key={g.id} className="border-secondary">
                                            <TableCell className="px-4 py-3 font-mono font-medium text-primary">
                                                {g.establecimiento}-{g.punto_emision}-{g.secuencial}
                                            </TableCell>
                                            <TableCell className="px-4 py-3 text-primary">
                                                <div>{g.razon_social_transportista}</div>
                                                <span className="font-mono text-xs font-bold text-muted-foreground">
                                                    PLACA: {g.placa}
                                                </span>
                                            </TableCell>
                                            <TableCell className="px-4 py-3 text-primary">
                                                {g.cliente?.razon_social || 'N/A'}
                                            </TableCell>
                                            <TableCell className="px-4 py-3 text-xs text-primary">
                                                {g.fecha_inicio_transporte} ➔ {g.fecha_fin_transporte}
                                            </TableCell>
                                            <TableCell className="px-4 py-3">
                                                {getEstadoBadge(g.estado_sri)}
                                            </TableCell>
                                            <TableCell className="px-4 py-3 text-center">
                                                <div className="inline-flex items-center justify-center gap-1.5">
                                                    <ActionTooltip label="Ver detalle de guía">
                                                        <Button
                                                            asChild
                                                            size="icon"
                                                            variant="outline"
                                                            className="size-8 border-border/80 bg-white text-primary hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700"
                                                        >
                                                            <Link
                                                                href={route('guias.show', g.id)}
                                                                aria-label="Ver detalle de guía"
                                                            >
                                                                <Eye className="size-4" />
                                                            </Link>
                                                        </Button>
                                                    </ActionTooltip>

                                                    {puedeReintentar && (
                                                        <ActionTooltip label={estaEncolando ? 'Encolando...' : 'Reintentar envío SRI'}>
                                                            <Button
                                                                type="button"
                                                                size="icon"
                                                                variant="outline"
                                                                aria-label="Reintentar envío SRI"
                                                                onClick={() => handleReintentarSri(g.id)}
                                                                disabled={estaEncolando}
                                                                className="size-8 border-amber-500/40 bg-amber-50/60 text-amber-700 hover:bg-amber-100 hover:text-amber-800"
                                                            >
                                                                {estaEncolando ? (
                                                                    <Loader2 className="size-4 animate-spin" />
                                                                ) : (
                                                                    <RotateCcw className="size-4" />
                                                                )}
                                                            </Button>
                                                        </ActionTooltip>
                                                    )}
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    );
                                })}
                            </TableBody>
                        </Table>
                    </Card>
                </div>
            </div>

        </AuthenticatedLayout>
    );
}
