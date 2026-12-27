<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
include_once APP_ROOT . '/user/api.php';
include_once APP_ROOT . '/fun.ajax.php';
global $conf;
UserMain::View2Login();
