<?php

namespace App\Controller;

use App\Entity\Tarea;
use App\Entity\User;
use App\Enum\Prioridad;
use App\Repository\TareaRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class TareaController extends AbstractController
{
    #[Route('api/tareas/creador/{id}', name: 'api_tareas_por_creador', methods: ['GET'])]
    public function getTaskByUserId(int $id, TareaRepository $tareaRepository): JsonResponse
    {

        $usuario = $this->getUser();

        if (!$usuario instanceof User || $usuario->getId() !== $id) {
            return $this->json(['success' => false, 'error' => 'No autorizado'], 403);
        }

        $tareas = $tareaRepository->findPorCreador($id);


        return $this->json([
            'success' => true,
            'tareas' => array_map(static fn(Tarea $tarea): array => [
                'id' => $tarea->getId(),
                'titulo' => $tarea->getTitulo(),
                'completada' => $tarea->isCompletada(),
                'prioridad' => $tarea->getPrioridad()?->value,
                'fechaVencimiento' => $tarea->getFechaVencimiento()?->format('Y-m-d'),
                'inTrash' => $tarea->isInTrash(),
            ], $tareas),
        ]);
    }

    #[Route('/api/tareas/creador/{id}/aniadir', name: 'api_tareas_aniadir', methods: ['POST'])]
    public function aniadirTarea(int $id, Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        $usuario = $this->getUser();

        if (!$usuario instanceof User || $usuario->getId() !== $id) {
            return $this->json(['success' => false, 'error' => 'No autorizado'], 403);
        }

        $datos = $request->toArray();

        $titulo = trim((string) ($datos['titulo'] ?? ''));

        if (!$titulo) {
            return $this->json(['success' => false, 'error' => 'El título es obligatorio'], 400);
        }

        if (mb_strlen($titulo, 'UTF-8') > 128) {
            return $this->json(['success' => false, 'error' => 'El título es demasiado largo'], 400);
        }

        $prioridad = Prioridad::tryFrom((int) ($datos['prioridad'] ?? 0));

        if (!$prioridad) {
            return $this->json(['success' => false, 'error' => 'La prioridad debe ser 1, 2 o 3'], 400);
        }

        $fechaVencimiento = null;
        $fechaTexto = $datos['fechaVencimiento'] ?? null;

        if ($fechaTexto !== null && $fechaTexto !== '') {
            $fecha = \DateTime::createFromFormat('!Y-m-d', (string) $fechaTexto);
            $errores = \DateTime::getLastErrors();

            if ($fecha === false || ($errores !== false && ($errores['warning_count'] > 0 || $errores['error_count'] > 0))) {
                return $this->json(['success' => false, 'error' => 'La fecha debe tener formato Y-m-d'], 400);
            }

            $fechaVencimiento = $fecha;
        }

        $tarea = new Tarea();
        $tarea->setTitulo($titulo);
        $tarea->setCompletada(false);
        $tarea->setPrioridad($prioridad);
        $tarea->setFechaVencimiento($fechaVencimiento);
        $tarea->setInTrash(false);

        $usuario->addTarea($tarea);

        $entityManager->persist($tarea);
        $entityManager->flush();

        return $this->json([
            'success' => true,
            'tarea' => [
                'id' => $tarea->getId(),
                'titulo' => $tarea->getTitulo(),
                'completada' => $tarea->isCompletada(),
                'prioridad' => $tarea->getPrioridad()?->value,
                'fechaVencimiento' => $tarea->getFechaVencimiento()?->format('Y-m-d'),
                'inTrash' => $tarea->isInTrash(),
            ],
        ], 201);
    }


    #[Route('/api/tareas/creador/{id_usuario}/modificar/tarea/{id_tarea}', name: 'api_tareas_modificar', methods: ['POST'])]
    public function modificarTarea(
        int $id_usuario,
        int $id_tarea,
        Request $request,
        TareaRepository $tareaRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {

        $usuario = $this->getUser();

        if (!$usuario instanceof User || $usuario->getId() !== $id_usuario) {
            return $this->json(['success' => false, 'error' => 'No autorizado'], 403);
        }

        $datos = $request->toArray();

        if (!$usuario instanceof User) {
            return $this->json(['success' => false, 'error' => 'No autorizado'], 401);
        }

        $tarea = $tareaRepository->findOneBy(['id' => $id_tarea]);

        if (!$tarea || $tarea->getCreador()?->getId() !== $usuario->getId()) {
            return $this->json(['success' => false, 'error' => 'Tarea no encontrada'], 404);
        }

        $titulo = trim($datos["nuevoTitulo"]);

        if (!$titulo) {
            return $this->json(['success' => false, 'error' => 'El título es obligatorio'], 400);
        }

        if (mb_strlen($titulo, 'UTF-8') > 128) {
            return $this->json(['success' => false, 'error' => 'El título es demasiado largo'], 400);
        }

        $tarea->setTitulo($titulo);

        $nuevaPrioridad = $datos["nuevaPrioridad"] ?? null;

        if (!$nuevaPrioridad) {
            return $this->json(['success' => false, 'error' => 'No se puede introducir una prioridad nula'], 400);
        }

        $tarea->setPrioridad(Prioridad::from($nuevaPrioridad));

        $fechaTexto = $datos['nuevaFechaVencimiento'] ?? null;
        $fechaVencimiento = null;

        if ($fechaTexto !== null) {
            $fecha = \DateTime::createFromFormat('!Y-m-d', (string) $fechaTexto);
            $errores = \DateTime::getLastErrors();

            if ($fecha === false || ($errores !== false && ($errores['warning_count'] > 0 || $errores['error_count'] > 0))) {
                return $this->json(['success' => false, 'error' => 'La fecha debe tener formato Y-m-d'], 400);
            }

            $fechaVencimiento = $fecha;
        }

        $tarea->setFechaVencimiento($fechaVencimiento);

        $entityManager->flush();

        return $this->json([
            'success' => true,
            'tarea' => [
                'id' => $tarea->getId(),
                'titulo' => $tarea->getTitulo(),
                'completada' => $tarea->isCompletada(),
                'prioridad' => $tarea->getPrioridad()?->value,
                'fechaVencimiento' => $tarea->getFechaVencimiento()?->format('Y-m-d'),
                'inTrash' => $tarea->isInTrash(),
            ],
        ]);
    }

    #[Route('/api/tareas/creador/{id_usuario}/modificar/tarea/completada/{id_tarea}', name: 'api_tareas_modificar_completar', methods: ['POST'])]
    public function modificarTareaCompletada(
        int $id_usuario,
        int $id_tarea,
        Request $request,
        TareaRepository $tareaRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {

        $usuario = $this->getUser();

        if (!$usuario instanceof User || $usuario->getId() !== $id_usuario) {
            return $this->json(['success' => false, 'error' => 'No autorizado'], 403);
        }

        $datos = $request->toArray();

        if (!$usuario instanceof User) {
            return $this->json(['success' => false, 'error' => 'No autorizado'], 401);
        }

        $tarea = $tareaRepository->findOneBy(['id' => $id_tarea]);

        if (!$tarea || $tarea->getCreador()?->getId() !== $usuario->getId()) {
            return $this->json(['success' => false, 'error' => 'Tarea no encontrada'], 404);
        }

        $nuevo_estado = $datos["completada"];

        if ($nuevo_estado === null) {
            return $this->json(['success' => false, 'error' => 'El nuevo estado no puede ser nulo'], 400);
        }

        $tarea->setCompletada($nuevo_estado);


        $entityManager->flush();

        return $this->json([
            'success' => true,
            'tarea' => [
                'id' => $tarea->getId(),
                'titulo' => $tarea->getTitulo(),
                'completada' => $tarea->isCompletada(),
                'prioridad' => $tarea->getPrioridad()?->value,
                'fechaVencimiento' => $tarea->getFechaVencimiento()?->format('Y-m-d'),
                'inTrash' => $tarea->isInTrash(),
            ],
        ]);
    }

    #[Route('/api/tareas/creador/{id_usuario}/alternar/tarea/papelera/{id_tarea}', name: 'api_tareas_alternar_papelera', methods: ['POST'])]
    public function alternarTareaEnPapelera(
        int $id_usuario,
        int $id_tarea,
        TareaRepository $tareaRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {

        $usuario = $this->getUser();

        if (!$usuario instanceof User || $usuario->getId() !== $id_usuario) {
            return $this->json(['success' => false, 'error' => 'No autorizado'], 403);
        }


        $tarea = $tareaRepository->findOneBy(['id' => $id_tarea]);

        if (!$tarea || $tarea->getCreador()?->getId() !== $usuario->getId()) {
            return $this->json(['success' => false, 'error' => 'Tarea no encontrada'], 404);
        }

        $nuevo_estado = !$tarea->isInTrash();

        if ($nuevo_estado === null) {
            return $this->json(['success' => false, 'error' => 'El nuevo estado no puede ser nulo'], 400);
        }

        $tarea->setInTrash($nuevo_estado);


        $entityManager->flush();

        return $this->json([
            'success' => true,

        ]);
    }


    #[Route('/api/tareas/creador/{id_usuario}/eliminar/tarea/{id_tarea}', name: 'api_eliminar_tarea', methods: ['POST'])]
    public function eliminarTarea(
        int $id_usuario,
        int $id_tarea,
        TareaRepository $tareaRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {

        $usuario = $this->getUser();

        if (!$usuario instanceof User || $usuario->getId() !== $id_usuario) {
            return $this->json(['success' => false, 'error' => 'No autorizado'], 403);
        }


        $tarea = $tareaRepository->findOneBy(['id' => $id_tarea]);

        if (!$tarea || $tarea->getCreador()?->getId() !== $usuario->getId()) {
            return $this->json(['success' => false, 'error' => 'Tarea no encontrada'], 404);
        }

        if (!$tarea->isInTrash()) {
            return $this->json(['success' => false, 'error' => 'La tarea debe estar en la papelera antes de ser eliminada definitivamente'], 405);
        }


        $entityManager->remove($tarea);
        $entityManager->flush();

        return $this->json([
            'success' => true,
        ]);
    }
}
