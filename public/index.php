<?php

// Every request starts here. In worker mode (FrankenPHP) the application boots
// once and run() answers one request after the other.
(require dirname(__DIR__) . '/bootstrap/app.php')->run();
