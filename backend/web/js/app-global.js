$(document).ready(function() {
    // Escuchar clics en botones de "Volver" con confirmación
    $(document).on('click', '.btn-back-confirm', function(e) {
        var url = $(this).attr('href');
        
        // Solo preguntar si la URL no es "#"
        if (url && url !== '#' && !url.startsWith('javascript:')) {
            e.preventDefault();
            Swal.fire({
                title: '¿Desea salir del formulario?',
                html: "Los cambios que no haya guardado se perderán. <br> (Se borrará lo escrito)",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3b82f6',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Sí, salir',
                cancelButtonText: 'No, continuar',
                allowOutsideClick: false,
                allowEscapeKey: false,
                customClass: {
                    container: 'no-select'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Marcar salida confirmada para evitar que scripts vuelvan a guardar
                    window.exitingForm = true;
                    
                    // Limpiar borradores (Iterar hacia atrás para no saltar índices)
                    const matches = ['draft_modal_data_', 'draft_compra_', 'draft_open_modal'];
                    for (var i = localStorage.length - 1; i >= 0; i--) {
                        var key = localStorage.key(i);
                        if (key && matches.some(m => key.startsWith(m))) {
                            localStorage.removeItem(key);
                        }
                    }
                    
                    // Asegurar limpieza antes de redirigir
                    setTimeout(() => { window.location.href = url; }, 50);
                }
            });
        }
    });

    // Prevenir que se vuelva a guardar en el último milisegundo al salir
    window.onpagehide = function() {
        if (window.exitingForm) {
            const matches = ['draft_modal_data_', 'draft_compra_', 'draft_open_modal'];
            for (var i = localStorage.length - 1; i >= 0; i--) {
                var key = localStorage.key(i);
                if (key && matches.some(m => key.startsWith(m))) {
                    localStorage.removeItem(key);
                }
            }
        }
    };

    // Interceptar clics de descarga con Save File Picker (File System Access API)
    $(document).on('click', '.trigger-save-picker', function(e) {
        e.preventDefault();
        const url = $(this).attr('href');
        const suggestedName = $(this).attr('data-name') || 'documento';
        const mimeType = $(this).attr('data-mime') || 'application/pdf';
        descargarConSavePicker(url, suggestedName, mimeType);
    });
});

/**
 * Descarga un archivo forzando el diálogo de "Guardar como" nativo usando File System Access API
 * si el navegador lo soporta, o recurre a la descarga clásica.
 * 
 * @param {string} url - URL para descargar el archivo.
 * @param {string} suggestedName - Nombre sugerido del archivo.
 * @param {string} mimeType - Tipo MIME del archivo.
 */
async function descargarConSavePicker(url, suggestedName, mimeType) {
    let acceptTypes = {};
    if (mimeType === 'application/pdf') {
        acceptTypes['application/pdf'] = ['.pdf'];
    } else if (mimeType === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') {
        acceptTypes['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'] = ['.xlsx'];
    }

    // 1. Verificar soporte de File System Access API
    if ('showSaveFilePicker' in window) {
        let fileHandle = null;
        try {
            // Mostrar ventana nativa para seleccionar destino.
            fileHandle = await window.showSaveFilePicker({
                suggestedName: suggestedName,
                types: [{
                    description: mimeType === 'application/pdf' ? 'Documento PDF' : 'Hoja de Cálculo Excel',
                    accept: acceptTypes
                }]
            });
        } catch (err) {
            if (err.name === 'AbortError') {
                // El usuario canceló la selección de archivo, no hacemos nada
                return;
            }
            console.warn('showSaveFilePicker error o cancelado:', err);
        }

        // Si tenemos el fileHandle, procedemos a realizar la descarga y escritura
        if (fileHandle) {
            // Mostrar loader de SweetAlert2
            Swal.fire({
                title: 'Generando archivo...',
                html: 'Preparando el documento para su descarga. Por favor, espere.',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            try {
                const response = await fetch(url);
                if (!response.ok) throw new Error('Error en la respuesta del servidor');
                const blob = await response.blob();

                // Escribir en el archivo local
                const writable = await fileHandle.createWritable();
                await writable.write(blob);
                await writable.close();

                // Cerrar loader con mensaje de éxito temporal
                Swal.fire({
                    icon: 'success',
                    title: '¡Descargado!',
                    text: 'El archivo se guardó correctamente.',
                    timer: 2000,
                    showConfirmButton: false
                });
            } catch (err) {
                console.error('Error al descargar/escribir archivo:', err);
                Swal.fire({
                    icon: 'error',
                    title: 'Error de descarga',
                    text: 'No se pudo guardar el archivo directamente. Intentando descarga tradicional...',
                    confirmButtonText: 'Aceptar'
                }).then(() => {
                    descargaTradicional(url, suggestedName);
                });
            }
            return;
        }
    }

    // Fallback: Descarga estándar para navegadores sin showSaveFilePicker (Firefox, Safari, etc.)
    descargaTradicional(url, suggestedName);
}

function descargaTradicional(url, suggestedName) {
    const link = document.createElement('a');
    link.href = url;
    link.download = suggestedName;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
