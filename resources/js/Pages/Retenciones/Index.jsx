import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';
import { Button } from '@/Components/ui/button';
import { Badge } from '@/Components/ui/badge';
import { Card } from '@/Components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/Components/ui/table';
import { Plus } from 'lucide-react';

export default function Index({ auth, retenciones }) {
    return (
        <AuthenticatedLayout
            user={auth.user}
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold text-primary">Retenciones</h2>
                    <Button asChild>
                        <Link href={route('retenciones.create')}>
                            <Plus className="size-4" />
                            Nueva Retención
                        </Link>
                    </Button>
                </div>
            }
        >
            <Head title="Retenciones" />

            <div className="mx-auto max-w-7xl py-10 sm:px-6 lg:px-8">
                <Card className="overflow-hidden py-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Secuencial</TableHead>
                                <TableHead>Sujeto retenido</TableHead>
                                <TableHead>Fecha</TableHead>
                                <TableHead>Retenido</TableHead>
                                <TableHead>Estado SRI</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {retenciones.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={5} className="py-10 text-center">
                                        No hay retenciones registradas
                                    </TableCell>
                                </TableRow>
                            )}
                            {retenciones.data.map((r) => (
                                <TableRow key={r.id}>
                                    <TableCell className="font-mono">
                                        {r.establecimiento}-{r.punto_emision}-{r.secuencial}
                                    </TableCell>
                                    <TableCell>{r.cliente?.razon_social ?? 'Autorretención'}</TableCell>
                                    <TableCell>{String(r.fecha_emision).slice(0, 10)}</TableCell>
                                    <TableCell>${Number(r.importe_total).toFixed(2)}</TableCell>
                                    <TableCell>
                                        <Badge variant="outline">{r.estado_sri}</Badge>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </Card>

                <div className="mt-4 flex justify-end gap-2">
                    {retenciones.prev_page_url && (
                        <Button asChild variant="outline">
                            <Link href={retenciones.prev_page_url}>Anterior</Link>
                        </Button>
                    )}
                    {retenciones.next_page_url && (
                        <Button asChild variant="outline">
                            <Link href={retenciones.next_page_url}>Siguiente</Link>
                        </Button>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
