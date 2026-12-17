import { useEffect, useState } from "react";
import type { tarea } from "../types/tarea";
import type { PrioridadId } from "../types/prioridades";
import { useCurrentUser } from "./useCurrentUser";
import { endpoint } from "../dashboard/constantes/endpoint";



export function useTareas(): {
  tareas: tarea[],
  aniadirTarea: (titulo: string, prioridad: PrioridadId, fechaVencimiento: string | null) => void,
  alternarTareaEnPapelera: (id: number) => void,
  eliminarTarea: (id: number) => void,
  modificarTarea: (id: number, titulo: string, nuevaPrioridad: PrioridadId, nuevaFechaVencimiento: string | null) => void,
  modificarTareaCompletada: (id: number, completada: boolean) => void,
} {

  const { usuario } = useCurrentUser()

  const [tareas, setTareas] = useState<tarea[]>([]);

  useEffect((() => {

    obtenerTareas();


  }), [usuario])

  const obtenerTareas = async () => {

    try {

      if (!usuario?.id) return;

      const respuesta = await fetch(`${endpoint}/api/tareas/creador/${usuario?.id}`, {
        method: "GET",
        credentials: "include"
      });

      const datos = await respuesta.json();

      // If response not "success", dont follow the next instructions
      if (!datos.success) {

        return;
      }


      const nuevasTareas: tarea[] = datos.tareas;

      setTareas(nuevasTareas);



    } catch (error) {
      console.error("Error al conectar con el servidor:", error);
    }

  }

  const aniadirTarea = async (titulo: string, prioridad: PrioridadId, fechaVencimiento: string | null) => {

    try {

      const respuesta = await fetch(`${endpoint}/api/tareas/creador/${usuario?.id}/aniadir`, {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json"
        },
        body: JSON.stringify({
          titulo,
          prioridad,
          fechaVencimiento
        })
      });

      const datos = await respuesta.json();

      // If response not "ok", dont follow the next instructions
      if (!datos.success) {
        return;
      }

      const nuevaTarea: tarea = {
        id: datos.tarea.id,
        titulo: datos.tarea.titulo,
        completada: datos.tarea.completada,
        prioridad: datos.tarea.prioridad,
        fechaVencimiento: datos.tarea.fechaVencimiento,
        inTrash: datos.tarea.inTrash
      }

      setTareas([...tareas, nuevaTarea]);

    } catch (error) {
      console.error("Error al conectar con el servidor:", error);
    }
  }

  const alternarTareaEnPapelera = async (id: number) => {

    try {


      const respuesta = await fetch(`${endpoint}/api/tareas/creador/${usuario?.id}/alternar/tarea/papelera/${id}`, {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json"
        }
      });

      const datos = await respuesta.json();

      // If response not "ok", dont follow the next instructions
      if (!datos.success) {
        return;
      }

    } catch (error) {
      console.error("Error al conectar con el servidor:", error);
    }

    obtenerTareas();



  }

  const eliminarTarea = ( async (id: number) => {

    try {


      const respuesta = await fetch(`${endpoint}/api/tareas/creador/${usuario?.id}/eliminar/tarea/${id}`, {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json"
        }
      });

      const datos = await respuesta.json();

      // If response not "ok", dont follow the next instructions
      if (!datos.success) {
        return;
      }

    } catch (error) {
      console.error("Error al conectar con el servidor:", error);
    }

    obtenerTareas();


  })

  const modificarTarea = async (id_tarea: number, nuevoTitulo: string, nuevaPrioridad: PrioridadId, nuevaFechaVencimiento: string | null) => {


    try {

      const nueva_tarea = {
        nuevoTitulo: nuevoTitulo,
        nuevaPrioridad: nuevaPrioridad,
        nuevaFechaVencimiento: nuevaFechaVencimiento
      }

      const respuesta = await fetch(`${endpoint}/api/tareas/creador/${usuario?.id}/modificar/tarea/${id_tarea}`, {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json"
        },
        body: JSON.stringify(nueva_tarea)
      });

      const datos = await respuesta.json();

      // If response not "ok", dont follow the next instructions
      if (!datos.success) {
        return;
      }

      const nuevaTarea: tarea = datos.tarea;


      setTareas([...tareas, nuevaTarea]);

    } catch (error) {
      console.error("Error al conectar con el servidor:", error);
    }

    obtenerTareas();

  };

  const modificarTareaCompletada = async (id: number, completada: boolean) => {



    try {


      const respuesta = await fetch(`${endpoint}/api/tareas/creador/${usuario?.id}/modificar/tarea/completada/${id}`, {
        method: "POST",
        credentials: "include",
        headers: {
          "Content-Type": "application/json"
        },
        body: JSON.stringify({
          completada
        })
      });

      const datos = await respuesta.json();

      // If response not "ok", dont follow the next instructions
      if (!datos.success) {
        return;
      }



    } catch (error) {
      console.error("Error al conectar con el servidor:", error);
    }

    obtenerTareas();


  };


  // The return of the variables and functions

  return { tareas, aniadirTarea, alternarTareaEnPapelera, eliminarTarea, modificarTarea, modificarTareaCompletada }
}