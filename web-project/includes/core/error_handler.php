<?php
/**
 * Custom Error Handler
 * Catches errors/exceptions, logs them, and displays generic error pages.
 */

// Prevent errors from being displayed directly to the user (prevents leaks)
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Set up error logging
ini_set('log_errors', 1);
ini_set('error_log', dirname(__DIR__, 2) . '/logs/error.log');

// Custom error handler for warnings/notices/errors
set_error_handler(function($level, $message, $file, $line) {
    if (!(error_reporting() & $level)) {
        return false;
    }
    
    $errorMessage = "Error [$level]: $message in $file on line $line";
    error_log($errorMessage);
    
    // For severe errors, show 500 page
    if (in_array($level, [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR])) {
        http_response_code(500);
        include dirname(__DIR__, 2) . '/public/errors/500.php';
        exit;
    }
    return true; 
});

// Custom exception handler for uncaught exceptions
set_exception_handler(function(Throwable $exception) {
    $errorMessage = "Uncaught Exception: " . $exception->getMessage() . " in " . $exception->getFile() . " on line " . $exception->getLine();
    error_log($errorMessage);
    
    http_response_code(500);
    include dirname(__DIR__, 2) . '/public/errors/500.php';
    exit;
});
