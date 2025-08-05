<?php

namespace MonologService;

use Exception;
use JsonException;
use Monolog\Formatter\FormatterInterface;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\AbstractHandler;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Logger;
use Monolog\Processor\ProcessIdProcessor;
use Monolog\Processor\PsrLogMessageProcessor;
use Monolog\Processor\WebProcessor;

/*
 * Log levels by severity:
 * DEBUG ("Starting database connection with config X")
 * INFO ("User successfully logged in")
 * NOTICE ("API response time exceeded threshold, but request completed")
 * WARNING ("Deprecated function used, consider updating")
 * ERROR ("Failed to connect to database, retrying...")
 * CRITICAL ("Uncaught Exception: Call to undefined function")
 * ALERT ("Data corruption detected in critical table")
 * EMERGENCY ("System is down, manual restart required")
 */

abstract class AbstractMonologService {
    public const string LOGGER_DEFAULT = 'DefaultLogger',
        LOGGER_SHUTDOWN = 'ShutdownLogger';

    protected const int CALLSTACK_STRING_ARGS_MAX_LENGTH = 100;

    /** @var Logger[] $loggers */
    protected static array $loggers = [];

    /** @var AbstractHandler[] $handlers */
    protected static array $handlers = [];

    /** @var FormatterInterface[] $formatters */
    protected static array $formatters = [];

    /**
     * @param string $name
     * @return Logger
     * @throws Exception
     */
    protected static function getLogger(string $name = 'DefaultLogger'): Logger {
        if (!(static::$loggers[$name] ?? false)) {
            static::$loggers[$name] = new Logger($name);
            static::setHandlers(static::$loggers[$name]);
            static::setProcessors(static::$loggers[$name]);
        }

        return static::$loggers[$name];
    }

    /**
     * @param Logger $logger
     * @return void
     * @throws Exception
     */
    protected static function setHandlers(Logger $logger): void {
        switch ($loggerName = $logger->getName()) {
            case static::LOGGER_DEFAULT:
            case static::LOGGER_SHUTDOWN:
                /** @var  $handler */
                $handler = static::getHandler('DefaultHandler', $loggerName);
                $handler->setFormatter(static::getFormatter('DefaultFormatter'));
                $logger->pushHandler($handler);
                break;
            default:
                throw new Exception("LogService: setHandlers: Logger '$loggerName' does not exist.");
        }
    }

    /**
     * @param string $name
     * @param string $loggerName
     * @return AbstractHandler
     * @throws Exception
     */
    protected static function getHandler(string $name, string $loggerName): AbstractHandler {
        if (!(static::$handlers[$name] ?? false)) {
            static::$handlers[$name] = match ($name) {
                'DefaultHandler', 'ShutdownHandler' => new RotatingFileHandler(
                    static::getLogPath($loggerName),
                    static::getMaxFiles(),
                    static::getLogLevel()
                ),
                default                             => throw new Exception("LogService: getHandler: Handler '$name' does not exist."),
            };
        }

        return static::$handlers[$name];
    }

    /**
     * @param string $name
     * @return FormatterInterface
     * @throws Exception
     */
    protected static function getFormatter(string $name): FormatterInterface {
        if (!isset(static::$formatters[$name])) {
            switch ($name) {
                case 'DefaultFormatter':
                    static::$formatters[$name] = new LineFormatter(
                        "[%datetime%][%extra.process_id%][%level_name%][%extra.ip%][%extra.source%%context.source%] %message%\n%extra.callStack%%context.callStack%\n",
                        'Y-m-d H:i:s',
                        false,
                        true,
                        true
                    );
                    break;

                default:
                    throw new Exception("LogService: getFormatter: Formatter '$name' does not exist.");
            }
        }

        return static::$formatters[$name];
    }

    /**
     * @param Logger $logger
     * @return void
     * @throws Exception
     */
    protected static function setProcessors(Logger $logger): void {
        switch ($logger->getName()) {
            case static::LOGGER_DEFAULT:
                $logger->pushProcessor(new PsrLogMessageProcessor(PsrLogMessageProcessor::SIMPLE_DATE, true));
                $logger->pushProcessor(new ProcessIdProcessor());
                $logger->pushProcessor(new BacktraceProcessor(static::getLogLevel()));
                $logger->pushProcessor(new WebProcessor());
                break;

            case static::LOGGER_SHUTDOWN:
                $logger->pushProcessor(new PsrLogMessageProcessor(PsrLogMessageProcessor::SIMPLE_DATE, true));
                $logger->pushProcessor(new ProcessIdProcessor());
                $logger->pushProcessor(new WebProcessor());
                break;

            default:
                throw new Exception("LogService: setProcessors: Logger '{$logger->getName()}' does not exist.");
        }
    }

    /**
     * Should return /path/to/file.log based on the logger name.
     *
     * @param string $loggerName
     * @return string
     * @throws Exception
     */
    abstract protected static function getLogPath(string $loggerName): string;

    /**
     * Should return the maximum number of log files to keep in rotation (0 for unlimited).
     *
     * @return int
     */
    abstract protected static function getMaxFiles(): int;

    /**
     * Should return a log level constant from Monolog\Logger based on the configuration.
     *
     * @return int
     */
    abstract protected static function getLogLevel(): int;

    /**
     * @param string $message
     * @param string $loggerName
     * @param array $context
     * @return void
     * @throws Exception
     */
    public static function debug(string $message, string $loggerName = 'DefaultLogger', array $context = []): void {
        static::getLogger($loggerName)->debug($message, $context);
    }

    /**
     * @param string $message
     * @param string $loggerName
     * @param array $context
     * @return void
     * @throws Exception
     */
    public static function info(string $message, string $loggerName = 'DefaultLogger', array $context = []): void {
        static::getLogger($loggerName)->info($message, $context);
    }

    /**
     * @param string $message
     * @param string $loggerName
     * @param array $context
     * @return void
     * @throws Exception
     */
    public static function notice(string $message, string $loggerName = 'DefaultLogger', array $context = []): void {
        static::getLogger($loggerName)->notice($message, $context);
    }

    /**
     * @param string $message
     * @param string $loggerName
     * @param array $context
     * @return void
     * @throws Exception
     */
    public static function warning(string $message, string $loggerName = 'DefaultLogger', array $context = []): void {
        static::getLogger($loggerName)->warning($message, $context);
    }

    /**
     * @param string $message
     * @param string $loggerName
     * @param array $context
     * @return void
     * @throws Exception
     */
    public static function error(string $message, string $loggerName = 'DefaultLogger', array $context = []): void {
        static::getLogger($loggerName)->error($message, $context);
    }

    /**
     * @param string $message
     * @param string $loggerName
     * @param array $context
     * @return void
     * @throws Exception
     */
    public static function critical(string $message, string $loggerName = 'DefaultLogger', array $context = []): void {
        static::getLogger($loggerName)->critical($message, $context);
    }

    /**
     * @param string $message
     * @param string $loggerName
     * @param array $context
     * @return void
     * @throws Exception
     */
    public static function alert(string $message, string $loggerName = 'DefaultLogger', array $context = []): void {
        static::getLogger($loggerName)->alert($message, $context);
    }

    /**
     * @param string $message
     * @param string $loggerName
     * @param array $context
     * @return void
     * @throws Exception
     */
    public static function emergency(string $message, string $loggerName = 'DefaultLogger', array $context = []): void {
        static::getLogger($loggerName)->emergency($message, $context);
    }

    /**
     * @param array $callstack
     * @return string
     */
    public static function formatCallstack(array $callstack): string {
        $formattedCallstack = 'Call stack:';
        foreach ($callstack as $key => $value) {
            $args = [];
            foreach ($value['args'] ?? [] as $arg) {
                switch (gettype($arg)) {
                    case 'object':
                        $args[] = 'Object';
                        break;
                    case 'array':
                        $args[] = 'Array';
                        break;
                    case 'string':
                        $arg    = substr($arg, 0, static::CALLSTACK_STRING_ARGS_MAX_LENGTH);
                        $args[] = "\"$arg\"";
                        break;
                    case 'boolean':
                        $args[] = $arg ? 'true' : 'false';
                        break;
                    case 'NULL':
                        $args[] = 'null';
                        break;
                    default:
                        $args[] = (string)$arg;
                        break;
                }
            }
            $args               = implode(', ', $args);
            $value['file']      = $value['file'] ?? '';
            $value['line']      = $value['line'] ?? 0;
            $value['function']  = $value['function'] ?? '';
            $row                = "{$value['file']}({$value['line']}): {$value['function']}($args)";
            $formattedCallstack .= "\n#$key $row";
        }
        return $formattedCallstack;
    }

    /**
     * @param string $type
     * @param int $code
     * @param string $message
     * @param $callstack
     * @return void
     * @throws JsonException|Exception
     */
    public static function logErrorWithBacktrace(string $type, int $code, string $message, $callstack): void {
        // format callstack as error_log does
        $lastCall = end($callstack);

        // get the source of an error
        if (isset($lastCall['class']) && isset($lastCall['function']) && isset($lastCall['line'])) {
            $source = "{$lastCall['class']}::{$lastCall['function']}()::{$lastCall['line']}";
        } elseif (isset($lastCall['args'])
            && is_array($lastCall['args'])
            && is_object($lastArg = reset($lastCall['args']))
            && method_exists($lastArg, 'getFile')
            && method_exists($lastArg, 'getLine')
        ) {
            $source = "{$lastArg->getFile()}::{$lastArg->getLine()}";
        } else {
            $lastCall = json_encode($lastCall, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $source = "LogService: logShutdownError: lastCall doesn't contain neither of class or args:\n" . print_r($lastCall, true);
        }

        // log the error
        static::critical(
            "PHP $type $code: '$message'",
            'ShutdownLogger',
            [
                'callStack' => static::formatCallstack($callstack),
                'source'    => $source,
            ]
        );
    }
}
