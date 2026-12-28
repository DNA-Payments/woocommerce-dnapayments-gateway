<?php

// Standalone (non-Composer) loader for the DNA Payments SDK.
// Composer consumers load these classes via PSR-4 autoloading instead.
// Files are required in dependency order.

require __DIR__ . '/lib/Util/LZCompressor/LZUtil.php';
require __DIR__ . '/lib/Util/LZCompressor/LZUtil16.php';
require __DIR__ . '/lib/Util/LZCompressor/LZData.php';
require __DIR__ . '/lib/Util/LZCompressor/LZReverseDictionary.php';
require __DIR__ . '/lib/Util/LZCompressor/LZContext.php';
require __DIR__ . '/lib/Util/LZCompressor/LZString.php';
require __DIR__ . '/lib/Util/Scope.php';
require __DIR__ . '/lib/Util/HTTPRequester.php';
require __DIR__ . '/lib/Util/RequestException.php';
require __DIR__ . '/lib/DNAPayments.php';
