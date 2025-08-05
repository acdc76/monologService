<?php

namespace MonologServiceg;

use Monolog\Processor\IntrospectionProcessor;
use Monolog\Processor\ProcessorInterface;

class BacktraceProcessor extends IntrospectionProcessor implements ProcessorInterface {
    public function __invoke(array $record): array {
        $record              = parent::__invoke($record);
        $record['callStack'] = debug_backtrace();

        $class    = $record['class'] ?? null;
        $function = $record['function'] ?? null;
        $line     = $record['line'] ?? null;
        $file     = $record['file'] ?? null;

        if ($class || $file) {
            $record['source'] = isset($class) ? "$class::$function()::$line" : "$file::$line";
        }
        return $record;
    }
}
