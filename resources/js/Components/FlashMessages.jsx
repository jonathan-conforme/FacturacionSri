import { useEffect, useRef } from 'react';
import { usePage } from '@inertiajs/react';
import Swal from 'sweetalert2';

export default function FlashMessages() {
    const { flash } = usePage().props;
    const ultimoMensajeRef = useRef(null);

    useEffect(() => {
        const tipo = flash?.error
            ? 'error'
            : flash?.warning
              ? 'warning'
              : flash?.info
                ? 'info'
                : flash?.success
                  ? 'success'
                  : null;

        const texto = tipo ? flash[tipo] : null;

        if (!texto) {
            ultimoMensajeRef.current = null;
            return;
        }

        const huella = `${tipo}:${texto}`;
        if (ultimoMensajeRef.current === huella) return;
        ultimoMensajeRef.current = huella;

        // Avisos informativos / de cola salen como Toast discreto (no tapan la tabla)
        if (tipo === 'info') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'info',
                title: texto,
                showConfirmButton: false,
                timer: 3500,
                timerProgressBar: true,
            });
            return;
        }

        // Éxito, advertencia o error
        Swal.fire({
            icon: tipo,
            title: tipo === 'success' ? '¡Éxito!' : tipo === 'warning' ? 'Atención' : 'Error',
            text: texto,
            confirmButtonText: 'OK',
            confirmButtonColor: '#1b4332',
        });
    }, [flash]);

    return null;
}
