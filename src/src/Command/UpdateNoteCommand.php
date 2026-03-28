<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AsCommand(
    name: 'app:update-note',
    description: 'Обновить заметку',
)]
class UpdateNoteCommand extends Command
{
    public function __construct(private HttpClientInterface $url)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('id', InputArgument::REQUIRED, 'Выберете заметку для изменения по ID')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $id = $input->getArgument('id');

        $title = $io->ask('Введите новый заголовок для заметки');
        $content = $io->ask("Введите новое содержание заметки");

        $json = json_encode([
            'title' => $title,
            'content' => $content
        ]);

        $response = $this->url->request('PUT', 'http://localhost:8000/api/notes/' . $id, [
            'body' => $json
        ]);

        if ($response->getStatusCode() === 200) {
            $io->success('Заметка успешно обновлена!');
            return Command::SUCCESS;
        } else {
            $data = $response->toArray();
            $io->error('Ошибка:' . $data['errors']);
            return Command::FAILURE;
        }
    }
}
