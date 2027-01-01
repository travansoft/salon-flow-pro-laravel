<?php

namespace App\Exceptions;

use RuntimeException;

/** Messages are shown to the operations team, so they must never carry keys or tokens. */
class MarketingApiException extends RuntimeException {}
