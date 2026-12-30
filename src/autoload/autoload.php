<?php
/**
 * @package         tasksLib
 * @subpackage      tasksLib
 * @author          Thomas Finnern <InsideTheMachine.de>
 * @copyright  (c)  2025-2026 Finnern
 * @license         GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Loads classes of the library: Finnern\tasksLib\src\<folder>\<class> => src/<folder>/<class>.php
 * Classes of other namespaces are left to the autoloader of the using project
 *
 * @param   string  $class  The fully-qualified class name.
 *
 * @return void
 */
function tasksLib_autoloader(string $class): void
{
    $prefix = 'Finnern\\tasksLib\\src\\';

    if (!str_starts_with($class, $prefix))
    {
        return;
    }

    $file = __DIR__ . '/../' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

    if (is_file($file))
    {
        require $file;
    }
    else
    {
        print ("Class $class not found" . PHP_EOL);
        print ("File $file not found" . PHP_EOL);
    }
}

// prepend: must be asked before the project autoloader, which reports unknown classes as error
spl_autoload_register('tasksLib_autoloader', true, true);
