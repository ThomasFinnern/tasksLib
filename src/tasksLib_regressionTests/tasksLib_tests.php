<?php

/**
 * Regression tests for tasksLib. Call: php tasksLib_tests.php
 * Exit code 0: all tests successful
 */

use Finnern\tasksLib\src\tasksLib\options;
use Finnern\tasksLib\src\tasksLib\tasks;

require_once __DIR__ . '/../autoload/autoload.php';

$errors = 0;
$count  = 0;

function check(string $title, mixed $expected, mixed $found): void
{
    global $errors, $count;

    $count++;
    if ($expected !== $found)
    {
        $errors++;
        print ("!!! Error: " . $title . PHP_EOL);
        print ("   Expected: " . json_encode($expected) . PHP_EOL);
        print ("   Found:    " . json_encode($found) . PHP_EOL);
    }
}

function optionPairs(options $options): array
{
    return array_map(fn($option) => [$option->name, $option->value], $options->options);
}

// the library prints progress messages
function silent(callable $function): mixed
{
    ob_start();
    try
    {
        return $function();
    }
    finally
    {
        ob_end_clean();
    }
}

//--- options in one line ---------------------------------

$optionLines = [
    '/a /b /c'                 => [['a', ''], ['b', ''], ['c', '']],
    '/a=1 /b=2'                => [['a', '1'], ['b', '2']],
    '/a="x y" /b="z"'          => [['a', 'x y'], ['b', 'z']],
    '/a="x y" /b /c=3'         => [['a', 'x y'], ['b', ''], ['c', '3']],
    '/a /b=2'                  => [['a', ''], ['b', '2']],
    '/a /b="x y"'              => [['a', ''], ['b', 'x y']],
    '/a /b /c="x y" /d=4'      => [['a', ''], ['b', ''], ['c', 'x y'], ['d', '4']],
    "/a=1 /b /c='x y'"         => [['a', '1'], ['b', ''], ['c', 'x y']],
    '/a="" /b=2'               => [['a', ''], ['b', '2']],
    '/a= /b="x y"'             => [['a', ''], ['b', 'x y']],
    '/p=\'"k": "a = b"\' /b=2' => [['p', '"k": "a = b"'], ['b', '2']],
    '/u="http://h/x?a=1" /f'   => [['u', 'http://h/x?a=1'], ['f', '']],
];

foreach ($optionLines as $line => $expected)
{
    $options = silent(fn() => (new options())->extractOptionsFromString($line));
    check('options ' . $line, $expected, optionPairs($options));
}

//--- flag options ---------------------------------

$flagLines = [
    '/f=true'    => true,
    '/f="true"'  => true,
    '/f=TRUE'    => true,
    '/f=true;'   => true,
    '/f=1'       => true,
    '/f'         => true,
    '/f=false'   => false,
    '/f="false"' => false,
    '/f=False'   => false,
    '/f=false;'  => false,
    '/f=0'       => false,
];

foreach ($flagLines as $line => $expected)
{
    $options = silent(fn() => (new options())->extractOptionsFromString($line));
    check('flag ' . $line, $expected, $options->options[0]->toBool());
}

//--- tasks from string, assignTasks ---------------------------------

$tasks = silent(fn() => (new tasks())->extractTasksFromString('task:first'));
$added = silent(fn() => (new tasks())->extractTasksFromString('task:a /x=1 task:b /y="2 3"'));
$tasks->assignTasks($added);
check('assignTasks', ['first', 'a', 'b'], array_map(fn($task) => $task->name, $tasks->tasks));
check('assignTasks options', [['y', '2 3']], optionPairs($tasks->tasks[2]->options));

//--- task files: number of options per task ---------------------------------

foreach (['tasks_allInOneLine' => 1, 'tasks_onePerLine' => 6, 'tasks_optionPerLine' => 6] as $name => $taskCount)
{
    $fileTasks = silent(fn() => (new tasks())->extractTasksFromFile(__DIR__ . '/tasksMultiple/' . $name . '.tsk'));
    check($name, array_fill(0, $taskCount, 5), array_map(fn($task) => $task->options->count(), $fileTasks->tasks));
}

print (($count - $errors) . ' of ' . $count . ' tests successful' . PHP_EOL);

exit($errors > 0 ? 1 : 0);
