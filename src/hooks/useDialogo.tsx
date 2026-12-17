import { useRef } from "react";
export function useDialogo(
    inTrash: boolean,
    handleClickEliminarOPapelera: () => void
) {

    const dialogoEliminarRef = useRef<HTMLDialogElement>(null);

    const handleClickEliminar = () => {
        if (inTrash) {
            dialogoEliminarRef.current?.showModal();
            return;
        }

        handleClickEliminarOPapelera();
    };

    const handleClickConfirmarEliminar = () => {
        handleClickEliminarOPapelera();
        dialogoEliminarRef.current?.close();
    };

    const handleClickCancelarEliminar = () => {
        dialogoEliminarRef.current?.close();
    };


    return {
        dialogoEliminarRef,
        handleClickEliminar,
        handleClickConfirmarEliminar,
        handleClickCancelarEliminar
    }
}