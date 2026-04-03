<?php

declare(strict_types=1);

namespace App\Command;

use App\Dashboard\Application\Command\SeedDashboardCommand;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(name: 'app:seed-dashboard', description: 'Triggers the massive data seed process')]
class SeedCommand extends Command
{
    public function __construct(private readonly MessageBusInterface $bus)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('Dispatching SeedDashboardCommand for 110,000 records...');
        
        $this->bus->dispatch(new SeedDashboardCommand());
        
        $output->writeln('<info>Command dispatched to Async queue!</info>');
        $output->writeln('Run <comment>php bin/console messenger:consume async</comment> to process the background jobs.');

        return Command::SUCCESS;
    }
}
