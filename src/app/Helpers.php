<?php 

function env(string $key, $default = null) {
    // Check if the environment variable is set
    if (isset($_SERVER[$key])) {
        return $_SERVER[$key];
    }

    if (getenv($key) !== false) {
        return getenv($key);
    }

    // Return the default value if the environment variable is not set
    return $default;
}