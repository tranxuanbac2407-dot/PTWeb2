<?php

require_once './configs/env.php';
require_once './configs/helper.php';

session_start();
cart_session_activate_current_owner();

spl_autoload_register(function ($class) {
    $fileName = "$class.php";

    $fileModel      = PATH_MODEL . $fileName;
    $fileController = PATH_CONTROLLER . $fileName;

    if (is_readable($fileModel)) {
        require_once $fileModel;
    } elseif (is_readable($fileController)) {
        require_once $fileController;
    }
});


require_once './routes/index.php';