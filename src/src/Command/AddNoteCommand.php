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
    name: 'app:add-note',
    description: 'Создать новую заметку',
)]
class AddNoteCommand extends Command
{
    public function __construct(private HttpClientInterface $url)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Создание новой заметки!');
        $title = $io->ask('Введите заголовок');
        $content = $io->ask('Введите содержание');

        $json = json_encode([
            'title' => $title,
            'content' => $content
        ]);
        $response = $this->url->request('POST', 'http://localhost:8000/api/notes', [
            'body' => $json
        ]);

        if ($response->getStatusCode() === 201) {
            $io->success('Заметка успешно создана!');
            return Command::SUCCESS;
        } else {
            $data = $response->toArray();
            $io->error('Ошибка:' . $data['errors']);
            return Command::FAILURE;
        }
    }
}
