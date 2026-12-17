import type { RefObject } from "react";

type DialogoEliminarRefProps = {
    dialogoEliminarRef: RefObject<HTMLDialogElement | null>;
    handleClickConfirmarEliminar: () => void;
    handleClickCancelarEliminar: () => void;
};

export function DialogoEliminarRef({
    dialogoEliminarRef,
    handleClickConfirmarEliminar,
    handleClickCancelarEliminar,
}: DialogoEliminarRefProps) {
    return (
        <dialog ref={dialogoEliminarRef} className="dialogo-confirmacion">
            <div className="dialogo-confirmacion-contenido">
                <p className="dialogo-confirmacion-etiqueta">Papelera</p>
                <h3 className="dialogo-confirmacion-titulo">Eliminar tarea</h3>
                <p className="dialogo-confirmacion-texto">
                    Esta accion eliminara la tarea de forma permanente. ¿Seguro que quieres continuar?
                </p>
                <div className="editar-acciones dialogo-confirmacion-acciones">
                    <button type="button" onClick={handleClickCancelarEliminar}>
                        Cancelar
                    </button>
                    <button
                        type="button"
                        className="boton-tarea boton-eliminar dialogo-boton-confirmar-eliminar"
                        onClick={handleClickConfirmarEliminar}
                    >
                        Eliminar definitivamente
                    </button>
                </div>
            </div>
        </dialog>
    );
}
