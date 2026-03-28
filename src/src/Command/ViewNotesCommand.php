<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Helper\Table;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AsCommand(
    name: 'app:view-notes',
    description: 'Просмотр или поиск заметок',
)]
class ViewNotesCommand extends Command
{
    public function __construct(private HttpClientInterface $url)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('type', InputArgument::REQUIRED, 'Просмотр всех заметок или по ID')
            ->addOption('search', null, InputOption::VALUE_OPTIONAL, 'Поиск заметок по названию и содержанию')
            ->addOption('order', null, InputOption::VALUE_OPTIONAL, 'Сортировка по ID, Дате создания или Названию')
            ->addOption('sort', null, InputOption::VALUE_OPTIONAL, 'Сортировка по возрастанию(ASC) или по убыванию(DESC)')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $type = $input->getArgument('type');
        $search = $input->getOption('search');
        $order = $input->getOption('order');
        $sort = $input->getOption('sort');

        $table = new Table($output);
        $table->setHeaders(['ID', 'Заголовок', 'Дата создания', 'Содержание']);

        if (is_numeric($type)) {
            $response = $this->url->request('GET', 'http://localhost:8000/api/notes/' . $type);

            $data = [];
            $data = $response->toArray();

            $table->addRow($data);
        } else {
            $response = $this->url->request('GET', 'http://localhost:8000/api/notes', [
                'query' => [
                    'search' => $search,
                    'order' => $order,
                    'sort' => $sort
                ]
            ]);
            $data = [];
            $data = $response->toArray();

            $table->addRows($data);
        }

        $table->render();

        return Command::SUCCESS;
    }
}
