<?php

declare(strict_types=1);

use EnrolmentSync\Config\DbConfig;
use EnrolmentSync\Database\ConnectionFactory;
use EnrolmentSync\Http\Api;
use EnrolmentSync\Http\Request;
use EnrolmentSync\Http\UploadStore;

require __DIR__ . '/../vendor/autoload.php';

$connect = static fn (): PDO => ConnectionFactory::create(DbConfig::fromEnvironment(getenv()));

(new Api($connect, UploadStore::fromEnvironment(getenv())))->handle(Request::fromGlobals())->send();