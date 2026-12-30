<?php

use Bjuppa\EloquentStateMachine\Statechart\MermaidFormatter;
use Bjuppa\EloquentStateMachine\Statechart\StatechartExtractor;
use Bjuppa\EloquentStateMachine\Statechart\TableFormatter;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\OrderStateMachine;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\ConsoleSectionOutput;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Keeps standard output and error output apart, as a terminal does.
 */
class SplitOutput extends BufferedOutput implements ConsoleOutputInterface
{
    public BufferedOutput $error;

    public function getErrorOutput(): OutputInterface
    {
        return $this->error ??= new BufferedOutput;
    }

    public function setErrorOutput(OutputInterface $error): void
    {
        //
    }

    public function section(): ConsoleSectionOutput
    {
        throw new LogicException;
    }
}

/**
 * @return array{int, string, string} Exit code, output and error output
 */
function runChart(array $arguments = []): array
{
    $output = new SplitOutput;
    $code = Artisan::call('state-machine:chart', ['root' => OrderStateMachine::class, ...$arguments], $output);

    return [$code, $output->fetch(), $output->getErrorOutput()->fetch()];
}

/**
 * Remove whitespace, since the console wraps long lines.
 */
function squash(string $text): string
{
    return preg_replace('/\s+/', '', $text);
}

beforeEach(function () {
    $chart = (new StatechartExtractor)->extract(OrderStateMachine::class);
    $this->mermaid = (new MermaidFormatter)->format($chart);
    $this->table = (new TableFormatter)->format($chart);
    $this->markdown = "```mermaid\n".$this->mermaid."```\n\n".$this->table;

    $this->directory = sys_get_temp_dir().'/statechart-'.bin2hex(random_bytes(8));
    $this->file = $this->directory.'/deeply/nested/order.md';

    // Mutation testing makes the command write to a relative path, so keep that out of the project.
    $this->previousDirectory = getcwd();
    File::makeDirectory($this->directory);
    chdir($this->directory);
});

afterEach(function () {
    chdir($this->previousDirectory);
    File::deleteDirectory($this->directory);
});

it('prints the chart, and what is missing from it as errors', function () {
    [$code, $output, $errors] = runChart();

    expect($code)->toBe(0)
        ->and($output)->toBe($this->markdown)
        ->and($errors)->toStartWith('Not in chart: ')
        ->toContain('Working::handle() line 53: "to" state "$event->to" can\'t be determined'."\n");
});

it('prints the chart in the chosen format', function () {
    expect(runChart(['--format' => 'markdown'])[1])->toBe($this->markdown)
        ->and(runChart(['--format' => 'mermaid'])[1])->toBe($this->mermaid)
        ->and(runChart(['--format' => 'table'])[1])->toBe($this->table);
});

it('accepts / as namespace separator', function () {
    expect(runChart(['root' => str_replace('\\', '/', OrderStateMachine::class)])[1])->toBe($this->markdown);
});

it('rejects invalid arguments', function (array $arguments, string $message) {
    [$code, $output] = runChart($arguments);

    expect($code)->toBe(2)->and(squash($output))->toContain(squash($message));
})->with([
    'format' => [['--format' => 'png'], 'Unknown format "png": use markdown, mermaid or table'],
    'root' => [['root' => Order::class], Order::class.' is not a '],
    'check without output' => [['--check' => true], '--check needs an --output file to compare to'],
]);

it('writes the chart to a file, creating its directory', function () {
    [$code, $output] = runChart(['--output' => $this->file]);

    expect($code)->toBe(0)
        ->and(squash($output))->toEndWith(squash('Statechart written to '.$this->file.'.'))
        ->and(file_get_contents($this->file))->toBe($this->markdown);

    file_put_contents($this->file, 'outdated');

    expect(runChart(['--output' => $this->file])[0])->toBe(0)
        ->and(file_get_contents($this->file))->toBe($this->markdown);
});

it('fails when the file can\'t be written', function () {
    File::makeDirectory($this->file, recursive: true);

    [$code, $output] = runChart(['--output' => $this->file]);

    expect($code)->toBe(1)->and(squash($output))->toContain(squash('Could not write to '.$this->file));
});

it('checks that a file is up to date, without writing to it', function () {
    $check = ['--output' => $this->file, '--check' => true];

    [$code, $output] = runChart($check);
    expect($code)->toBe(1)
        ->and(squash($output))->toContain(squash($this->file.' is not up to date: run this command without --check'))
        ->and(file_exists($this->file))->toBeFalse();

    runChart(['--output' => $this->file]);
    [$code, $output] = runChart($check);
    expect($code)->toBe(0)->and(squash($output))->toContain(squash($this->file.' is up to date'));

    file_put_contents($this->file, 'outdated');
    expect(runChart($check)[0])->toBe(1)
        ->and(file_get_contents($this->file))->toBe('outdated');
});
