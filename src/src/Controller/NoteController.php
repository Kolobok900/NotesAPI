<?php

namespace App\Controller;

use DateTime;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\NoteRepository;
use App\Entity\Note;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use OpenApi\Attributes as OA;
use Nelmio\ApiDocBundle\Attribute\Model;

final class NoteController extends AbstractController
{
    #[Route('/api/notes', name: 'get_notes', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Возвращает все заметки',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: new Model(type: Note::class, groups: ['full']))
        )
    )]
    #[OA\Parameter(
        name: 'search',
        in: 'query',
        description: 'Поле нужно для поиска заметок по заголовку или содержанию',
        schema: new OA\Schema(type: 'string')
    )]
    #[OA\Parameter(
        name: 'sort',
        in: 'query',
        description: 'Поле нужно для сортировки по ID, заголовку или по дате создания',
        schema: new OA\Schema(type: 'string')
    )]
    #[OA\Parameter(
        name: 'order',
        in: 'query',
        description: 'Поле нужно для сортировки заметок по возрастанию или убыванию',
        schema: new OA\Schema(type: 'string')
    )]
    public function findAllNotes(NoteRepository $noteRepository, Request $request): Response
    {
        $search = $request->query->get('search');
        $sort = $request->query->get('sort');
        $order = $request->query->get('order');

        $order = strtolower($order) === 'desc' ? 'DESC' : 'ASC';

        $allowedSort = ['createdAt', 'title', 'id'];
        if (!in_array($sort, $allowedSort)) {
            $sort = 'id';
        }

        $qb = $noteRepository->createQueryBuilder('n');
        if ($search !== null && $search !== '') {
            $qb->andWhere('n.title LIKE :search OR n.content LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }
        $qb->orderBy('n.' . $sort, $order);

        $notes = $qb->getQuery()
            ->getResult();

        return $this->json($notes, Response::HTTP_OK);
    }

    #[Route('/api/notes/{id}', name: 'get_note_byID', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Заметка с указанным ID найдена',
        content: new OA\JsonContent(
            ref: new Model(type: Note::class, groups: ['full']),
        )
    )]
    #[OA\Response(
        response: 404,
        description: 'Заметка с указанным ID не найдена',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'error', type: 'string')
            ]
        )
    )]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        description: 'Поле для поиска заметки по ID',
        schema: new OA\Schema(type: 'integer')
    )]
    public function findNoteById(int $id, NoteRepository $noteRepository): Response
    {
        $note = $noteRepository->find($id);
        if (!$note) {
            return $this->json(['error' => 'Заметка не найдена'], Response::HTTP_NOT_FOUND);
        }
        return $this->json($note, Response::HTTP_OK);
    }

    #[Route('/api/notes', name: 'add_note', methods: ['POST'])]
    #[OA\RequestBody(
        description: 'Данные для создания заметки',
        required: true,
        content: new OA\JsonContent(
            required: ['title', 'content'],
            properties: [
                new OA\Property(
                    property: 'title',
                    type: 'string',
                    description: 'Заголовок заметки'
                ),
                new OA\Property(
                    property: 'content',
                    type: 'string',
                    description: 'Содержание заметки'
                )
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: 'Заметка успешно создана',
        content: new OA\JsonContent(
            ref: new Model(type: Note::class, groups: ['full']),
        )
    )]
    #[OA\Response(
        response: 400,
        description: 'Ошибка валидации',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: 'error',
                    type: 'string',
                )
            ]
        )
    )]
    public function addNote(Request $request, EntityManagerInterface $em, ValidatorInterface $validator): Response
    {
        $data = json_decode($request->getContent(), true);

        $note = new Note();
        $note->setTitle($data['title']);
        $note->setContent($data['content']);
        $note->setCreatedAt(new DateTime('now', new \DateTimeZone('Europe/Moscow')));

        $errors = $validator->validate($note);
        if (count($errors) > 0) {
            return $this->json((string) $errors, Response::HTTP_BAD_REQUEST);
        }

        $em->persist($note);
        $em->flush();

        return $this->json($note, Response::HTTP_CREATED);
    }

    #[Route('/api/notes/{id}', name: 'update_note', methods: ['PUT'])]
    #[OA\RequestBody(
        description: 'Данные для обновления заметки',
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: 'title',
                    type: 'string',
                    description: 'Новый заголовок заметки'
                ),
                new OA\Property(
                    property: 'content',
                    type: 'string',
                    description: 'Новое содержание заметки'
                )
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: 'Заметка успешно обновлена',
        content: new OA\JsonContent(
            ref: new Model(type: Note::class, groups: ['full'])
        )
    )]
    #[OA\Response(
        response: 400,
        description: 'Ошибка валидации',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: 'error',
                    type: 'string'
                )
            ]
        )
    )]
    #[OA\Response(
        response: 404,
        description: 'Заметка с этим ID не найдена',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'error', type: 'string')
            ]
        )
    )]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        description: 'ID заметки для обновления',
        required: true,
        schema: new OA\Schema(type: 'integer')
    )]
    public function updateNote(Note $note, Request $request, EntityManagerInterface $em, ValidatorInterface $validator): Response
    {
        $data = json_decode($request->getContent(), true);

        $note->setTitle($data['title']);
        $note->setContent($data['content']);

        $errors = $validator->validate($note);
        if (count($errors) > 0) {
            return $this->json((string) $errors, Response::HTTP_BAD_REQUEST);
        }

        $em->flush();
        return $this->json($note, Response::HTTP_OK);
    }

    #[Route('/api/notes/{id}', name: 'delete_note', methods: ['DELETE'])]
    #[OA\Response(
        response: 204,
        description: 'Заметка успешно удалена'
    )]
    #[OA\Response(
        response: 404,
        description: 'Заметка с этим ID не найдена',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'error', type: 'string')
            ]
        )
    )]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        description: 'ID заметки для удаления',
        required: true,
        schema: new OA\Schema(type: 'integer')
    )]
    public function deleteNote(Note $note, EntityManagerInterface $em): Response
    {
        $em->remove($note);
        $em->flush();
        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}
