<?php

namespace NASA\ISLE;

function exception_error_handler($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
}

function global_exception_handler($e)
{
    if (is_a($e, 'Error')) {
        $e = ErrorException::fromError($e);
    }
    $is_js = false;
    foreach (headers_list() as $header) {
        $is_js = preg_match('/javascript/', $header);
        if ($is_js) {
            break;
        }
    }
    if ($is_js) {
        echo $e->getMessage();
    } else {
        require_once __DIR__ . '/views/layouts/pagestart.php';
        echo ViewUtility::alert('danger', $e->getMessage());
        require_once __DIR__ . '/views/layouts/pageend.php';
        exit;
    }
}

function handle_fatal_errors()
{
    $redirect_error_types = array(E_ERROR, E_PARSE, E_COMPILE_ERROR, E_USER_ERROR);

    $error = error_get_last();
    if ($error !== NULL && isset($error['type']) && in_array($error['type'], $redirect_error_types)) {
        $exception = new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']);
        global_exception_handler($exception);
    }
}

//register_shutdown_function('handle_fatal_errors');
set_error_handler(__NAMESPACE__ . '\exception_error_handler');
set_exception_handler(__NAMESPACE__ . '\global_exception_handler');
