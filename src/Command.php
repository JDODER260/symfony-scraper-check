<?php

declare(strict_types=1);

namespace ScraperCheck\Symfony;

use ScraperCheck\Cli;
use ScraperCheck\ScraperCheck;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command as Base;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('scraper-check', 'The scraper check: its address lists, who was asked, and what is kept about an address')]
final class Command extends Base
{
    public function __construct(private readonly ScraperCheck $check)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('what', InputArgument::REQUIRED, 'update-lists, explain, report or kept-about')
            ->addArgument('about', InputArgument::OPTIONAL, 'an address, or for report: how many days', '')
            ->addOption('name', null, InputOption::VALUE_REQUIRED, "for explain: the browser's name (User-Agent) it used", '')
            ->addOption('delete', null, InputOption::VALUE_NONE, 'for kept-about: delete it all');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return Cli::run(
            $this->check, $input->getArgument('what'), $input->getArgument('about'), $input->getOption('name'), $input->getOption('delete'),
            static fn (string $text) => $output->writeln($text, OutputInterface::OUTPUT_RAW)
        );
    }
}
