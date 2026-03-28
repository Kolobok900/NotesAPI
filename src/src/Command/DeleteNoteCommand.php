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
    name: 'app:delete-note',
    description: 'Удалить заметку',
)]
class DeleteNoteCommand extends Command
{
    public function __construct(private HttpClientInterface $url)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('id', InputArgument::REQUIRED, 'Выберете заметку для удаления по ID')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $id = $input->getArgument('id');

        $response = $this->url->request('DELETE', 'http://localhost:8000/api/notes/' . $id);

        if ($response->getStatusCode() === 204) {
            $io->success('Заметка успешно удалена!');
            return Command::SUCCESS;
        } else {
            $io->error('Ошибка при удалении');
            return Command::FAILURE;
        }
    }
}
