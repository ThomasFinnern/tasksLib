# tasksLib

Command lines in a tasks file will be converted to objects [tasks]->[task]->[options]->option

Shared library of the projects apiByCurlHtml, buildExtension and maintainWebsite.

## Folders

* `src/tasksLib`: tasks, options, base class and interface for executable tasks
* `src/fileNamesLib`: lists of file names (used by `baseExecuteTasks`, uses `tasksLib` itself)
* `src/tasksLib_regressionTests`: test script and example `*.tsk` files
* `src/autoload`: autoloader for `Finnern\tasksLib\src\<folder>\<class>`

## Use in a project

The library is expected in a folder beside the project. Add to the `autoload.php` of the project (`src/autoload`):

```php
require_once __DIR__ . '/../../../tasksLib/src/autoload/autoload.php';
```

and use the classes

```php
use Finnern\tasksLib\src\tasksLib\tasks;
```

## General calling possibilities

### Forms of input

| Input | Example | Class, method |
|---|---|---|
| Single option | `/option2=xxx` | `option::extractOptionFromString()` |
| Multiple options in one line | `/option1 /option2=xxx /option3="01 test space"` | `options::extractOptionsFromString()` |
| One task with options | `task:task1 /option1 /option2=xxx` | `task::extractTaskFromString()` |
| Multiple tasks in one line | `task:task1 /option1 task:task2 /optionX` | `tasks::extractTasksFromString()` |
| Task file `*.tsk` | one or more tasks | `tasks::extractTasksFromFile()` |
| Option file `*.opt` | options without a task | `task::extractOptionsFromFile()` |

Options:

* `/name`, `/name=value` or `/name="value with spaces"`. `-name` is accepted instead of `/name`
* No spaces around `=`. A value without quotation marks ends at the next space
* Use single quotation marks if the value contains double ones: `/param='"lifetime": 30'`
* The order is kept, and an option can be used several times

### Task file `*.tsk`

```
// comment line
task:task1
/option1
/option2=xxx
/option3="01 test space"

// all in one line is possible too
task:task2 /optionX /optionY=yyy
```

* `task:` starts a new task at the begin of a line. The following options belong to it
* Empty lines and lines starting with `//` are ignored. A comment behind an option in the same line is **not** supported

An option file `*.opt` has the same format, just without the `task:` line.

```
options:fix

// fix will increase revision and reset build counter
/isBuildFix=true

// not active
// /isBuildRelease=true
```

The first line `options:fix` is just a name for the reader: it is ignored and can be left out. The options are added to the
options of a task, for example with `-o` on the command line.

### Try it on the command line

The scripts in `src/tasksLib` only show how the input is read, they do not execute a task. Start them in this folder.

PowerShell:

```powershell
php optionCmd.php  -o '/option2=xxx'
php optionsCmd.php -o '/option1 /option2=xxx /option3="01 test space"'
php taskCmd.php    -t 'task:task1 /option1 /option3="01 test space"'
php taskCmd.php    -t 'task:task1 /option1' -o ..\tasksLib_regressionTests\xTestOptionFile.opt
php tasksCmd.php   -t 'task:task1 /option1 task:task2 /optionX'
php tasksCmd.php   -f ..\tasksLib_regressionTests\tasksMultiple\tasks_onePerLine.tsk
```

In a `*.bat` file the inner quotation marks need a backslash:

```bat
php optionsCmd.php -o "/option1 /option2=xxx /option3=\"01 test space\""
```

Without arguments the scripts use the example values set in the code.

### Scripts in the projects

The scripts which execute the tasks (`curlApiTasksCmd.php`, `doFileTasksCmd.php`, `maintainWebCmd.php`) use:

| Argument | Input |
|---|---|
| `-f` | task file `*.tsk` |
| `-t` | one or more tasks in a line |
| `-c` | further task file, its tasks are added |
| `-o` | option file `*.opt`, added to the first task |
| `-a` | single option, added to the first task (only `curlApiTasksCmd.php`) |

`-f`, `-c` and `-t` can be combined, the tasks are executed in this order.

```powershell
php curlApiTasksCmd.php -f rsg2_getGalleries.tsk -a '/urlRouterParam=5'
```

### Use in PHP code

```php
$tasks = new tasks();
$tasks->extractTasksFromFile('build.tsk');
$tasks->extractTasksFromString('task:task2 /optionX /optionY=yyy');

foreach ($tasks->tasks as $task)
{
    print ($task->name . PHP_EOL);

    foreach ($task->options->options as $option)
    {
        print ('   ' . $option->name . ' = ' . $option->value . PHP_EOL);
    }
}
```

## Flag options

Use `$option->toBool()` for flags: `/isFlag`, `/isFlag=true` and `/isFlag=1` are true, `/isFlag=false` and `/isFlag=0` are
false. PHP itself takes the text `false` as true.

## Derive

Keep project specific options out of the library. Derive from `baseExecuteTasks`:

```php
class baseBuildTasks extends baseExecuteTasks
{
    public string $callerProjectId = 'rsg2';

    public function assignOption(option $option): bool
    {
        if (strtolower($option->name) === 'callerprojectid')
        {
            $this->callerProjectId = $option->value;

            return true;
        }

        return parent::assignOption($option);
    }
}
```

## Tests

```
php src/tasksLib_regressionTests/tasksLib_tests.php
```

The `*Cmd.php` files must be started from a folder directly below `src`.

## Known bugs

* `tasks::getTask()` returns a string instead of the task. `getTask()` and `options::getOption()` throw a TypeError when nothing is found
* `baseExecuteTasks::assignFilesNames()` loops over its own list instead of the parameter
* `tasks::extractTasksFromString()` also splits at `task:` inside a quoted value
* A task file with a UTF-8 BOM loses its first task
