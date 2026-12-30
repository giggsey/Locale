<?php

declare(strict_types=1);

namespace Giggsey\Locale\Build\Commands;

use Giggsey\Locale\Build\DataBuilder;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;
use RuntimeException;

class BuildCommand extends Command
{
    private const GIT_URL = 'https://github.com/unicode-org/cldr-json.git';
    private const GIT_PATH = 'cldr-json';

    protected function configure()
    {
        $this
            ->setName('Build')
            ->setDescription('Build CLDR data files');
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $io = new SymfonyStyle($input, $output);
        $fs = new Filesystem();

        // Don't depend on the directory that the command is run from
        $rootDir = dirname(__DIR__, 3) . '/';
        $gitPath = $rootDir . self::GIT_PATH;
        $outputDir = $rootDir . 'data/';

        $versionContent = (string) file_get_contents($rootDir . 'CLDR-VERSION.txt');
        $lines = explode("\n", $versionContent);
        $version = '';
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line !== '' && !str_starts_with($line, '#')) {
                $version = $line;
                break;
            }
        }
        if ($version === '') {
            throw new RuntimeException('Could not determine CLDR version from CLDR-VERSION.txt');
        }
        $io->info(sprintf('Building CLDR data for version: %s', $version));

        // Git pull
        $io->section('Updating CLDR repository');
        if (!$fs->exists($gitPath)) {
            $io->writeln(sprintf('Cloning repository: %s', self::GIT_URL));
            $process = new Process(['git', 'clone', self::GIT_URL, $gitPath]);
            $process->mustRun(function ($type, $buffer) use ($io) {
                $io->write($buffer);
            });
        }

        $io->writeln('Fetching all branches');
        $process = new Process(['git', 'fetch', '--all'], $gitPath);
        $process->mustRun(function ($type, $buffer) use ($io) {
            $io->write($buffer);
        });

        $io->writeln(sprintf('Checking out version: %s', $version));
        $process = new Process(['git', 'checkout', $version], $gitPath);
        $process->mustRun(function ($type, $buffer) use ($io) {
            $io->write($buffer);
        });
        $io->success('CLDR repository updated.');

        $inputDir = $gitPath . '/cldr-json/cldr-localenames-full/main/';
        $aliasFile = $gitPath . '/cldr-json/cldr-core/supplemental/aliases.json';
        foreach ([$inputDir, $aliasFile] as $path) {
            if (!$fs->exists($path)) {
                throw new RuntimeException(sprintf('Unable to find CLDR data: %s', $path));
            }
        }

        // Only clean up the data directory once the new CLDR data is ready
        $io->section('Cleaning up data directory');
        if ($fs->exists($outputDir)) {
            $fs->remove($outputDir);
        }
        $fs->mkdir($outputDir);
        $io->success('Data directory cleaned.');

        $io->section('Generating CLDR data');
        $generateData = new DataBuilder();
        $generateData->generate(
            $version,
            $inputDir,
            $aliasFile,
            $outputDir,
            $output
        );
        $io->success('CLDR data generated successfully.');

        return Command::SUCCESS;
    }
}
