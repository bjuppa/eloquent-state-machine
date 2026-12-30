<?php

namespace Bjuppa\EloquentStateMachine\Console;

use Bjuppa\EloquentStateMachine\Statechart\MermaidFormatter;
use Bjuppa\EloquentStateMachine\Statechart\Statechart;
use Bjuppa\EloquentStateMachine\Statechart\StatechartExtractor;
use Bjuppa\EloquentStateMachine\Statechart\TableFormatter;
use Illuminate\Console\Command;
use InvalidArgumentException;
use PhpParser\ParserFactory;
use Symfony\Component\Console\Output\OutputInterface;

class StatechartCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'state-machine:chart
        {root : Class name of the root state, with \ or / as separator}
        {--format=markdown : markdown (diagram and table), mermaid (diagram only) or table}
        {--output= : File to write the chart to, instead of printing it}
        {--check : Fail if the output file is not up to date, without writing to it}';

    /**
     * @var string
     */
    protected $description = 'Generate a statechart from the code of a state machine';

    public function handle(StatechartExtractor $extractor): int
    {
        // @pest-mutate-ignore
        if (! class_exists(ParserFactory::class)) {
            $this->components->error('Reading state machines requires a package: composer require --dev nikic/php-parser');

            return self::FAILURE;
        }

        $output = $this->string($this->option('output'));

        if ($this->option('check') && $output === '') {
            $this->components->error('--check needs an --output file to compare to');

            return self::INVALID;
        }

        try {
            $chart = $extractor->extract(str_replace('/', '\\', $this->string($this->argument('root'))));
            $text = $this->format($chart, $this->string($this->option('format')));
        } catch (InvalidArgumentException $e) {
            $this->components->error($e->getMessage());

            return self::INVALID;
        }

        // Warnings go to stderr, so they don't end up in a chart piped to a file.
        foreach ($chart->warnings as $warning) {
            $this->output->getErrorStyle()->writeln('Not in chart: '.$warning, OutputInterface::OUTPUT_RAW);
        }

        if ($output === '') {
            $this->output->write($text, false, OutputInterface::OUTPUT_RAW);

            return self::SUCCESS;
        }

        if ($this->option('check')) {
            return $this->check($output, $text);
        }

        return $this->write($output, $text);
    }

    private function format(Statechart $chart, string $format): string
    {
        $mermaid = (new MermaidFormatter)->format($chart);
        $table = (new TableFormatter)->format($chart);

        return match ($format) {
            'markdown' => "```mermaid\n".$mermaid."```\n\n".$table,
            'mermaid' => $mermaid,
            'table' => $table,
            default => throw new InvalidArgumentException('Unknown format "'.$format.'": use markdown, mermaid or table'),
        };
    }

    private function check(string $file, string $text): int
    {
        if (is_file($file) && file_get_contents($file) === $text) {
            $this->components->info($file.' is up to date');

            return self::SUCCESS;
        }

        $this->components->error($file.' is not up to date: run this command without --check');

        return self::FAILURE;
    }

    private function write(string $file, string $text): int
    {
        if (! is_dir(dirname($file))) {
            mkdir(dirname($file), recursive: true);
        }

        if (@file_put_contents($file, $text) === false) {
            $this->components->error('Could not write to '.$file);

            return self::FAILURE;
        }

        $this->components->info('Statechart written to '.$file);

        return self::SUCCESS;
    }

    private function string(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
