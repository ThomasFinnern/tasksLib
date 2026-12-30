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
